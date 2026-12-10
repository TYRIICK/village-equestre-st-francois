<?php
$workFilter = $_GET['decision'] ?? '';
$workFilter = is_string($workFilter) && isset(ADMIN_TRAVAIL_FILTRES[$workFilter]) ? $workFilter : '';
if (!$todayView && $workFilter === 'resultats') $workFilter = '';
$maintenance = $_GET['entretien'] ?? '';
$maintenance = is_string($maintenance) && isset(ADMIN_ENTRETIEN_DOMAINES[$maintenance]) ? $maintenance : '';
$selection = adminTravailSelection($queue, $workFilter, $todayView);
$domainCounts = array_count_values(array_column($selection, 'entretien'));
$workRows = $maintenance === '' ? $selection : adminTravailSelection($selection, $workFilter, $todayView, $maintenance);
$workPageSize = $todayView ? 25 : 8;
$workPages = max(1, (int) ceil(count($workRows) / $workPageSize));
$workPage = min($workPages, max(1, (int) filter_var($_GET['liste'] ?? 1, FILTER_VALIDATE_INT)));
$workLink = static function (string $filter, int $page = 1, ?string $domain = null) use ($workContext, $maintenance): string {
    [$path, $query] = array_pad(explode('?', explode('#', $workContext, 2)[0], 2), 2, '');
    parse_str($query, $fields);
    unset($fields['decision'], $fields['liste'], $fields['entretien']);
    if ($filter !== '') $fields['decision'] = $filter;
    if (($domain ?? $maintenance) !== '') $fields['entretien'] = $domain ?? $maintenance;
    if ($page > 1) $fields['liste'] = $page;
    return $path . ($fields ? '?' . http_build_query($fields) : '');
};
$workOrigin = $workLink($workFilter, $workPage);
$workDomainLabels = ['chevaux' => 'Chevaux', 'materiel' => 'Matériel', 'terrain' => 'Terrain', 'equipe' => 'Équipe',
    'autre' => 'Organisation', 'demandes' => 'Demandes clients', 'seances' => 'Séances'];
$workStates = ['urgences' => ['Urgent', 'danger'], 'retards' => ['En retard', 'danger'],
    'blocages' => ['Bloqué', 'warning'], 'jour' => ['Prévu aujourd’hui', 'neutral'],
    'completer' => ['À compléter', 'warning'], 'affecter' => ['Sans responsable', 'warning'],
    'attente' => ['En attente', 'neutral'], 'resultats' => ['Terminé', 'success']];
?>
<div class="adm-work-panel" id="travail">
  <nav aria-label="Filtrer les décisions du jour" class="adm-work-filters">
    <?php foreach (['' => 'Tout afficher', ...ADMIN_TRAVAIL_FILTRES] as $filter => $label):
        if (!$todayView && $filter === 'resultats') continue;
        $count = count(adminTravailSelection($queue, $filter, $todayView, $maintenance));
        if (!$count && $filter !== $workFilter && !$todayView) continue; ?>
      <a href="<?= escape($workLink($filter) . ($todayView ? '' : '#travail')) ?>"
        <?= $workFilter === $filter ? 'aria-current="page"' : '' ?>><?= escape($label) ?> <span><?= $count ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($maintenance !== '' || array_intersect_key($domainCounts, ADMIN_ENTRETIEN_DOMAINES)): ?>
    <details class="dash-coverage" <?= $maintenance !== '' ? 'open' : '' ?>>
      <summary>Tâches d’entretien par domaine</summary>
      <nav class="adm-work-filters" aria-label="Domaine d’entretien pour la sélection">
        <?php foreach (ADMIN_ENTRETIEN_DOMAINES as $code => $label): ?>
          <a href="<?= escape($workLink($workFilter, 1, $code) . '#travail') ?>" <?= $maintenance === $code ? 'aria-current="page"' : '' ?>><?= escape($label) ?> <span><?= (int) ($domainCounts[$code] ?? 0) ?></span></a>
        <?php endforeach; ?>
        <?php if ($maintenance !== ''): ?><a href="<?= escape($workLink($workFilter, 1, '') . '#travail') ?>">Retirer le filtre de domaine</a><?php endif; ?>
      </nav>
    </details>
  <?php endif; ?>
  <?php if (!$workRows): ?><p class="plain-empty">Aucun élément dans cette sélection.</p><?php endif; ?>
  <ul class="adm-work-list">
  <?php foreach (array_slice($workRows, ($workPage - 1) * $workPageSize, $workPageSize) as $item): ?>
    <li class="adm-work-row" data-domain="<?= escape($item['domain']) ?>">
      <div>
        <span class="adm-domain"><?= escape($workDomainLabels[$item['domain']] ?? 'Organisation') ?></span>
        <a class="adm-work-title" aria-label="<?= escape($item['title'] . ' · ' . $item['action']) ?>" href="<?= escape(adminContextUrl($item['href'], $workOrigin)) ?>"><?= escape($item['title']) ?></a>
        <?php if (!empty($item['detail'])): ?><small><?= escape($item['detail']) ?></small><?php endif; ?>
        <div class="adm-work-meta">
          <?php if (!empty($item['date'])): ?><span><?= escape($item['date_label']) ?> · <?= escape(implode('/', array_reverse(explode('-', $item['date'])))) ?></span><?php endif; ?>
          <?php if (!empty($item['person'])): ?><span>Responsable · <?= escape($item['person']) ?></span><?php endif; ?>
          <?php if (!empty($item['priority'])): ?><span>Priorité · <?= escape($item['priority']) ?></span><?php endif; ?>
        </div>
      </div>
      <div class="adm-work-states">
        <span <?= in_array('resultats', $item['filters'], true) ? 'class="adm-badge" data-tone="success"' : '' ?>><?= escape($item['status']) ?></span>
        <?php foreach ($item['filters'] as $state):
            if (!isset($workStates[$state]) || ($state === 'attente' && in_array('completer', $item['filters'], true))
                || ($state === 'resultats' && $item['status'] === 'Terminée')) continue;
            [$label, $style] = $workStates[$state]; ?>
          <span class="adm-badge" data-tone="<?= escape($style) ?>"><?= escape($label) ?></span>
        <?php endforeach; ?>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  <?php if ($workPages > 1): ?>
    <nav class="actions" aria-label="Pages des éléments à traiter">
      <?php if ($workPage > 1): ?><a href="<?= escape($workLink($workFilter, $workPage - 1)) ?>#travail">Précédente</a><?php endif; ?>
      <span>Page <?= $workPage ?> sur <?= $workPages ?></span>
      <?php if ($workPage < $workPages): ?><a href="<?= escape($workLink($workFilter, $workPage + 1)) ?>#travail">Suivante</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
