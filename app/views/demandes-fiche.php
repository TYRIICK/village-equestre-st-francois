<?php
$participants = $record['participants'];
$ponyWalk = $record['activite'] === 'balade_main';
$adultOptions = $adultNames($record['adultes'] ?? []);
$ledBy = [];
$missing = [];
foreach ($record['adultes'] ?? [] as $index => $adult) {
    if (($adult['nom'] ?? '') === '') {
        $missing[] = 'Identifier l’adulte ' . ($index + 1);
    }
}
foreach ([
    'activite' => 'Préciser l’activité',
    'date_souhaitee' => 'Renseigner la date souhaitée',
    'heure_souhaitee' => 'Préciser l’heure souhaitée',
    'moniteur_nom' => $record['activite'] === 'balad' ? 'Désigner le moniteur de la balade' : 'Désigner le référent du dossier',
] as $field => $instruction) {
    if (empty($record[$field])) {
        $missing[] = $instruction;
    }
}
if ($canWrite && empty($record['contact_nom'])) {
    $missing[] = 'Identifier le contact';
}
if ($canWrite && empty($record['telephone']) && empty($record['courriel'])) {
    $missing[] = 'Préciser comment joindre le contact';
}
if ($participants === []) {
    $missing[] = 'Renseigner les cavaliers';
}
$incompleteRiders = 0;
foreach ($participants as $index => $rider) {
    if ($ponyWalk) {
        $child = $rider['nom'] ?? 'Enfant ' . ($index + 1);
        if (isset($adultOptions[$rider['meneur_ref'] ?? ''])) {
            $ledBy[$rider['meneur_ref']] = $child;
        } else {
            $missing[] = 'Désigner un adulte meneur pour ' . $child;
        }
    }
    foreach (array_keys($riderFields) as $field) {
        if (($rider[$field] ?? '') === '') {
            ++$incompleteRiders;
            break;
        }
    }
}
if ($incompleteRiders) {
    $missing[] = $incompleteRiders === 1 ? 'Compléter la fiche d’un cavalier' : "Compléter les fiches de $incompleteRiders cavaliers";
}
?>
<section class="paper-panel coordination-panel" aria-labelledby="titre-rendez-vous">
  <div class="demandes-heading">
    <h2 id="titre-rendez-vous"><?= escape($activity($record)) ?></h2>
    <?php if ($record['archivee_le'] !== null): ?><span class="coordination-status">Archivée</span>
    <?php elseif ($canWrite): ?><a class="btn solid" href="<?= escape($url('modifier', $recordId)) ?>">Modifier la demande</a><?php endif; ?>
  </div>
  <dl class="coordination-details">
    <div><dt>État de la réservation</dt><dd>Demande provisoire</dd></div>
    <div><dt>Date souhaitée</dt><dd><?= escape($dateLabel($record['date_souhaitee'])) ?></dd></div>
    <div><dt>Arrivée prévue au haras</dt><dd><?= escape($record['heure_arrivee'] ?? 'À préciser') ?></dd></div>
    <div><dt>Heure souhaitée de l’activité</dt><dd><?= escape($record['heure_souhaitee'] ?? 'À préciser') ?></dd></div>
    <?php if (isset($record['effectif_declare'])): ?><div><dt>Effectif déclaré</dt><dd><?= (int) $record['effectif_declare'] ?></dd></div><?php endif; ?>
    <div><dt><?= escape($staffLabel($record)) ?></dt><dd><?= escape($record['moniteur_nom'] ?? 'À désigner') ?></dd></div>
  </dl>
  <p class="coordination-meta">Heure locale de Guadeloupe.</p>
  <?php if ($ponyWalk): ?><p>Chaque enfant monte un poney tenu à pied par son adulte meneur. La balade se déroule sans moniteur accompagnant.</p><?php endif; ?>
  <?php if ($record['activite'] === 'balad'): ?><p>La balade en mer se déroule avec un moniteur.</p><?php endif; ?>
  <?php if ($canWrite): ?>
    <h3>Contact de réservation</h3>
    <dl class="coordination-details">
      <div><dt>Nom</dt><dd><?= escape($record['contact_nom'] ?? 'Contact à renseigner') ?></dd></div>
      <div><dt>Téléphone</dt><dd><?= escape($record['telephone'] ?? 'Non renseigné') ?></dd></div>
      <div><dt>Courriel</dt><dd><?= escape($record['courriel'] ?? 'Non renseigné') ?></dd></div>
    </dl>
    <?php if (!empty($record['mentions'])): ?>
      <h3>Déclarations à préciser</h3>
      <ul><?php foreach ($record['mentions'] as $champ => $mention): ?>
        <li><?= escape(demandeLibelleMention($champ, $record) . ' · ' . $mention) ?></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  <?php endif; ?>
</section>
<section class="paper-panel coordination-panel" aria-labelledby="titre-cavaliers">
  <h2 id="titre-cavaliers"><?= $ponyWalk ? 'Enfants à poney' : 'Cavaliers' ?></h2>
  <?php if ($participants === []): ?>
    <p class="plain-empty">Aucun cavalier renseigné dans cette demande.</p>
  <?php else: ?>
    <ol class="demandes-riders">
      <?php foreach ($participants as $index => $rider): ?>
        <li class="box">
          <h3><?= $ponyWalk ? 'Enfant' : 'Cavalier' ?> <?= $index + 1 ?> · <?= escape($rider['nom'] ?? 'Nom à renseigner') ?></h3>
          <dl class="coordination-details">
            <?php foreach ($riderFields as $field => [$label, $unit, $instruction]):
                if ($field === 'nom') continue;
                $value = $rider[$field] ?? '';
                $display = $value === '' ? $instruction : ($unit === '' ? (string) $value : $quantity($value, $unit)); ?>
              <div><dt><?= escape($label) ?></dt><dd><?= escape($display) ?></dd></div>
            <?php endforeach; ?>
            <?php if ($ponyWalk): ?><div><dt>Adulte qui tient le poney</dt><dd><?= escape($adultOptions[$rider['meneur_ref'] ?? ''] ?? 'Adulte meneur à désigner avant la balade') ?></dd></div><?php endif; ?>
            <div><dt>Préparation</dt><dd><?= $ponyWalk ? 'Poney non affecté' : 'Cheval non affecté' ?></dd></div>
          </dl>
          <?php if (isset($rider['poids']) && (float) str_replace(',', '.', (string) $rider['poids']) > 90): ?>
            <p class="demandes-event-work">Poids déclaré supérieur à 90 kg. Vérifier avec le moniteur si ce plafond concerne l’activité.</p>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
<?php if ($ponyWalk || $adultOptions): ?>
  <section class="paper-panel coordination-panel" aria-labelledby="titre-adultes">
    <h2 id="titre-adultes">Adultes accompagnateurs</h2>
    <?php if (!$adultOptions): ?><p class="plain-empty">Aucun adulte accompagnateur renseigné.</p><?php endif; ?>
    <ul class="coordination-list">
      <?php foreach ($adultOptions as $ref => $name): ?>
        <li><strong><?= escape($name) ?></strong> · <?= isset($ledBy[$ref]) ? 'Tient le poney de ' . escape($ledBy[$ref]) : 'Accompagnateur' ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
<section class="paper-panel coordination-panel" aria-labelledby="titre-suivi">
  <h2 id="titre-suivi">Suivi du dossier</h2>
  <div class="demandes-states">
    <div>
      <h3>Complétude</h3>
      <?php if ($canWrite && !empty($record['capture_progressive']) && $record['missing_fields']): ?>
        <p>Renseignements à compléter · <?= escape(implode(' · ', $record['missing_fields'])) ?></p>
      <?php endif; ?>
      <?php if ($missing === []): ?>
        <p>Les renseignements de cette fiche sont saisis.</p>
      <?php else: ?>
        <ul class="demandes-missing"><?php foreach ($missing as $item): ?><li><?= escape($item) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
    <div><h3>Préparation</h3><p><?= $ponyWalk ? 'Aucune affectation de poney enregistrée.' : 'Aucune affectation de cheval enregistrée.' ?></p></div>
  </div>
</section>
