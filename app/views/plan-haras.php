<?php
$planUrl = PLAN_HARAS_URL;
$zoneUrl = static fn(int $id): string => adminContextUrl($planUrl . '?zone=' . $id, $returnUrl);
$selectedId = $zone === null ? null : (int) $zone['id'];
$selectedUrl = $selectedId === null ? adminContextUrl($planUrl, $returnUrl) : $zoneUrl($selectedId);
$zoneDetails = $selectedUrl . '#titre-zone';
$positioned = [];
$unpositioned = [];
foreach ($zones as $place) {
    if ($place['contour'] === null) {
        $unpositioned[] = $place;
    } else {
        $positioned[] = $place;
    }
}

$postedAction = is_string($values['action'] ?? null) ? $values['action'] : '';
$field = static function (string $action, string $name, string $default = '') use ($postedAction, $values): string {
    $value = $values[$name] ?? null;
    return $postedAction === $action && is_string($value) ? $value : $default;
};
$selectedResources = static function (string $kind) use ($postedAction, $values, $resources): array {
    if ($postedAction === 'modifier_zone') {
        return is_array($values[$kind] ?? null)
            ? array_values(array_filter($values[$kind], 'is_string'))
            : [];
    }
    return array_map(static fn(array $resource): string => (string) $resource['id'], $resources[$kind]);
};
$statusLabels = ['a_faire' => 'À faire', 'en_cours' => 'En cours', 'bloquee' => 'Bloquée', 'terminee' => 'Terminée'];
$dateLabel = static function (string $value): string {
    if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $date)) {
        return "$date[3]/$date[2]/$date[1]";
    }
    try {
        return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('America/Guadeloupe'))->format('d/m/Y à H\hi');
    } catch (Exception) {
        return $value;
    }
};
$formFields = static function (string $action, bool $idempotent = false) use ($key): void { ?>
  <input type="hidden" name="action" value="<?= escape($action) ?>">
  <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
  <?php if ($idempotent): ?><input type="hidden" name="cle" value="<?= escape($key) ?>"><?php endif; ?>
<?php };
$placeList = static function (array $places, ?int $selectedId) use ($zoneUrl): void { ?>
  <ul class="plan-lieux">
    <?php foreach ($places as $place): $id = (int) $place['id']; ?>
      <li><a class="plan-lieu<?= $selectedId === $id ? ' is-selected' : '' ?>" href="<?= escape($zoneUrl($id) . '#titre-zone') ?>"
          <?= $selectedId === $id ? 'aria-current="true"' : '' ?>><?= escape($place['nom']) ?></a></li>
    <?php endforeach; ?>
  </ul>
<?php };
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vue du haras · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
  <link rel="stylesheet" href="/assets/coordination.css">
  <link rel="stylesheet" href="/assets/plan-haras.css">
  <script defer src="/js/plan-haras.js"></script>
</head>
<body class="bg-sable text-canopee font-sans plan-haras">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <?php require __DIR__ . '/admin-header.php'; ?>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" class="wrap">
    <h1>Vue du haras</h1>
    <p><a class="btn outline" href="<?= escape(adminContextUrl('/admin/visite-village', $selectedUrl)) ?>">Ouvrir la visite du village fictif</a>
      <a class="btn outline" href="<?= escape(adminContextUrl('/admin/visite-aurum', $selectedUrl)) ?>">Ouvrir le suivi AURUM en 3D</a></p>
    <p class="plan-location">7PJF+2P Saint-François, Guadeloupe</p>
    <?php if ($returnUrl !== ''): ?>
      <p class="plan-context"><a class="btn outline" href="<?= escape($returnUrl) ?>">Retour</a></p>
    <?php endif; ?>
    <?php if ($notice !== ''): ?><p class="notice green" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>

    <div class="plan-layout">
      <section class="paper-panel plan-panel plan-map" aria-labelledby="titre-plan">
        <h2 id="titre-plan">Plan aérien</h2>
        <?php if ($hasBackground): ?>
          <div class="plan-toolbar" role="group" aria-label="Agrandissement et déplacement">
            <button type="button" class="btn outline" data-plan-zoom="out" aria-label="Réduire le plan">−</button>
            <output id="plan-zoom" aria-label="Agrandissement" aria-live="polite" aria-atomic="true">100 %</output>
            <button type="button" class="btn outline" data-plan-zoom="in" aria-label="Agrandir le plan">+</button>
            <button type="button" class="btn outline" data-plan-zoom="reset">Recentrer</button>
            <button type="button" class="btn outline" data-plan-pan="left" aria-label="Déplacer la vue vers la gauche">←</button>
            <button type="button" class="btn outline" data-plan-pan="up" aria-label="Déplacer la vue vers le haut">↑</button>
            <button type="button" class="btn outline" data-plan-pan="down" aria-label="Déplacer la vue vers le bas">↓</button>
            <button type="button" class="btn outline" data-plan-pan="right" aria-label="Déplacer la vue vers la droite">→</button>
          </div>
          <div id="plan-cadre" tabindex="0" role="region" aria-label="Plan aérien interactif" aria-describedby="plan-aide">
            <div id="plan-surface">
              <img src="/admin/vue-haras/fond" width="1600" height="1234" draggable="false" alt="Fond aérien du haras de Saint-François et de ses abords">
              <svg id="plan-contours" viewBox="0 0 1600 1234" preserveAspectRatio="none" aria-label="Zones positionnées">
                <?php foreach ($positioned as $place):
                    $id = (int) $place['id'];
                    $points = array_map(static fn(array $point): string =>
                        number_format((float) $point[0] * 1600, 3, '.', '') . ',' . number_format((float) $point[1] * 1234, 3, '.', ''),
                        $place['contour']);
                    ?>
                  <a class="plan-zone<?= $selectedId === $id ? ' is-selected' : '' ?>" href="<?= escape($zoneUrl($id)) ?>"
                      aria-label="<?= escape($place['nom']) ?>" <?= $selectedId === $id ? 'aria-current="true"' : '' ?>>
                    <title><?= escape($place['nom']) ?></title>
                    <polygon points="<?= escape(implode(' ', $points)) ?>"></polygon>
                  </a>
                <?php endforeach; ?>
                <polygon id="plan-brouillon" points="" aria-hidden="true"></polygon>
              </svg>
            </div>
          </div>
          <p id="plan-aide" class="small-note">Agrandissez avec les boutons, la molette ou deux doigts. Glissez pour déplacer le plan. La liste donne aussi accès à chaque lieu.</p>
          <?php if ($zone !== null): ?>
            <div class="plan-toolbar" role="group" aria-label="Tracé du contour sélectionné">
              <button type="button" class="btn outline" data-plan-draw="start" aria-pressed="false">Tracer le contour</button>
              <button type="button" class="btn outline" data-plan-draw="undo">Annuler le dernier point</button>
              <button type="button" class="btn outline" data-plan-draw="clear">Effacer le tracé</button>
              <button type="button" class="btn outline" data-plan-draw="finish">Terminer le tracé</button>
            </div>
            <p id="plan-message" class="small-note" role="status" aria-live="polite"></p>
          <?php endif; ?>
        <?php else: ?>
          <p class="plain-empty">Le fond aérien est indisponible sur ce poste. Ouvrez une zone depuis la liste.</p>
        <?php endif; ?>
      </section>

      <aside class="paper-panel plan-panel" aria-labelledby="titre-lieux">
        <h2 id="titre-lieux">Liste des lieux</h2>
        <h3>Zones positionnées</h3>
        <?php if ($positioned === []): ?>
          <p class="plain-empty">Aucune zone positionnée.</p>
        <?php else: ?>
          <?php $placeList($positioned, $selectedId); ?>
        <?php endif; ?>
        <h3>À positionner</h3>
        <?php if ($unpositioned === []): ?>
          <p class="plain-empty">Aucune zone à positionner.</p>
        <?php else: ?>
          <?php $placeList($unpositioned, $selectedId); ?>
        <?php endif; ?>
        <form class="plan-editor" method="post" action="<?= escape($selectedUrl) ?>">
          <?php $formFields('creer_zone', true); ?>
          <label>Nom du nouveau lieu <input name="nom" maxlength="120" value="<?= escape($field('creer_zone', 'nom')) ?>" required></label>
          <button type="submit" class="btn outline">Ajouter un lieu</button>
        </form>
      </aside>
    </div>

    <?php if ($zone === null): ?>
      <p class="plain-empty">Choisissez une zone pour consulter ses ressources, signalements et tâches.</p>
    <?php else: ?>
      <section class="paper-panel plan-panel" aria-labelledby="titre-zone">
        <h2 id="titre-zone"><?= escape($zone['nom']) ?></h2>
        <p class="small-note"><?= $zone['contour'] === null ? 'À positionner' : 'Contour enregistré' ?></p>
        <?php if ($hasBackground): ?>
          <p class="plan-context"><a class="btn outline" href="#titre-plan">Revenir au plan aérien</a></p>
        <?php endif; ?>
        <div class="plan-layout">
          <section aria-labelledby="titre-ressources">
            <h3 id="titre-ressources">Ressources liées</h3>
            <?php if ($resources['equides'] === [] && $resources['equipements'] === []): ?>
              <p class="plain-empty">Aucune ressource liée.</p>
            <?php else: ?>
              <ul class="plan-lieux">
                <?php foreach ($resources['equides'] as $item): ?>
                  <li><a class="plan-lieu" href="<?= escape(adminContextUrl('/admin/montures/' . (int) $item['id'], $zoneDetails)) ?>"><?= escape($item['nom']) ?> · Monture</a></li>
                <?php endforeach; ?>
                <?php foreach ($resources['equipements'] as $item): ?>
                  <li><a class="plan-lieu" href="<?= escape(adminContextUrl('/admin/coordination/equipement?id=' . (int) $item['id'], $zoneDetails)) ?>"><?= escape($item['nom']) ?> · Équipement</a></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
          <section aria-labelledby="titre-signalements">
            <h3 id="titre-signalements">Signalements des ressources liées</h3>
            <?php if ($signals === []): ?>
              <p class="plain-empty">Aucun signalement associé.</p>
            <?php else: ?>
              <ul class="coordination-list">
                <?php foreach ($signals as $signal): ?>
                  <li class="box coordination-record">
                    <strong><?= escape($signal['ressource_nom']) ?></strong>
                    <p class="coordination-text"><?= escape($signal['details']) ?></p>
                    <p class="small-note"><?= escape($signal['auteur']) ?> · <?= escape($dateLabel($signal['cree_le'])) ?></p>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
        </div>
        <section aria-labelledby="titre-taches">
          <h3 id="titre-taches">Tâches et comptes rendus</h3>
          <?php if ($tasks === []): ?>
            <p class="plain-empty">Aucune tâche associée.</p>
          <?php else: ?>
            <ul class="coordination-list">
              <?php foreach ($tasks as $task): ?>
                <li class="box coordination-record">
                  <div class="coordination-record-head">
                    <strong><?= escape($task['titre']) ?></strong>
                    <span class="coordination-status" data-status="<?= escape($task['statut']) ?>"><?= escape($statusLabels[$task['statut']] ?? $task['statut']) ?></span>
                  </div>
                  <p class="small-note"><?= escape($task['collaborateur_nom'] ?? 'Sans responsable') ?> · Échéance <?= escape($dateLabel($task['echeance'])) ?></p>
                  <?php if ($task['statut'] === 'bloquee' && $task['motif_blocage'] !== null): ?>
                    <p class="coordination-text"><strong>Motif de blocage</strong><br><?= escape($task['motif_blocage']) ?></p>
                  <?php endif; ?>
                  <?php if ($task['compte_rendu'] !== null && $task['compte_rendu'] !== ''): ?>
                    <p class="coordination-text"><strong>Compte rendu</strong><br><?= escape($task['compte_rendu']) ?></p>
                  <?php endif; ?>
                  <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/tache?suivi=' . (int) $task['id'], $zoneDetails)) ?>">Ouvrir la tâche</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </section>

      <div class="plan-layout">
        <section class="paper-panel plan-panel" aria-labelledby="titre-creer-tache">
          <h2 id="titre-creer-tache">Créer une tâche depuis cette zone</h2>
          <?php if ($people === []): ?>
            <p class="plain-empty">Ajoutez un collaborateur pour lui affecter une tâche.</p>
            <a class="btn outline" href="<?= escape(adminContextUrl('/admin/coordination/equipe', $zoneDetails)) ?>">Ouvrir l’équipe</a>
          <?php else: ?>
            <form method="post" action="<?= escape($selectedUrl) ?>" class="plan-editor form-grid">
              <?php $formFields('creer_tache', true); ?>
              <input type="hidden" name="zone_id" value="<?= $selectedId ?>">
              <label class="span-all">Titre <input name="titre" maxlength="160" value="<?= escape($field('creer_tache', 'titre')) ?>" required></label>
              <label>Responsable
                <select name="collaborateur_id" required>
                  <option value="">Choisir un collaborateur</option>
                  <?php foreach ($people as $person): ?>
                    <option value="<?= (int) $person['id'] ?>" <?= (string) $person['id'] === $field('creer_tache', 'collaborateur_id') ? 'selected' : '' ?>>
                      <?= escape($person['nom']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Échéance <input type="date" name="echeance" value="<?= escape($field('creer_tache', 'echeance')) ?>" required></label>
              <label class="span-all">Consignes <textarea name="consignes" rows="3" maxlength="3000" required><?= escape($field('creer_tache', 'consignes')) ?></textarea></label>
              <label class="span-all">Priorité facultative <input name="priorite" maxlength="80" value="<?= escape($field('creer_tache', 'priorite')) ?>"></label>
              <div class="actions span-all"><button type="submit" class="btn solid">Créer et affecter la tâche</button></div>
            </form>
          <?php endif; ?>
        </section>

        <section class="paper-panel plan-panel" aria-labelledby="titre-configurer">
          <h2 id="titre-configurer">Configurer l’installation</h2>
          <?php if ($zoneConflict): ?>
            <h3>Version enregistrée <?= (int) $zone['revision'] ?></h3>
            <p>Nom enregistré · <?= escape($zone['nom']) ?></p>
            <p>Contour enregistré · <?= escape($zone['contour'] === null ? 'À positionner' : json_encode($zone['contour'], JSON_THROW_ON_ERROR)) ?></p>
            <p>Ressources enregistrées · <?= escape(implode(', ', array_column(array_merge($resources['equides'], $resources['equipements']), 'nom')) ?: 'Aucune') ?></p>
            <h3>Votre proposition</h3>
            <p>Comparez les deux versions puis enregistrez les valeurs à conserver.</p>
          <?php endif; ?>
          <form method="post" action="<?= escape($selectedUrl) ?>" class="plan-editor form-grid">
            <?php $formFields('modifier_zone'); ?>
            <input type="hidden" name="zone_id" value="<?= $selectedId ?>">
            <input type="hidden" name="revision" value="<?= $zoneConflict ? (int) $zone['revision'] : (int) $field('modifier_zone', 'revision', (string) $zone['revision']) ?>">
            <label class="span-all">Nom <input name="nom" maxlength="120" value="<?= escape($field('modifier_zone', 'nom', $zone['nom'])) ?>" required></label>
            <label class="span-all">Contour
              <textarea name="contour" id="plan-points" rows="3" maxlength="4000" spellcheck="false" aria-describedby="plan-aide-contour" <?= $zoneConflict ? 'data-proposition' : '' ?>><?= escape($field('modifier_zone', 'contour', $zone['contour'] === null ? '' : json_encode($zone['contour'], JSON_THROW_ON_ERROR))) ?></textarea>
            </label>
            <p id="plan-aide-contour" class="small-note span-all">Tracez au moins trois points sur le plan, ou saisissez les couples normalisés de 0 à 1. Un champ vide place la zone dans « À positionner ».</p>
            <?php foreach (['equides' => 'Montures liées', 'equipements' => 'Équipements liés'] as $kind => $label): ?>
              <fieldset class="span-all plan-resource-fields">
                <legend><?= escape($label) ?></legend>
                <?php if ($allResources[$kind] === []): ?>
                  <p class="plain-empty">Aucune ressource de ce type enregistrée.</p>
                <?php else: ?>
                  <?php $checked = $selectedResources($kind); ?>
                  <?php foreach ($allResources[$kind] as $item): ?>
                    <label class="checkline plan-choice">
                      <input type="checkbox" name="<?= escape($kind) ?>[]" value="<?= (int) $item['id'] ?>"
                          <?= in_array((string) $item['id'], $checked, true) ? 'checked' : '' ?>>
                      <?= escape($item['nom']) ?>
                    </label>
                  <?php endforeach; ?>
                <?php endif; ?>
              </fieldset>
            <?php endforeach; ?>
            <div class="actions span-all"><button type="submit" class="btn solid"><?= $zoneConflict ? 'Enregistrer sur la version ' . (int) $zone['revision'] : 'Enregistrer l’installation' ?></button></div>
          </form>
        </section>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
