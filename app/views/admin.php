<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
</head>
<body class="bg-sable text-canopee font-sans">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <header class="mast">
    <div class="wrap mast-inner">
      <a class="brand" href="<?= $view === 'dashboard' ? '/admin' : '/' ?>"
         aria-label="<?= $view === 'dashboard' ? 'Le Haras, tableau de bord' : 'Le Haras, accueil du site public' ?>">
        <img class="brand-mark" src="/assets/marque.svg" alt="">
        <span><b>Le Haras</b><small>SAINT-FRANÇOIS</small></span>
      </a>
    </div>
  </header>
  <?php if ($view === 'dashboard') require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" tabindex="-1" class="wrap admin-content">
    <section class="paper-panel" style="margin-block: 2rem">
      <div class="eyebrow"><i></i>Développement local</div>
      <h1><?= escape($title) ?></h1>
      <?php if ($view === 'login'): ?>
        <?php if ($error !== ''): ?><p class="error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <form action="/admin/connexion" method="post">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <div class="form-grid">
            <label>Identifiant<input name="username" autocomplete="username" maxlength="64" required></label>
            <label>Mot de passe<input name="password" type="password" autocomplete="current-password" maxlength="256" required></label>
          </div>
          <div class="actions"><button type="submit" class="btn solid">Se connecter</button></div>
        </form>
      <?php else: ?>
        <p>Consultez les décisions du jour, les échéances et les ressources du haras.</p>
        <div class="role-grid">
          <?php foreach ($modules as $url => [$label, $description]): ?>
            <?php if (str_ends_with($url, '.html')) continue; ?>
            <a class="role-card canopy" href="<?= escape($url) ?>">
              <h3><?= escape($label) ?></h3>
              <p><?= escape($description) ?></p>
              <span class="role-go">Ouvrir</span>
            </a>
          <?php endforeach; ?>
        </div>
        <section class="box" style="margin-top: 1.5rem">
          <h2>Démonstrations</h2>
          <p>Ces écrans présentent le fonctionnement envisagé avec des données simulées.</p>
          <div class="actions">
            <?php foreach ($modules as $url => [$label]): ?>
              <?php if (!str_ends_with($url, '.html')) continue; ?>
              <a class="btn outline" href="<?= escape($url) ?>"><?= escape($label) ?></a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
