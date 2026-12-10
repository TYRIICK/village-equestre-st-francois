<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';

const SEANCE_CHAMPS = ['titre'=>'Intitulé', 'date_prevue'=>'Date envisagée', 'heure_debut'=>'Heure de début',
    'heure_fin'=>'Heure de fin', 'notes'=>'Notes de préparation'];
const SEANCE_POINTS_A_REVOIR = SEANCE_CHAMPS + ['chronologie' => 'Chronologie à revoir · la fin doit suivre le début'];

function seanceFiche(PDO $db, int $id): ?array
{
    return coordinationQuery($db, 'SELECT * FROM seance WHERE id = ?', [$id])->fetch() ?: null;
}

function seanceManques(array $row): array
{
    $missing = array_filter(['titre','date_prevue','heure_debut','heure_fin'],
        static fn(string $champ): bool => ($row[$champ] ?? '') === '');
    if (!empty($row['heure_debut']) && !empty($row['heure_fin']) && $row['heure_fin'] <= $row['heure_debut']) {
        $missing[] = 'chronologie';
    }
    return array_values($missing);
}

function seanceValiderPatch(array $patch): array
{
    if (array_diff_key($patch, SEANCE_CHAMPS)) {
        throw new InvalidArgumentException('Champ de séance inconnu.');
    }
    $values = $errors = [];
    foreach ($patch as $field => $raw) {
        $max = $field === 'notes' ? 3000 : ($field === 'titre' ? 160 : 10);
        $value = is_string($raw) ? trim($raw) : $raw;
        if ($value === null || $value === '') {
            $values[$field] = null;
            continue;
        }
        if (!is_string($value) || !preg_match('/\A.{1,' . $max . '}\z/us', $value)
            || preg_match($field === 'notes' ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\p{Cc}\p{Zl}\p{Zp}]/u', $value)) {
            $errors[$field] = 'Vérifiez le champ « ' . SEANCE_CHAMPS[$field] . ' ».';
        } elseif ($field === 'date_prevue' && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $value, $parts)
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) {
            $errors[$field] = 'Date à revoir. Indiquez une date valide.';
        } elseif (in_array($field, ['heure_debut','heure_fin'], true) && !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/D', $value)) {
            $errors[$field] = SEANCE_CHAMPS[$field] . ' à revoir. Utilisez le format HH:MM.';
        } else {
            $values[$field] = $value;
        }
    }
    return [$values, $errors];
}

/** Appel sous la transaction du formulaire ou de la confirmation vocale. */
function seanceEcrire(PDO $db, array $patch, string $actor, string $key,
    ?int $id = null, ?int $revision = null, bool $archive = false): array
{
    if (!coordinationQuery($db, 'SELECT 1 FROM local_admin WHERE username=? AND role=?', [$actor, LOCAL_ROLE])->fetchColumn()) {
        throw new RuntimeException('Cette opération est réservée à l’administration.');
    }
    if (!preg_match('/\A[a-f0-9]{32}\z/D', $key) || ($archive && $id === null)) {
        throw new InvalidArgumentException('Opération de séance invalide.');
    }
    [$values, $errors] = seanceValiderPatch($patch);
    ksort($patch);
    $fingerprint = coordinationFingerprint([$id, $revision, $archive, $patch]);
    $receipt = coordinationQuery($db, 'SELECT * FROM seance_operation WHERE acteur=? AND cle=?', [$actor, $key])->fetch();
    if ($receipt) {
        if (!hash_equals($receipt['empreinte'], $fingerprint)) {
            throw new CoordinationConflit('Cette clé a déjà enregistré une autre saisie. Vérifiez la séance enregistrée.');
        }
        $savedId = (int) $receipt['seance_id'];
    } else {
        $before = $id === null ? null : seanceFiche($db, $id);
        if ($id !== null && (!$before || $before['archive_le'] || (int)$before['revision'] !== $revision)) {
            throw new CoordinationConflit('La séance a changé. Comparez les valeurs avant de reprendre.');
        }
        $now = coordinationTimestamp();
        $fields = array_replace(array_fill_keys(array_keys(SEANCE_CHAMPS), null), array_intersect_key($before ?? [], SEANCE_CHAMPS), $values);
        if ($archive) {
            coordinationQuery($db, 'UPDATE seance SET archive_le=?, modifie_le=?, revision=revision+1 WHERE id=?', [$now, $now, $id]);
        } elseif ($id === null) {
            coordinationQuery($db, 'INSERT INTO seance (titre,date_prevue,heure_debut,heure_fin,notes,cree_par,cree_le,modifie_le)
                VALUES(?,?,?,?,?,?,?,?)', [...array_values($fields), $actor, $now, $now]);
            $id = (int)$db->lastInsertId();
        } elseif ($values) {
            coordinationQuery($db, 'UPDATE seance SET titre=?,date_prevue=?,heure_debut=?,heure_fin=?,notes=?,modifie_le=?,
                revision=revision+1 WHERE id=?', [...array_values($fields), $now, $id]);
        }
        $savedId = $id;
        coordinationQuery($db, 'INSERT INTO seance_operation (acteur,cle,empreinte,seance_id) VALUES(?,?,?,?)',
            [$actor,$key,$fingerprint,$savedId]);
    }
    return seanceFiche($db, $savedId) + ['avertissements'=>array_values($errors), 'a_revoir'=>array_intersect_key($patch,$errors)];
}
