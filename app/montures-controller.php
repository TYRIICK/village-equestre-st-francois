<?php
declare(strict_types=1);

require_once __DIR__ . '/equides.php';
require_once __DIR__ . '/equide-palmares.php';
require_once __DIR__ . '/registre-capture.php';

function renderMontures(
    string $title,
    string $view,
    array $equide = [],
    array $equides = [],
    array $errors = [],
    string $notice = '',
    array $activities = []
): void {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/equides.php';
}

function handleMontures(string $path, string $method, array $route): void
{
    $id = isset($route['id']) ? filter_var($route['id'], FILTER_VALIDATE_INT) : null;
    $db = localDatabase();
    migrateLocalDatabase($db);
    $returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
    if ($path === '/admin/montures') {
        renderMontures('Chevaux et poneys', 'list', equides: listEquides($db, ($_GET['archives'] ?? '') === '1'));
        return;
    }
    $equide = $id === null ? [] : findEquide($db, (int) $id);
    if ($equide === null) {
        abortRequest(404, 'Monture introuvable.');
    }
    if ($id !== null && isset($_GET['piece']) && $method !== 'POST') {
        servirPieceEquide($db, $id, $method);
        return;
    }

    $errors = [];
    $action = $_POST['action'] ?? 'enregistrer';
    if ($method === 'POST') {
        try {
            if (!validCsrf()) {
                abortRequest(403, 'Le formulaire a expiré. Rouvrez votre session et conservez votre saisie.');
            }
            $actor = $_SESSION['username'];
            $key = is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '';
            $revision = $id === null ? null : coordinationInteger($_POST['revision'] ?? null);
            $piece = $action === 'piece' ? equidePieceJointe($_FILES['fichier'] ?? [], $_POST['categorie'] ?? null) : null;
            [$fields, $warnings] = $action === 'enregistrer' ? registreValider('equide', $_POST) : [[], []];
            if ($warnings && !array_filter($fields, static fn($value): bool => $value !== null)) {
                throw new InvalidArgumentException(implode(' ', $warnings));
            }
            if ($action === 'enregistrer' && isset($_POST['a_completer'])) {
                $fields['a_completer'] = $warnings ? 1 : $_POST['a_completer'];
            }
            $id = coordinationTransaction($db, function () use ($db, $id, $revision, $key, $action, $actor, $piece, $fields) {
                return match (true) {
                    $action === 'enregistrer' => ficheEnregistrer($db, 'equide', $fields, $actor, $key, $id, $revision),
                    $action === 'palmares' && $id !== null => equideAjouterResultat($db, $id, $revision, $actor, $key, $_POST),
                    $action === 'archiver' && $id !== null => ficheArchiver($db, 'equide', $id, $revision, $actor, $key),
                    $action === 'piece' && $id !== null => ajouterPieceEquide($db, $id, $revision, $actor, $key, $piece),
                    default => throw new InvalidArgumentException('Opération de fiche inconnue.'),
                };
            });
            if ($action === 'enregistrer' && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $photo = equidePieceJointe($_FILES['photo'], 'photo');
                    $photoKey = substr(hash('sha256', 'photo/' . $key), 0, 32);
                    coordinationTransaction($db, fn() => ajouterPieceEquide($db, $id, ($revision ?? 0) + 1, $actor, $photoKey, $photo));
                } catch (InvalidArgumentException|CoordinationConflit|PDOException $exception) {
                    $warnings['photo'] = $exception instanceof PDOException ? 'Échec de l’enregistrement de la photo.' : $exception->getMessage();
                }
            }
            $_SESSION['montures_notice'] = ['id' => $id, 'message' => match ($action) {
                'archiver' => 'La fiche a été archivée.',
                'piece' => 'Le fichier a été joint à la monture.',
                'palmares' => 'Le palmarès a été enregistré.',
                default => 'La fiche a été enregistrée.',
            }];
            if ($warnings) {
                $_SESSION['montures_notice']['warnings'] = $warnings;
                $_SESSION['montures_reprise'] = ['id' => $id,
                    'champs' => array_filter(array_intersect_key($_POST, $warnings), 'is_string')];
            }
            redirect(adminContextUrl('/admin/montures/' . $id, $returnUrl));
        } catch (InvalidArgumentException|CoordinationConflit $exception) {
            $code = $exception instanceof CoordinationConflit ? 409 : 422;
            if (($_SERVER['HTTP_X_FICHE'] ?? '') === '1') {
                abortRequest($code, $exception->getMessage());
            }
            http_response_code($code);
            $errors = ['form' => $exception->getMessage()];
            if ($action === 'enregistrer') {
                $values = array_intersect_key($_POST, ficheChamps('equide') + ['a_completer' => 1, 'revision' => 1]);
                $equide = array_replace($equide, array_filter($values, 'is_string'));
            }
        }
    }

    $editing = $id === null || (!empty($route['form']) && !in_array($action, ['archiver','piece','palmares'], true));
    if ($editing && empty($equide['archive_le'])) {
        if ($method === 'GET' && $id !== null && ($_SESSION['montures_reprise']['id'] ?? null) === $id) {
            $equide = array_replace($equide, $_SESSION['montures_reprise']['champs']);
            unset($_SESSION['montures_reprise']);
        }
        renderMontures($id === null ? 'Nouvelle monture' : 'Modifier la monture', 'form', $equide, errors: $errors);
        return;
    }
    $flash = $_SESSION['montures_notice'] ?? null;
    $notice = '';
    if ($flash && $flash['id'] === $id) {
        $notice = $flash['message'];
        if (!empty($flash['warnings'])) {
            $errors = ['form' => 'À reprendre sur cette fiche. ' . implode(' ', $flash['warnings'])];
        }
        unset($_SESSION['montures_notice']);
    }
    $activities = [
        'palmares' => coordinationQuery($db, 'SELECT evenement, date_evenement, resultat FROM equide_palmares
            WHERE equide_id = ? ORDER BY date_evenement DESC, id DESC', [$id])->fetchAll(),
        'signals' => coordinationSignalements($db, 'equide', $id),
        'tasks' => coordinationTaches($db, null, 'equide', $id),
        'places' => coordinationQuery($db, 'SELECT z.id, z.nom, z.contour IS NOT NULL AS positionne
            FROM zone_plan z JOIN zone_plan_equide l ON l.zone_id = z.id
            WHERE l.equide_id = ? ORDER BY z.nom, z.id', [$id])->fetchAll(),
        'pieces' => coordinationQuery($db, 'SELECT id, categorie, nom_fichier FROM equide_piece
            WHERE equide_id = ? ORDER BY id DESC', [$id])->fetchAll(),
        'history' => coordinationQuery($db, 'SELECT operation, auteur, effectue_le FROM fiche_operation
            WHERE equide_id = ? ORDER BY rowid DESC', [$id])->fetchAll(),
    ];
    renderMontures(ficheLibelle('equide', $equide), 'detail', $equide, errors: $errors, notice: $notice, activities: $activities);
}
