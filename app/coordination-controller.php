<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';
require_once __DIR__ . '/taches-capture.php';
require_once __DIR__ . '/registre-capture.php';
require_once __DIR__ . '/equides.php';
require_once __DIR__ . '/coordination-fiches.php';

const COORDINATION_URL = '/admin/coordination/';
const COORDINATION_EVENEMENTS = ['creation' => 'Création', 'affectation' => 'Affectation', 'avancement' => 'Avancement',
    'completer' => 'Fiche complétée', 'planifier' => 'Planification', 'archiver' => 'Archivage'];
const COORDINATION_STATUTS = [
    'a_faire' => 'À faire', 'en_cours' => 'En cours', 'bloquee' => 'Bloquée', 'terminee' => 'Terminée',
];

function coordinationTaskFilter(array $tasks, mixed $status): array
{
    return $status === '' ? $tasks : array_values(array_filter($tasks,
        static fn (array $row): bool => $row['statut'] === $status));
}

function coordinationInteger(mixed $value, bool $nullable = false, int $minimum = 1): ?int
{
    if ($nullable && ($value === null || $value === '')) {
        return null;
    }
    if ((!is_string($value) && !is_int($value))
        || ($number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum]])) === false) {
        throw new InvalidArgumentException('Le formulaire contient un identifiant invalide.');
    }
    return $number;
}

function coordinationText(array $input, string $key, string $label, int $limit, bool $required = false): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || preg_match('/\A.{0,' . $limit . '}\z/us', $value) !== 1
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException("$label : saisissez un texte de $limit caractères au maximum.");
    }
    $value = trim($value);
    if ($required && $value === '') {
        throw new InvalidArgumentException("$label : ce champ est obligatoire.");
    }
    return $value;
}

function coordinationDate(mixed $value): string
{
    if (!is_string($value) || !preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
        || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        throw new InvalidArgumentException('Indiquez une date valide.');
    }
    return $value;
}

function coordinationResourceInput(PDO $db, mixed $code, bool $historique = false): array
{
    if (!is_string($code) || !preg_match('/\A(equide|equipement):([1-9][0-9]*)\z/', $code, $parts)) {
        throw new InvalidArgumentException('Sélectionnez un cheval ou un équipement.');
    }
    $id = coordinationInteger($parts[2]);
    $row = coordinationRessource($db, $parts[1], $id);
    if ($row === null || (!$historique && !empty($row['archive_le']))) {
        throw new InvalidArgumentException('La ressource sélectionnée est introuvable.');
    }
    return [$parts[1], $id, $row['nom']];
}

function coordinationAssignee(PDO $db, mixed $value, bool $historique = false): ?int
{
    $id = coordinationInteger($value, true);
    if ($id !== null) {
        $check = $db->prepare('SELECT 1 FROM collaborateur WHERE id = ?' . ($historique ? '' : ' AND archive_le IS NULL'));
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException('Le collaborateur sélectionné est introuvable.');
        }
    }
    return $id;
}

function coordinationRowWithResource(array $row): array
{
    return $row + [
        'ressource' => $row['ressource_type'] . ':' . $row['ressource_id'],
        'ressource_libelle' => $row['ressource_nom'],
    ];
}

function coordinationGetTask(PDO $db, int $id, array $user): array
{
    $task = coordinationTache($db, $id);
    if ($task === null || ($user['role'] !== LOCAL_ROLE && ($task['preparation'] !== 'planifiee' || (int) $task['collaborateur_id'] !== $user['collaborateur_id']))) {
        abortRequest(404, 'Tâche introuvable.');
    }
    return coordinationRowWithResource($task);
}

function coordinationPost(PDO $db, string $page, array $user, array $input, array &$warnings = []): string
{
    if ($page === 'tache' && isset($input['reprendre_preparation'])) {
        $input['action'] = 'completer';
        $input['revision'] = $input['reprendre_preparation'];
    }
    $action = $input['action'] ?? null;
    $valid = match ($page) {
        'equipe' => ['collaborateur', 'modifier_collaborateur', 'archiver_collaborateur', 'compte', 'saisie_demandes'],
        'equipements' => ['equipement'],
        'signalement' => ['signalement'],
        'tache' => ['tache', 'suivi', 'affectation', 'capturer', 'completer', 'planifier', 'archiver'],
        default => [],
    };
    if (!in_array($action, $valid, true)) {
        abortRequest(400, 'Opération inconnue.');
    }
    $isAdmin = $user['role'] === LOCAL_ROLE;
    if (!$isAdmin && !in_array($action, ['signalement', 'suivi'], true)) {
        abortRequest(403, 'Cette action est réservée à l’administration.');
    }
    $actor = $user['username'];
    $key = $input['cle'] ?? null;
    if (in_array($action, ['collaborateur', 'equipement', 'signalement', 'tache'], true)
        && (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key))) {
        throw new InvalidArgumentException('Le formulaire doit être rechargé.');
    }

    if (in_array($action, ['collaborateur', 'modifier_collaborateur', 'capturer', 'completer'], true)) {
        $kind = $page === 'equipe' ? 'collaborateur' : 'tache';
        [$known, $warnings] = registreValider($kind, $input);
        if ($warnings && !array_filter($known, static fn($value): bool => $value !== null)) {
            throw new InvalidArgumentException(implode(' ', $warnings));
        }
        $input = $known + array_diff_key($input, registreChamps($kind));
        if ($warnings && $kind === 'collaborateur') {
            $input['a_completer'] = 1;
            $input['ouvrir_fiche'] = 1;
        }
    }

    if ($page === 'tache' && in_array($action, ['completer','planifier','archiver'], true)) {
        $id = coordinationInteger($_GET['suivi'] ?? null);
        tacheModifierPreparation($db, $id, $input, $user, $action);
        return COORDINATION_URL . 'tache?suivi=' . $id;
    }
    switch ($action) {
        case 'capturer':
            $id = tacheCapturer($db, $input, $user, is_string($key) ? $key : '');
            return COORDINATION_URL . 'tache?suivi=' . $id;
        case 'collaborateur':
            $id = coordinationTransaction($db, fn() => ficheEnregistrer($db, 'collaborateur', $input, $actor, $key));
            return COORDINATION_URL . (isset($input['ouvrir_fiche']) ? 'collaborateur?id=' . $id : 'equipe');

        case 'modifier_collaborateur':
        case 'archiver_collaborateur':
            $id = coordinationInteger($input['id'] ?? null);
            $revision = coordinationInteger($input['revision'] ?? null);
            if (!is_string($key)) {
                throw new InvalidArgumentException('Clé de formulaire manquante.');
            }
            coordinationTransaction($db, fn() => $action === 'archiver_collaborateur'
                ? ficheArchiver($db, 'collaborateur', $id, $revision, $actor, $key)
                : ficheEnregistrer($db, 'collaborateur', $input, $actor, $key, $id, $revision));
            return COORDINATION_URL . 'collaborateur?id=' . $id;

        case 'compte':
            $assignee = coordinationAssignee($db, $input['collaborateur_id'] ?? null);
            if ($assignee === null) {
                throw new InvalidArgumentException('Choisissez un collaborateur.');
            }
            createEquipeAccount($db, $assignee,
                coordinationText($input, 'username', 'Identifiant', 64, true),
                is_string($input['password'] ?? null) ? $input['password'] : '');
            return COORDINATION_URL . 'equipe';

        case 'saisie_demandes':
            $id = coordinationInteger($input['collaborateur_id'] ?? null);
            $access = $input['autoriser'] ?? null;
            if (!in_array($access, ['0', '1'], true)) {
                throw new InvalidArgumentException('Choisissez le droit de saisie à appliquer.');
            }
            $updated = coordinationQuery($db, 'UPDATE equipe_compte SET saisie_demandes = ?
                WHERE collaborateur_id = ? AND actif = 1
                AND (? = \'0\' OR collaborateur_id IN (SELECT id FROM collaborateur WHERE archive_le IS NULL))',
                [(int) $access, $id, $access]);
            if ($updated->rowCount() === 0) {
                throw new InvalidArgumentException('Compte actif introuvable.');
            }
            return COORDINATION_URL . 'equipe' . (($_GET['archives'] ?? '') === '1' ? '?archives=1' : '');

        case 'equipement':
            createCoordinationEquipement($db, [
                'nom' => coordinationText($input, 'nom', 'Nom', 120, true),
                'emplacement' => coordinationText($input, 'emplacement', 'Emplacement', 160),
            ], $key, $actor);
            return COORDINATION_URL . 'equipements';

        case 'signalement':
            [$kind, $id] = coordinationResourceInput($db, $input['ressource'] ?? null);
            $signal = createCoordinationSignalement($db, [
                'ressource_type' => $kind, 'ressource_id' => $id,
                'details' => coordinationText($input, 'details', 'Observation ou défaut', 3000, true),
            ], $actor, $key);
            return COORDINATION_URL . ($isAdmin ? 'tache?id=' . $signal : 'mon-travail');

        case 'tache':
            $signal = coordinationInteger($input['signalement_id'] ?? null);
            if (coordinationSignalement($db, $signal) === null) {
                throw new InvalidArgumentException('Le signalement est introuvable.');
            }
            $id = createCoordinationTache($db, [
                'signalement_id' => $signal,
                'collaborateur_id' => coordinationAssignee($db, $input['collaborateur_id'] ?? null),
                'titre' => coordinationText($input, 'titre', 'Titre', 160, true),
                'consignes' => coordinationText($input, 'consignes', 'Consignes', 3000, true),
                'echeance' => coordinationDate($input['echeance'] ?? null),
                'priorite' => coordinationText($input, 'priorite', 'Priorité', 80),
            ], $actor, $key);
            return COORDINATION_URL . 'tache?suivi=' . $id;

        case 'affectation':
        case 'suivi':
            $id = coordinationInteger($_GET['suivi'] ?? null);
            $task = coordinationGetTask($db, $id, $user);
            if ($action === 'suivi' && $isAdmin) {
                abortRequest(403, 'Seul le collaborateur affecté enregistre son avancement.');
            }
            $revision = coordinationInteger($input['revision'] ?? null, minimum: 0);
            if ($task['statut'] === 'terminee' || $revision !== (int) $task['revision']) {
                throw new CoordinationConflit('La tâche a changé ou elle est terminée. Relisez sa fiche.');
            }
            if ($action === 'affectation') {
                $updated = reassignCoordinationTache($db, $id,
                    coordinationAssignee($db, $input['collaborateur_id'] ?? null), $revision, $actor);
            } else {
                $status = $input['statut'] ?? null;
                if (!is_string($status) || !isset(COORDINATION_STATUTS[$status])) {
                    throw new InvalidArgumentException('Choisissez un état de tâche.');
                }
                $comment = coordinationText($input, 'commentaire', 'Commentaire', 3000);
                $updated = updateCoordinationTache($db, $id, [
                    'revision' => $revision,
                    'statut' => $status,
                    'motif_blocage' => $status === 'bloquee' ? coordinationText($input, 'motif', 'Motif de blocage', 1000, true) : '',
                    'compte_rendu' => coordinationText($input, 'compte_rendu', 'Compte rendu', 3000, $status === 'terminee'),
                    'commentaire' => $comment === '' ? null : $comment,
                ], $actor, $user['collaborateur_id']);
            }
            if (!$updated) {
                throw new CoordinationConflit('La tâche a changé. Relisez sa fiche avant de continuer.');
            }
            return COORDINATION_URL . 'tache?suivi=' . $id;
    }
    abortRequest(400, 'Opération inconnue.');
}

function coordinationRead(PDO $db, string $page, array $user): array
{
    $zone = new DateTimeZone('America/Guadeloupe');
    $today = new DateTimeImmutable('today', $zone);
    $date = $today->format('Y-m-d');
    $isAdmin = $user['role'] === LOCAL_ROLE;
    $teamId = $user['collaborateur_id'];
    $data = ['date' => $date, 'cle' => bin2hex(random_bytes(16))];

    switch ($page) {
        case 'aujourd-hui':
            require_once __DIR__ . '/admin-travail.php';
            $db->beginTransaction();
            try {
                $data['travail'] = adminTravail($db, $today, $_GET, true);
                $data['decision'] = $data['travail']['filter'];
                if ($data['decision'] === '') {
                    $data['demandes_jour'] = demandesJour($db, $date, null);
                    $data['taches_archivees'] = coordinationQuery($db, "SELECT id, titre FROM tache
                        WHERE preparation = 'archivee' ORDER BY id DESC")->fetchAll();
                    $data['collaborateurs'] = coordinationCollaborateurs($db);
                }
                $db->commit();
            } catch (Throwable $exception) {
                $db->rollBack();
                throw $exception;
            }
            break;
        case 'mon-travail':
            $data['taches'] = $teamId === null ? [] : array_map('coordinationRowWithResource', coordinationTaches($db, $teamId));
            break;
        case 'agenda':
            $data['date_debut'] = coordinationDate($_GET['date_debut'] ?? $date);
            $data['date_fin'] = coordinationDate($_GET['date_fin'] ?? $today->modify('+6 days')->format('Y-m-d'));
            if ($data['date_fin'] < $data['date_debut']) {
                throw new InvalidArgumentException('La fin de période doit suivre le début.');
            }
            if ($isAdmin) {
                $teamId = coordinationAssignee($db, $_GET['collaborateur_id'] ?? null, true);
                $data['collaborateurs'] = coordinationCollaborateurs($db);
                $data['filtre_collaborateur'] = $teamId;
            }
            $tasks = coordinationTaches($db, $teamId);
            $data['taches'] = array_values(array_map('coordinationRowWithResource', array_filter($tasks,
                static fn(array $task): bool => $task['echeance'] >= $data['date_debut'] && $task['echeance'] <= $data['date_fin'])));
            break;
        case 'equipe':
            $data['compte_collaborateur'] = coordinationAssignee($db, $_GET['collaborateur_id'] ?? null);
            $logins = array_column($db->query('SELECT collaborateur_id, username, actif, saisie_demandes FROM equipe_compte')->fetchAll(), null, 'collaborateur_id');
            $data['collaborateurs'] = array_map(static fn(array $row): array =>
                $row + ($logins[$row['id']] ?? ['username' => null]), coordinationCollaborateurs($db, ($_GET['archives'] ?? '') === '1'));
            break;
        case 'equipements':
            $data['equipements'] = coordinationEquipements($db);
            break;
        case 'signalement':
            $data['ressources'] = [];
            foreach (['equide' => listEquides($db), 'equipement' => coordinationEquipements($db)] as $kind => $rows) {
                foreach ($rows as $row) {
                    $data['ressources'][] = ['valeur' => $kind . ':' . $row['id'],
                        'libelle' => ($kind === 'equide' ? 'Cheval · ' : 'Équipement · ') . $row['nom']];
                }
            }
            $data['ressource'] = is_string($_GET['ressource'] ?? null) ? $_GET['ressource'] : '';
            if ($isAdmin) {
                $data['signalements'] = array_map('coordinationRowWithResource', coordinationSignalements($db));
            }
            break;
        case 'tache':
            if (isset($_GET['suivi'])) {
                $id = coordinationInteger($_GET['suivi']);
                $task = coordinationGetTask($db, $id, $user);
                $data['tache'] = $task;
                $data['signalement'] = $task['signalement_id'] === null
                    ? null
                    : coordinationSignalement($db, (int) $task['signalement_id']);
                $data['historique'] = coordinationHistorique($db, $id);
                $data['peut_suivre'] = !$isAdmin && $task['statut'] !== 'terminee';
            } elseif ($isAdmin && !isset($_GET['id'])) {
                $data['nouvelle_capture'] = true;
            } elseif ($isAdmin) {
                $signal = coordinationSignalement($db, coordinationInteger($_GET['id'] ?? null));
                if ($signal === null) {
                    abortRequest(404, 'Signalement introuvable.');
                }
                $data['signalement'] = coordinationRowWithResource($signal);
            } else {
                abortRequest(403, 'Cette action est réservée à l’administration.');
            }
            if ($isAdmin) {
                $data['collaborateurs'] = coordinationCollaborateurs($db);
                $propose = $data['tache']['collaborateur_id'] ?? null;
                if ($propose !== null && !in_array($propose, array_column($data['collaborateurs'], 'id'), true)) {
                    $data['collaborateurs'][] = ['id' => $propose, 'nom' => $data['tache']['collaborateur_nom'] . ' · Fiche archivée'];
                }
                $data['responsable_preselectionne'] = coordinationAssignee($db, $_GET['collaborateur_id'] ?? null);
            }
            break;
        case 'historique':
            [$kind, $id, $label] = coordinationResourceInput($db, $_GET['ressource'] ?? null, true);
            $data['ressource'] = $kind . ':' . $id;
            $data['ressource_libelle'] = $label;
            $data['signalements'] = array_map('coordinationRowWithResource', coordinationSignalements($db, $kind, $id));
            $data['taches'] = array_map('coordinationRowWithResource', coordinationTaches($db, null, $kind, $id));
            $data['historique'] = coordinationHistoriqueRessource($db, $kind, $id);
            break;
    }
    if ($page === 'agenda' || $page === 'mon-travail') {
        $status = $_GET['statut'] ?? '';
        $data['statut'] = is_string($status) && isset(COORDINATION_STATUTS[$status]) ? $status : '';
        $data['taches'] = coordinationTaskFilter($data['taches'], $data['statut']);
    }
    return $data;
}

function handleCoordination(string $page, string $method, array $user): void
{
    $isAdmin = $user['role'] === LOCAL_ROLE;
    if (!$isAdmin && !in_array($page, ['mon-travail', 'agenda', 'signalement', 'tache'], true)) {
        abortRequest(403, 'Accès réservé à l’administration.');
    }
    $db = localDatabase();
    migrateLocalDatabase($db);
    if (in_array($page, ['collaborateur', 'equipement'], true)) {
        try {
            $id = coordinationInteger($_GET['id'] ?? null);
        } catch (InvalidArgumentException) {
            abortRequest(404, 'Fiche introuvable.');
        }
        $notice = $_SESSION['coordination_notice'] ?? '';
        unset($_SESSION['coordination_notice']);
        renderCoordinationFiche($db, $page, $id, $notice);
        return;
    }
    $returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
    $error = '';
    $notice = '';
    $values = [];
    if ($method === 'POST') {
        if (!validCsrf()) {
            abortRequest(403, 'Le formulaire a expiré. Rechargez la page.');
        }
        try {
            $warnings = [];
            $destination = coordinationPost($db, $page, $user, $_POST, $warnings);
            $_SESSION['coordination_notice'] = match ($_POST['action'] ?? '') {
                'signalement' => 'Le signalement a été enregistré.',
                'tache' => 'La tâche a été créée.',
                'suivi' => 'L’avancement a été enregistré.',
                'affectation' => 'L’affectation a été enregistrée.',
                'compte' => 'Le compte du collaborateur a été créé.',
                'saisie_demandes' => 'Le droit de saisie des demandes a été mis à jour.',
                default => 'La fiche a été enregistrée.',
            };
            if ($warnings) {
                $_SESSION['coordination_notice'] .= ' Champs à reprendre · ' . implode(' ', $warnings);
                if ($page === 'equipe') {
                    $_SESSION['reprise_personnel'] = ['fiche' => $destination,
                        'champs' => array_filter(array_intersect_key($_POST, $warnings), 'is_string')];
                }
            }
            if ($returnUrl === '') {
                redirect($destination);
            }
            // Un signalement de collaborateur retrouve sa liste filtrée. Les
            // créations et mises à jour de tâches ouvrent la fiche enregistrée.
            if ($page === 'signalement' && !$isAdmin) {
                redirect($returnUrl);
            }
            if ($page === 'equipe' || $page === 'equipements') {
                redirect($returnUrl);
            }
            redirect(adminContextUrl($destination, $returnUrl));
        } catch (InvalidArgumentException $exception) {
            if (($_SERVER['HTTP_X_FICHE'] ?? '') === '1') {
                abortRequest(422, $exception->getMessage());
            }
            http_response_code(422);
            $error = $exception->getMessage();
            $values = array_filter(array_diff_key($_POST, ['password' => true]), 'is_string');
        } catch (CoordinationConflit $exception) {
            if (($_SERVER['HTTP_X_FICHE'] ?? '') === '1') {
                abortRequest(409, $exception->getMessage());
            }
            http_response_code(409);
            $error = $exception->getMessage();
            $values = array_filter(array_diff_key($_POST, ['password' => true]), 'is_string');
        }
        if ($error !== '' && ($_POST['action'] ?? '') === 'modifier_collaborateur'
            && ($record = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT)) && $record > 0) {
            $saisie = array_filter(array_intersect_key($values, ficheChamps('collaborateur') + ['a_completer' => true]), 'is_string');
            renderCoordinationFiche($db, 'collaborateur', $record, $error, $saisie);
            return;
        }
    } elseif (isset($_SESSION['coordination_notice'])) {
        $notice = $_SESSION['coordination_notice'];
        unset($_SESSION['coordination_notice']);
    }
    try {
        $data = coordinationRead($db, $page, $user);
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
        $data = [];
    }
    $data['values'] = $values;
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/coordination.php';
}
