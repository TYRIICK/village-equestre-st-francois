<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contacts · Le Haras de Saint-François</title><link rel="icon" href="/assets/marque.svg">
<link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/assets/coordination.css"></head>
<body class="coordination"><a class="skip" href="#contenu">Aller au contenu</a>
<?php require __DIR__ . '/admin-header.php'; require __DIR__ . '/admin-navigation.php'; ?>
<main id="contenu" class="wrap coordination-main">
<h1 data-adm-refresh><?= $fiche ? escape($fiche['nom'] ?? 'Contact n° ' . $id) : ($form ? 'Nouveau contact' : 'Contacts') ?></h1>
<?php if ($notice): ?><p class="notice green" role="status"><?= escape(trim($notice)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="notice error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>
<?php if ($dejaRecu): ?><a class="btn outline" href="/admin/contacts?id=<?= (int) $dejaRecu ?>">Ouvrir le contact déjà enregistré</a><?php endif; ?>
<?php if ($conflit): ?><section class="paper-panel coordination-panel"><h2>Version enregistrée <?= (int) $revision ?></h2>
  <dl class="coordination-details"><?php foreach (['nom'=>'Nom','telephone'=>'Téléphone','courriel'=>'Courriel'] as $champ=>$label): ?>
    <div><dt><?= $label ?></dt><dd><?= escape($conflit[$champ] ?? 'À renseigner') ?></dd></div><?php endforeach; ?></dl>
  <p>Comparez ces coordonnées avec votre saisie ci-dessous avant de l’enregistrer.</p></section><?php endif; ?>
<?php if ($form): ?>
  <a class="btn outline" href="/admin/contacts">Tous les contacts</a>
  <section class="paper-panel coordination-panel"><h2>Coordonnées</h2>
  <?php if ($fiche): ?><p data-adm-refresh>Contact n° <?= $id ?> · <span class="adm-badge" data-tone="<?= $fiche['archive_le'] ? 'neutral' : ($fiche['manques'] ? 'warning' : 'success') ?>"><?= $fiche['archive_le'] ? 'Archivé' : ($fiche['manques'] ? 'À compléter · ' . escape(implode(', ', $fiche['manques'])) : 'Coordonnées renseignées') ?></span></p><?php endif; ?>
  <form method="post" class="coordination-form" novalidate>
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="cle" value="<?= escape($cle) ?>">
    <?php if ($fiche): ?><input type="hidden" name="revision" value="<?= (int) ($method === 'POST' ? $revision : $fiche['revision']) ?>"><?php endif; ?>
    <?php foreach (['nom' => 'Nom', 'telephone' => 'Téléphone', 'courriel' => 'Courriel'] as $champ => $label): ?>
      <label><?= $label ?><input name="<?= $champ ?>" value="<?= escape(is_string($brouillon[$champ] ?? null) ? $brouillon[$champ] : '') ?>" <?= !empty($fiche['archive_le']) ? 'readonly' : '' ?>></label>
    <?php endforeach; ?>
    <?php if (empty($fiche['archive_le']) && !$dejaRecu): ?><div class="actions">
      <button class="btn solid" name="action" value="enregistrer"><?= $conflit ? 'Enregistrer sur la version ' . (int) $revision : 'Enregistrer le contact' ?></button>
      <?php if ($fiche): ?><button class="btn outline" name="action" value="archiver">Archiver le contact</button><?php endif; ?>
    </div><?php endif; ?>
  </form></section>
<?php else: ?>
  <a class="btn solid" href="/admin/contacts?nouveau=1">Créer un contact</a>
  <a class="btn outline" href="<?= $archives ? '/admin/contacts' : '/admin/contacts?archives=1' ?>"><?= $archives ? 'Contacts actifs' : 'Consulter les archives' ?></a>
  <section class="paper-panel coordination-panel" data-adm-refresh><h2><?= $archives ? 'Contacts archivés' : 'Répertoire' ?></h2>
  <?php if (!$contacts): ?><p>Aucun contact enregistré.</p><?php else: ?><ul class="coordination-list">
  <?php foreach ($contacts as $row): ?><li><a href="/admin/contacts?id=<?= (int) $row['id'] ?>"><?= escape($row['nom'] ?? 'Contact n° ' . $row['id']) ?></a>
    · <?= escape($row['telephone'] ?? $row['courriel'] ?? 'Coordonnées à compléter') ?></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php endif; ?>
</main></body></html>
