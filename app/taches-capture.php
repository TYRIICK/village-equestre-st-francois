<?php
declare(strict_types=1);

const REGISTRE_DOMAINES_TACHE = [
    'chevaux' => 'Chevaux', 'materiel' => 'Matériel', 'terrain' => 'Terrain', 'equipe' => 'Équipe', 'autre' => 'Autre',
];

function tacheChamps(array $champs, bool $planifier = false): array
{
    $valeurs = [];
    foreach (['titre' => 160, 'consignes' => 3000, 'priorite' => 80] as $champ => $limite) {
        $valeur = coordinationText($champs, $champ, ucfirst($champ), $limite, $planifier && $champ !== 'priorite');
        $valeurs[$champ] = $valeur === '' ? null : $valeur;
    }
    $date = $champs['echeance'] ?? '';
    $valeurs['echeance'] = $date === '' && !$planifier ? null : coordinationDate($date);
    $domaine = $champs['domaine'] ?? '';
    if ($domaine !== '' && (!is_string($domaine) || !isset(REGISTRE_DOMAINES_TACHE[$domaine]))) {
        throw new InvalidArgumentException('Choisissez un domaine de tâche dans la liste.');
    }
    $valeurs['domaine'] = $domaine === '' ? null : $domaine;
    return $valeurs;
}

function tacheChampsPreparation(PDO $db, array $champs, bool $planifier, ?int $responsableActuel = null): array
{
    $valeurs = tacheChamps($champs, $planifier);
    $choix = coordinationInteger($champs['collaborateur_id'] ?? null, true);
    $valeurs['collaborateur_id'] = !$planifier && $choix === $responsableActuel
        ? $choix : coordinationAssignee($db, $choix);
    return $valeurs;
}

function tacheCapturer(PDO $db, array $champs, array $user, string $cle, bool $transactionOuverte = false): int
{
    if (($user['role'] ?? '') !== LOCAL_ROLE || !preg_match('/\A[a-f0-9]{32}\z/', $cle)) {
        throw new InvalidArgumentException('La capture nécessite un administrateur et une clé de formulaire valide.');
    }
    $write = function () use ($db, $champs, $user, $cle): int {
        $values = tacheChampsPreparation($db, $champs, false);
        $now = coordinationTimestamp();
        $actor = $user['username'];
        [$id, $created] = coordinationInsert($db, "INSERT INTO tache
            (titre, consignes, priorite, echeance, domaine, collaborateur_id, cree_par, cree_le, modifie_le, cle_requete,
             empreinte_requete, preparation, statut, revision)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'a_completer', 'a_faire', 1)
            ON CONFLICT(cree_par,cle_requete) DO NOTHING",
            [...array_values($values), $actor, $now, $now, $cle],
            'SELECT id, empreinte_requete FROM tache WHERE cree_par=? AND cle_requete=?',
            [$actor, $cle], coordinationFingerprint(['capture', $values['domaine'] === null
                ? array_diff_key($values, ['domaine' => true]) : $values]));
        if ($created) {
            addCoordinationEvent($db, $id, 'creation', $actor, $now);
        }
        return $id;
    };
    return $transactionOuverte ? $write() : coordinationTransaction($db, $write);
}

function tacheModifierPreparation(PDO $db, int $id, array $input, array $user, string $action, bool $transactionOuverte = false): void
{
    if (($user['role'] ?? '') !== LOCAL_ROLE || !in_array($action, ['completer','planifier','archiver'], true)) {
        throw new InvalidArgumentException('Opération de préparation inconnue.');
    }
    $write = function () use ($db, $id, $input, $user, $action): void {
        $current = coordinationTache($db, $id);
        if (!$current || $current['preparation'] !== 'a_completer'
            || (int) $current['revision'] !== coordinationInteger($input['revision'] ?? null)) {
            throw new CoordinationConflit('La tâche a changé. Consultez la version enregistrée avant de reprendre la saisie.');
        }
        $now = coordinationTimestamp();
        if ($action === 'archiver') {
            coordinationQuery($db, "UPDATE tache SET preparation='archivee', revision=revision+1, modifie_le=? WHERE id=?", [$now, $id]);
        } else {
            $values = tacheChampsPreparation($db, $input + $current, $action === 'planifier', $current['collaborateur_id']);
            coordinationQuery($db, 'UPDATE tache SET titre=?, consignes=?, priorite=?, echeance=?, domaine=?, collaborateur_id=?,
                preparation=?, revision=revision+1, modifie_le=? WHERE id=?',
                [...array_values($values), $action === 'planifier' ? 'planifiee' : 'a_completer', $now, $id]);
        }
        addCoordinationEvent($db, $id, $action, $user['username'], $now);
    };
    if ($transactionOuverte) {
        $write();
    } else {
        coordinationTransaction($db, $write);
    }
}
