<?php
declare(strict_types=1);

require_once __DIR__ . '/plan-data.php';

const PLAN_HARAS_URL = '/admin/vue-haras';

function planBackground(): string
{
    return localDirectory() . '/plan-haras/fond-aerien-detail.jpg';
}

function servePlanBackground(string $method): void
{
    $file = planBackground();
    if (!is_file($file) || !is_readable($file)) {
        abortRequest(404, 'Fond aérien indisponible sur ce poste.');
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($file));
    if ($method === 'GET') {
        readfile($file);
    }
}

function planContour(mixed $raw): ?array
{
    if (!is_string($raw) || strlen($raw) > 4000) {
        throw new InvalidArgumentException('Le contour est trop long ou invalide.');
    }
    if (trim($raw) === '') {
        return null;
    }
    $points = json_decode($raw);
    if (!is_array($points) || count($points) < 3 || count($points) > 64) {
        throw new InvalidArgumentException('Tracez un contour composé de 3 à 64 points.');
    }
    $seen = [];
    foreach ($points as &$point) {
        if (!is_array($point) || count($point) !== 2) {
            throw new InvalidArgumentException('Chaque point doit contenir deux coordonnées.');
        }
        foreach ($point as &$position) {
            if ((!is_int($position) && !is_float($position)) || !is_finite($position) || $position < 0 || $position > 1) {
                throw new InvalidArgumentException('Les coordonnées de l’image doivent être comprises entre 0 et 1.');
            }
            $position = round($position, 6);
        }
        unset($position);
        $key = implode(',', $point);
        if (isset($seen[$key])) {
            throw new InvalidArgumentException('Un point du contour a été répété.');
        }
        $seen[$key] = true;
    }
    unset($point);

    $count = count($points);
    $area = 0.0;
    for ($i = 0; $i < $count; $i++) {
        [$x, $y] = $points[$i];
        $next = ($i + 1) % $count;
        [$otherX, $otherY] = $points[$next];
        $area += $x * $otherY - $y * $otherX;
        for ($j = $i + 2; $j < $count; $j++) {
            $after = ($j + 1) % $count;
            if ($after !== $i && planSegmentsMeet($points[$i], $points[$next], $points[$j], $points[$after])) {
                throw new InvalidArgumentException('Deux côtés du contour se croisent.');
            }
        }
    }
    if (abs($area) < 0.000000001) {
        throw new InvalidArgumentException('Le contour doit délimiter une surface.');
    }
    return $points;
}

function planSegmentsMeet(array $a, array $b, array $c, array $d): bool
{
    $cross = static fn (array $p, array $q, array $r): float =>
        ($q[0] - $p[0]) * ($r[1] - $p[1]) - ($q[1] - $p[1]) * ($r[0] - $p[0]);
    $inside = static fn (array $p, array $q, array $r): bool =>
        min($p[0], $q[0]) <= $r[0] && $r[0] <= max($p[0], $q[0])
        && min($p[1], $q[1]) <= $r[1] && $r[1] <= max($p[1], $q[1]);
    [$x, $y, $z, $w] = [$cross($a, $b, $c), $cross($a, $b, $d), $cross($c, $d, $a), $cross($c, $d, $b)];
    return ($x * $y < 0 && $z * $w < 0)
        || (abs($x) < 1e-12 && $inside($a, $b, $c)) || (abs($y) < 1e-12 && $inside($a, $b, $d))
        || (abs($z) < 1e-12 && $inside($c, $d, $a)) || (abs($w) < 1e-12 && $inside($c, $d, $b));
}

function planResourceIds(mixed $values, array $available): array
{
    if (!is_array($values)) {
        throw new InvalidArgumentException('La liste des ressources est invalide.');
    }
    $known = array_column($available, null, 'id');
    $ids = [];
    foreach ($values as $value) {
        $id = coordinationInteger($value);
        if (!isset($known[$id])) {
            throw new InvalidArgumentException('Une ressource sélectionnée est introuvable.');
        }
        $ids[$id] = $id;
    }
    return array_values($ids);
}

const PLAN_SIGNAL_LINKS = '(EXISTS (SELECT 1 FROM zone_plan_equide l WHERE l.zone_id = ? AND l.equide_id = s.equide_id)
    OR EXISTS (SELECT 1 FROM zone_plan_equipement l WHERE l.zone_id = ? AND l.equipement_id = s.equipement_id))';

function handlePlan(string $method, array $user): void
{
    $db = localDatabase();
    migrateLocalDatabase($db);
    $returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
    try {
        $id = coordinationInteger($_GET['zone'] ?? null, true);
    } catch (InvalidArgumentException) {
        abortRequest(404, 'Lieu introuvable.');
    }
    $zone = $id === null ? null : planZone($db, $id);
    if ($id !== null && $zone === null) {
        abortRequest(404, 'Lieu introuvable.');
    }

    $allResources = ['equides' => listEquides($db), 'equipements' => coordinationEquipements($db)];
    $error = '';
    $values = [];
    $zoneConflict = false;
    $notice = '';
    if ($method === 'POST') {
        if (!validCsrf()) {
            abortRequest(403, 'Le formulaire a expiré. Rechargez le plan.');
        }
        try {
            $action = $_POST['action'] ?? null;
            $key = $_POST['cle'] ?? null;
            if (in_array($action, ['creer_zone', 'creer_tache'], true)
                && (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key))) {
                throw new InvalidArgumentException('Rechargez le formulaire avant de continuer.');
            }
            if ($action === 'creer_zone') {
                $id = createPlanZone($db, coordinationText($_POST, 'nom', 'Nom du lieu', 120, true), null, [], [], $key);
                $notice = 'Lieu créé dans la liste À positionner.';
            } elseif ($zone !== null && coordinationInteger($_POST['zone_id'] ?? null) === $id) {
                if ($action === 'modifier_zone') {
                    $saved = updatePlanZone($db, $id, coordinationInteger($_POST['revision'] ?? null),
                        coordinationText($_POST, 'nom', 'Nom du lieu', 120, true),
                        planContour($_POST['contour'] ?? null),
                        planResourceIds($_POST['equides'] ?? [], $allResources['equides']),
                        planResourceIds($_POST['equipements'] ?? [], $allResources['equipements']));
                    if (!$saved) {
                        throw new CoordinationConflit('Le lieu a déjà changé. Relisez sa fiche avant de continuer.');
                    }
                    $notice = 'Le lieu et ses liens ont été enregistrés.';
                } elseif ($action === 'creer_tache') {
                    $assignee = coordinationAssignee($db, $_POST['collaborateur_id'] ?? null);
                    if ($assignee === null) {
                        throw new InvalidArgumentException('Choisissez le collaborateur responsable.');
                    }
                    createCoordinationTache($db, [
                        'zone_id' => $id,
                        'collaborateur_id' => $assignee,
                        'titre' => coordinationText($_POST, 'titre', 'Titre', 160, true),
                        'consignes' => coordinationText($_POST, 'consignes', 'Consignes', 3000, true),
                        'echeance' => coordinationDate($_POST['echeance'] ?? null),
                        'priorite' => coordinationText($_POST, 'priorite', 'Priorité', 80),
                    ], $user['username'], $key);
                    $notice = 'La tâche a été créée et affectée.';
                }
            }
            if ($notice === '') {
                abortRequest(400, 'Opération inconnue pour ce lieu.');
            }
            $_SESSION['plan_notice'] = $notice;
            redirect(adminContextUrl(PLAN_HARAS_URL . '?zone=' . $id, $returnUrl));
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $error = $exception->getMessage();
            $values = $_POST;
        } catch (CoordinationConflit $exception) {
            http_response_code(409);
            $error = $exception->getMessage();
            if ($action === 'modifier_zone') {
                $zone = planZone($db, $id);
                $zoneConflict = true;
                $values = $_POST;
            }
        }
    } elseif (isset($_SESSION['plan_notice'])) {
        $notice = $_SESSION['plan_notice'];
        unset($_SESSION['plan_notice']);
    }

    $zones = planZones($db);
    $resources = ['equides' => [], 'equipements' => []];
    $tasks = $signals = [];
    if ($zone !== null) {
        $resources = planZoneResources($db, $id);
        $tasks = coordinationQuery($db, COORDINATION_TACHE_SELECT . ' WHERE t.zone_id = ? OR ' . PLAN_SIGNAL_LINKS .
            ' ORDER BY t.echeance, t.id', [$id, $id, $id])->fetchAll();
        $signals = coordinationQuery($db, COORDINATION_SIGNALEMENT_SELECT . ' WHERE ' . PLAN_SIGNAL_LINKS .
            ' ORDER BY s.cree_le DESC, s.id DESC', [$id, $id])->fetchAll();
    }
    $people = coordinationCollaborateurs($db);
    $key = bin2hex(random_bytes(16));
    $hasBackground = is_file(planBackground()) && is_readable(planBackground());
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/plan-haras.php';
}
