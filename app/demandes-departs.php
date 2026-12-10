<?php
declare(strict_types=1);

/** Destiné au formulaire d'accueil. Une cible représente un dossier seul ou un départ déjà constitué. */
function demandeOptionsDepart(PDO $db, int $id): array
{
    $rows = coordinationQuery($db, 'SELECT cible.id, cible.revision, cible.depart_id,
        CASE WHEN cible.capture_progressive = 1 THEN cible.contact_nom_declare ELSE v.nom END AS contact_nom
        FROM reservation source JOIN reservation cible ON cible.activite = source.activite
            AND cible.date_souhaitee = source.date_souhaitee AND cible.heure_souhaitee = source.heure_souhaitee
        LEFT JOIN contact_version v ON v.id = cible.contact_version_id
        WHERE source.id = ? AND source.archivee_le IS NULL AND cible.archivee_le IS NULL AND cible.id <> source.id AND (source.depart_id IS NULL OR cible.depart_id IS NULL)
        ORDER BY cible.id', [$id])->fetchAll(PDO::FETCH_ASSOC);
    $options = $departs = [];
    foreach ($rows as $row) {
        if ($row['depart_id'] !== null) {
            if (isset($departs[$row['depart_id']])) {
                continue;
            }
            $departs[$row['depart_id']] = true;
        }
        $options[] = $row;
    }
    return $options;
}

function demandeDepartRecu(PDO $db, string $auteur, string $cle, string $empreinte): ?int
{
    if (!preg_match('/\A[a-f0-9]{32}\z/', $cle)) {
        throw new DemandeInvalide(['formulaire' => 'Rouvrez cette fiche pour renouveler le formulaire de départ.']);
    }
    $recu = coordinationQuery($db, 'SELECT depart_id, empreinte_requete FROM depart_operation
        WHERE auteur = ? AND cle_requete = ?', [$auteur, $cle])->fetch(PDO::FETCH_ASSOC);
    if (!$recu) {
        return null;
    }
    if ($recu['empreinte_requete'] !== $empreinte) {
        throw new CoordinationConflit('Ce formulaire de départ a déjà enregistré une autre opération.');
    }
    return (int) $recu['depart_id'];
}

function demandeVersionPourDepart(PDO $db, int $id, int $revision): array
{
    $row = coordinationQuery($db, 'SELECT revision, activite, date_souhaitee, heure_souhaitee, depart_id
        FROM reservation WHERE id = ? AND archivee_le IS NULL', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int) $row['revision'] !== $revision) {
        throw new CoordinationConflit('Une demande a changé depuis l’ouverture de la fiche. Relisez le rendez-vous et les options de départ.');
    }
    return $row;
}

function demandeArchiver(PDO $db, int $id, int $revision, string $auteur): void
{
    coordinationTransaction($db, function () use ($db, $id, $revision, $auteur): void {
        $source = demandeVersionPourDepart($db, $id, $revision);
        $now = coordinationTimestamp();
        coordinationQuery($db, 'UPDATE reservation SET archivee_le=?, modifie_le=?, modifie_par=?, revision=revision+1
            WHERE id=?', [$now, $now, $auteur, $id]);
        if ($source['depart_id'] !== null) {
            // Une vérification d’équipe ancienne portait sur une composition différente.
            coordinationQuery($db, 'UPDATE reservation SET revision=revision+1, modifie_le=?, modifie_par=?
                WHERE depart_id=? AND archivee_le IS NULL', [$now, $auteur, $source['depart_id']]);
        }
    });
}

function demandeRegrouper(PDO $db, int $id, int $revision, int $cibleId, int $revisionCible,
    string $auteur, string $cle, bool $equipeVerifiee): int
{
    if (!$equipeVerifiee) {
        throw new DemandeInvalide(['equipe_verifiee' => 'Vérifiez la disponibilité de l’équipe pour ce regroupement.']);
    }
    if ($id === $cibleId) {
        throw new DemandeInvalide(['cible' => 'Choisissez une autre demande ou un départ commun.']);
    }
    $empreinte = coordinationFingerprint(['regroupement', $id, $revision, $cibleId, $revisionCible, $equipeVerifiee]);
    return coordinationTransaction($db, function () use ($db, $id, $revision, $cibleId, $revisionCible, $auteur, $cle, $empreinte): int {
        $precedent = demandeDepartRecu($db, $auteur, $cle, $empreinte);
        if ($precedent !== null) {
            return $precedent;
        }
        $source = demandeVersionPourDepart($db, $id, $revision);
        $cible = demandeVersionPourDepart($db, $cibleId, $revisionCible);
        foreach (['activite', 'date_souhaitee', 'heure_souhaitee'] as $champ) {
            if ($source[$champ] === null || $source[$champ] !== $cible[$champ]) {
                throw new DemandeInvalide(['cible' => 'Choisissez deux demandes de même activité, à la même date et à la même heure souhaitée.']);
            }
        }
        if ($source['depart_id'] !== null && $cible['depart_id'] !== null) {
            throw new DemandeInvalide(['cible' => 'Les deux demandes sont déjà rattachées à un départ. Retirez d’abord la demande à déplacer.']);
        }
        $departId = $source['depart_id'] ?? $cible['depart_id'];
        $date = coordinationTimestamp();
        if ($departId === null) {
            coordinationQuery($db, 'INSERT INTO depart (activite, date_souhaitee, heure_souhaitee, cree_par, cree_le)
                VALUES (?, ?, ?, ?, ?)', [$source['activite'], $source['date_souhaitee'], $source['heure_souhaitee'], $auteur, $date]);
            $departId = (int) $db->lastInsertId();
        }
        // Une option ouverte sur n'importe quel membre doit être relue si la
        // composition vérifiée par l'équipe change entre-temps.
        coordinationQuery($db, 'UPDATE reservation SET depart_id = ?, revision = revision + 1,
            modifie_par = ?, modifie_le = ? WHERE archivee_le IS NULL AND (depart_id = ? OR id IN (?, ?))',
            [$departId, $auteur, $date, $departId, $id, $cibleId]);
        coordinationQuery($db, "INSERT INTO depart_operation (depart_id, reservation_id, cible_id, action,
            equipe_verifiee, auteur, cree_le, cle_requete, empreinte_requete)
            VALUES (?, ?, ?, 'regroupement', 1, ?, ?, ?, ?)", [$departId, $id, $cibleId, $auteur, $date, $cle, $empreinte]);
        return (int) $departId;
    });
}

function demandeQuitterDepart(PDO $db, int $id, int $revision, string $auteur, string $cle): void
{
    $empreinte = coordinationFingerprint(['retrait', $id, $revision]);
    coordinationTransaction($db, function () use ($db, $id, $revision, $auteur, $cle, $empreinte): void {
        if (demandeDepartRecu($db, $auteur, $cle, $empreinte) !== null) {
            return;
        }
        $source = demandeVersionPourDepart($db, $id, $revision);
        if ($source['depart_id'] === null) {
            throw new DemandeInvalide(['depart' => 'Cette demande n’est rattachée à aucun départ.']);
        }
        $date = coordinationTimestamp();
        coordinationQuery($db, 'UPDATE reservation SET revision = revision + 1, modifie_par = ?, modifie_le = ?
            WHERE depart_id = ? AND archivee_le IS NULL', [$auteur, $date, $source['depart_id']]);
        coordinationQuery($db, 'UPDATE reservation SET depart_id = NULL WHERE id = ?', [$id]);
        coordinationQuery($db, "INSERT INTO depart_operation (depart_id, reservation_id, action, auteur,
            cree_le, cle_requete, empreinte_requete) VALUES (?, ?, 'retrait', ?, ?, ?, ?)",
            [$source['depart_id'], $id, $auteur, $date, $cle, $empreinte]);
    });
}
