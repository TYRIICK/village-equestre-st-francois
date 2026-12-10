<?php
$navigationRole = $_SESSION['role'] ?? null;
if ($navigationRole !== LOCAL_ROLE && $navigationRole !== TEAM_ROLE) {
    return;
}

$navigationAdmin = $navigationRole === LOCAL_ROLE;
$navigationVoice = $navigationAdmin || !empty(($user ?? $GLOBALS['user'] ?? [])['saisie_demandes']);
$navigationPath = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
$taskOrigin = parse_url(adminReturnUrl($_GET['retour'] ?? null, ''), PHP_URL_PATH);
$historyResource = is_string($_GET['ressource'] ?? null) ? $_GET['ressource'] : '';
$navigationLocation = match (true) {
    str_starts_with($navigationPath, '/admin/demandes/') => '/admin/demandes',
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
    ...($navigationAdmin ? [] : ['/admin/coordination/mon-travail' => 'Mon travail']),
    '/admin/coordination/agenda' => 'Agenda des tâches',
    '/admin/demandes' => 'Agenda des demandes',
    ...($navigationVoice ? ['/admin/contacts' => 'Contacts'] : []),
    '/admin/coordination/signalement' => 'Signaler',
];
$navigationResources = [
    '/admin/visite-aurum' => 'Suivi AURUM 3D',
    '/admin/seances' => 'Séances en préparation',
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
<nav class="wrap admin-navigation admin-tools-nav" aria-label="<?= $navigationAdmin ? 'Session administrateur' : 'Session collaborateur' ?>">
  <details class="admin-navigation-menu" data-admin-menu>
    <summary class="admin-navigation-summary">Menu de travail
      <span class="admin-navigation-location"><?= escape(($navigationWork + $navigationResources + $navigationDemos)[$navigationLocation] ?? ($navigationPath === '/admin' ? 'Tableau de bord' : '')) ?></span>
    </summary>
    <div class="admin-navigation-panel">
  <ul class="admin-navigation-links" aria-label="Travail et coordination">
    <?php $renderNavigationLinks($navigationAdmin ? [
        '/admin' => 'Tableau de bord', '/admin/coordination/aujourd-hui' => 'Aujourd’hui', '/admin/demandes' => 'Agenda des demandes',
    ] : $navigationWork); ?>
  </ul>
  <?php if ($navigationAdmin):
      $navLabel = $navigationWork[$navigationLocation] ?? $navigationResources[$navigationLocation] ?? $navigationDemos[$navigationLocation] ?? 'Tous les outils'; ?>
    <details class="admin-menu">
      <summary><?= escape($navLabel) ?></summary>
      <div class="admin-menu-panel">
        <ul class="admin-navigation-links" aria-label="Outils et ressources"><?php $renderNavigationLinks(array_diff_key($navigationWork, ['/admin/demandes' => true]) + $navigationResources); ?></ul>
        <details class="admin-demo-links">
          <summary>Démonstrations</summary>
          <ul class="admin-navigation-links" aria-label="Écrans de démonstration"><?php $renderNavigationLinks($navigationDemos); ?></ul>
        </details>
      </div>
    </details>
  <?php endif; ?>
  <form class="admin-navigation-logout" action="/admin/deconnexion" method="post">
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
    <button class="btn outline" type="submit">Se déconnecter</button>
  </form>
    </div>
  </details>
</nav>
<script src="/js/navigation-admin.js" defer></script>
<?php if ($navigationVoice) require __DIR__ . '/dictee-panneau.php'; ?>
