<?php
$day = $now->format('Y-m-d');
$dayLabel = static fn (?string $value): string => $value ? implode('/', array_reverse(explode('-', $value))) : 'À renseigner';
$from = $period['start']->format('d/m/Y');
$to = $period['end']->format('d/m/Y');
$series = $dashboard['series'];
$work = $dashboard['staffWork'];
$herd = array_sum($dashboard['kinds']);
$sourceUrl = dashboardUrl($period, $detail, $dashboard['items']['page'] ?? 1);
$periods = ['jour' => 'Aujourd’hui', 'semaine' => 'Semaine', 'mois' => 'Mois'];
$items = $dashboard['items'];
$totals = [
    'demandes' => ['Demandes reçues', array_sum(array_column($series, 'count')), 'Dossiers actifs créés sur la période.', 'demandes'],
    'echeances' => ['Tâches à échéance', $work['taches'], 'Tâches planifiées dont l’échéance tombe sur la période.', 'entretien'],
    'equipe' => ['Personnes affectées', $work['personnes'], 'Responsables distincts de ces tâches.', 'equipe'],
    'cheptel' => ['Cheptel actif', $herd, 'Fiches non archivées au ' . $now->format('d/m/Y') . '.', 'chevaux'],
];
$maxBucket = max(1, ...array_column($series, 'count'));
?>
<main class="wrap dashboard" id="contenu">
  <div class="dash-heading">
    <h1>Tableau de bord</h1>
    <p>Actualisé le <time datetime="<?= escape($now->format(DATE_ATOM)) ?>"><?= escape($now->format('d/m/Y à H:i')) ?></time> · Guadeloupe</p>
  </div>
  <section aria-labelledby="titre-analyse">
    <div class="dash-section-head">
      <div>
        <h2 id="titre-analyse">Vue d’ensemble</h2>
        <p><?= escape($from === $to ? 'Journée du ' . $from : 'Du ' . $from . ' au ' . $to) ?></p>
      </div>
      <div class="dash-period">
        <nav class="dash-tabs" aria-label="Période d’analyse">
          <?php foreach ($periods as $mode => $label): ?>
            <a href="/admin?periode=<?= escape($mode) ?>" <?= $mode === $period['mode'] ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <details class="dash-custom" <?= $period['mode'] === 'personnalisee' || $error !== '' ? 'open' : '' ?>>
          <summary>Période personnalisée</summary>
          <form method="get" action="/admin">
            <input type="hidden" name="periode" value="personnalisee">
            <?php foreach (['date_debut' => ['Du', 'start'], 'date_fin' => ['Au', 'end']] as $name => [$label, $end]):
                $input = $_GET[$name] ?? null;
                $value = is_string($input) ? $input : $period[$end]->format('Y-m-d'); ?>
              <label><?= escape($label) ?> <input type="date" name="<?= escape($name) ?>" required value="<?= escape($value) ?>"></label>
            <?php endforeach; ?>
            <button type="submit" class="btn solid">Appliquer</button>
          </form>
        </details>
      </div>
    </div>
    <?php if ($error !== ''): ?><p class="notice error-msg" role="alert"><?= escape($error) ?> La semaine en cours est affichée.</p><?php endif; ?>
    <div class="dash-metrics">
      <?php foreach ($totals as $key => [$label, $value, $definition, $domain]): ?>
        <a class="dash-metric" data-domain="<?= escape($domain) ?>" href="<?= escape(dashboardUrl($period, $key)) ?>">
          <span><?= escape($label) ?></span><strong><?= (int) $value ?></strong><small><?= escape($definition) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($items !== null): ?>
      <section id="detail" class="dash-card dash-detail" tabindex="-1" aria-labelledby="titre-detail">
        <div class="dash-card-head">
          <h3 id="titre-detail"><?= escape($items['title']) ?> · <?= (int) $items['count'] ?></h3>
          <a class="dash-link" href="<?= escape(dashboardUrl($period)) ?>">Fermer le détail</a>
        </div>
        <?php if (!$items['records']): ?><p>Aucun enregistrement pour cet indicateur.</p><?php endif; ?>
        <ul class="dash-detail-list">
          <?php foreach ($items['records'] as $record):
              $recordUrl = adminContextUrl($items['link'] . (int) $record['id'], $sourceUrl);
              $context = $record['contexte'] ?? '';
              if (str_starts_with($detail, 'demandes') || in_array($detail, ['echeances','sans-responsable'], true)) $context = $dayLabel($context); ?>
            <li><a href="<?= escape($recordUrl) ?>"><?= escape($record['nom']) ?></a><span><?= escape($context) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($items['pages'] > 1): ?>
          <nav class="dash-pagination" aria-label="Pages du détail">
            <?php if ($items['page'] > 1): ?><a href="<?= escape(dashboardUrl($period, $detail, $items['page'] - 1)) ?>">Précédente</a><?php endif; ?>
            <span>Page <?= $items['page'] ?> sur <?= $items['pages'] ?></span>
            <?php if ($items['page'] < $items['pages']): ?><a href="<?= escape(dashboardUrl($period, $detail, $items['page'] + 1)) ?>">Suivante</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <div class="dash-charts">
      <section class="dash-card" aria-labelledby="titre-activite">
        <div class="dash-card-head"><h3 id="titre-activite">Demandes au fil des jours</h3></div>
        <p>Nombre de dossiers reçus par date de création, heure du haras.</p>
        <ol class="dash-bars" aria-label="Demandes reçues par intervalle">
          <?php foreach ($series as $bucket):
              $dateFormat = $period['start']->format('Y') === $period['end']->format('Y') ? 'd/m' : 'd/m/Y';
              $a = $bucket['start']->format($dateFormat);
              $b = $bucket['end']->format($dateFormat);
              $label = $a === $b ? $a : $a . '–' . $b; ?>
            <li>
              <a class="dash-bar-lane" href="<?= escape(dashboardUrl($period, 'demandes-' . $bucket['start']->format('Y-m-d'))) ?>"
                 aria-label="<?= escape($label . ' · ' . $bucket['count'] . ($bucket['count'] > 1 ? ' demandes reçues' : ' demande reçue')) ?>">
                <b><?= (int) $bucket['count'] ?></b><span style="height:<?= (int) round($bucket['count'] * 75 / $maxBucket) ?>%" aria-hidden="true"></span>
              </a>
              <small><?= escape($label) ?></small>
            </li>
          <?php endforeach; ?>
        </ol>
        <a class="dash-link" href="<?= escape(dashboardUrl($period, 'demandes')) ?>">Consulter les dossiers</a>
      </section>
      <section class="dash-card dash-herd" aria-labelledby="titre-cheptel">
        <h3 id="titre-cheptel">État déclaré du cheptel</h3>
        <p>Observations datées du <?= escape($now->format('d/m/Y')) ?>. Chaque monture active compte une fois. Sans observation du jour, son état reste à renseigner.</p>
        <?php if (!$herd): ?><p class="dash-empty">Aucune monture active dans le registre.</p><?php endif; ?>
        <ul class="dash-bands">
          <?php foreach ($dashboard['kinds'] as $state => $quantity): ?>
            <li><a href="<?= escape(dashboardUrl($period, 'cheptel-' . $state)) ?>"><?= escape(DASHBOARD_DISPONIBILITES[$state]) ?></a><b><?= $quantity ?></b>
              <div aria-hidden="true"><i style="width:<?= (int) round($quantity * 100 / max(1, $herd)) ?>%"></i></div></li>
          <?php endforeach; ?>
        </ul>
        <a class="dash-link" href="<?= escape(dashboardUrl($period, 'cheptel')) ?>">Consulter les montures</a>
      </section>
    </div>
    <div class="dash-limits">
      <p><strong>Remplissage</strong>Capacité à renseigner</p>
      <p><strong>Encaissements</strong>Aucune source de paiements enregistrés</p>
    </div>
    <details class="dash-coverage">
      <summary>Capacité, disponibilités et finances</summary>
      <dl>
        <dt>Capacité et remplissage</dt><dd>Capacité à renseigner. Les places proposées et occupées par créneau attendent une règle adoptée. Une demande provisoire ne réserve aucune place.</dd>
        <dt>Exemptions et disponibilités</dt><dd>Le registre conserve un état déclaré et ses motifs. La disponibilité par créneau exige une vérification d’exploitation.</dd>
        <dt>Encadrement</dt><dd><a class="dash-link" href="<?= escape(dashboardUrl($period, 'sans-responsable')) ?>"><?= (int) $work['a_affecter'] ?> <?= $work['a_affecter'] > 1 ? 'tâches' : 'tâche' ?> à échéance sans responsable sur la période</a>. La couverture des activités exige le planning d’encadrement.</dd>
        <dt>Chiffre d’affaires et encaissements</dt><dd>Données indisponibles. Les ventes et les mouvements de caisse disposent actuellement d’un écran de démonstration.</dd>
        <dt>Devis et contrôles de caisse</dt><dd>Le guichet et la caisse simulent ces opérations. Leur suivi attend des écritures persistantes.</dd>
      </dl>
    </details>
  </section>
  <section aria-labelledby="titre-traiter">
    <div class="dash-section-head">
      <div><h2 id="titre-traiter">À traiter</h2><p>Situation au <?= escape($now->format('d/m/Y')) ?>, toutes périodes confondues.</p></div>
      <a class="btn outline" href="/admin/coordination/aujourd-hui">Ouvrir Aujourd’hui</a>
    </div>
    <?php $queue = $dashboard['queue']; $todayView = false; $workContext = $sourceUrl;
    require __DIR__ . '/admin-travail.php'; ?>
    <p class="dash-empty">Devis et caisse · Le guichet et la caisse de démonstration ne produisent aucune opération à traiter.</p>
  </section>
  <section aria-labelledby="titre-outils"><h2 id="titre-outils">Outils du haras</h2>
    <ul class="dash-tools">
      <?php foreach ($modules as $url => [$label, $description]): if (str_ends_with($url, '.html')) continue; ?>
        <li><a href="<?= escape($url) ?>"><?= escape($label) ?></a><small><?= escape($description) ?></small></li>
      <?php endforeach; ?>
    </ul>
    <details class="dash-coverage"><summary>Démonstrations</summary><p>Ces écrans utilisent des données simulées.</p>
      <div class="actions"><?php foreach ($modules as $url => [$label]): if (!str_ends_with($url, '.html')) continue; ?>
        <a class="btn outline" href="<?= escape($url) ?>"><?= escape($label) ?></a>
      <?php endforeach; ?></div>
    </details>
  </section>
</main>
