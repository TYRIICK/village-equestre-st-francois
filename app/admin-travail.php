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

/** Un objet figure une fois dans la liste et peut répondre à plusieurs filtres. */
function adminTravail(PDO $db, DateTimeImmutable $now): array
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
    $activities = demandeActivites();
    foreach (demandesParPeriode($db, "r.statut = 'demande'", [], null) as $request) {
        $filters = ['demandes', 'attente'];
        if (!$request['contact_nom'] || !$request['activite'] || !$request['date_souhaitee']
            || !$request['heure_souhaitee'] || !$request['nb_participants'] || $request['nb_incomplets']
            || $request['nb_sans_meneur'] || $request['sans_coordonnees'] || $request['mentions_a_verifier']) {
            $filters[] = 'completer';
        }
        $queue[] = [
            'title' => 'Demande n° ' . $request['id'] . ($request['contact_nom'] ? ' · ' . $request['contact_nom'] : ''),
            'detail' => $activities[$request['activite']] ?? 'Activité à préciser',
            'href' => '/admin/demandes/fiche?id=' . $request['id'], 'action' => 'Ouvrir le dossier',
            'domain' => 'demandes', 'date' => $request['date_souhaitee'], 'date_label' => 'Date souhaitée',
            'person' => $request['moniteur_nom'], 'filters' => $filters, 'status' => 'Demande provisoire',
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
            'detail' => implode(', ', array_map(static fn(string $champ): string => SEANCE_CHAMPS[$champ], $missing)),
            'href' => '/admin/seances?id=' . $seance['id'], 'action' => 'Ouvrir la préparation',
            'status' => 'Brouillon de séance', 'filters' => ['completer'], 'date' => $seance['date_prevue'],
            'date_label' => 'Date envisagée'];
    }
    $order = array_keys(ADMIN_TRAVAIL_FILTRES);
    $rank = static fn(array $item): int => (int) array_key_first(array_intersect($order, $item['filters']));
    usort($queue, static fn(array $a, array $b): int => [$rank($a), $a['date'] ?? '9999', $a['href']]
        <=> [$rank($b), $b['date'] ?? '9999', $b['href']]);
    return $queue;
}

function adminTravailSelection(array $queue, string $filter, bool $showResults, string $entretien = ''): array
{
    return array_values(array_filter($queue, static fn(array $item): bool =>
        ($entretien === '' || ($item['entretien'] ?? null) === $entretien) && ($filter === ''
        ? ($showResults || !in_array('resultats', $item['filters'], true))
        : in_array($filter, $item['filters'], true))));
}
