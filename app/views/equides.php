<?php
$registryUrl = '/admin/montures';
$newEquideUrl = $registryUrl . '/nouvelle';
$equideUrl = isset($equide['id']) ? $registryUrl . '/' . (int) $equide['id'] : null;
$fields = [
    'nom' => 'Nom',
    'type_equide' => 'Type d’équidé',
    'reference_identification' => 'Référence d’identification',
];
?>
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
      <a class="brand" href="/">
        <img class="brand-mark" src="/assets/marque.svg" alt="">
        <span><b>Le Haras</b><small>SAINT-FRANÇOIS</small></span>
      </a>
    </div>
  </header>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" class="wrap">
    <section class="paper-panel" style="margin-block: 2rem; overflow-wrap: anywhere">
      <h1><?= escape($title) ?></h1>
      <?php if ($notice !== ''): ?>
        <p class="notice green" role="status"><?= escape($notice) ?></p>
      <?php endif; ?>

      <?php if ($view === 'list'): ?>
        <div class="actions">
          <a class="btn outline" href="/admin-exploitation.html">Retour à l’exploitation</a>
          <a class="btn solid" href="<?= escape($newEquideUrl) ?>">Ajouter une monture</a>
        </div>
        <?php if ($equides === []): ?>
          <p class="plain-empty">Aucune monture enregistrée. Ajoutez une monture pour commencer le registre.</p>
        <?php else: ?>
          <ul class="role-grid" aria-label="Liste des montures" style="margin-top: 1rem">
            <?php foreach ($equides as $item): ?>
              <li>
                <a class="role-card canopy" href="<?= escape($registryUrl . '/' . (int) $item['id']) ?>" style="height: 100%; padding-top: 1rem">
                  <h3><?= escape($item['nom']) ?></h3>
                  <?php if (($item['type_equide'] ?? '') !== ''): ?>
                    <p><?= escape($item['type_equide']) ?></p>
                  <?php endif; ?>
                  <span class="role-go">Consulter la fiche</span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      <?php elseif ($view === 'detail'): ?>
        <dl class="form-grid">
          <?php foreach ($fields as $field => $label): ?>
            <div class="box">
              <dt><strong><?= escape($label) ?></strong></dt>
              <dd><?= escape($equide[$field] ?? 'Non renseigné') ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
        <div class="actions">
          <a class="btn outline" href="<?= escape($registryUrl) ?>">Retour au registre</a>
          <a class="btn outline" href="/admin/coordination/historique?ressource=equide%3A<?= (int) $equide['id'] ?>">Suivi et historique</a>
          <a class="btn outline" href="/admin/coordination/signalement?ressource=equide%3A<?= (int) $equide['id'] ?>">Ajouter une observation</a>
          <a class="btn solid" href="<?= escape($equideUrl . '/modifier') ?>">Modifier la fiche</a>
        </div>

      <?php else: ?>
        <?php if ($errors !== []): ?>
          <p class="notice error-msg" role="alert"><?= escape($errors['form'] ?? 'Vérifiez les champs signalés.') ?></p>
        <?php endif; ?>
        <form action="<?= escape($equideUrl === null ? $newEquideUrl : $equideUrl . '/modifier') ?>" method="post">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <div class="form-grid">
            <?php foreach ($fields as $field => $label): ?>
              <label for="<?= escape($field) ?>">
                <?= escape($label) ?><?= $field === 'nom' ? ' (obligatoire)' : ' (facultatif)' ?>
                <input id="<?= escape($field) ?>" name="<?= escape($field) ?>"
                       value="<?= escape($equide[$field] ?? '') ?>"
                       <?= $field === 'nom' ? 'required' : '' ?>
                       <?php if (isset($errors[$field])): ?>
                         aria-invalid="true" aria-describedby="<?= escape($field . '-error') ?>"
                       <?php endif; ?>>
                <?php if (isset($errors[$field])): ?>
                  <span class="error-msg" id="<?= escape($field . '-error') ?>"><?= escape($errors[$field]) ?></span>
                <?php endif; ?>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="actions">
            <a class="btn outline" href="<?= escape($equideUrl ?? $registryUrl) ?>">Annuler</a>
            <button type="submit" class="btn solid">Enregistrer la monture</button>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
