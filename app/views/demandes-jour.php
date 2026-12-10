<?php
$date = new DateTimeImmutable($selectedDay, new DateTimeZone('America/Guadeloupe'));
$jourNom = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'][(int) $date->format('w')];
$rows = $data['evenements'];
$groups = [];
foreach ($rows as $row) {
    $key = $row['depart_id'] ? 'depart-' . $row['depart_id'] : 'demande-' . $row['id'];
    $groups[$key][] = $row;
}
?>
<section class="paper-panel coordination-panel demandes-daily" aria-labelledby="titre-jour">
  <div class="demandes-heading">
    <div>
      <h2 id="titre-jour" tabindex="-1"><?= $jourNom ?> <time datetime="<?= escape($selectedDay) ?>"><?= escape($dateLabel($selectedDay)) ?></time></h2>
      <p class="coordination-meta">Demandes provisoires · Horaires souhaités en Guadeloupe</p>
    </div>
    <a class="btn outline" href="<?= escape($url('agenda', null, $week)) ?>">Voir la semaine</a>
  </div>
  <form method="get" action="/admin/demandes#titre-jour" class="demandes-day-picker">
    <label for="jour">Changer de journée</label>
    <input id="jour" type="date" name="jour" value="<?= escape($selectedDay) ?>" required>
    <button class="btn outline" type="submit">Afficher</button>
  </form>
  <?php if (!$rows): ?>
    <p class="plain-empty">Aucune demande à consulter pour cette date.</p>
  <?php else: ?>
    <dl class="demandes-day-totals">
      <div><dt>Dossiers à consulter</dt><dd><?= count($rows) ?></dd></div>
      <div><dt>Cavaliers saisis</dt><dd><?= array_sum(array_column($rows, 'nb_participants')) ?></dd></div>
      <div><dt>Poids à renseigner</dt><dd><?= array_sum(array_column($rows, 'nb_sans_poids')) ?></dd></div>
    </dl>
    <ol class="demandes-day-list">
      <?php foreach ($groups as $entries): $first = $entries[0]; ?>
        <li class="demandes-day-slot">
          <div class="demandes-day-time"><?= escape($first['heure_souhaitee'] ?? 'Heure à préciser') ?></div>
          <div>
            <h3><?= escape($activity($first)) ?></h3>
            <?php if ($first['depart_id']): ?><p class="coordination-meta">Départ commun n° <?= (int) $first['depart_id'] ?></p><?php endif; ?>
            <ul class="demandes-day-files">
              <?php foreach ($entries as $entry):
                  $count = (int) $entry['nb_participants'];
                  $missingWeight = (int) $entry['nb_sans_poids'];
                  $leaders = (int) $entry['nb_sans_meneur']; ?>
                <li>
                  <a id="demande-<?= (int) $entry['id'] ?>" href="<?= escape($url('fiche', (int) $entry['id'])) ?>">Demande n° <?= (int) $entry['id'] ?><?= $canWrite && $entry['contact_nom'] ? ' · ' . escape($entry['contact_nom']) : '' ?></a>
                  <p class="coordination-meta"><?= escape($staffLabel($entry)) ?> · <?= escape($entry['moniteur_nom'] ?? 'À désigner') ?>
                    <?php if ($entry['heure_arrivee']): ?> · Arrivée <?= escape($entry['heure_arrivee']) ?><?php endif; ?></p>
                  <?php if (!$count): ?>
                    <p>Cavaliers à renseigner</p>
                  <?php else: ?>
                    <p><?= $count === 1 ? '1 cavalier saisi' : "$count cavaliers saisis" ?>
                      <?php if ($entry['nb_incomplets']): ?> · <?= (int) $entry['nb_incomplets'] === 1 ? '1 fiche à compléter' : (int) $entry['nb_incomplets'] . ' fiches à compléter' ?><?php endif; ?>
                      <?php if ($missingWeight): ?> · <?= $missingWeight ?> poids à renseigner<?php endif; ?>
                      <?php if ($leaders): ?> · <?= $leaders === 1 ? '1 enfant sans adulte meneur' : "$leaders enfants sans adulte meneur" ?><?php endif; ?>
                    </p>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
