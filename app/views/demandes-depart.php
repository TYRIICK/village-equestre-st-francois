<?php
$departId = $record['depart_id'] ?? null;
$targets = $data['cibles_depart'] ?? [];
if (!$departId && !$targets) {
    return;
}
$actionUrl = $url('fiche', $recordId);
$departureFields = static function (string $action) use ($data, $record): void { ?>
  <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
  <input type="hidden" name="action" value="<?= escape($action) ?>">
  <input type="hidden" name="cle" value="<?= escape($data['cle_depart']) ?>">
  <input type="hidden" name="revision" value="<?= (int) $record['revision'] ?>">
<?php };
?>
<section class="paper-panel coordination-panel" aria-labelledby="titre-depart">
  <h2 id="titre-depart"><?= $departId ? 'Départ commun n° ' . (int) $departId : 'Regrouper des demandes sur un départ' ?></h2>
  <?php if ($departId): ?>
    <p>Cette demande est rattachée au départ commun. Elle conserve sa fiche et son état provisoire.</p>
    <?php if ($canWrite): ?>
      <form method="post" action="<?= escape($actionUrl) ?>">
        <?php $departureFields('quitter_depart'); ?>
        <button class="btn outline" type="submit">Détacher cette demande du départ</button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($canWrite && $targets): ?>
    <form method="post" action="<?= escape($actionUrl) ?>" class="coordination-form">
      <?php $departureFields('regrouper'); ?>
      <label for="cible-depart">Même activité, même date et même heure
        <select name="cible" id="cible-depart" required>
          <option value="">Choisir une demande ou un départ</option>
          <?php foreach ($targets as $target):
              $key = $target['id'] . ':' . $target['revision']; ?>
            <option value="<?= escape($key) ?>" <?= ($data['valeurs']['cible'] ?? '') === $key ? 'selected' : '' ?>>
              <?= $target['depart_id'] ? 'Départ commun n° ' . (int) $target['depart_id'] . ' · ' : '' ?>Demande n° <?= (int) $target['id'] ?> · <?= escape($target['contact_nom'] ?? 'Contact à renseigner') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if ($record['activite'] === 'balade_main'): ?>
        <p>Vérifiez les binômes de chaque dossier avec l’équipe. Chaque adulte mène un seul poney sur ce départ.</p>
      <?php endif; ?>
      <label class="demandes-availability">
        <input type="checkbox" name="equipe_verifiee" value="1" required>
        L’équipe a indiqué sa disponibilité pour ce regroupement.
      </label>
      <button class="btn solid" type="submit">Regrouper sur le même départ</button>
    </form>
  <?php endif; ?>
</section>
