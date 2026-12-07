<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#143628">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="<?= escape(clientAsset('/assets/marque.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= escape(clientAsset('/styles.css')) ?>">
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/experience-client.css')) ?>">
  <?php if ($carnet): ?>
    <link rel="stylesheet" href="<?= escape(clientAsset('/assets/carnet-haras.css')) ?>">
  <?php endif; ?>
  <?php if ($hasExplorer): ?>
    <script defer src="<?= escape(clientAsset('/js/carnet-haras.js')) ?>"></script>
  <?php endif; ?>
  <?php if ($hasClientControls): ?>
    <script defer src="<?= escape(clientAsset('/js/experience-client.js')) ?>"></script>
  <?php endif; ?>
</head>
<body class="client-experience<?= $carnet ? ' client-carnet' : '' ?>">
  <a class="client-skip" href="#contenu">Aller au contenu</a>
  <header class="client-header">
    <div class="client-wrap client-header-inner">
      <a class="client-brand" href="/">
        <img src="<?= escape(clientAsset('/assets/marque.svg')) ?>" width="48" height="48" alt="">
        <span><strong>Le Haras</strong><small>Saint-François</small></span>
      </a>
      <nav class="client-nav" aria-label="Navigation du haras">
        <a href="/" <?= $section === 'accueil' ? 'aria-current="page"' : '' ?>>Accueil</a>
        <a href="/client-vitrine.html" <?= $section === 'activites' ? 'aria-current="page"' : '' ?>>Activités</a>
        <a href="/client-vitrine.html?public=groupe" <?= $section === 'groupe' ? 'aria-current="location"' : '' ?>>Groupes</a>
        <a href="/#infos-pratiques">Infos pratiques</a>
      </nav>
    </div>
  </header>
  <main class="client-main" id="contenu">
    <?php extract($data, EXTR_SKIP); require __DIR__ . '/' . $template . '.php'; ?>
  </main>
  <footer class="client-footer">
    <div class="client-wrap">
      <strong>Le Haras de Saint-François</strong>
      <p>Karukera Horses · Guadeloupe</p>
      <a href="/#contact">Contact et prochaines étapes</a>
    </div>
  </footer>
</body>
</html>
