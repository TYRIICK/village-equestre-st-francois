<?php
$registryUrl = '/admin/montures';
$newEquideUrl = $registryUrl . '/nouvelle';
$equideUrl = isset($equide['id']) ? $registryUrl . '/' . (int) $equide['id'] : null;
$returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
$contextUrl = adminReturnUrl($_SERVER['REQUEST_URI'] ?? null, $equideUrl ?? $registryUrl);
$registryContext = $returnUrl !== '' ? $contextUrl : '';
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
  <link rel="stylesheet" href="/assets/coordination.css">
</head>
<body class="bg-sable text-canopee font-sans">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <header class="mast">
    <div class="wrap mast-inner">
      <a class="brand" href="/admin" aria-label="Le Haras, tableau de bord">
        <img class="brand-mark" src="/assets/marque.svg" alt="">
        <span><b>Le Haras</b><small>SAINT-FRANÇOIS</small></span>
      </a>
    </div>
  </header>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" class="wrap admin-content">
    <section class="paper-panel" style="margin-block: 2rem; overflow-wrap: anywhere">
      <h1><?= escape($title) ?></h1>
      <?php if ($returnUrl !== ''): ?><div class="actions"><a class="btn outline" href="<?= escape($returnUrl) ?>">Revenir à la vue précédente</a></div><?php endif; ?>
      <?php if ($notice !== ''): ?>
        <p class="notice green" role="status"><?= escape($notice) ?></p>
      <?php endif; ?>

      <?php if ($view === 'list'): ?>
        <div class="actions">
          <a class="btn solid" href="<?= escape(adminContextUrl($newEquideUrl, $registryContext)) ?>">Ajouter une monture</a>
        </div>
        <?php if ($equides === []): ?>
          <p class="plain-empty">Aucune monture enregistrée. Ajoutez une monture pour commencer le registre.</p>
        <?php else: ?>
          <ul class="role-grid" aria-label="Liste des montures" style="margin-top: 1rem">
            <?php foreach ($equides as $item): ?>
              <li>
                <a class="role-card canopy" href="<?= escape(adminContextUrl($registryUrl . '/' . (int) $item['id'], $registryContext)) ?>" style="height: 100%; padding-top: 1rem">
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
          <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/historique?ressource=equide%3A' . (int) $equide['id'], $contextUrl)) ?>">Suivi et historique</a>
          <a class="btn solid" href="<?= escape(adminContextUrl('/admin/coordination/signalement?ressource=equide%3A' . (int) $equide['id'], $contextUrl)) ?>">Ajouter une observation</a>
          <a class="btn outline" href="<?= escape(adminContextUrl($equideUrl . '/modifier', $returnUrl)) ?>">Modifier la fiche</a>
        </div>
        <div class="coordination-grid">
          <section aria-labelledby="fiche-signalements">
            <h2 id="fiche-signalements">Observations</h2>
            <?php if ($activities['signals'] === []): ?><p class="plain-empty">Aucune observation enregistrée.</p><?php endif; ?>
            <ul class="coordination-list">
              <?php foreach ($activities['signals'] as $signal): ?>
                <li class="box">
                  <p class="coordination-text"><?= escape($signal['details']) ?></p>
                  <?php $localDate = (new DateTimeImmutable($signal['cree_le']))->setTimezone(new DateTimeZone('America/Guadeloupe')); ?>
                  <p class="small-note"><?= escape($signal['auteur']) ?> · <time datetime="<?= escape($signal['cree_le']) ?>"><?= escape($localDate->format('d/m/Y à H:i')) ?></time></p>
                  <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/tache?id=' . (int) $signal['id'], $contextUrl)) ?>"><?= empty($signal['nb_taches']) ? 'Créer une tâche' : 'Créer une autre tâche' ?></a>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
          <section aria-labelledby="fiche-suivi">
            <h2 id="fiche-suivi">Tâches et comptes rendus</h2>
            <?php if ($activities['tasks'] === []): ?><p class="plain-empty">Aucune tâche liée.</p><?php endif; ?>
            <ul class="coordination-list">
              <?php foreach ($activities['tasks'] as $task): ?>
                <li class="box">
                  <a class="coordination-row" href="<?= escape(adminContextUrl('/admin/coordination/tache?suivi=' . (int) $task['id'], $contextUrl)) ?>">
                    <strong><?= escape($task['titre']) ?></strong>
                    <span class="coordination-status" data-status="<?= escape($task['statut']) ?>"><?= escape(COORDINATION_STATUTS[$task['statut']]) ?></span>
                  </a>
                  <?php if (!empty($task['compte_rendu'])): ?><p class="coordination-text"><?= escape($task['compte_rendu']) ?></p><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
        </div>
        <section aria-labelledby="fiche-lieux">
          <h2 id="fiche-lieux">Lieux liés</h2>
          <?php if ($activities['places'] === []): ?><p class="plain-empty">Aucun lien enregistré avec un lieu.</p><?php endif; ?>
          <div class="actions">
            <?php foreach ($activities['places'] as $place): ?>
              <a class="btn outline" href="<?= escape(adminContextUrl(adminResourceUrl('zone', (int) $place['id']), $contextUrl)) ?>"><?= escape($place['nom']) ?><?= $place['positionne'] ? '' : ' · À positionner' ?></a>
            <?php endforeach; ?>
          </div>
          <?php if ($activities['places'] !== []): ?><p class="small-note">Ces liens ne décrivent pas une occupation.</p><?php endif; ?>
        </section>

      <?php else: ?>
        <?php if ($errors !== []): ?>
          <p class="notice error-msg" role="alert"><?= escape($errors['form'] ?? 'Vérifiez les champs signalés.') ?></p>
        <?php endif; ?>
        <form action="<?= escape(adminContextUrl($equideUrl === null ? $newEquideUrl : $equideUrl . '/modifier', $returnUrl)) ?>" method="post">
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
            <a class="btn outline" href="<?= escape($equideUrl === null ? ($returnUrl ?: $registryUrl) : adminContextUrl($equideUrl, $returnUrl)) ?>">Annuler</a>
            <button type="submit" class="btn solid">Enregistrer la monture</button>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
