<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';

const REGISTRE_DISPONIBILITES = [
    'disponible' => 'Disponible déclarée', 'exempte' => 'Exemptée',
    'indisponible' => 'Indisponible', 'repos' => 'Au repos',
];

function ficheChamps(string $kind): array
{
    return match ($kind) {
        'equide' => ['nom' => 120, 'type_equide' => 80, 'reference_identification' => 120,
            'poids_kg' => 16, 'age_declare' => 6, 'age_reference' => 10, 'date_naissance' => 10, 'palmares' => 4000,
            'age_precision' => 7, 'poids_reference' => 10, 'disponibilite' => 16, 'disponibilite_le' => 10,
            'motif_disponibilite' => 600, 'passeport_note' => 600],
        'collaborateur' => ['nom' => 120, 'fonction' => 120, 'responsabilites' => 2000],
        default => throw new InvalidArgumentException('Type de fiche inconnu.'),
    };
}

function ficheLibelle(string $kind, array $row): string
{
    return $row['nom'] ?? (($kind === 'equide' ? 'Monture n° ' : 'Collaborateur n° ') . $row['id']);
}

function ficheEtat(array $row): string
{
    if ($row['archive_le'] !== null) {
        return 'Archivée';
    }
    return $row['a_completer'] ? 'À compléter' : 'Renseignée';
}

function ficheTonalite(array $row): string
{
    return $row['archive_le'] !== null ? 'neutral' : ($row['a_completer'] ? 'warning' : 'success');
}

function ficheValeurs(string $kind, array $fields): array
{
    $values = [];
    foreach (ficheChamps($kind) as $name => $limit) {
        if (!array_key_exists($name, $fields)) {
            continue;
        }
        $raw = $fields[$name];
        if ($raw !== null && !is_string($raw) && !is_int($raw) && !is_float($raw)) {
            throw new InvalidArgumentException("Valeur incorrecte pour le champ $name.");
        }
        $raw = (string) $raw;
        $multiple = in_array($name, ['responsabilites', 'palmares', 'motif_disponibilite','passeport_note'], true);
        $forbidden = $multiple ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\p{Cc}\p{Zl}\p{Zp}]/u';
        if (preg_match($forbidden, $raw) !== 0 || !preg_match('/\A.{0,' . $limit . '}\z/us', $raw)) {
            throw new InvalidArgumentException("Vérifiez le champ $name ($limit caractères maximum).");
        }
        $value = preg_replace('/\A[\pZ\s]+|[\pZ\s]+\z/u', '', $raw);
        if ($value === '') {
            $values[$name] = null;
            continue;
        }
        if ($name === 'poids_kg') {
            $value = str_replace(',', '.', $value);
            if (!preg_match('/\A\d+(?:\.\d+)?\z/', $value) || (float) $value <= 0) {
                throw new InvalidArgumentException('Le poids doit être positif, en kilogrammes.');
            }
        } elseif ($name === 'age_declare' && !ctype_digit($value)) {
            throw new InvalidArgumentException('L’âge déclaré doit être un nombre entier d’années.');
        } elseif ($name === 'age_precision' && !in_array($value, ['declare','estime'], true)) {
            throw new InvalidArgumentException('Indiquez si l’âge est déclaré ou estimé.');
        } elseif ($name === 'disponibilite' && !isset(REGISTRE_DISPONIBILITES[$value])) {
            throw new InvalidArgumentException('Choisissez un état déclaré dans la liste.');
        } elseif (in_array($name, ['date_naissance', 'age_reference', 'poids_reference', 'disponibilite_le'], true)) {
            if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts)
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                throw new InvalidArgumentException('Vérifiez la date saisie.');
            }
        }
        $values[$name] = $value;
    }
    if (array_key_exists('a_completer', $fields)) {
        if (!in_array($fields['a_completer'], ['0','1',0,1], true)) {
            throw new InvalidArgumentException('État de complétude inconnu.');
        }
        $values['a_completer'] = (int) $fields['a_completer'];
    }
    return $values;
}

/** Appeler dans la transaction de l'opération (y compris les lots de dictée). */
function ficheOperation(PDO $db, string $kind, string $action, string $actor, string $key, array $payload, callable $work): int
{
    ficheChamps($kind);
    if (!preg_match('/\A[a-f0-9]{32}\z/', $key) || $actor === '') {
        throw new InvalidArgumentException('La clé du formulaire est invalide. Rouvrez la fiche.');
    }
    $fingerprint = coordinationFingerprint([$kind, $action, $payload]);
    $previous = coordinationQuery($db, 'SELECT * FROM fiche_operation WHERE auteur = ? AND cle = ?', [$actor, $key])->fetch();
    if ($previous) {
        if (!hash_equals($previous['empreinte'], $fingerprint)) {
            throw new CoordinationConflit('Cette saisie a déjà été reçue avec des valeurs différentes. Vérifiez la fiche enregistrée.');
        }
        return (int) $previous[$kind . '_id'];
    }
    $id = $work();
    coordinationQuery($db, "INSERT INTO fiche_operation (auteur, cle, empreinte, {$kind}_id, operation, effectue_le)
        VALUES (?, ?, ?, ?, ?, ?)", [$actor, $key, $fingerprint, $id, $action, coordinationTimestamp()]);
    return $id;
}

function ficheCourante(PDO $db, string $kind, int $id, ?int $revision): array
{
    ficheChamps($kind);
    $row = coordinationQuery($db, "SELECT * FROM $kind WHERE id = ?", [$id])->fetch();
    if (!$row || $revision === null || (int) $row['revision'] !== $revision) {
        throw new CoordinationConflit('La fiche a changé. Consultez la version actuelle avant de reporter vos corrections.');
    }
    if ($row['archive_le'] !== null) {
        throw new CoordinationConflit('Cette fiche est archivée.');
    }
    return $row;
}

function ficheEnregistrer(PDO $db, string $kind, array $fields, string $actor, string $key, ?int $id = null, ?int $revision = null): int
{
    $values = ficheValeurs($kind, $fields);
    if ($kind === 'collaborateur' && $id === null) {
        // Une réponse du formulaire V1 peut avoir été perdue juste avant la migration.
        $ancien = coordinationQuery($db, 'SELECT id, empreinte_requete FROM collaborateur c WHERE cle_requete = ?
            AND NOT EXISTS (SELECT 1 FROM fiche_operation f WHERE f.auteur = ? AND f.cle = c.cle_requete)', [$key, $actor])->fetch();
        if ($ancien) {
            $signature = coordinationFingerprint([$values['nom'] ?? '', $values['fonction'] ?? '',
                $values['responsabilites'] ?? '', $actor]);
            if (isset($values['a_completer']) || !hash_equals($ancien['empreinte_requete'], $signature)) {
                throw new CoordinationConflit('La fiche de personnel correspondante a déjà été enregistrée avec d’autres données.');
            }
            return (int) $ancien['id'];
        }
    }
    return ficheOperation($db, $kind, $id === null ? 'Création' : 'Modification', $actor, $key,
        [$id, $revision, $values], function () use ($db, $id, $revision, $kind, $values, $actor, $key) {
            $current = $id === null ? [] : ficheCourante($db, $kind, $id, $revision);
            $merged = array_replace($current, $values);
            if ($id === null) {
                $values['a_completer'] ??= 1;
            }
            if (($merged['nom'] ?? null) === null) {
                $values['a_completer'] = 1;
            }
            if ($kind === 'equide' && isset($values['age_declare'])
                && (string) $values['age_declare'] !== (string) ($current['age_declare'] ?? '')
                && empty($values['age_reference'])) {
                $values['age_reference'] = (new DateTimeImmutable('now', new DateTimeZone('America/Guadeloupe')))->format('Y-m-d');
            }
            if ($id === null) {
                if ($kind === 'collaborateur') {
                    $values += ['cree_par' => $actor, 'cree_le' => coordinationTimestamp(),
                        'cle_requete' => $key, 'empreinte_requete' => coordinationFingerprint($values)];
                }
                $names = implode(', ', array_keys($values));
                $marks = implode(', ', array_fill(0, count($values), '?'));
                coordinationQuery($db, "INSERT INTO $kind ($names) VALUES ($marks)", array_values($values));
                return (int) $db->lastInsertId();
            }
            $set = array_map(static fn(string $name): string => "$name = ?", array_keys($values));
            $set[] = 'revision = revision + 1';
            coordinationQuery($db, "UPDATE $kind SET " . implode(', ', $set) . ' WHERE id = ?', [...array_values($values), $id]);
            return $id;
        });
}

function ficheArchiver(PDO $db, string $kind, int $id, int $revision, string $actor, string $key): int
{
    return ficheOperation($db, $kind, 'Archivage', $actor, $key, [$id, $revision],
        function () use ($db, $kind, $id, $revision) {
            ficheCourante($db, $kind, $id, $revision);
            coordinationQuery($db, "UPDATE $kind SET archive_le = ?, revision = revision + 1 WHERE id = ?", [coordinationTimestamp(), $id]);
            return $id;
        });
}
