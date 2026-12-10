<?php
$tz = new DateTimeZone('America/Guadeloupe');
$monday = new DateTimeImmutable($week, $tz);
$sunday = $monday->modify('+6 days');
$today = new DateTimeImmutable('today', $tz);
$dayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$byDate = [];
foreach ($data['evenements'] as $event) {
    $slot = $event['depart_id'] ? 'depart-' . $event['depart_id'] : 'demande-' . $event['id'];
    $byDate[$event['date_souhaitee']][$slot][] = $event;
}
$riderSummary = static function (array $row): string {
    $count = (int) $row['nb_participants'];
    $incomplete = (int) $row['nb_incomplets'];
    if ($row['activite'] === 'balade_main' && !empty($row['nb_sans_meneur'])) {
        $leaders = (int) $row['nb_sans_meneur'];
        return $leaders === 1 ? '1 enfant sans adulte meneur' : "$leaders enfants sans adulte meneur";
    }
    if ($count === 0) {
        return 'Participants à renseigner';
    }
    if ($incomplete > 0) {
        return $incomplete === 1 ? '1 fiche cavalier à compléter' : "$incomplete fiches cavaliers à compléter";
    }
    return $count === 1 ? '1 cavalier renseigné' : "$count cavaliers renseignés";
};
?>
<section class="paper-panel coordination-panel demandes-week" aria-labelledby="titre-semaine">
  <div class="demandes-heading">
    <div>
      <h2 id="titre-semaine">Du <?= escape($dateLabel($week)) ?> au <?= escape($dateLabel($sunday->format('Y-m-d'))) ?></h2>
      <p class="coordination-meta">Horaires souhaités en Guadeloupe · Demandes provisoires</p>
    </div>
    <nav class="demandes-period" aria-label="Changer de semaine">
      <a class="btn outline" href="<?= escape($url('agenda', null, $monday->modify('-7 days')->format('Y-m-d'))) ?>">Semaine précédente</a>
      <a class="btn outline" href="<?= escape($url('agenda', null, $today->modify('monday this week')->format('Y-m-d'))) ?>">Aujourd’hui</a>
      <a class="btn outline" href="<?= escape($url('agenda', null, $monday->modify('+7 days')->format('Y-m-d'))) ?>">Semaine suivante</a>
    </nav>
  </div>
  <form method="get" action="/admin/demandes#titre-jour" class="demandes-day-picker">
    <label for="jour">Journée à préparer</label>
    <input id="jour" type="date" name="jour" required value="<?= escape(($today >= $monday && $today <= $sunday ? $today : $monday)->format('Y-m-d')) ?>">
    <button class="btn outline" type="submit">Ouvrir la préparation du jour</button>
  </form>
  <?php if ($byDate === []): ?>
    <p class="plain-empty">Aucune demande à un horaire précis cette semaine.</p>
  <?php endif; ?>
  <div class="demandes-days">
    <?php foreach ($dayNames as $offset => $dayName):
        $day = $monday->modify("+$offset days");
        $key = $day->format('Y-m-d');
        $isToday = $key === $today->format('Y-m-d'); ?>
      <section class="demandes-day" aria-labelledby="jour-<?= $offset ?>">
        <h3 id="jour-<?= $offset ?>">
          <time datetime="<?= escape($key) ?>" <?= $isToday ? 'aria-current="date"' : '' ?>>
            <?= escape($dayName) ?> <span><?= escape($day->format('d/m')) ?></span>
          </time>
        </h3>
        <?php if (empty($byDate[$key])): ?>
          <p class="coordination-meta">Aucune demande</p>
        <?php else: ?>
          <ul class="demandes-events">
            <?php foreach ($byDate[$key] as $entries):
                $entry = $entries[0];
                if ($entry['depart_id']): ?>
              <li class="demandes-event demandes-depart">
                <strong><?= escape($entry['heure_souhaitee']) ?> · <?= escape($activity($entry)) ?></strong>
                <span>Départ commun n° <?= (int) $entry['depart_id'] ?></span>
                <ul>
                  <?php foreach ($entries as $member): ?>
                    <li><a id="demande-<?= (int) $member['id'] ?>" href="<?= escape($url('fiche', (int) $member['id'])) ?>">Demande n° <?= (int) $member['id'] ?><?= $canWrite && $member['contact_nom'] ? ' · ' . escape($member['contact_nom']) : '' ?></a>
                      <span><?= escape($staffLabel($member)) ?> · <?= escape($member['moniteur_nom'] ?? 'À désigner') ?> · <?= escape($riderSummary($member)) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
              <?php else: ?>
              <li><a class="demandes-event" id="demande-<?= (int) $entry['id'] ?>" href="<?= escape($url('fiche', (int) $entry['id'])) ?>">
                <strong><?= escape($entry['heure_souhaitee']) ?> · <?= escape($activity($entry)) ?></strong>
                <span>Demande n° <?= (int) $entry['id'] ?></span>
                <?php if ($canWrite): ?><span><?= escape($entry['contact_nom'] ?? 'Contact à renseigner') ?></span><?php endif; ?>
                <span><?= escape($staffLabel($entry)) ?> · <?= escape($entry['moniteur_nom'] ?? 'À désigner') ?></span>
                <span class="demandes-event-work"><?= escape($riderSummary($entry)) ?></span>
              </a></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
</section>
<section class="paper-panel coordination-panel" aria-labelledby="titre-sans-horaire">
  <h2 id="titre-sans-horaire">Demandes sans horaire · Dossiers à compléter</h2>
  <?php if ($data['sans_horaire'] === []): ?>
    <p class="plain-empty">Aucune demande en attente d’horaire.</p>
  <?php else: ?>
    <p class="coordination-meta">Ces demandes restent accessibles quelle que soit la semaine consultée.</p>
    <ul class="coordination-list">
      <?php foreach ($data['sans_horaire'] as $entry): ?>
        <li><a class="coordination-row" id="demande-<?= (int) $entry['id'] ?>" href="<?= escape($url('fiche', (int) $entry['id'])) ?>">
          <div class="coordination-row-main">
            <strong>Demande n° <?= (int) $entry['id'] ?> · <?= escape($activity($entry)) ?></strong>
            <?php if ($canWrite): ?><span><?= escape($entry['contact_nom'] ?? 'Contact à renseigner') ?></span><?php endif; ?>
            <span><?= escape($riderSummary($entry)) ?></span>
          </div>
          <div class="coordination-row-meta">
            <span><?= escape($dateLabel($entry['date_souhaitee'])) ?></span>
            <span><?= escape($staffLabel($entry)) ?> · <?= escape($entry['moniteur_nom'] ?? 'À désigner') ?></span>
          </div>
        </a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
