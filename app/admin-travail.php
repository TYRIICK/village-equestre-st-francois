<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';
require_once __DIR__ . '/demandes-data.php';
require_once __DIR__ . '/seances-data.php';

const ADMIN_TRAVAIL_FILTRES = [
    'urgences' => 'Urgences', 'retards' => 'Échéances dépassées', 'blocages' => 'Blocages',
    'jour' => 'Prévues aujourd’hui', 'affecter' => 'Sans responsable',
    'signalements' => 'Signalements à traiter', 'demandes' => 'Demandes clients',
    'completer' => 'À compléter', 'attente' => 'En attente', 'resultats' => 'Résultats et comptes rendus',
];

const ADMIN_ENTRETIEN_DOMAINES = ['chevaux' => 'Chevaux', 'materiel' => 'Matériel', 'terrain' => 'Terrain'];

/** Les registres internes gardent leurs propres règles de préparation. */
function adminTravailInterne(PDO $db, DateTimeImmutable $now): array
{
    $day = $now->format('Y-m-d');
    $queue = [];
    foreach (coordinationQuery($db, COORDINATION_TACHE_SELECT . " WHERE t.preparation <> 'archivee'") as $task) {
        $status = $task['statut'];
        $date = $task['echeance'];
        $filters = [];
        if ($status === 'terminee') {
            if (!$task['terminee_le'] || (new DateTimeImmutable($task['terminee_le']))
                ->setTimezone($now->getTimezone())->format('Y-m-d') !== $day) {
                continue;
            }
            $filters[] = 'resultats';
        } else {
            if (in_array(strtolower(trim((string) $task['priorite'])), ['urgent', 'urgente', 'critique'], true)) {
                $filters[] = 'urgences';
            }
            $planned = $task['preparation'] === 'planifiee';
            if ($planned && $date !== null && $date < $day) $filters[] = 'retards';
            if ($status === 'bloquee') $filters[] = 'blocages';
            if ($planned && $date === $day) $filters[] = 'jour';
            if (!$planned) $filters[] = 'completer';
            if ($planned && $task['collaborateur_id'] === null) $filters[] = 'affecter';
            if (!$filters) $filters[] = 'attente';
        }
        $domain = $task['domaine'] ?? match ($task['ressource_type'] ?? '') {
            'zone' => 'terrain', 'equide' => 'chevaux', 'equipement' => $task['ressource_id'] ? 'materiel' : 'autre',
            default => 'autre',
        };
        $queue[] = [
            'title' => $task['titre'] ?? 'Tâche n° ' . $task['id'], 'detail' => $task['ressource_nom'],
            'href' => '/admin/coordination/tache?suivi=' . $task['id'], 'action' => 'Ouvrir la tâche',
            'domain' => $domain, 'entretien' => $domain, 'date' => $date, 'person' => $task['collaborateur_nom'],
            'priority' => $task['priorite'], 'filters' => $filters,
            'status' => $task['preparation'] === 'planifiee' ? COORDINATION_STATUTS[$status] : 'Préparation',
            'date_label' => $task['preparation'] === 'planifiee' ? 'Échéance' : 'Échéance proposée',
        ];
    }
    foreach (coordinationQuery($db, COORDINATION_SIGNALEMENT_SELECT . " WHERE e.archive_le IS NULL AND NOT EXISTS
            (SELECT 1 FROM tache t WHERE t.signalement_id = s.id AND t.preparation <> 'archivee')") as $signal) {
        $queue[] = [
            'title' => $signal['details'], 'detail' => $signal['ressource_nom'],
            'href' => '/admin/coordination/tache?id=' . $signal['id'], 'action' => 'Créer une tâche',
            'domain' => $signal['ressource_type'] === 'equide' ? 'chevaux' : 'materiel',
            'filters' => ['signalements', 'attente'], 'status' => 'Signalement',
        ];
    }
    foreach (['equide' => ['chevaux', 'Monture', '/admin/montures/'],
        'collaborateur' => ['equipe', 'Collaborateur', '/admin/coordination/collaborateur?id=']] as $table => [$domain, $label, $href]) {
        foreach (coordinationQuery($db, "SELECT id, nom FROM $table WHERE archive_le IS NULL AND a_completer = 1 ORDER BY id") as $row) {
            $queue[] = ['title' => $row['nom'] ?? "$label n° " . $row['id'], 'domain' => $domain,
                'href' => $href . $row['id'], 'action' => 'Ouvrir la fiche', 'status' => $label, 'filters' => ['completer']];
        }
    }
    foreach (coordinationQuery($db, 'SELECT * FROM seance WHERE archive_le IS NULL') as $seance) {
        $missing = seanceManques($seance);
        if (!$missing) continue;
        $queue[] = ['title' => $seance['titre'] ?? 'Séance n° ' . $seance['id'], 'domain' => 'seances',
            'detail' => implode(', ', array_map(static fn(string $champ): string => SEANCE_POINTS_A_REVOIR[$champ], $missing)),
            'href' => '/admin/seances?id=' . $seance['id'], 'action' => 'Ouvrir la préparation',
            'status' => 'Brouillon de séance', 'filters' => ['completer'], 'date' => $seance['date_prevue'],
            'date_label' => 'Date envisagée'];
    }
    return $queue;
}

/** Même prédicat pour les compteurs, le filtre et les badges de chaque ligne. */
const ADMIN_TRAVAIL_DEMANDES_SQL = "
    SELECT r.id, r.date_souhaitee, r.activite, r.moniteur_id,
        CASE WHEN r.capture_progressive = 1 THEN r.contact_nom_declare ELSE v.nom END contact_nom,
        CASE WHEN
            coalesce(CASE WHEN r.capture_progressive = 1 THEN r.contact_nom_declare ELSE v.nom END,'') IN ('','0')
            OR (CASE WHEN r.capture_progressive = 1 THEN coalesce(r.telephone_declare,r.courriel_declare)
                    ELSE coalesce(v.telephone,v.courriel) END) IS NULL
            OR coalesce(r.activite,'') IN ('','0') OR coalesce(r.date_souhaitee,'') IN ('','0')
            OR coalesce(r.heure_souhaitee,'') IN ('','0')
            OR EXISTS (SELECT 1 FROM json_each(r.mentions_declarees))
            OR NOT EXISTS (SELECT 1 FROM participation p WHERE p.reservation_id=r.id AND p.role='cavalier')
            OR EXISTS (SELECT 1 FROM participation p WHERE p.reservation_id=r.id AND p.role='cavalier'
                AND (p.nom IS NULL OR p.age_ans IS NULL OR p.poids_g IS NULL OR p.taille_milli_cm IS NULL
                    OR p.niveau IS NULL OR (r.activite='balade_main' AND p.meneur_id IS NULL)))
            THEN 1 ELSE 0 END incomplet
    FROM reservation r LEFT JOIN contact_version v ON v.id=r.contact_version_id
    WHERE r.archivee_le IS NULL AND r.statut='demande'";

function adminTravailDemandesPage(PDO $db, bool $incompleteOnly, int $offset, int $limit): array
{
    $selection = $incompleteOnly ? 'WHERE d.incomplet=1' : '';
    $requests = coordinationQuery($db, 'SELECT d.*, coalesce(c.nom, \'Collaborateur n° \'||c.id) moniteur_nom
        FROM (' . ADMIN_TRAVAIL_DEMANDES_SQL . ") d LEFT JOIN collaborateur c ON c.id=d.moniteur_id
        $selection ORDER BY coalesce(d.date_souhaitee, '9999'), CAST(d.id AS TEXT) LIMIT ? OFFSET ?", [$limit, $offset]);
    $activities = demandeActivites();
    $rows = [];
    foreach ($requests as $request) {
        $filters = ['demandes', 'attente'];
        if ($request['incomplet']) $filters[] = 'completer';
        $rows[] = [
            'title' => 'Demande n° ' . $request['id'] . ($request['contact_nom'] ? ' · ' . $request['contact_nom'] : ''),
            'detail' => $activities[$request['activite']] ?? 'Activité à préciser',
            'href' => '/admin/demandes/fiche?id=' . $request['id'], 'action' => 'Ouvrir le dossier',
            'domain' => 'demandes', 'date' => $request['date_souhaitee'], 'date_label' => 'Date souhaitée',
            'person' => $request['moniteur_nom'], 'filters' => $filters, 'status' => 'Demande provisoire',
        ];
    }
    return $rows;
}

/** Une demande est toujours classée au rang « demandes », entre deux groupes de lignes internes.
 *  Les trois groupes sont paginés ensemble, y compris si une page chevauche leurs frontières. */
function adminTravail(PDO $db, DateTimeImmutable $now, array $input, bool $todayView): array
{
    $filter = $input['decision'] ?? '';
    $filter = is_string($filter) && isset(ADMIN_TRAVAIL_FILTRES[$filter]) ? $filter : '';
    if (!$todayView && $filter === 'resultats') $filter = '';
    $maintenance = $input['entretien'] ?? '';
    $maintenance = is_string($maintenance) && isset(ADMIN_ENTRETIEN_DOMAINES[$maintenance]) ? $maintenance : '';
    $ranks = array_flip(array_keys(ADMIN_TRAVAIL_FILTRES));
    $counts = array_fill_keys(['', ...array_keys($ranks)], 0);
    $domains = [];
    $before = $after = [];
    foreach (adminTravailInterne($db, $now) as $item) {
        $states = $item['filters'];
        $visible = $todayView || !in_array('resultats', $states, true);
        $selected = $filter === '' ? $visible : in_array($filter, $states, true);
        $domain = $item['entretien'] ?? null;
        if ($selected && $domain !== null) $domains[$domain] = ($domains[$domain] ?? 0) + 1;
        if ($maintenance !== '' && $maintenance !== $domain) continue;
        if ($visible) $counts['']++;
        foreach ($states as $state) $counts[$state]++;
        if (!$selected) continue;
        $item['rank'] = min(array_map(static fn(string $state): int => $ranks[$state], $states));
        if ($item['rank'] < $ranks['demandes']) $before[] = $item;
        else $after[] = $item;
    }
    $requestCount = 0;
    if ($maintenance === '') {
        $totals = $db->query('SELECT count(*) n, coalesce(sum(incomplet),0) manques FROM ('
            . ADMIN_TRAVAIL_DEMANDES_SQL . ')')->fetch(PDO::FETCH_ASSOC);
        foreach (['', 'demandes', 'attente'] as $state) $counts[$state] += (int)$totals['n'];
        $counts['completer'] += (int)$totals['manques'];
        $requestCount = match ($filter) {
            '', 'demandes', 'attente' => (int)$totals['n'],
            'completer' => (int)$totals['manques'],
            default => 0,
        };
    }
    $compare = static fn(array $a, array $b): int => [$a['rank'], $a['date'] ?? '9999', $a['href']]
        <=> [$b['rank'], $b['date'] ?? '9999', $b['href']];
    usort($before, $compare);
    usort($after, $compare);
    $size = $todayView ? 25 : 8;
    $pages = max(1, (int)ceil($counts[$filter] / $size));
    $page = min($pages, max(1, (int)filter_var($input['liste'] ?? 1, FILTER_VALIDATE_INT)));
    $offset = ($page - 1) * $size;
    $rows = array_slice($before, $offset, $size);
    $offset = max(0, $offset - count($before));
    if ($offset < $requestCount && count($rows) < $size) {
        array_push($rows, ...adminTravailDemandesPage($db, $filter === 'completer', $offset, $size - count($rows)));
    }
    array_push($rows, ...array_slice($after, max(0, $offset - $requestCount), $size - count($rows)));
    return compact('filter', 'maintenance', 'counts', 'domains', 'rows', 'page', 'pages');
}
