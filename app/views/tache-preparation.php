<section class="paper-panel coordination-panel">
  <h2><?= escape($task['titre'] ?? ($task ? 'Tâche n° ' . $task['id'] : 'Saisir une tâche')) ?></h2>
  <?php if (($task['preparation'] ?? '') === 'archivee'): ?>
    <p class="notice">Tâche archivée</p>
    <p><?= escape($task['consignes'] ?? 'Consignes à préciser') ?></p>
  <?php else: ?>
    <p>Enregistrez les éléments connus. La planification requiert un titre, des consignes et une échéance.</p>
    <form class="coordination-form form-grid" method="post" data-reprise-locale
          action="<?= escape($url('tache', $task ? ['suivi' => $task['id']] : [])) ?>">
      <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
      <input type="hidden" name="cle" value="<?= escape($field('cle', $data['cle'])) ?>">
      <?php if ($task): ?><input type="hidden" name="revision" value="<?= escape($field('revision', $task['revision'])) ?>"><?php endif; ?>
      <label>Titre <input name="titre" maxlength="160" value="<?= escape($field('titre', $task['titre'] ?? '')) ?>"></label>
      <label>Domaine <select name="domaine">
        <option value="">À renseigner</option>
        <?php foreach (REGISTRE_DOMAINES_TACHE as $code => $label): ?>
          <option value="<?= escape($code) ?>" <?= $code === $field('domaine', $task['domaine'] ?? '') ? 'selected' : '' ?>><?= escape($label) ?></option>
        <?php endforeach; ?>
      </select></label>
      <label>Échéance <input type="date" name="echeance" value="<?= escape($field('echeance', $task['echeance'] ?? '')) ?>"></label>
      <label>Responsable proposé <select name="collaborateur_id"><?php $collaboratorOptions($data['collaborateurs'], $field('collaborateur_id', $task['collaborateur_id'] ?? '')); ?></select></label>
      <label>Priorité <input name="priorite" maxlength="80" value="<?= escape($field('priorite', $task['priorite'] ?? '')) ?>"></label>
      <label class="span-all">Consignes <textarea name="consignes" rows="3" maxlength="3000"><?= escape($field('consignes', $task['consignes'] ?? '')) ?></textarea></label>
      <div class="actions span-all">
        <?php if ($task && (int) $field('revision', $task['revision']) !== (int) $task['revision']): ?>
          <div class="notice">
            <strong>Version enregistrée n° <?= (int) $task['revision'] ?></strong>
            <dl class="coordination-details">
              <?php foreach (['titre'=>'Titre','consignes'=>'Consignes','echeance'=>'Échéance','priorite'=>'Priorité','domaine'=>'Domaine','collaborateur_nom'=>'Responsable'] as $name => $label): ?>
                <div><dt><?= escape($label) ?></dt><dd><?= escape((string) ($task[$name] ?? 'À renseigner')) ?></dd></div>
              <?php endforeach; ?>
            </dl>
            <button class="btn outline" name="reprendre_preparation" value="<?= (int) $task['revision'] ?>">Enregistrer ma correction sur cette version</button>
          </div>
        <?php else: ?>
        <button class="btn solid" name="action" value="<?= $task ? 'completer' : 'capturer' ?>">Enregistrer la préparation</button>
        <?php if ($task): ?>
          <button class="btn outline" name="action" value="planifier">Planifier la tâche</button>
          <button class="btn outline" name="action" value="archiver">Archiver la tâche</button>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </form>
  <?php endif; ?>
  <?php if ($task): $eventList($data['historique'] ?? []); endif; ?>
</section>
