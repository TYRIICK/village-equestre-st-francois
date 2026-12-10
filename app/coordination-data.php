<?php
declare(strict_types=1);

final class CoordinationConflit extends RuntimeException
{
}

function coordinationQuery(PDO $db, string $sql, array $parameters = []): PDOStatement
{
    $query = $db->prepare($sql);
    $query->execute($parameters);
    return $query;
}

function coordinationTransaction(PDO $db, callable $work): mixed
{
    $db->exec('BEGIN IMMEDIATE');
    try {
        $result = $work();
        $db->exec('COMMIT');
        return $result;
    } catch (Throwable $exception) {
        $db->exec('ROLLBACK');
        throw $exception;
    }
}

function coordinationTimestamp(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

function coordinationFingerprint(array $values): string
{
    return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}

/** Returns the record ID and whether the request inserted a row. */
function coordinationInsert(
    PDO $db,
    string $sql,
    array $parameters,
    string $lookup,
    array $scope,
    string $fingerprint
): array {
    $query = coordinationQuery($db, $sql, [...$parameters, $fingerprint]);
    if ($query->rowCount() === 1) {
        return [(int) $db->lastInsertId(), true];
    }
    $previous = coordinationQuery($db, $lookup, $scope)->fetch(PDO::FETCH_ASSOC);
    if (!$previous || !hash_equals($previous['empreinte_requete'], $fingerprint)) {
        throw new CoordinationConflit('Ce formulaire a déjà été utilisé avec d’autres données.');
    }
    return [(int) $previous['id'], false];
}

function coordinationCollaborateurs(PDO $db, bool $archives = false): array
{
    $filter = $archives ? 'IS NOT NULL' : 'IS NULL';
    return coordinationQuery($db,
        "SELECT c.id, coalesce(c.nom, 'Collaborateur n° ' || c.id) AS nom, c.fonction, c.responsabilites,
            c.cree_par, c.cree_le, c.archive_le, c.a_completer, c.revision,
            (SELECT COUNT(*) FROM tache t WHERE t.collaborateur_id = c.id AND t.preparation = 'planifiee'
                AND t.statut <> 'terminee') AS nb_taches_ouvertes
         FROM collaborateur c WHERE c.archive_le $filter ORDER BY nom, c.id")->fetchAll(PDO::FETCH_ASSOC);
}

function createCoordinationCollaborateur(PDO $db, array $values, ?string $key = null, ?string $auteur = null): int
{
    $key ??= bin2hex(random_bytes(16));
    $fields = [$values['nom'], $values['fonction'] ?? null, $values['responsabilites'] ?? null, $auteur];
    [$id] = coordinationInsert($db,
        'INSERT INTO collaborateur (nom, fonction, responsabilites, cree_par, cree_le, cle_requete, empreinte_requete)
         VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT(cle_requete) DO NOTHING',
        [...$fields, coordinationTimestamp(), $key],
        'SELECT id, empreinte_requete FROM collaborateur WHERE cle_requete = ?', [$key],
        coordinationFingerprint($fields));
    return $id;
}

function coordinationEquipements(PDO $db): array
{
    return coordinationQuery($db, 'SELECT id, nom, emplacement FROM equipement ORDER BY nom, id')->fetchAll(PDO::FETCH_ASSOC);
}

function createCoordinationEquipement(PDO $db, array $values, ?string $key = null, ?string $auteur = null): int
{
    $key ??= bin2hex(random_bytes(16));
    $fields = [$values['nom'], $values['emplacement'] ?? null, $auteur];
    [$id] = coordinationInsert($db,
        'INSERT INTO equipement (nom, emplacement, cree_par, cree_le, cle_requete, empreinte_requete)
         VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT(cle_requete) DO NOTHING',
        [...$fields, coordinationTimestamp(), $key],
        'SELECT id, empreinte_requete FROM equipement WHERE cle_requete = ?', [$key],
        coordinationFingerprint($fields));
    return $id;
}

function coordinationRessource(PDO $db, string $kind, int $id): ?array
{
    $sql = match ($kind) {
        'equide' => "SELECT id, coalesce(nom, 'Monture n° ' || id) AS nom, type_equide, reference_identification, archive_le, 'equide' AS ressource_type FROM equide WHERE id = ?",
        'equipement' => "SELECT id, nom, emplacement, 'equipement' AS ressource_type FROM equipement WHERE id = ?",
        default => throw new InvalidArgumentException('Type de ressource inconnu.'),
    };
    return coordinationQuery($db, $sql, [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function coordinationRessourceColumn(string $kind): string
{
    return match ($kind) {
        'equide' => 's.equide_id',
        'equipement' => 's.equipement_id',
        default => throw new InvalidArgumentException('Type de ressource inconnu.'),
    };
}

const COORDINATION_SIGNALEMENT_SELECT = "
    SELECT s.id, s.details, s.auteur, s.cree_le,
           CASE WHEN s.equide_id IS NOT NULL THEN 'equide' ELSE 'equipement' END AS ressource_type,
           coalesce(s.equide_id, s.equipement_id) AS ressource_id,
           coalesce(e.nom, m.nom, 'Monture n° ' || e.id) AS ressource_nom, e.archive_le AS ressource_archive_le,
           (SELECT COUNT(*) FROM tache t WHERE t.signalement_id = s.id AND t.preparation <> 'archivee') AS nb_taches,
           (SELECT COUNT(*) FROM tache t WHERE t.signalement_id = s.id AND t.preparation = 'planifiee'
               AND t.statut <> 'terminee') AS nb_taches_ouvertes
      FROM signalement s
      LEFT JOIN equide e ON e.id = s.equide_id
      LEFT JOIN equipement m ON m.id = s.equipement_id";

function coordinationSignalements(PDO $db, ?string $kind = null, ?int $id = null): array
{
    $where = $kind === null ? ' WHERE e.archive_le IS NULL' : ' WHERE ' . coordinationRessourceColumn($kind) . ' = ?';
    return coordinationQuery($db, COORDINATION_SIGNALEMENT_SELECT . $where . ' ORDER BY s.cree_le DESC, s.id DESC',
        $kind === null ? [] : [$id])->fetchAll(PDO::FETCH_ASSOC);
}

function coordinationSignalement(PDO $db, int $id): ?array
{
    return coordinationQuery($db, COORDINATION_SIGNALEMENT_SELECT . ' WHERE s.id = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function createCoordinationSignalement(PDO $db, array $values, string $auteur, string $key): int
{
    $id = $values['ressource_id'];
    [$equide, $equipement] = match ($values['ressource_type']) {
        'equide' => [$id, null],
        'equipement' => [null, $id],
        default => throw new InvalidArgumentException('Type de ressource inconnu.'),
    };
    $fields = [$equide, $equipement, $values['details'], $auteur];
    [$signalementId] = coordinationInsert($db,
        'INSERT INTO signalement (equide_id, equipement_id, details, auteur, cree_le, cle_requete, empreinte_requete)
         VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT(auteur, cle_requete) DO NOTHING',
        [...$fields, coordinationTimestamp(), $key],
        'SELECT id, empreinte_requete FROM signalement WHERE auteur = ? AND cle_requete = ?', [$auteur, $key],
        coordinationFingerprint($fields));
    return $signalementId;
}

const COORDINATION_TACHE_SELECT = "
    SELECT t.id, t.signalement_id, t.zone_id, t.collaborateur_id, coalesce(c.nom, 'Collaborateur n° ' || c.id) AS collaborateur_nom,
           t.titre, t.consignes, t.echeance, t.priorite, t.statut, t.motif_blocage, t.compte_rendu,
           t.revision, t.cree_par, t.cree_le, t.modifie_le, t.terminee_le, t.preparation, t.domaine,
           CASE WHEN t.zone_id IS NOT NULL THEN 'zone' WHEN s.equide_id IS NOT NULL THEN 'equide' WHEN s.equipement_id IS NOT NULL THEN 'equipement' END AS ressource_type,
           coalesce(t.zone_id, s.equide_id, s.equipement_id) AS ressource_id,
           coalesce(z.nom, e.nom, m.nom, 'Monture n° ' || e.id) AS ressource_nom
      FROM tache t
      LEFT JOIN signalement s ON s.id = t.signalement_id
      LEFT JOIN zone_plan z ON z.id = t.zone_id
      LEFT JOIN collaborateur c ON c.id = t.collaborateur_id
      LEFT JOIN equide e ON e.id = s.equide_id
      LEFT JOIN equipement m ON m.id = s.equipement_id";

function coordinationTaches(PDO $db, ?int $collaborateurId = null, ?string $kind = null, ?int $resourceId = null): array
{
    $filters = ["t.preparation = 'planifiee'"];
    $parameters = [];
    if ($collaborateurId !== null) {
        $filters[] = 't.collaborateur_id = ?';
        $parameters[] = $collaborateurId;
    }
    if ($kind !== null) {
        $filters[] = coordinationRessourceColumn($kind) . ' = ?';
        $parameters[] = $resourceId;
    }
    $where = $filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters);
    return coordinationQuery($db, COORDINATION_TACHE_SELECT . $where . ' ORDER BY t.echeance, t.id',
        $parameters)->fetchAll(PDO::FETCH_ASSOC);
}

function coordinationTache(PDO $db, int $id): ?array
{
    return coordinationQuery($db, COORDINATION_TACHE_SELECT . ' WHERE t.id = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function coordinationHistorique(PDO $db, int $id): array
{
    return coordinationQuery($db, 'SELECT id, tache_id, type, statut, collaborateur_id, collaborateur_nom,
            auteur, cree_le, motif_blocage, compte_rendu, commentaire
         FROM tache_evenement WHERE tache_id = ? ORDER BY id DESC', [$id])->fetchAll(PDO::FETCH_ASSOC);
}

function coordinationHistoriqueRessource(PDO $db, string $kind, int $id): array
{
    $column = coordinationRessourceColumn($kind);
    return coordinationQuery($db, "SELECT h.*, t.titre
        FROM tache_evenement h JOIN tache t ON t.id = h.tache_id
        JOIN signalement s ON s.id = t.signalement_id
        WHERE $column = ? ORDER BY h.id DESC", [$id])->fetchAll(PDO::FETCH_ASSOC);
}

function addCoordinationEvent(PDO $db, int $tacheId, string $type, string $auteur, string $timestamp, ?string $commentaire = null): void
{
    coordinationQuery($db,
        'INSERT INTO tache_evenement (tache_id, type, statut, collaborateur_id, collaborateur_nom,
             auteur, cree_le, motif_blocage, compte_rendu, commentaire)
         SELECT t.id, ?, t.statut, t.collaborateur_id, c.nom, ?, ?, t.motif_blocage, t.compte_rendu, ?
           FROM tache t LEFT JOIN collaborateur c ON c.id = t.collaborateur_id WHERE t.id = ?',
        [$type, $auteur, $timestamp, $commentaire, $tacheId]);
}

function createCoordinationTache(PDO $db, array $values, string $auteur, string $key): int
{
    return coordinationTransaction($db, function () use ($db, $values, $auteur, $key): int {
        $now = coordinationTimestamp();
        $zone = $values['zone_id'] ?? null;
        $fields = [$values['signalement_id'] ?? null, $values['collaborateur_id'] ?? null, $values['titre'],
            $values['consignes'], $values['echeance'], $values['priorite'] ?? null, $auteur];
        $fingerprint = coordinationFingerprint($zone === null ? $fields : [...$fields, $zone]);
        [$id, $inserted] = coordinationInsert($db,
            "INSERT INTO tache (signalement_id, collaborateur_id, titre, consignes, echeance, priorite, cree_par,
                 zone_id, cree_le, modifie_le, cle_requete, empreinte_requete, statut, revision)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'a_faire', 1) ON CONFLICT(cree_par, cle_requete) DO NOTHING",
            [...$fields, $zone, $now, $now, $key],
            'SELECT id, empreinte_requete FROM tache WHERE cree_par = ? AND cle_requete = ?', [$auteur, $key],
            $fingerprint);
        if ($inserted) {
            if (isset($values['signalement_id']) && coordinationQuery($db,
                'SELECT 1 FROM signalement s JOIN equide e ON e.id = s.equide_id
                 WHERE s.id = ? AND e.archive_le IS NOT NULL', [$values['signalement_id']])->fetchColumn()) {
                throw new CoordinationConflit('La monture a été archivée. La tâche n’a pas été créée.');
            }
            addCoordinationEvent($db, $id, 'creation', $auteur, $now);
        }
        return $id;
    });
}

function reassignCoordinationTache(PDO $db, int $id, ?int $collaborateurId, int $revision, string $auteur): bool
{
    return coordinationTransaction($db, function () use ($db, $id, $collaborateurId, $revision, $auteur): bool {
        $current = coordinationTache($db, $id);
        if (!$current || $current['preparation'] !== 'planifiee' || $current['statut'] === 'terminee' || (int) $current['revision'] !== $revision) {
            return false;
        }
        if ($current['collaborateur_id'] === $collaborateurId) {
            return true;
        }
        $now = coordinationTimestamp();
        coordinationQuery($db, 'UPDATE tache SET collaborateur_id = ?, revision = revision + 1, modifie_le = ? WHERE id = ?',
            [$collaborateurId, $now, $id]);
        addCoordinationEvent($db, $id, 'affectation', $auteur, $now);
        return true;
    });
}

function updateCoordinationTache(PDO $db, int $id, array $values, string $auteur, ?int $collaborateurId = null): bool
{
    return coordinationTransaction($db, function () use ($db, $id, $values, $auteur, $collaborateurId): bool {
        $current = coordinationTache($db, $id);
        if (!$current || $current['preparation'] !== 'planifiee' || $current['statut'] === 'terminee' || (int) $current['revision'] !== $values['revision']
            || ($collaborateurId !== null && $current['collaborateur_id'] !== $collaborateurId)) {
            return false;
        }
        $statut = $values['statut'];
        $motif = $statut === 'bloquee' ? ($values['motif_blocage'] ?? null) : null;
        $report = $values['compte_rendu'] ?? null;
        $comment = $values['commentaire'] ?? null;
        if ($statut === $current['statut'] && $motif === $current['motif_blocage']
            && $report === $current['compte_rendu'] && $comment === null) {
            return true;
        }
        $now = coordinationTimestamp();
        $completion = $statut === 'terminee' ? ($current['terminee_le'] ?? $now) : null;
        coordinationQuery($db, 'UPDATE tache SET statut = ?, motif_blocage = ?, compte_rendu = ?, revision = revision + 1,
                  modifie_le = ?, terminee_le = ? WHERE id = ?',
            [$statut, $motif, $report, $now, $completion, $id]);
        addCoordinationEvent($db, $id, 'avancement', $auteur, $now, $comment);
        return true;
    });
}
