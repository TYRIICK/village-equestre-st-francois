<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';
require_once __DIR__ . '/admin-travail.php';

const DASHBOARD_DISPONIBILITES = ['exempte' => 'Exemption déclarée', 'indisponible' => 'Indisponibilité déclarée',
    'repos' => 'Repos déclaré', 'disponible' => 'Disponibilité déclarée', 'inconnu' => 'À renseigner'];

function dashboardPeriod(array $input, DateTimeImmutable $now): array
{
    $today = $now->setTime(0, 0);
    $mode = $input['periode'] ?? 'semaine';
    [$start, $end] = match ($mode) {
        'jour' => [$today, $today],
        'semaine' => [$today->modify('monday this week'), $today->modify('sunday this week')],
        'mois' => [$today->modify('first day of this month'), $today->modify('last day of this month')],
        'personnalisee' => array_map(static function (string $key) use ($today, $input): DateTimeImmutable {
            $raw = $input[$key] ?? null;
            $date = is_string($raw) ? DateTimeImmutable::createFromFormat('!Y-m-d', $raw, $today->getTimezone()) : false;
            if (!$date || $date->format('Y-m-d') !== $raw || $date->format('Y') === '0000') {
                throw new InvalidArgumentException('Indiquez les deux dates de la période.');
            }
            return $date;
        }, ['date_debut', 'date_fin']),
        default => throw new InvalidArgumentException('Choisissez une période proposée.'),
    };
    if ($end < $start) {
        throw new InvalidArgumentException('La date de fin doit suivre la date de début.');
    }
    return ['mode' => $mode, 'start' => $start, 'end' => $end];
}

function dashboardUrl(array $period, ?string $detail = null, int $page = 1): string
{
    $query = ['periode' => $period['mode']];
    if ($period['mode'] === 'personnalisee') {
        $query += ['date_debut' => $period['start']->format('Y-m-d'), 'date_fin' => $period['end']->format('Y-m-d')];
    }
    if ($detail !== null) {
        $query['detail'] = $detail;
    }
    if ($page > 1) {
        $query['page'] = $page;
    }
    return '/admin?' . http_build_query($query) . ($detail === null ? '' : '#detail');
}

function dashboardCreationRange(DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $utc = new DateTimeZone('UTC');
    return array_map(static fn ($date) => $date->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'), [$start, $end->modify('+1 day')]);
}

/** La série lit les dates de création du haras en UTC−04. Les bornes SQL sont des instants UTC stockés. */
function dashboardActivity(PDO $db, array $period): array
{
    $from = $period['start'];
    $until = $period['end']->modify('+1 day');
    $range = dashboardCreationRange($from, $period['end']);
    $days = (int) $from->diff($until)->days;
    $step = max(1, (int) ceil($days / 12));
    $series = [];
    for ($i = 0; $i < $days; $i += $step) {
        $first = $from->modify("+$i days");
        $last = min($first->modify('+' . ($step - 1) . ' days'), $period['end']);
        $series[] = ['start' => $first, 'end' => $last, 'count' => 0];
    }
    $daily = coordinationQuery($db, "SELECT date(cree_le, '-4 hours') jour, count(*) n
        FROM reservation WHERE archivee_le IS NULL AND cree_le >= ? AND cree_le < ? GROUP BY jour", $range);
    foreach ($daily as $row) {
        $date = new DateTimeImmutable($row['jour'], $from->getTimezone());
        $bucket = intdiv((int) $from->diff($date)->days, $step);
        $series[$bucket]['count'] += (int) $row['n'];
    }
    return [$range, $series];
}

function dashboardData(PDO $db, DateTimeImmutable $now, array $period, ?string $detail, int $page, array $work = []): array
{
    $today = $now->format('Y-m-d');
    [$range, $series] = dashboardActivity($db, $period);
    $taskRange = [$period['start']->format('Y-m-d'), $period['end']->format('Y-m-d')];
    $kinds = array_fill_keys(array_keys(DASHBOARD_DISPONIBILITES), 0);
    $currentState = "CASE WHEN disponibilite_le = ? THEN coalesce(disponibilite, 'inconnu') ELSE 'inconnu' END";
    foreach (coordinationQuery($db, "SELECT $currentState etat, count(*) n
        FROM equide WHERE archive_le IS NULL GROUP BY etat", [$today]) as $row) {
        $kinds[$row['etat']] = (int) $row['n'];
    }
    $periodTasks = "preparation = 'planifiee' AND echeance BETWEEN ? AND ?";
    $staffWork = coordinationQuery($db, "SELECT COUNT(*) AS taches, COUNT(DISTINCT collaborateur_id) AS personnes,
        COUNT(*) - COUNT(collaborateur_id) AS a_affecter FROM tache
        WHERE $periodTasks", $taskRange)->fetch();
    $sources = [
        'demandes' => ['Demandes reçues', 'reservation', 'archivee_le IS NULL AND cree_le >= ? AND cree_le < ?', $range,
            "id, coalesce(contact_nom_declare, (SELECT nom FROM contact_version WHERE id = reservation.contact_version_id), 'Demande n° '||id) nom, date(cree_le, '-4 hours') contexte",
            'cree_le DESC, id DESC', '/admin/demandes/fiche?id='],
        'cheptel' => ['Cheptel actif', 'equide', 'archive_le IS NULL', [],
            "id, coalesce(nom,'Monture n° '||id) nom, coalesce(type_equide,'Type à renseigner') contexte",
            'nom, id', '/admin/montures/'],
        'echeances' => ['Tâches à échéance', 'tache', $periodTasks, $taskRange,
            'id, titre nom, echeance contexte', 'echeance, id', '/admin/coordination/tache?suivi='],
        'sans-responsable' => ['Tâches sans responsable', 'tache', "$periodTasks AND collaborateur_id IS NULL", $taskRange,
            'id, titre nom, echeance contexte', 'echeance, id', '/admin/coordination/tache?suivi='],
        'equipe' => ['Personnes affectées', 'collaborateur',
            "id IN (SELECT collaborateur_id FROM tache WHERE $periodTasks)", $taskRange,
            "id, coalesce(nom,'Collaborateur n° '||id) nom, coalesce(fonction,'Fonction à renseigner') contexte",
            'nom, id', '/admin/coordination/collaborateur?id='],
    ];
    foreach ($series as $interval) {
        $key = 'demandes-' . $interval['start']->format('Y-m-d');
        $first = $interval['start']->format('d/m/Y');
        $last = $interval['end']->format('d/m/Y');
        $sources[$key] = $sources['demandes'];
        $sources[$key][0] = $first === $last ? "Demandes reçues le $first" : "Demandes reçues du $first au $last";
        $sources[$key][3] = dashboardCreationRange($interval['start'], $interval['end']);
    }
    foreach (DASHBOARD_DISPONIBILITES as $state => $label) {
        $sources['cheptel-' . $state] = [$label, 'equide', "archive_le IS NULL AND ($currentState) = ?", [$today, $state],
            "id, coalesce(nom, 'Monture n° '||id) nom, coalesce(disponibilite_le, 'Date de déclaration à préciser') contexte", 'nom, id', '/admin/montures/'];
    }
    $items = null;
    if (isset($sources[$detail])) {
        [$title, $table, $where, $parameters, $select, $order, $link] = $sources[$detail];
        $count = (int) coordinationQuery($db, "SELECT count(*) FROM $table WHERE $where", $parameters)->fetchColumn();
        $pages = max(1, (int) ceil($count / 25));
        $page = min($page, $pages);
        $records = coordinationQuery($db, "SELECT $select FROM $table WHERE $where ORDER BY $order LIMIT 25 OFFSET " . (($page - 1) * 25),
            $parameters)->fetchAll();
        $items = compact('title', 'records', 'count', 'pages', 'page', 'link');
    }
    $queue = adminTravail($db, $now, $work, false);
    return compact('series', 'kinds', 'staffWork', 'items', 'queue');
}

function renderDashboard(array $modules): void
{
    $db = localDatabase();
    migrateLocalDatabase($db);
    $now = new DateTimeImmutable('now', new DateTimeZone('America/Guadeloupe'));
    $error = '';
    try {
        $period = dashboardPeriod($_GET, $now);
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
        $period = dashboardPeriod([], $now);
    }
    $detail = is_string($_GET['detail'] ?? null) ? $_GET['detail'] : null;
    $page = max(1, (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT));
    $db->beginTransaction();
    try {
        $dashboard = dashboardData($db, $now, $period, $detail, $page, $_GET);
        $db->commit();
    } catch (Throwable $exception) {
        $db->rollBack();
        throw $exception;
    }
    $view = 'dashboard';
    $title = 'Tableau de bord';
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/admin.php';
}
