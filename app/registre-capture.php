<?php
declare(strict_types=1);

require_once __DIR__ . '/fiches-progressives.php';
require_once __DIR__ . '/taches-capture.php';
require_once __DIR__ . '/seances-data.php';

function registreChamps(string $domaine): array
{
    return match ($domaine) {
        'equide' => [
            'nom' => 'Nom', 'type_equide' => 'Type d’équidé', 'reference_identification' => 'Référence d’identification',
            'date_naissance' => 'Date de naissance', 'age_declare' => 'Âge (années)', 'age_precision' => 'Précision de l’âge',
            'age_reference' => 'Date de référence de l’âge', 'poids_kg' => 'Poids de la monture (kg)',
            'poids_reference' => 'Date du poids', 'disponibilite' => 'État déclaré', 'disponibilite_le' => 'Date de l’observation',
            'motif_disponibilite' => 'Motifs déclarés', 'passeport_note' => 'Information sur le passeport', 'palmares' => 'Notes de palmarès',
        ],
        'collaborateur' => ['nom' => 'Nom', 'fonction' => 'Fonction', 'responsabilites' => 'Responsabilités'],
        'tache' => ['titre' => 'Titre', 'consignes' => 'Consignes', 'echeance' => 'Échéance', 'priorite' => 'Priorité', 'domaine' => 'Domaine'],
        'seance' => SEANCE_CHAMPS,
        default => throw new InvalidArgumentException('Domaine inconnu.'),
    };
}

/** Une valeur à revoir ne masque pas les autres données de capture. */
function registreValider(string $domaine, array $saisie): array
{
    if ($domaine === 'seance') return seanceValiderPatch($saisie);
    $values = $errors = [];
    foreach (registreChamps($domaine) as $field => $label) {
        if (!array_key_exists($field, $saisie)) {
            continue;
        }
        try {
            if ($domaine === 'tache') {
                $values[$field] = tacheChamps([$field => $saisie[$field]])[$field];
            } else {
                $values += ficheValeurs($domaine, [$field => $saisie[$field]]);
            }
        } catch (InvalidArgumentException $exception) {
            $errors[$field] = $exception->getMessage();
        }
    }
    return [$values, $errors];
}

function registreManques(string $domaine, array $ligne): array
{
    if ($domaine === 'seance') {
        return array_map(static fn(string $champ): string => SEANCE_POINTS_A_REVOIR[$champ], seanceManques($ligne));
    }
    $champs = match ($domaine) {
        'equide' => ['nom','type_equide','reference_identification'],
        'collaborateur' => ['nom','fonction'],
        'tache' => ['titre','consignes','echeance'],
        default => throw new InvalidArgumentException('Domaine inconnu.'),
    };
    return array_values(array_filter($champs, static fn(string $champ): bool => ($ligne[$champ] ?? '') === ''));
}

/** Adaptateur des registres du haras, dans la transaction ouverte par l'appelant. */
function registreEnregistrer(PDO $db, string $domaine, array $champs, string $auteur,
    ?int $id = null, ?int $revision = null, ?string $cle = null, ?int $responsableId = null): array
{
    [$values, $errors] = registreValider($domaine, $champs);
    if ($errors !== []) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }
    $cle ??= bin2hex(random_bytes(16));
    if ($responsableId !== null) {
        if ($domaine !== 'tache' || $id !== null || !coordinationQuery($db,
            'SELECT 1 FROM collaborateur WHERE id = ? AND archive_le IS NULL', [$responsableId])->fetchColumn()) {
            throw new CoordinationConflit('La fiche du responsable doit être vérifiée.');
        }
        $values['collaborateur_id'] = $responsableId;
    }
    if ($domaine === 'seance') {
        return seanceEcrire($db, $values, $auteur, $cle, $id, $revision);
    }
    if ($domaine !== 'tache') {
        $id = ficheEnregistrer($db, $domaine, $values, $auteur, $cle, $id, $revision);
    } elseif ($id === null) {
        $id = tacheCapturer($db, $values, ['role' => LOCAL_ROLE, 'username' => $auteur], $cle, true);
    } else {
        tacheModifierPreparation($db, $id, $values + ['revision' => $revision],
            ['role' => LOCAL_ROLE, 'username' => $auteur], 'completer', true);
    }
    return coordinationQuery($db, "SELECT * FROM $domaine WHERE id = ?", [$id])->fetch(PDO::FETCH_ASSOC);
}
