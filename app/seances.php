<?php
declare(strict_types=1);
require_once __DIR__ . '/seances-data.php';

function traiterSeances(string $method, array $user): void
{
    if ($user['role'] !== LOCAL_ROLE) abortRequest(403, 'Accès réservé à l’administration.');
    $db = localDatabase();
    migrateLocalDatabase($db);
    $id = isset($_GET['id']) ? filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : null;
    if ($id === false) abortRequest(404, 'Séance introuvable.');
    $fiche = $id === null ? null : seanceFiche($db, $id);
    if ($id !== null && !$fiche) abortRequest(404, 'Séance introuvable.');
    $form = $fiche !== null || ($_GET['nouvelle'] ?? '') === '1';
    $archive = ($_GET['archives'] ?? '') === '1';
    $returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
    $formUrl = adminContextUrl('/admin/seances?' . ($id === null ? 'nouvelle=1' : 'id=' . $id), $returnUrl);
    $values = $fiche ?? [];
    $key = bin2hex(random_bytes(16));
    $notice = '';
    $errors = [];
    $other = null;
    $collision = null;
    $revision = $fiche['revision'] ?? null;
    if ($method === 'POST') {
        if (!validCsrf()) abortRequest(403, 'Formulaire expiré.');
        $action = $_POST['action'] ?? null;
        if (!$form || !in_array($action, ['enregistrer','archiver'], true)
            || array_diff(array_keys($_POST), ['action','revision','csrf','cle'], array_keys(SEANCE_CHAMPS))) {
            abortRequest(400, 'Opération inconnue.');
        }
        $patch = $action === 'archiver' ? [] : array_intersect_key($_POST, SEANCE_CHAMPS);
        $values = $patch + $values;
        $key = is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '';
        $revision = $id === null ? null : filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== null && (!$revision || $revision < 1)) abortRequest(400, 'Révision de séance invalide.');
        try {
            $saved = coordinationTransaction($db, static fn() => seanceEcrire($db, $patch, $user['username'], $key,
                $id, $revision, $action === 'archiver'));
            $_SESSION['seance_retour'][$saved['id']] = ['message' => $action === 'archiver' ? 'Séance archivée.' : 'Brouillon enregistré.',
                'a_revoir' => $saved['a_revoir'], 'avertissements' => $saved['avertissements']];
            redirect(adminContextUrl('/admin/seances?id=' . $saved['id'], $returnUrl));
        } catch (CoordinationConflit $e) {
            http_response_code(409);
            $errors[] = $e->getMessage();
            $collision = coordinationQuery($db, 'SELECT seance_id FROM seance_operation WHERE acteur=? AND cle=?',
                [$user['username'], $key])->fetchColumn();
            if (!$collision && $fiche !== null) {
                $other = $fiche = seanceFiche($db, $id);
                $revision = $other['revision'];
                $key = bin2hex(random_bytes(16));
            }
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $errors[] = $e->getMessage();
        }
    } elseif ($id !== null && isset($_SESSION['seance_retour'][$id])) {
        $flash = $_SESSION['seance_retour'][$id];
        unset($_SESSION['seance_retour'][$id]);
        $notice = $flash['message'];
        $errors = $flash['avertissements'];
        $values = $flash['a_revoir'] + $values;
    }
    $rows = $form ? [] : coordinationQuery($db, 'SELECT * FROM seance WHERE archive_le IS ' . ($archive ? 'NOT NULL' : 'NULL')
        . ' ORDER BY date_prevue IS NULL, date_prevue, heure_debut IS NULL, heure_debut, id')->fetchAll();
    $title = $fiche ? ($fiche['titre'] ?? 'Séance n° ' . $id) : ($form ? 'Préparer une séance' : 'Séances en préparation');
    require __DIR__ . '/views/seances.php';
}
