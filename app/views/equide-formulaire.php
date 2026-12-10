<?php
$revision = (int) ($equide['revision'] ?? 1);
$editAction = adminContextUrl($equideUrl === null ? $newEquideUrl : $equideUrl . '/modifier', $returnUrl);
?>
<form action="<?= escape($editAction) ?>" method="post" enctype="multipart/form-data" class="coordination-form" data-fiche-form>
  <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
  <input type="hidden" name="cle" value="<?= bin2hex(random_bytes(16)) ?>">
  <input type="hidden" name="revision" value="<?= $revision ?>">
  <label>Nom <input name="nom" maxlength="120" value="<?= escape($equide['nom'] ?? '') ?>"></label>
  <label>Photo (facultative, 4 Mio maximum) <input name="photo" type="file" accept="image/jpeg,image/png,image/webp"></label>
  <details <?= $errors ? 'open' : '' ?>>
    <summary>Informations complémentaires</summary>
    <div class="form-grid">
      <label>Type d’équidé <input name="type_equide" maxlength="80" value="<?= escape($equide['type_equide'] ?? '') ?>"></label>
      <label>Référence d’identification <input name="reference_identification" maxlength="120" value="<?= escape($equide['reference_identification'] ?? '') ?>"></label>
      <label>Poids de la monture (kg) <input name="poids_kg" inputmode="decimal" value="<?= escape((string) ($equide['poids_kg'] ?? '')) ?>"></label>
      <label>Date du poids <input type="date" name="poids_reference" value="<?= escape($equide['poids_reference'] ?? '') ?>"></label>
      <label>Date de naissance connue <input type="date" name="date_naissance" value="<?= escape($equide['date_naissance'] ?? '') ?>"></label>
      <label>Âge déclaré ou estimé (années) <input name="age_declare" type="number" step="1" min="0" value="<?= escape((string) ($equide['age_declare'] ?? '')) ?>"></label>
      <label>Précision de l’âge <select name="age_precision">
        <option value="">À renseigner</option>
        <?php foreach (['declare'=>'Déclaré', 'estime'=>'Estimé'] as $code => $label): ?>
          <option value="<?= escape($code) ?>" <?= ($equide['age_precision'] ?? null) === $code ? 'selected' : '' ?>><?= escape($label) ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Date de référence de cet âge <input type="date" name="age_reference" value="<?= escape($equide['age_reference'] ?? '') ?>"><small>Par défaut, le jour de la saisie.</small></label>
      <label class="span-all">Palmarès <textarea name="palmares" maxlength="4000" rows="3" placeholder="Événement, date, catégorie et résultat connus"><?= escape($equide['palmares'] ?? '') ?></textarea></label>
      <label>État déclaré <select name="disponibilite">
        <option value="">À renseigner</option>
        <?php foreach (REGISTRE_DISPONIBILITES as $code => $label): ?>
          <option value="<?= escape($code) ?>" <?= ($equide['disponibilite'] ?? null) === $code ? 'selected' : '' ?>><?= escape($label) ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Date de l’observation <input type="date" name="disponibilite_le" value="<?= escape($equide['disponibilite_le'] ?? '') ?>"></label>
      <label class="span-all">Motifs déclarés <textarea name="motif_disponibilite" rows="2" maxlength="600"><?= escape($equide['motif_disponibilite'] ?? '') ?></textarea></label>
      <label class="span-all">Information sur le passeport <textarea name="passeport_note" rows="2" maxlength="600"><?= escape($equide['passeport_note'] ?? '') ?></textarea></label>
    </div>
  </details>
  <?php if ($equideUrl !== null): ?>
    <label>Suivi de la fiche
      <select name="a_completer"><option value="1" <?= $equide['a_completer'] ? 'selected' : '' ?>>À compléter</option><option value="0" <?= !$equide['a_completer'] ? 'selected' : '' ?>>Renseignée</option></select>
    </label>
  <?php endif; ?>
  <div class="actions">
    <a class="btn outline" href="<?= escape($equideUrl === null ? ($returnUrl ?: $registryUrl) : adminContextUrl($equideUrl, $returnUrl)) ?>">Annuler</a>
    <button type="submit" class="btn solid">Enregistrer la monture</button>
  </div>
  <p data-fiche-status role="status"></p>
</form>
