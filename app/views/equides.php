<?php
$registryUrl = '/admin/montures';
$newEquideUrl = $registryUrl . '/nouvelle';
$equideUrl = isset($equide['id']) ? $registryUrl . '/' . (int) $equide['id'] : null;
$returnUrl = adminReturnUrl($_GET['retour'] ?? null, '');
$contextUrl = adminReturnUrl($_SERVER['REQUEST_URI'] ?? null, $equideUrl ?? $registryUrl);
$registryContext = $returnUrl !== '' ? $contextUrl : '';
$fieldGroups = [
    'Identité' => ['nom','type_equide','reference_identification'],
    'Âge et poids' => ['date_naissance','age_declare','age_precision','age_reference','poids_kg','poids_reference'],
    'Disponibilité déclarée' => ['disponibilite','disponibilite_le','motif_disponibilite'],
];
$labels = registreChamps('equide');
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
  <script src="/js/fiches-progressives.js" defer></script>
</head>
<body class="bg-sable text-canopee font-sans">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <?php require __DIR__ . '/admin-header.php'; ?>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" data-fiche-page class="wrap admin-content">
    <section class="paper-panel" style="margin-block: 2rem; overflow-wrap: anywhere">
      <h1 data-adm-refresh><?= escape($title) ?></h1>
      <?php if ($errors): ?><p role="alert" class="notice error-msg"><?= escape($errors['form']) ?></p><?php endif; ?>
      <?php if ($returnUrl !== ''): ?><div class="actions"><a class="btn outline" href="<?= escape($returnUrl) ?>">Revenir à la vue précédente</a></div><?php endif; ?>
      <?php if ($notice !== ''): ?>
        <p class="notice green" role="status"><?= escape($notice) ?></p>
      <?php endif; ?>

      <?php if ($view === 'list'): ?>
        <div class="actions">
          <a class="btn solid" href="<?= escape(adminContextUrl($newEquideUrl, $registryContext)) ?>">Ajouter une monture</a>
          <a class="btn outline" href="<?= ($_GET['archives'] ?? '') === '1' ? $registryUrl : $registryUrl . '?archives=1' ?>"><?= ($_GET['archives'] ?? '') === '1' ? 'Voir le registre actif' : 'Voir les archives' ?></a>
        </div>
        <?php if ($equides === []): ?>
          <p class="plain-empty">Aucune monture dans cette sélection.</p>
        <?php else: ?>
          <ul class="role-grid" aria-label="Liste des montures" style="margin-top: 1rem">
            <?php foreach ($equides as $item): ?>
              <li>
                <a class="role-card canopy" href="<?= escape(adminContextUrl($registryUrl . '/' . (int) $item['id'], $registryContext)) ?>" style="height: 100%; padding-top: 1rem">
                  <h3><?= escape($item['nom']) ?></h3>
                  <p><span class="adm-badge" data-tone="<?= escape(ficheTonalite($item)) ?>"><?= escape(ficheEtat($item)) ?></span></p>
                  <span class="role-go">Consulter la fiche</span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      <?php elseif ($view === 'detail'): ?>
        <p data-adm-refresh><span class="adm-badge" data-tone="<?= escape(ficheTonalite($equide)) ?>"><?= escape(ficheEtat($equide)) ?></span></p>
        <?php foreach ($fieldGroups as $group => $fields): ?>
          <section class="coordination-panel">
            <h2><?= escape($group) ?></h2>
            <dl class="coordination-details" data-adm-refresh>
              <?php foreach ($fields as $field):
                  $value = $equide[$field] ?? null;
                  if ($field === 'disponibilite') $value = REGISTRE_DISPONIBILITES[$value ?? ''] ?? null;
                  if ($field === 'age_precision') $value = ['declare'=>'Déclaré','estime'=>'Estimé'][$value ?? ''] ?? null;
              ?>
                <div><dt><?= escape($labels[$field]) ?></dt><dd class="coordination-text"><?= escape((string) ($value ?? 'À renseigner')) ?></dd></div>
              <?php endforeach; ?>
            </dl>
          </section>
        <?php endforeach; ?>
        <div class="actions">
          <a class="btn outline" href="<?= escape($registryUrl) ?>">Retour au registre</a>
          <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/historique?ressource=equide%3A' . (int) $equide['id'], $contextUrl)) ?>">Suivi et historique</a>
          <?php if ($equide['archive_le'] === null): ?>
            <a class="btn solid" href="<?= escape(adminContextUrl('/admin/coordination/signalement?ressource=equide%3A' . (int) $equide['id'], $contextUrl)) ?>">Ajouter une observation</a>
            <a class="btn outline" data-fiche-lien href="<?= escape(adminContextUrl($equideUrl . '/modifier', $returnUrl)) ?>">Modifier la fiche</a>
          <?php endif; ?>
        </div>
        <?php require __DIR__ . '/equide-medias.php'; ?>
        <?php require __DIR__ . '/equide-palmares.php'; ?>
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
                  <?php if ($equide['archive_le'] === null): ?>
                    <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/tache?id=' . (int) $signal['id'], $contextUrl)) ?>"><?= empty($signal['nb_taches']) ? 'Créer une tâche' : 'Créer une autre tâche' ?></a>
                  <?php endif; ?>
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

        <section><h2>Historique de la fiche</h2>
          <ul><?php foreach ($activities['history'] as $entry): ?>
            <li><?= escape($entry['operation'] . ' · ' . $entry['auteur'] . ' · ' . $entry['effectue_le']) ?></li>
          <?php endforeach; ?></ul>
        </section>
        <?php $resource = $equide; $archiveAction = $equideUrl . '/modifier'; require __DIR__ . '/fiche-archiver.php'; ?>
      <?php else: ?>
        <?php require __DIR__ . '/equide-formulaire.php'; ?>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
