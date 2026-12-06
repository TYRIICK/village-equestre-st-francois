<?php
$pages = [
    'aujourd-hui' => 'Aujourd’hui',
    'mon-travail' => 'Mon travail',
    'agenda' => 'Agenda',
    'equipe' => 'Équipe',
    'equipements' => 'Équipements',
    'signalement' => 'Signaler',
    'tache' => 'Tâche',
    'historique' => 'Historique',
];
$statusLabels = [
    'a_faire' => 'À faire',
    'en_cours' => 'En cours',
    'bloquee' => 'Bloquée',
    'terminee' => 'Terminée',
];
$eventLabels = ['creation' => 'Création', 'affectation' => 'Affectation', 'avancement' => 'Avancement'];
$values = $data['values'] ?? [];
$url = static function (string $section, array $query = []): string {
    return '/admin/coordination/' . $section . ($query === [] ? '' : '?' . http_build_query($query));
};
$field = static function (string $name, mixed $fallback = '') use ($values): string {
    $value = $values[$name] ?? $fallback;
    return is_scalar($value) ? (string) $value : '';
};
$resourceRef = static function (array $row): string {
    if (isset($row['ressource_type'])) {
        return $row['ressource_type'] . ':' . ($row['ressource_id'] ?? $row['id']);
    }
    return is_string($row['ressource'] ?? null) ? $row['ressource'] : '';
};
$resourceName = static fn (array $row): string => $row['ressource_nom'] ?? $row['ressource_libelle'] ?? $row['nom'] ?? 'Ressource';
$displayDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return 'Sans échéance';
    }
    if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts)) {
        return "$parts[3]/$parts[2]/$parts[1]";
    }
    $instant = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
    return $instant === false
        ? $value
        : $instant->setTimezone(new DateTimeZone('America/Guadeloupe'))->format('d/m/Y à H:i');
};
$formFields = static function (string $action) use ($data): void { ?>
  <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
  <input type="hidden" name="action" value="<?= escape($action) ?>">
  <input type="hidden" name="cle" value="<?= escape((string) ($data['cle'] ?? '')) ?>">
<?php };
$collaboratorOptions = static function (array $people, string $selected): void { ?>
  <option value="">Sans responsable</option>
  <?php foreach ($people as $person): ?>
    <option value="<?= (int) $person['id'] ?>" <?= (string) $person['id'] === $selected ? 'selected' : '' ?>>
      <?= escape($person['nom']) ?>
    </option>
  <?php endforeach; ?>
<?php };
$taskList = static function (array $tasks, string $empty) use ($url, $statusLabels, $displayDate, $resourceName): void {
    if ($tasks === []): ?>
    <p class="plain-empty"><?= escape($empty) ?></p>
    <?php else: ?>
    <ul class="coordination-list">
      <?php foreach ($tasks as $task): ?>
        <li>
          <a class="coordination-row" href="<?= escape($url('tache', ['suivi' => (int) $task['id']])) ?>">
            <div class="coordination-row-main">
              <strong><?= escape($task['titre']) ?></strong>
              <span><?= escape($resourceName($task)) ?> · <?= escape($task['collaborateur_nom'] ?? 'Sans responsable') ?></span>
            </div>
            <div class="coordination-row-meta">
              <span class="coordination-status" data-status="<?= escape($task['statut']) ?>"><?= escape($statusLabels[$task['statut']] ?? $task['statut']) ?></span>
              <span><?= escape($displayDate($task['echeance'] ?? null)) ?></span>
            </div>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif;
};
$signalList = static function (array $signals, string $empty) use ($isAdmin, $url, $displayDate, $resourceRef, $resourceName): void {
    if ($signals === []): ?>
    <p class="plain-empty"><?= escape($empty) ?></p>
    <?php else: ?>
    <ul class="coordination-list">
      <?php foreach ($signals as $signal): ?>
        <li class="box coordination-record">
          <div class="coordination-record-head">
            <strong><?= escape($resourceName($signal)) ?></strong>
            <span class="coordination-meta"><?= escape($signal['auteur'] ?? '') ?> · <?= escape($displayDate($signal['cree_le'] ?? null)) ?></span>
          </div>
          <p class="coordination-text"><?= escape($signal['details'] ?? '') ?></p>
          <?php if ($isAdmin): ?>
            <div class="actions">
              <a class="btn outline" href="<?= escape($url('tache', ['id' => (int) $signal['id']])) ?>">Créer une tâche</a>
              <?php if ($resourceRef($signal) !== ''): ?>
                <a class="btn outline" href="<?= escape($url('historique', ['ressource' => $resourceRef($signal)])) ?>">Historique de la ressource</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif;
};
$eventList = static function (array $events) use ($displayDate, $statusLabels, $eventLabels, $url): void { ?>
  <?php if ($events === []): ?>
    <p class="plain-empty">Aucun événement enregistré.</p>
  <?php else: ?>
    <ol class="coordination-list coordination-timeline">
      <?php foreach ($events as $event): ?>
        <li class="box coordination-record">
          <div class="coordination-record-head">
            <strong><?= escape($eventLabels[$event['type']] ?? $event['type']) ?><?= isset($event['titre']) ? ' · ' . escape($event['titre']) : '' ?></strong>
            <span class="coordination-meta"><?= escape($event['auteur']) ?> · <?= escape($displayDate($event['cree_le'])) ?></span>
          </div>
          <?php if (isset($event['statut'])): ?><p>Statut <?= escape($statusLabels[$event['statut']] ?? $event['statut']) ?></p><?php endif; ?>
          <?php if (isset($event['collaborateur_nom'])): ?><p>Responsable <?= escape($event['collaborateur_nom']) ?></p><?php endif; ?>
          <?php if (!empty($event['motif_blocage'])): ?><p class="coordination-text"><?= escape($event['motif_blocage']) ?></p><?php endif; ?>
          <?php if (!empty($event['compte_rendu'])): ?><p class="coordination-text"><?= escape($event['compte_rendu']) ?></p><?php endif; ?>
          <?php if (!empty($event['commentaire'])): ?><p class="coordination-text"><?= escape($event['commentaire']) ?></p><?php endif; ?>
          <?php if (isset($event['tache_id'])): ?>
            <a class="btn outline" href="<?= escape($url('tache', ['suivi' => (int) $event['tache_id']])) ?>">Ouvrir la tâche</a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif;
};
$navigation = $isAdmin
    ? ['aujourd-hui', 'mon-travail', 'agenda', 'equipe', 'equipements', 'signalement']
    : ['mon-travail', 'agenda', 'signalement'];
$title = $pages[$page];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
  <link rel="stylesheet" href="/assets/coordination.css">
</head>
<body class="bg-sable text-canopee font-sans coordination">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <header class="mast">
    <div class="wrap mast-inner">
      <a class="brand" href="<?= escape($isAdmin ? '/admin' : $url('mon-travail')) ?>">
        <img class="brand-mark" src="/assets/marque.svg" alt="">
        <span><b>Le Haras</b><small>SAINT-FRANÇOIS</small></span>
      </a>
      <div class="coordination-account">
        <span class="coordination-meta"><?= escape($user['username']) ?></span>
        <form action="/admin/deconnexion" method="post">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <button class="btn outline" type="submit">Se déconnecter</button>
        </form>
      </div>
    </div>
  </header>
  <nav class="wrap coordination-nav" aria-label="Coordination">
    <?php foreach ($navigation as $item): ?>
      <a class="btn <?= $page === $item ? 'solid' : 'outline' ?>" href="<?= escape($url($item)) ?>"
          <?= $page === $item ? 'aria-current="page"' : '' ?>><?= escape($pages[$item]) ?></a>
    <?php endforeach; ?>
    <?php if ($isAdmin): ?><a class="btn outline" href="/admin/montures">Montures</a><?php endif; ?>
  </nav>
  <main id="contenu" class="wrap coordination-main">
    <h1><?= escape($title) ?></h1>
    <?php if ($notice !== ''): ?><p class="notice green" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>

    <?php if ($page === 'aujourd-hui'): ?>
      <?php
      $today = $data['date'] ?? date('Y-m-d');
      $tasks = $data['taches'] ?? [];
      $active = array_filter($tasks, static fn (array $task): bool => $task['statut'] !== 'terminee');
      $sections = [
          'Échéances du jour' => array_filter($active, static fn (array $task): bool => ($task['echeance'] ?? null) === $today),
          'Sans responsable' => array_filter($active, static fn (array $task): bool => empty($task['collaborateur_id'])),
          'Échéances dépassées' => array_filter($active, static fn (array $task): bool => !empty($task['echeance']) && $task['echeance'] < $today),
          'Blocages' => array_filter($active, static fn (array $task): bool => $task['statut'] === 'bloquee'),
          'Résultats et comptes rendus' => array_filter($tasks, static fn (array $task): bool => $task['statut'] === 'terminee' || !empty($task['compte_rendu'])),
      ];
      ?>
      <p class="coordination-meta"><?= escape($displayDate($today)) ?></p>
      <section class="paper-panel coordination-panel" aria-labelledby="signals-today">
        <div class="coordination-record-head">
          <h2 id="signals-today">Signalements à traiter</h2>
          <a class="btn outline" href="/admin/vue-haras">Vue du haras</a>
          <a class="btn solid" href="<?= escape($url('signalement')) ?>">Signaler un fait</a>
        </div>
        <?php $signalList(array_filter($data['signalements'] ?? [], static fn (array $signal): bool => empty($signal['nb_taches'])), 'Aucun signalement en attente de tâche.'); ?>
      </section>
      <div class="coordination-grid">
        <?php if (array_key_exists('collaborateurs', $data)): ?>
          <section class="paper-panel coordination-panel">
            <h2>Équipe</h2>
            <?php if ($data['collaborateurs'] === []): ?>
              <p class="plain-empty">Aucun collaborateur enregistré.</p>
            <?php else: ?>
              <ul class="coordination-list">
                <?php foreach ($data['collaborateurs'] as $person): ?>
                  <li class="box coordination-record">
                    <div class="coordination-record-head">
                      <strong><?= escape($person['nom']) ?></strong>
                      <?php if (isset($person['nb_taches_ouvertes'])): ?>
                        <?php $openCount = (int) $person['nb_taches_ouvertes']; ?>
                        <span class="coordination-meta"><?= $openCount ?> <?= $openCount > 1 ? 'tâches ouvertes' : 'tâche ouverte' ?></span>
                      <?php endif; ?>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <div class="actions">
              <a class="btn outline" href="<?= escape($url('equipe')) ?>">Voir l’équipe</a>
              <a class="btn outline" href="<?= escape($url('agenda')) ?>">Voir les prochaines échéances</a>
            </div>
          </section>
        <?php endif; ?>
        <?php foreach ($sections as $sectionTitle => $items): ?>
          <section class="paper-panel coordination-panel">
            <h2><?= escape($sectionTitle) ?></h2>
            <?php $taskList($items, 'Aucune tâche dans cette rubrique.'); ?>
          </section>
        <?php endforeach; ?>
        <section class="paper-panel coordination-panel">
          <h2>Activités, disponibilités et validations</h2>
          <p class="plain-empty">Indicateurs indisponibles pour ce lot.</p>
          <a class="btn outline" href="<?= escape($url('equipe')) ?>">Voir les affectations de tâches</a>
        </section>
      </div>

    <?php elseif ($page === 'mon-travail' || $page === 'agenda'): ?>
      <section class="paper-panel coordination-panel">
        <?php if ($page === 'agenda'): ?>
          <form method="get" action="<?= escape($url('agenda')) ?>" class="coordination-filter form-grid">
            <label>Du <input type="date" name="date_debut" value="<?= escape((string) ($data['date_debut'] ?? '')) ?>"></label>
            <label>Au <input type="date" name="date_fin" value="<?= escape((string) ($data['date_fin'] ?? '')) ?>"></label>
            <div class="actions span-all">
              <button class="btn solid" type="submit">Afficher la période</button>
              <a class="btn outline" href="<?= escape($url('agenda')) ?>">7 prochains jours</a>
            </div>
          </form>
          <h2>Échéances des tâches</h2>
        <?php else: ?>
          <h2>Tâches qui vous sont affectées</h2>
        <?php endif; ?>
        <?php $taskList($data['taches'] ?? [], $page === 'agenda' ? 'Aucune échéance pour cette période.' : 'Aucune tâche affectée à ce compte.'); ?>
      </section>

    <?php elseif ($page === 'equipe'): ?>
      <?php $people = $data['collaborateurs'] ?? []; ?>
      <section class="paper-panel coordination-panel">
        <h2>Fiches et répartition du travail</h2>
        <?php if ($people === []): ?><p class="plain-empty">Ajoutez une fiche pour affecter du travail ou créer un accès.</p><?php endif; ?>
        <ul class="coordination-list">
          <?php foreach ($people as $person): ?>
            <li class="box coordination-record">
              <div class="coordination-record-head">
                <strong><?= escape($person['nom']) ?></strong>
                <span class="coordination-meta"><?= escape($person['fonction'] ?? '') ?></span>
              </div>
              <?php if (!empty($person['responsabilites'])): ?><p class="coordination-text"><?= escape($person['responsabilites']) ?></p><?php endif; ?>
              <p>Accès <?= escape($person['username'] ?? 'Non lié') ?></p>
              <?php
              $assigned = array_filter($data['taches'] ?? [], static fn (array $task): bool =>
                  (int) ($task['collaborateur_id'] ?? 0) === (int) $person['id']);
              $taskList($assigned, 'Aucune tâche affectée.');
              ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <div class="coordination-grid">
        <section class="paper-panel coordination-panel">
          <h2>Ajouter un collaborateur</h2>
          <form method="post" action="<?= escape($url('equipe')) ?>" class="coordination-form form-grid">
            <?php $formFields('collaborateur'); ?>
            <label>Nom <input name="nom" value="<?= escape($field('nom')) ?>" required></label>
            <label>Fonction <input name="fonction" value="<?= escape($field('fonction')) ?>"></label>
            <label class="span-all">Responsabilités <textarea name="responsabilites" rows="3"><?= escape($field('responsabilites')) ?></textarea></label>
            <div class="actions span-all"><button class="btn solid" type="submit">Créer la fiche</button></div>
          </form>
        </section>
        <section class="paper-panel coordination-panel">
          <h2>Créer un accès de développement</h2>
          <?php $withoutAccount = array_filter($people, static fn (array $person): bool => empty($person['username'])); ?>
          <?php if ($withoutAccount === []): ?>
            <p class="plain-empty">Les accès se créent depuis une fiche de collaborateur sans compte.</p>
          <?php else: ?>
            <form method="post" action="<?= escape($url('equipe')) ?>" class="coordination-form form-grid">
              <?php $formFields('compte'); ?>
              <label class="span-all">Collaborateur
                <select name="collaborateur_id" required>
                  <option value="">Choisir un collaborateur</option>
                  <?php foreach ($withoutAccount as $person): ?>
                    <option value="<?= (int) $person['id'] ?>" <?= (string) $person['id'] === $field('collaborateur_id') ? 'selected' : '' ?>><?= escape($person['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Identifiant <input name="username" value="<?= escape($field('username')) ?>" autocomplete="off" required></label>
              <label>Mot de passe <input name="password" type="password" autocomplete="new-password" required></label>
              <div class="actions span-all"><button class="btn solid" type="submit">Créer l’accès</button></div>
            </form>
          <?php endif; ?>
        </section>
      </div>

    <?php elseif ($page === 'equipements'): ?>
      <section class="paper-panel coordination-panel">
        <h2>Inventaire des équipements</h2>
        <?php if (empty($data['equipements'])): ?><p class="plain-empty">Créez un équipement pour le retrouver dans les signalements.</p><?php endif; ?>
        <ul class="coordination-list">
          <?php foreach ($data['equipements'] ?? [] as $equipment): ?>
            <li class="box coordination-record">
              <div class="coordination-record-head">
                <strong><?= escape($equipment['nom']) ?></strong>
                <span class="coordination-meta"><?= escape($equipment['emplacement'] ?? 'Emplacement non renseigné') ?></span>
              </div>
              <div class="actions">
                <a class="btn solid" href="<?= escape($url('signalement', ['ressource' => 'equipement:' . (int) $equipment['id']])) ?>">Signaler un problème</a>
                <a class="btn outline" href="<?= escape($url('historique', ['ressource' => 'equipement:' . (int) $equipment['id']])) ?>">Ouvrir l’historique</a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <section class="paper-panel coordination-panel">
        <h2>Ajouter un équipement</h2>
        <form method="post" action="<?= escape($url('equipements')) ?>" class="coordination-form form-grid">
          <?php $formFields('equipement'); ?>
          <label>Nom <input name="nom" value="<?= escape($field('nom')) ?>" required></label>
          <label>Emplacement <input name="emplacement" value="<?= escape($field('emplacement')) ?>"></label>
          <div class="actions span-all"><button class="btn solid" type="submit">Ajouter à l’inventaire</button></div>
        </form>
      </section>

    <?php elseif ($page === 'signalement'): ?>
      <section class="paper-panel coordination-panel">
        <h2>Observation sur un cheval ou problème sur un équipement</h2>
        <?php if (empty($data['ressources'])): ?>
          <p class="plain-empty">Une fiche monture ou équipement doit être enregistrée avant de la signaler.</p>
        <?php else: ?>
          <form method="post" action="<?= escape($url('signalement')) ?>" class="coordination-form form-grid">
            <?php $formFields('signalement'); ?>
            <label class="span-all">Ressource
              <select name="ressource" required>
                <option value="">Choisir un cheval ou un équipement</option>
                <?php foreach ($data['ressources'] as $entry):
                    $reference = $entry['valeur'] ?? $resourceRef($entry);
                    $label = $entry['libelle'] ?? $resourceName($entry); ?>
                  <option value="<?= escape($reference) ?>" <?= $reference === $field('ressource', is_string($data['ressource'] ?? null) ? $data['ressource'] : '') ? 'selected' : '' ?>><?= escape($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="span-all">Fait observé <textarea name="details" rows="4" required><?= escape($field('details')) ?></textarea></label>
            <div class="actions span-all"><button class="btn solid" type="submit">Enregistrer le signalement</button></div>
          </form>
        <?php endif; ?>
      </section>
      <?php if ($isAdmin && array_key_exists('signalements', $data)): ?>
        <section class="paper-panel coordination-panel">
          <h2>Signalements enregistrés</h2>
          <?php $signalList($data['signalements'], 'Aucun signalement enregistré.'); ?>
        </section>
      <?php endif; ?>

    <?php elseif ($page === 'tache'): ?>
      <?php $task = $data['tache'] ?? null; $signal = $data['signalement'] ?? null; ?>
      <?php if ($task === null && $signal !== null): ?>
        <?php if ($isAdmin): ?>
          <section class="paper-panel coordination-panel">
            <h2>Créer une tâche</h2>
            <p><strong><?= escape($resourceName($signal)) ?></strong></p>
            <p class="coordination-text"><?= escape($signal['details']) ?></p>
            <form method="post" action="<?= escape($url('tache', ['id' => (int) $signal['id']])) ?>" class="coordination-form form-grid">
              <?php $formFields('tache'); ?>
              <input type="hidden" name="signalement_id" value="<?= (int) $signal['id'] ?>">
              <label class="span-all">Titre <input name="titre" value="<?= escape($field('titre')) ?>" required></label>
              <label>Responsable
                <select name="collaborateur_id">
                  <?php $collaboratorOptions($data['collaborateurs'] ?? [], $field('collaborateur_id')); ?>
                </select>
              </label>
              <label>Échéance <input name="echeance" type="date" value="<?= escape($field('echeance')) ?>" required></label>
              <label class="span-all">Priorité <input name="priorite" value="<?= escape($field('priorite')) ?>"></label>
              <label class="span-all">Consignes <textarea name="consignes" rows="4" required><?= escape($field('consignes')) ?></textarea></label>
              <div class="actions span-all"><button class="btn solid" type="submit">Créer la tâche</button></div>
            </form>
          </section>
        <?php endif; ?>
      <?php elseif ($task !== null): ?>
        <?php $taskUrl = $url('tache', ['suivi' => (int) $task['id']]); ?>
        <section class="paper-panel coordination-panel">
          <div class="coordination-record-head">
            <h2><?= escape($task['titre']) ?></h2>
            <span class="coordination-status" data-status="<?= escape($task['statut']) ?>"><?= escape($statusLabels[$task['statut']] ?? $task['statut']) ?></span>
          </div>
          <dl class="coordination-details">
            <div><dt>Ressource</dt><dd><?= escape($resourceName($task)) ?></dd></div>
            <div><dt>Responsable</dt><dd><?= escape($task['collaborateur_nom'] ?? 'Sans responsable') ?></dd></div>
            <div><dt>Échéance</dt><dd><?= escape($displayDate($task['echeance'] ?? null)) ?></dd></div>
            <div><dt>Priorité</dt><dd><?= escape($task['priorite'] ?? 'Non renseignée') ?></dd></div>
            <?php if (!empty($task['terminee_le'])): ?><div><dt>Réalisation enregistrée le</dt><dd><?= escape($displayDate($task['terminee_le'])) ?></dd></div><?php endif; ?>
          </dl>
          <?php if (!empty($signal['details'])): ?><h3>Signalement d’origine</h3><p class="coordination-text"><?= escape($signal['details']) ?></p><?php endif; ?>
          <h3>Consignes</h3>
          <p class="coordination-text"><?= escape($task['consignes'] ?? 'Aucune consigne renseignée.') ?></p>
          <?php if (!empty($task['motif_blocage'])): ?><h3>Motif de blocage</h3><p class="coordination-text"><?= escape($task['motif_blocage']) ?></p><?php endif; ?>
          <?php if (!empty($task['compte_rendu'])): ?><h3>Compte rendu</h3><p class="coordination-text"><?= escape($task['compte_rendu']) ?></p><?php endif; ?>
          <?php if ($isAdmin && ($task['zone_id'] ?? null) !== null): ?>
            <div class="actions"><a class="btn outline" href="/admin/vue-haras?zone=<?= (int) $task['zone_id'] ?>">Voir la zone sur le plan</a></div>
          <?php elseif ($isAdmin && $resourceRef($task) !== ''): ?>
            <div class="actions"><a class="btn outline" href="<?= escape($url('historique', ['ressource' => $resourceRef($task)])) ?>">Ouvrir l’historique de la ressource</a></div>
          <?php endif; ?>
        </section>
        <?php if ($isAdmin && $task['statut'] !== 'terminee'): ?>
          <section class="paper-panel coordination-panel">
            <h2>Affectation</h2>
            <form method="post" action="<?= escape($taskUrl) ?>" class="coordination-form form-grid">
              <?php $formFields('affectation'); ?>
              <input type="hidden" name="revision" value="<?= (int) $task['revision'] ?>">
              <label>Responsable
                <select name="collaborateur_id">
                  <?php $collaboratorOptions($data['collaborateurs'] ?? [], $field('collaborateur_id', $task['collaborateur_id'] ?? '')); ?>
                </select>
              </label>
              <div class="actions span-all"><button class="btn solid" type="submit">Enregistrer l’affectation</button></div>
            </form>
          </section>
        <?php endif; ?>
        <?php if (($data['peut_suivre'] ?? !$isAdmin) && !$isAdmin
            && (int) ($task['collaborateur_id'] ?? 0) === (int) $user['collaborateur_id']
            && $task['statut'] !== 'terminee'): ?>
          <section class="paper-panel coordination-panel">
            <h2>Mettre à jour l’avancement</h2>
            <form method="post" action="<?= escape($taskUrl) ?>" class="coordination-form form-grid">
              <?php $formFields('suivi'); ?>
              <input type="hidden" name="revision" value="<?= (int) $task['revision'] ?>">
              <label>Statut
                <select name="statut" required>
                  <?php foreach ($data['statuts_autorises'] ?? array_keys($statusLabels) as $status): ?>
                    <option value="<?= escape($status) ?>" <?= $status === $field('statut', $task['statut']) ? 'selected' : '' ?>><?= escape($statusLabels[$status] ?? $status) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="span-all">Motif de blocage (requis si bloquée) <textarea name="motif" rows="3"><?= escape($field('motif', $task['motif_blocage'] ?? '')) ?></textarea></label>
              <label class="span-all">Compte rendu (requis si terminée) <textarea name="compte_rendu" rows="4"><?= escape($field('compte_rendu', $task['compte_rendu'] ?? '')) ?></textarea></label>
              <label class="span-all">Commentaire <textarea name="commentaire" rows="2"><?= escape($field('commentaire')) ?></textarea></label>
              <div class="actions span-all"><button class="btn solid" type="submit">Enregistrer l’avancement</button></div>
            </form>
          </section>
        <?php endif; ?>
        <section class="paper-panel coordination-panel">
          <h2>Historique de la tâche</h2>
          <?php $eventList($data['historique'] ?? []); ?>
        </section>
      <?php else: ?>
        <p class="plain-empty">Sélectionnez une tâche dans l’agenda ou votre espace de travail.</p>
      <?php endif; ?>

    <?php elseif ($page === 'historique'): ?>
      <?php
      $resource = $data['ressource'] ?? '';
      $resourceKey = is_array($resource) ? $resourceRef($resource) : $resource;
      $resourceLabel = $data['ressource_libelle'] ?? (is_array($resource) ? ($resource['nom'] ?? $resourceName($resource)) : '');
      ?>
      <section class="paper-panel coordination-panel">
        <?php if ($resourceLabel !== ''): ?><h2><?= escape($resourceLabel) ?></h2><?php endif; ?>
        <?php if ($resourceKey !== ''): ?>
          <div class="actions"><a class="btn solid" href="<?= escape($url('signalement', ['ressource' => $resourceKey])) ?>">Nouveau signalement</a></div>
        <?php endif; ?>
        <h3>Observations et problèmes signalés</h3>
        <?php $signalList($data['signalements'] ?? [], 'Aucun signalement pour cette ressource.'); ?>
        <h3>Tâches liées</h3>
        <?php $taskList($data['taches'] ?? [], 'Aucune tâche liée à cette ressource.'); ?>
        <h3>Événements</h3>
        <?php $eventList($data['historique'] ?? []); ?>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
