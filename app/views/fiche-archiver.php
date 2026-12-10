<?php if (empty($resource['archive_le'])): ?>
  <details><summary>Archiver la fiche</summary>
    <form method="post" action="<?= escape($archiveAction) ?>" class="coordination-form" data-fiche-form>
      <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
      <input type="hidden" name="cle" value="<?= bin2hex(random_bytes(16)) ?>">
      <input type="hidden" name="action" value="<?= $archiveAction === '/admin/coordination/equipe' ? 'archiver_collaborateur' : 'archiver' ?>">
      <input type="hidden" name="revision" value="<?= (int) $resource['revision'] ?>">
      <input type="hidden" name="id" value="<?= (int) $resource['id'] ?>">
      <p>La fiche restera consultable dans les archives, avec son historique.</p>
      <button class="btn outline" type="submit">Confirmer l’archivage</button>
      <p data-fiche-status role="status"></p>
    </form>
  </details>
<?php endif; ?>
