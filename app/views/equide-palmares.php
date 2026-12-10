<section class="coordination-panel" aria-labelledby="titre-palmares">
  <h2 id="titre-palmares">Palmarès</h2>
  <?php if ($equide['palmares'] !== null): ?><p class="coordination-text"><?= escape($equide['palmares']) ?></p><?php endif; ?>
  <?php if (!$activities['palmares'] && $equide['palmares'] === null): ?><p>Aucun résultat renseigné.</p><?php endif; ?>
  <ul class="coordination-list">
    <?php foreach ($activities['palmares'] as $resultat): ?>
      <li><strong><?= escape($resultat['evenement'] ?? 'Événement à préciser') ?></strong>
        · <?= escape($resultat['date_evenement'] ?? 'Date à préciser') ?>
        · <?= escape($resultat['resultat'] ?? 'Résultat à préciser') ?></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($equide['archive_le'] === null): ?>
    <details><summary>Ajouter au palmarès</summary>
      <form method="post" action="<?= escape($equideUrl . '/modifier') ?>" class="coordination-form form-grid" data-fiche-form>
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <input type="hidden" name="cle" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="action" value="palmares">
        <input type="hidden" name="revision" value="<?= (int) $equide['revision'] ?>">
        <label>Événement <input name="evenement" maxlength="240"></label>
        <label>Date <input name="date_evenement" type="date"></label>
        <label>Résultat <input name="resultat" maxlength="600"></label>
        <button type="submit" class="btn outline">Enregistrer le résultat</button>
        <p data-fiche-status role="status"></p>
      </form>
    </details>
  <?php endif; ?>
</section>
