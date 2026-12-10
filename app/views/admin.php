<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
  <?php if ($view === 'dashboard'): ?>
    <link rel="stylesheet" href="/assets/dashboard.css">
    <script defer src="/js/dashboard.js"></script>
  <?php endif; ?>
</head>
<body class="bg-sable text-canopee font-sans">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <?php require __DIR__ . '/admin-header.php'; ?>
  <?php if ($view === 'dashboard') require __DIR__ . '/admin-navigation.php'; ?>
  <?php if ($view === 'dashboard'): ?>
    <div class="wrap adm-filter-feedback" role="status" aria-live="polite"></div>
    <?php require __DIR__ . '/dashboard.php'; else: ?>
  <main id="contenu" tabindex="-1" class="wrap admin-content">
    <section class="paper-panel" style="margin-block: 2rem">
      <div class="eyebrow"><i></i>Développement local</div>
      <h1><?= escape($title) ?></h1>
        <?php if ($error !== ''): ?><p class="error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <form action="/admin/connexion" method="post">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <div class="form-grid">
            <label>Identifiant<input name="username" autocomplete="username" maxlength="64" required></label>
            <label>Mot de passe<input name="password" type="password" autocomplete="current-password" maxlength="256" required></label>
          </div>
          <div class="actions">
            <?php $ouvreDictee = !empty($_SESSION['connexion_dictee']); ?>
            <?php if (!$ouvreDictee): ?><button type="submit" class="btn solid">Se connecter</button><?php endif; ?>
            <button type="submit" name="destination" value="dictee" class="btn <?= $ouvreDictee ? 'solid' : 'outline' ?>">Se connecter et ouvrir la dictée vocale</button>
          </div>
        </form>
    </section>
  </main>
  <?php endif; ?>
</body>
</html>
