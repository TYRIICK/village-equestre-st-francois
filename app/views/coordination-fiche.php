<?php
$type = $isCollaborator ? 'Fiche collaborateur' : 'Fiche équipement';
$displayName = $isCollaborator ? ficheLibelle('collaborateur', $resource) : $resource['nom'];
$link = static fn (string $section, array $query = []): string => adminContextUrl(
    $root . $section . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986)), $location
);
$statusLabels = COORDINATION_STATUTS;
$eventLabels = COORDINATION_EVENEMENTS;
$displayDate = static function (string $value): string {
    if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $date)) {
        return "$date[3]/$date[2]/$date[1]";
    }
    $instant = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
    return $instant === false
        ? $value
        : $instant->setTimezone(new DateTimeZone('America/Guadeloupe'))->format('d/m/Y à H\hi');
};
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($displayName) ?> · <?= escape($type) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
  <link rel="stylesheet" href="/assets/coordination.css">
  <?php if ($isCollaborator): ?><script src="/js/fiches-progressives.js" defer></script><?php endif; ?>
</head>
<body class="bg-sable text-canopee font-sans coordination">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <?php require __DIR__ . '/admin-header.php'; ?>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" class="wrap coordination-main" <?= $isCollaborator ? 'data-fiche-page' : '' ?>>
    <div class="eyebrow"><i></i><?= escape($type) ?></div>
    <h1 data-adm-refresh><?= escape($displayName) ?></h1>
    <?php if ($isCollaborator): ?><p data-adm-refresh><span class="adm-badge" data-tone="<?= escape(ficheTonalite($resource)) ?>"><?= escape(ficheEtat($resource)) ?></span></p><?php endif; ?>
    <?php if ($notice !== ''): ?><p class="notice <?= $saisie ? 'error-msg' : 'green' ?>" role="<?= $saisie ? 'alert' : 'status' ?>"><?= escape($notice) ?></p><?php endif; ?>
    <div class="actions">
      <a class="btn outline" href="<?= escape($back) ?>">Retour</a>
      <?php if ($isCollaborator): ?>
        <a class="btn solid" href="<?= escape($link('agenda', ['collaborateur_id' => $id])) ?>">Voir son agenda</a>
        <?php if ($resource['username'] === null && $resource['archive_le'] === null): ?>
          <a class="btn outline" href="<?= escape($link('equipe', ['collaborateur_id' => $id]) . '#creer-acces') ?>">Créer son accès</a>
        <?php endif; ?>
      <?php else: ?>
        <a class="btn solid" href="<?= escape($link('signalement', ['ressource' => 'equipement:' . $id])) ?>">Signaler un problème</a>
        <a class="btn outline" href="<?= escape($link('historique', ['ressource' => 'equipement:' . $id])) ?>">Ouvrir l’historique</a>
      <?php endif; ?>
    </div>

    <section class="paper-panel coordination-panel" aria-labelledby="titre-informations">
      <h2 id="titre-informations"><?= $isCollaborator ? 'Profil et compte local' : 'Informations de l’équipement' ?></h2>
      <dl class="coordination-details" data-adm-refresh>
        <?php if ($isCollaborator): ?>
          <div><dt>Fonction</dt><dd><?= escape(($resource['fonction'] ?? '') === '' ? 'Non renseignée' : $resource['fonction']) ?></dd></div>
          <div><dt>Responsabilités</dt><dd class="coordination-text"><?= escape(($resource['responsabilites'] ?? '') === '' ? 'Non renseignées' : $resource['responsabilites']) ?></dd></div>
          <div>
            <dt>Compte de connexion</dt>
            <dd>
              <?php if ($resource['username'] === null): ?>
                Aucun compte associé
              <?php else: ?>
                <?= escape($resource['username']) ?> · <?= (int) $resource['actif'] === 1 ? 'Actif' : 'Désactivé' ?>
              <?php endif; ?>
            </dd>
          </div>
        <?php else: ?>
          <div><dt>Emplacement renseigné</dt><dd><?= escape(($resource['emplacement'] ?? '') === '' ? 'Non renseigné' : $resource['emplacement']) ?></dd></div>
        <?php endif; ?>
      </dl>
      <?php if (!$isCollaborator): ?>
        <h3>Zones liées sur le plan</h3>
        <?php if ($zones === []): ?>
          <p class="plain-empty">Aucune zone liée à cet équipement.</p>
        <?php else: ?>
          <ul class="coordination-list">
            <?php foreach ($zones as $zone): ?>
              <?php $zoneUrl = adminContextUrl('/admin/vue-haras?zone=' . (int) $zone['id'], $location); ?>
              <li><a class="coordination-row" href="<?= escape($zoneUrl) ?>"><?= escape($zone['nom']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <?php if ($isCollaborator && $resource['archive_le'] === null): ?>
      <section id="completer" class="paper-panel coordination-panel">
        <h2>Compléter la fiche</h2>
        <form method="post" action="/admin/coordination/equipe" data-fiche-form class="coordination-form">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <input type="hidden" name="action" value="modifier_collaborateur">
          <input type="hidden" name="cle" value="<?= bin2hex(random_bytes(16)) ?>">
          <input type="hidden" name="id" value="<?= (int) $id ?>">
          <input type="hidden" name="revision" value="<?= (int) $resource['revision'] ?>">
          <label>Nom <input name="nom" maxlength="120" value="<?= escape($formValues['nom'] ?? '') ?>"></label>
          <label>Fonction <input name="fonction" maxlength="120" value="<?= escape($formValues['fonction'] ?? '') ?>"></label>
          <label>Responsabilités <textarea name="responsabilites" rows="3" maxlength="2000"><?= escape($formValues['responsabilites'] ?? '') ?></textarea></label>
          <label>Suivi de la fiche <select name="a_completer"><option value="1" <?= $formValues['a_completer'] ? 'selected' : '' ?>>À compléter</option><option value="0" <?= !$formValues['a_completer'] ? 'selected' : '' ?>>Renseignée</option></select></label>
          <button type="submit" class="btn solid">Enregistrer les modifications</button>
          <p data-fiche-status role="status"></p>
        </form>
        <?php $archiveAction = '/admin/coordination/equipe'; require __DIR__ . '/fiche-archiver.php'; ?>
      </section>
    <?php endif; ?>
    <?php if (!$isCollaborator): ?>
      <section class="paper-panel coordination-panel" aria-labelledby="titre-signalements">
        <h2 id="titre-signalements">Signalements</h2>
        <?php if ($signals === []): ?>
          <p class="plain-empty">Aucun signalement enregistré pour cet équipement.</p>
        <?php else: ?>
          <ul class="coordination-list">
            <?php foreach ($signals as $signal): ?>
              <li class="box coordination-record">
                <p class="coordination-text"><?= escape($signal['details']) ?></p>
                <p class="coordination-meta"><?= escape($signal['auteur']) ?> · <time datetime="<?= escape($signal['cree_le']) ?>"><?= escape($displayDate($signal['cree_le'])) ?></time></p>
                <div class="actions"><a class="btn outline" href="<?= escape($link('tache', ['id' => (int) $signal['id']])) ?>">Créer une tâche</a></div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="paper-panel coordination-panel" aria-labelledby="titre-taches">
      <h2 id="titre-taches"><?= $isCollaborator ? 'Tâches affectées' : 'Tâches liées' ?></h2>
      <?php if ($tasks === []): ?>
        <p class="plain-empty"><?= $isCollaborator ? 'Aucune tâche affectée à ce collaborateur.' : 'Aucune tâche liée à cet équipement.' ?></p>
      <?php else: ?>
        <ul class="coordination-list">
          <?php foreach ($tasks as $task): ?>
            <li>
              <a class="coordination-row" href="<?= escape($link('tache', ['suivi' => (int) $task['id']])) ?>">
                <div class="coordination-row-main">
                  <strong><?= escape($task['titre']) ?></strong>
                  <span><?= escape($isCollaborator ? ($task['ressource_nom'] ?? 'Sans ressource liée') : ($task['collaborateur_nom'] ?? 'Sans responsable')) ?></span>
                </div>
                <div class="coordination-row-meta">
                  <span class="coordination-status" data-status="<?= escape($task['statut']) ?>"><?= escape($statusLabels[$task['statut']]) ?></span>
                  <time datetime="<?= escape($task['echeance']) ?>"><?= escape($displayDate($task['echeance'])) ?></time>
                </div>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="paper-panel coordination-panel" aria-labelledby="titre-historique">
      <h2 id="titre-historique">Historique des tâches</h2>
      <?php if ($history === []): ?>
        <p class="plain-empty">Aucun événement enregistré pour cette fiche.</p>
      <?php else: ?>
        <ol class="coordination-list">
          <?php foreach ($history as $event): ?>
            <li class="box coordination-record">
              <div class="coordination-record-head">
                <a class="btn outline" href="<?= escape($link('tache', ['suivi' => (int) $event['tache_id']])) ?>"><?= escape($event['titre'] ?? 'Tâche n° ' . $event['tache_id']) ?></a>
                <span class="coordination-status" data-status="<?= escape($event['statut']) ?>"><?= escape($statusLabels[$event['statut']]) ?></span>
              </div>
              <p class="coordination-meta"><?= escape($eventLabels[$event['type']]) ?> · <?= escape($event['auteur']) ?> · <time datetime="<?= escape($event['cree_le']) ?>"><?= escape($displayDate($event['cree_le'])) ?></time></p>
              <?php foreach (['motif_blocage' => 'Motif de blocage', 'compte_rendu' => 'Compte rendu', 'commentaire' => 'Commentaire'] as $field => $label): ?>
                <?php if ($event[$field] !== null && $event[$field] !== ''): ?>
                  <p class="coordination-text"><strong><?= escape($label) ?></strong><br><?= escape($event[$field]) ?></p>
                <?php endif; ?>
              <?php endforeach; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
