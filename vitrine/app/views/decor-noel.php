<?php
$branches = [
    'top-start' => ['pin', 'gui'],
    'top-end' => ['cedre', 'eucalyptus'],
    'bottom-start' => ['herbes', 'houx'],
    'bottom-end' => ['eucalyptus', 'gui', 'pomme-de-pin'],
];
$ornaments = ['boule-carmin', 'boule-or', 'boule-ivoire', 'boule-cotelee'];
?>
<div class="noel-decor" aria-hidden="true">
  <?php foreach ($branches as $position => $motifs): ?>
    <div class="noel-branch noel-branch-<?= $position ?>" data-noel-branch="<?= $position ?>">
      <?php foreach ($motifs as $motif): ?>
        <img class="noel-motif-<?= $motif ?>" src="<?= escape(clientAsset('/assets/noel-' . $motif . '-motif.webp')) ?>"
             alt="" decoding="async">
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <img class="noel-guirlande" src="<?= escape(clientAsset('/assets/noel-guirlande.webp')) ?>"
       width="1000" height="334" alt="" decoding="async">
  <?php foreach ($ornaments as $motif): ?>
    <span class="noel-suspension noel-suspension-<?= $motif ?>">
      <img src="<?= escape(clientAsset('/assets/noel-' . $motif . '-motif.webp')) ?>" alt="" decoding="async">
    </span>
  <?php endforeach; ?>
</div>
