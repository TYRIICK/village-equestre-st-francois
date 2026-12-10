<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';

const PLAN_ZONE_SELECT = '
    SELECT z.id, z.nom, z.contour, z.revision,
           (SELECT COUNT(*) FROM zone_plan_equide e WHERE e.zone_id = z.id) AS nb_equides,
           (SELECT COUNT(*) FROM zone_plan_equipement m WHERE m.zone_id = z.id) AS nb_equipements,
           (SELECT COUNT(*) FROM tache t WHERE t.zone_id = z.id) AS nb_taches
    FROM zone_plan z';

function decodePlanZone(array $zone): array
{
    $zone['contour'] = $zone['contour'] === null ? null : json_decode($zone['contour'], true, flags: JSON_THROW_ON_ERROR);
    return $zone;
}

function planZones(PDO $db): array
{
    $zones = coordinationQuery($db, PLAN_ZONE_SELECT . ' ORDER BY z.nom COLLATE NOCASE, z.id')->fetchAll(PDO::FETCH_ASSOC);
    return array_map('decodePlanZone', $zones);
}

function planZone(PDO $db, int $id): ?array
{
    $zone = coordinationQuery($db, PLAN_ZONE_SELECT . ' WHERE z.id = ?', [$id])->fetch(PDO::FETCH_ASSOC);
    return $zone === false ? null : decodePlanZone($zone);
}

function planZoneResources(PDO $db, int $id): array
{
    return [
        'equides' => coordinationQuery($db,
            "SELECT e.id, coalesce(e.nom, 'Monture n° ' || e.id) AS nom, e.archive_le FROM equide e JOIN zone_plan_equide z ON z.equide_id = e.id
             WHERE z.zone_id = ? ORDER BY nom COLLATE NOCASE, e.id", [$id])->fetchAll(PDO::FETCH_ASSOC),
        'equipements' => coordinationQuery($db,
            'SELECT m.id, m.nom FROM equipement m JOIN zone_plan_equipement z ON z.equipement_id = m.id
             WHERE z.zone_id = ? ORDER BY m.nom COLLATE NOCASE, m.id', [$id])->fetchAll(PDO::FETCH_ASSOC),
    ];
}

function normalizePlanResourceIds(array $ids): array
{
    $unique = [];
    foreach ($ids as $raw) {
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException('Identifiant de ressource invalide.');
        }
        $unique[$id] = $id;
    }
    sort($unique, SORT_NUMERIC);
    return $unique;
}

function savePlanZoneLinks(PDO $db, int $zoneId, array $equideIds, array $equipementIds): void
{
    coordinationQuery($db, 'DELETE FROM zone_plan_equide WHERE zone_id = ? AND equide_id IN
        (SELECT id FROM equide WHERE archive_le IS NULL)', [$zoneId]);
    $equide = $db->prepare('INSERT INTO zone_plan_equide (zone_id, equide_id)
        SELECT ?, id FROM equide WHERE id = ? AND archive_le IS NULL');
    foreach ($equideIds as $id) {
        $equide->execute([$zoneId, $id]);
    }

    coordinationQuery($db, 'DELETE FROM zone_plan_equipement WHERE zone_id = ?', [$zoneId]);
    $equipement = $db->prepare('INSERT INTO zone_plan_equipement (zone_id, equipement_id) VALUES (?, ?)');
    foreach ($equipementIds as $id) {
        $equipement->execute([$zoneId, $id]);
    }
}

function createPlanZone(
    PDO $db,
    string $nom,
    ?array $contour = null,
    array $equideIds = [],
    array $equipementIds = [],
    ?string $key = null
): int {
    $key ??= bin2hex(random_bytes(16));
    $equideIds = normalizePlanResourceIds($equideIds);
    $equipementIds = normalizePlanResourceIds($equipementIds);
    $encoded = $contour === null ? null : json_encode($contour, JSON_THROW_ON_ERROR);
    $fingerprint = coordinationFingerprint([$nom, $contour, $equideIds, $equipementIds]);
    return coordinationTransaction($db, function () use (
        $db, $nom, $encoded, $equideIds, $equipementIds, $key, $fingerprint
    ): int {
        [$id, $inserted] = coordinationInsert($db,
            'INSERT INTO zone_plan (nom, contour, cle_requete, empreinte_requete)
             VALUES (?, ?, ?, ?) ON CONFLICT(cle_requete) DO NOTHING',
            [$nom, $encoded, $key], 'SELECT id, empreinte_requete FROM zone_plan WHERE cle_requete = ?', [$key], $fingerprint);
        if ($inserted) {
            savePlanZoneLinks($db, $id, $equideIds, $equipementIds);
        }
        return $id;
    });
}

function updatePlanZone(
    PDO $db,
    int $id,
    int $revision,
    string $nom,
    ?array $contour,
    array $equideIds,
    array $equipementIds
): bool {
    $equideIds = normalizePlanResourceIds($equideIds);
    $equipementIds = normalizePlanResourceIds($equipementIds);
    $encoded = $contour === null ? null : json_encode($contour, JSON_THROW_ON_ERROR);
    return coordinationTransaction($db, function () use ($db, $id, $revision, $nom, $encoded, $equideIds, $equipementIds): bool {
        $update = coordinationQuery($db,
            'UPDATE zone_plan SET nom = ?, contour = ?, revision = revision + 1 WHERE id = ? AND revision = ?',
            [$nom, $encoded, $id, $revision]);
        if ($update->rowCount() !== 1) {
            return false;
        }
        savePlanZoneLinks($db, $id, $equideIds, $equipementIds);
        return true;
    });
}
