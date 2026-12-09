<?php
$navigationRole = $_SESSION['role'] ?? null;
if ($navigationRole !== LOCAL_ROLE && $navigationRole !== TEAM_ROLE) {
    return;
}

$navigationAdmin = $navigationRole === LOCAL_ROLE;
$navigationPath = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
$taskOrigin = parse_url(adminReturnUrl($_GET['retour'] ?? null, ''), PHP_URL_PATH);
$historyResource = is_string($_GET['ressource'] ?? null) ? $_GET['ressource'] : '';
$navigationLocation = match (true) {
    str_starts_with($navigationPath, '/admin/montures/') => '/admin/montures',
    $navigationPath === '/admin/coordination/collaborateur' => '/admin/coordination/equipe',
    $navigationPath === '/admin/coordination/equipement' => '/admin/coordination/equipements',
    $navigationPath === '/admin/coordination/historique' && str_starts_with($historyResource, 'equide:') => '/admin/montures',
    $navigationPath === '/admin/coordination/historique' => '/admin/coordination/equipements',
    $navigationPath === '/admin/coordination/tache' && $taskOrigin === '/admin/coordination/agenda' => $taskOrigin,
    $navigationPath === '/admin/coordination/tache' => $navigationAdmin ? '/admin/coordination/aujourd-hui' : '/admin/coordination/mon-travail',
    default => $navigationPath,
};
$navigationWork = [
    ...($navigationAdmin ? [
        '/admin' => 'Tableau de bord',
        '/admin/coordination/aujourd-hui' => 'Aujourd’hui',
    ] : ['/admin/coordination/mon-travail' => 'Mon travail']),
    '/admin/coordination/agenda' => 'Agenda',
    '/admin/coordination/signalement' => 'Signaler',
];
$navigationResources = [
    '/admin/visite-aurum' => 'Suivi AURUM 3D',
    '/admin/vue-haras' => 'Vue du haras',
    '/admin/montures' => 'Chevaux et poneys',
    '/admin/coordination/equipe' => 'Équipe',
    '/admin/coordination/equipements' => 'Équipements',
];
$navigationDemos = [
    '/admin-exploitation.html' => 'Exploitation',
    '/admin-guichet-groupes.html' => 'Guichet et groupes',
    '/admin-caisse.html' => 'Caisse',
];
$navigationLabels = $navigationWork + $navigationResources + $navigationDemos;
$renderNavigationLinks = static function (array $links) use ($navigationPath, $navigationLocation): void {
    foreach ($links as $href => $label) {
        $current = $href === $navigationLocation;
        $currentValue = $href === $navigationPath ? 'page' : 'location';
        ?>
        <li>
          <a class="btn <?= $current ? 'solid' : 'outline' ?>" href="<?= escape($href) ?>"
            <?= $current ? 'aria-current="' . $currentValue . '"' : '' ?>><?= escape($label) ?></a>
        </li>
        <?php
    }
};
?>
<link rel="stylesheet" href="/assets/navigation-admin.css">
<nav class="wrap admin-navigation" aria-label="<?= $navigationAdmin ? 'Session administrateur' : 'Session collaborateur' ?>">
  <details class="admin-navigation-menu" data-admin-menu>
    <summary class="admin-navigation-summary">
      <span>Menu de travail</span>
      <?php if (isset($navigationLabels[$navigationLocation])): ?>
        <span class="admin-navigation-location"><?= escape($navigationLabels[$navigationLocation]) ?></span>
      <?php endif; ?>
    </summary>
    <div class="admin-navigation-panel">
      <div class="admin-navigation-main">
        <ul class="admin-navigation-links" aria-label="Travail et coordination">
          <?php $renderNavigationLinks($navigationWork); ?>
        </ul>
        <form class="admin-navigation-logout" action="/admin/deconnexion" method="post">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <button class="btn outline" type="submit">Se déconnecter</button>
        </form>
      </div>
      <?php if ($navigationAdmin): ?>
        <div class="admin-navigation-main admin-navigation-resources">
          <ul class="admin-navigation-links" aria-label="Ressources du haras">
            <?php $renderNavigationLinks($navigationResources); ?>
          </ul>
          <details class="admin-navigation-demos" <?= isset($navigationDemos[$navigationLocation]) ? 'open' : '' ?>>
            <summary class="btn outline">Démonstrations</summary>
            <ul class="admin-navigation-links" aria-label="Écrans de démonstration">
              <?php $renderNavigationLinks($navigationDemos); ?>
            </ul>
          </details>
        </div>
      <?php endif; ?>
    </div>
  </details>
</nav>
<script src="/js/navigation-admin.js" defer></script>
