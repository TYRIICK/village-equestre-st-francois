<?php
$photo = null;
foreach ($activities['pieces'] as $piece) {
    if ($piece['categorie'] === 'photo') {
        $photo = $piece;
        break;
    }
}
$pieceUrl = static fn(array $p): string => $equideUrl . '?piece=' . (int) $p['id'];
?>
<section class="coordination-panel" aria-labelledby="titre-documents">
  <h2 id="titre-documents">Photo et documents</h2>
  <?php if ($equide['passeport_note'] !== null): ?>
    <p>Information sur le passeport · <?= escape($equide['passeport_note']) ?></p>
  <?php endif; ?>
  <?php if ($photo): ?>
    <img src="<?= escape($pieceUrl($photo)) ?>" alt="Photo de <?= escape($title) ?>" width="240" style="max-width:100%;height:auto">
  <?php endif; ?>
  <?php if (!$activities['pieces']): ?><p>Aucun fichier joint à la fiche.</p><?php endif; ?>
  <ul class="coordination-list">
    <?php foreach ($activities['pieces'] as $piece): ?>
      <li><a href="<?= escape($pieceUrl($piece)) ?>"><?= escape(ucfirst($piece['categorie']) . ' · ' . $piece['nom_fichier']) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($equide['archive_le'] === null): ?>
    <details><summary>Joindre une photo ou un document</summary>
      <form method="post" action="<?= escape($equideUrl . '/modifier') ?>" enctype="multipart/form-data" class="coordination-form" data-fiche-form>
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="cle" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="action" value="piece">
        <input type="hidden" name="revision" value="<?= (int) $equide['revision'] ?>">
        <label>Type de pièce <select name="categorie"><option value="photo">Photo</option><option value="passeport">Passeport PDF</option><option value="document">Autre document PDF</option></select></label>
        <label>Fichier (4 Mio maximum) <input type="file" name="fichier" required accept="image/jpeg,image/png,image/webp,application/pdf"></label>
        <button type="submit" class="btn outline">Joindre le fichier</button>
        <p data-fiche-status role="status"></p>
      </form>
    </details>
  <?php endif; ?>
</section>
