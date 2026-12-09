<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#143628">
  <title><?= escape($title) ?><?= $isHome ? '' : ' · Le Haras de Saint-François' ?></title>
  <link rel="icon" href="<?= escape(clientAsset('/assets/embleme-etrier-houle.webp')) ?>" type="image/webp">
  <link rel="stylesheet" href="<?= escape(clientAsset('/styles.css')) ?>">
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/experience-client.css')) ?>">
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/carnet-haras.css')) ?>">
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/signature-haras.css')) ?>">
  <?php if (!$isHome): ?>
    <link rel="stylesheet" href="<?= escape(clientAsset('/assets/parcours-public.css')) ?>">
  <?php endif; ?>
  <?php if ($editorial): ?>
    <?php $pageStyle = match ($navigationPath) {
        '/activites' => 'activites',
        '/plan-et-acces' => 'plan-et-acces',
        default => 'pages-sorties',
    }; ?>
    <link rel="stylesheet" href="<?= escape(clientAsset('/assets/' . $pageStyle . '.css')) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/titres-publics.css')) ?>">
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/navigation-visuelle.css')) ?>">
  <script defer src="<?= escape(clientAsset('/js/navigation-publique.js')) ?>"></script>
  <script defer src="<?= escape(clientAsset('/js/titres-publics.js')) ?>"></script>
  <?php if ($hasExplorer): ?>
    <script defer src="<?= escape(clientAsset('/js/carnet-haras.js')) ?>"></script>
  <?php endif; ?>
  <?php if ($isHome && is_file(localDirectory() . '/aurum/front-titres.js')): ?>
    <script defer src="/js/front-titres.js?v=<?= filemtime(localDirectory() . '/aurum/front-titres.js') ?>"></script>
  <?php endif; ?>
  <?php if ($hasClientControls): ?>
    <script defer src="<?= escape(clientAsset('/js/experience-client.js')) ?>"></script>
  <?php endif; ?>
</head>
<body class="client-experience<?= $carnet ? ' client-carnet' : '' ?> <?= $isHome ? 'client-carnet-home' : 'client-parcours' ?><?= $editorial ? ' client-editorial' : '' ?>"<?= $isHome ? ' id="haut"' : '' ?>>
  <a class="client-skip" href="<?= $isHome ? '#decouvrir' : '#contenu' ?>">Aller au contenu</a>
  <header class="client-header carnet-navigation">
    <div class="client-wrap client-header-inner">
      <a class="client-brand" href="<?= $isHome ? '#haut' : '/' ?>" aria-label="Le Haras de Saint-François, accueil"
         <?= $navigationPath === '/' ? 'aria-current="' . ($isHome ? 'page' : 'location') . '"' : '' ?>>
        <span class="carnet-logo-slot" aria-hidden="true">
          <picture>
            <source type="image/webp" srcset="<?= escape(clientAsset('/assets/embleme-etrier-houle.webp')) ?>">
            <img src="<?= escape(clientAsset('/assets/embleme-etrier-houle.png')) ?>" width="44" height="44" alt="">
          </picture>
        </span>
        <span><strong>Le Haras</strong><small>de Saint-François</small></span>
      </a>
      <details class="carnet-menu">
        <summary class="carnet-menu-trigger" aria-controls="navigation-haras">
          <span class="carnet-menu-caption">Menu<small data-menu-current><?= escape($navigationLabel) ?></small></span>
          <span class="carnet-menu-icon" aria-hidden="true"></span>
        </summary>
        <nav class="client-nav" id="navigation-haras" aria-label="Navigation du haras">
          <?php foreach (CLIENT_MENU_PAGES as $href => [$label, $note, $icon]): ?>
            <?php $menuId = 'menu-' . basename($href, '.html'); ?>
            <a href="<?= escape($href) ?>"
               aria-labelledby="<?= escape($menuId) ?>" aria-describedby="<?= escape($menuId) ?>-note"
               <?= $href === $navigationPath ? 'aria-current="' . $currentKind . '"' : '' ?>>
              <span class="carnet-nav-sign"><?= clientIcon($icon) ?><span id="<?= escape($menuId) ?>"><?= escape($label) ?></span></span>
              <small class="carnet-nav-description" id="<?= escape($menuId) ?>-note"><?= escape($note) ?></small>
            </a>
          <?php endforeach; ?>
        </nav>
      </details>
    </div>
  </header>
  <main class="client-main" id="contenu">
    <?php if ($isHome) require __DIR__ . '/carnet-prologue.php'; ?>
    <?php if ($editorial || $mode === 'catalogue'): ?>
      <nav class="carnet-localisation" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a><span aria-hidden="true">/</span><span aria-current="page"><?= escape($navigationLabel) ?></span>
      </nav>
    <?php endif; ?>
    <?php extract($data, EXTR_SKIP); require __DIR__ . '/' . $template . '.php'; ?>
  </main>
  <?php $contact = clientPublicContact(); ?>
  <footer class="client-footer">
    <div class="client-wrap">
      <div class="carnet-footer-identity">
        <a href="/" aria-label="Le Haras de Saint-François, accueil"><strong>Le Haras de Saint-François</strong></a>
        <p>Saint-François · Guadeloupe</p>
        <p class="carnet-site-note">Site en cours de développement.</p>
        <?php if ($contact['siret'] !== null): ?>
          <p class="carnet-footer-siret">SIRET <?= escape($contact['siret']) ?></p>
        <?php endif; ?>
      </div>
      <nav class="carnet-footer-index" aria-label="Explorer le haras">
        <?php foreach (CLIENT_MENU_PAGES as $href => [$label, , $icon]): ?>
          <a href="<?= escape($href) ?>" <?= $href === $navigationPath ? 'aria-current="' . $currentKind . '"' : '' ?>>
            <?= clientIcon($icon) ?><span><?= escape($label) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <nav class="carnet-footer-links" aria-label="Pied de page">
        <?php if ($phone = clientPublicPhone()): ?>
          <a href="tel:<?= escape($phone['dial']) ?>">Appeler le haras · <?= escape($phone['number']) ?></a>
        <?php else: ?>
          <a href="<?= $isHome ? '/#contact' : '/plan-et-acces#contact' ?>">Échanger avec l’équipe</a>
        <?php endif; ?>
        <?php if ($contact['courriel'] !== null): ?>
          <a href="mailto:<?= escape($contact['courriel']) ?>">Écrire au haras</a>
        <?php endif; ?>
        <?php if ($isHome): ?><a href="#haut" class="carnet-back-top">Retour en haut</a><?php endif; ?>
      </nav>
    </div>
  </footer>
</body>
</html>
