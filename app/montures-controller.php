<?php
declare(strict_types=1);

require_once __DIR__ . '/equides.php';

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
    $id = null;
    if (isset($route['id'])) {
        $id = filter_var($route['id'], FILTER_VALIDATE_INT);
        if ($id === false) {
            abortRequest(404, 'Monture introuvable.');
        }
    }

    $db = localDatabase();
    migrateLocalDatabase($db);
    $returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
    if ($path === '/admin/montures') {
        renderMontures('Chevaux et poneys', 'list', equides: listEquides($db));
        return;
    }

    $equide = ['nom' => '', 'type_equide' => null, 'reference_identification' => null];
    if ($id !== null) {
        $equide = findEquide($db, $id);
        if ($equide === null) {
            abortRequest(404, 'Monture introuvable.');
        }
    }

    $editing = isset($route['form']) && $route['form'] !== '';
    if ($id !== null && !$editing) {
        $flash = $_SESSION['montures_notice'] ?? null;
        $notice = '';
        if ($flash && $flash['id'] === $id) {
            $notice = $flash['message'];
            unset($_SESSION['montures_notice']);
        }
        $activities = [
            'signals' => coordinationSignalements($db, 'equide', $id),
            'tasks' => coordinationTaches($db, null, 'equide', $id),
            'places' => coordinationQuery($db, 'SELECT z.id, z.nom, z.contour IS NOT NULL AS positionne
                FROM zone_plan z JOIN zone_plan_equide l ON l.zone_id = z.id
                WHERE l.equide_id = ? ORDER BY z.nom, z.id', [$id])->fetchAll(),
        ];
        renderMontures($equide['nom'], 'detail', $equide, notice: $notice, activities: $activities);
        return;
    }

    $title = $id === null ? 'Nouvelle monture' : 'Modifier la monture';
    if ($method !== 'POST') {
        renderMontures($title, 'form', $equide);
        return;
    }
    if (!validCsrf()) {
        http_response_code(403);
        renderMontures($title, 'form', $equide, errors: [
            'form' => 'Le formulaire a expiré. Saisissez de nouveau les informations.',
        ]);
        return;
    }

    [$values, $errors] = validateEquide($_POST);
    if ($errors !== []) {
        http_response_code(422);
        renderMontures($title, 'form', array_replace($equide, $values), errors: $errors);
        return;
    }

    if ($id === null) {
        $id = createEquide($db, $values);
        $message = 'La monture a été enregistrée.';
    } else {
        updateEquide($db, $id, $values);
        $message = 'La fiche a été mise à jour.';
    }
    $_SESSION['montures_notice'] = ['id' => $id, 'message' => $message];
    redirect(adminContextUrl('/admin/montures/' . $id, $returnUrl));
}
