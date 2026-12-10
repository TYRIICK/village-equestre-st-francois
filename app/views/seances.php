<!doctype html>
<html lang="fr"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg"><link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/assets/coordination.css">
  <script defer src="/js/reprise-locale.js"></script>
</head><body class="coordination">
<a class="skip" href="#contenu">Aller au contenu</a>
<?php require __DIR__ . '/admin-header.php'; require __DIR__ . '/admin-navigation.php'; ?>
<main id="contenu" class="wrap coordination-main">
  <h1><?= escape($title) ?></h1>
  <?php if ($returnUrl): ?><a class="btn outline" href="<?= escape($returnUrl) ?>">Revenir à la vue précédente</a><?php endif; ?>
  <?php if ($notice): ?><p class="notice green" role="status"><?= escape($notice) ?></p><?php endif; ?>
  <?php if ($errors): ?><p role="alert" class="notice error-msg"><?= escape(implode(' ', $errors)) ?></p><?php endif; ?>
  <?php if ($collision): ?><p><a class="btn outline" href="/admin/seances?id=<?= (int)$collision ?>">Ouvrir la séance déjà enregistrée</a></p><?php endif; ?>
  <?php if ($other): ?>
    <section class="paper-panel coordination-panel"><h2>Version enregistrée <?= (int)$revision ?></h2>
      <dl class="coordination-details"><?php foreach (SEANCE_CHAMPS as $name => $label): ?>
        <div><dt><?= escape($label) ?></dt><dd><?= escape($other[$name] ?? 'À renseigner') ?></dd></div>
      <?php endforeach; ?></dl>
      <p>Comparez les valeurs enregistrées avec votre saisie ci-dessous avant de reprendre.</p>
    </section>
  <?php endif; ?>
  <?php if ($form): ?>
    <a class="btn outline" href="/admin/seances">Toutes les séances en préparation</a>
    <section class="paper-panel coordination-panel">
      <h2>Préparation interne</h2>
      <?php if ($fiche): ?>
        <p>Séance n° <?= (int)$id ?> · <span class="adm-badge" data-tone="neutral"><?= $fiche['archive_le'] ? 'Archivée' : 'Brouillon' ?></span></p>
        <?php $missing = seanceManques($fiche); if ($missing && !$fiche['archive_le']): ?>
          <p>À compléter · <?= escape(implode(', ', array_map(static fn($field) => SEANCE_POINTS_A_REVOIR[$field], $missing))) ?></p>
        <?php endif; ?>
      <?php endif; ?>
      <p>Les horaires envisagés sont exprimés en heure de Guadeloupe. La fiche reste en préparation.</p>
      <form method="post" action="<?= escape($formUrl) ?>" class="coordination-form" data-reprise-locale novalidate>
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="cle" value="<?= escape($key) ?>">
        <?php if ($fiche): ?><input type="hidden" name="revision" value="<?= (int)$revision ?>"><?php endif; ?>
        <div class="form-grid">
        <?php foreach (SEANCE_CHAMPS as $name => $label):
            $value = is_string($values[$name] ?? null) ? $values[$name] : '';
            $readonly = !empty($fiche['archive_le']) ? 'readonly' : ''; ?>
          <label><?= escape($label) ?>
            <?php if ($name === 'notes'): ?>
              <textarea name="notes" rows="3" maxlength="3000" <?= $readonly ?>><?= escape($value) ?></textarea>
            <?php else:
                $type = match($name) { 'date_prevue' => 'date', 'heure_debut','heure_fin' => 'time', default => 'text' };
                if ($errors && $value !== '' && seanceValiderPatch([$name => $value])[1]) $type = 'text'; ?>
              <input type="<?= $type ?>" name="<?= escape($name) ?>" value="<?= escape($value) ?>" maxlength="<?= $name === 'titre' ? 160 : 10 ?>" <?= $readonly ?>>
            <?php endif; ?>
          </label>
        <?php endforeach; ?>
        </div>
        <?php if (empty($fiche['archive_le']) && !$collision): ?>
          <div class="actions">
            <button type="submit" class="btn solid" name="action" value="enregistrer"><?= $other ? 'Enregistrer sur la version ' . (int)$revision : 'Enregistrer le brouillon' ?></button>
            <?php if ($fiche): ?><button type="submit" class="btn outline" name="action" value="archiver">Archiver la séance</button><?php endif; ?>
          </div>
        <?php endif; ?>
      </form>
    </section>
  <?php else: ?>
    <div class="actions"><a class="btn solid" href="/admin/seances?nouvelle=1">Préparer une séance</a>
      <a class="btn outline" href="<?= $archive ? '/admin/seances' : '/admin/seances?archives=1' ?>"><?= $archive ? 'Revenir aux brouillons' : 'Voir les archives' ?></a></div>
    <section class="paper-panel coordination-panel"><h2><?= $archive ? 'Séances archivées' : 'Brouillons' ?></h2>
      <?php if (!$rows): ?><p>Aucune séance dans cette liste.</p><?php endif; ?>
      <ul class="coordination-list">
        <?php foreach ($rows as $row): ?>
          <li><a class="coordination-row" href="/admin/seances?id=<?= (int)$row['id'] ?>">
            <strong><?= escape($row['titre'] ?? 'Séance n° ' . $row['id']) ?></strong>
            <span><?= escape($row['date_prevue'] ? implode('/', array_reverse(explode('-', $row['date_prevue']))) : 'Date à renseigner') ?>
            · <?= escape($row['heure_debut'] ?? 'Heure à renseigner') ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</main></body></html>
