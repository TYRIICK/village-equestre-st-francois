<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';

function renderCoordinationFiche(PDO $db, string $kind, int $id, string $notice = '', array $saisie = []): void
{
    $isCollaborator = $kind === 'collaborateur';
    $resource = match ($kind) {
        'collaborateur' => coordinationQuery($db,
            'SELECT c.id, c.nom, c.fonction, c.responsabilites, c.a_completer, c.archive_le, c.revision, a.username, a.actif
             FROM collaborateur c LEFT JOIN equipe_compte a ON a.collaborateur_id = c.id WHERE c.id = ?',
            [$id])->fetch(),
        'equipement' => coordinationRessource($db, $kind, $id),
        default => null,
    };
    if (!$resource) {
        abortRequest(404, 'Fiche introuvable.');
    }

    $historySql = 'SELECT e.tache_id, t.titre, e.type, e.statut, e.auteur, e.cree_le,
                          e.motif_blocage, e.compte_rendu, e.commentaire
                   FROM tache_evenement e JOIN tache t ON t.id = e.tache_id';
    if ($isCollaborator) {
        $tasks = coordinationTaches($db, $id);
        $history = coordinationQuery($db, $historySql . '
            WHERE e.collaborateur_id = ? OR e.auteur = ? ORDER BY e.id DESC',
            [$id, $resource['username']])->fetchAll();
        $signals = $zones = [];
    } else {
        $tasks = coordinationTaches($db, kind: 'equipement', resourceId: $id);
        $signals = coordinationSignalements($db, 'equipement', $id);
        $history = coordinationQuery($db, $historySql . '
            JOIN signalement s ON s.id = t.signalement_id WHERE s.equipement_id = ? ORDER BY e.id DESC',
            [$id])->fetchAll();
        $zones = coordinationQuery($db, '
            SELECT z.id, z.nom FROM zone_plan z JOIN zone_plan_equipement e ON e.zone_id = z.id
            WHERE e.equipement_id = ? ORDER BY z.nom COLLATE NOCASE, z.id', [$id])->fetchAll();
    }

    $root = '/admin/coordination/';
    if ($isCollaborator && ($_SESSION['reprise_personnel']['fiche'] ?? null) === $root . 'collaborateur?id=' . $id) {
        $saisie += $_SESSION['reprise_personnel']['champs'];
        unset($_SESSION['reprise_personnel']);
    }
    $formValues = array_replace($resource, $saisie);
    $list = $root . ($isCollaborator ? 'equipe' : 'equipements');
    $context = adminReturnUrl($_GET['retour'] ?? null, '');
    $back = $context === '' ? $list : $context;
    $location = adminContextUrl($root . $kind . '?id=' . $id, $context);
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/coordination-fiche.php';
}
