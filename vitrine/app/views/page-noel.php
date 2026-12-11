<?php
$archived = clientNoelArchive($programme);
$hour = static fn(string $time): string => (int) substr($time, 0, 2) . ' h';
?>
<article class="client-wrap events-page noel-page" aria-labelledby="titre-noel">
  <header class="noel-hero" data-noel-motion>
    <?php require __DIR__ . '/decor-noel.php'; ?>
    <div class="noel-hero-copy">
      <p class="event-label"><?= escape($programme['periode']) ?><?= $archived ? ' · Programme archivé' : '' ?></p>
      <h1 id="titre-noel">Les vacances de Noël</h1>
      <p><?= escape($programme['accroche']) ?></p>
      <?php if (!$archived): ?>
        <div class="noel-actions">
          <a class="client-button" href="<?= escape(clientNoelDemandeUrl()) ?>">Simuler une demande</a>
          <a class="client-button noel-button-secondary" href="#titre-tarifs-noel">Voir les formules</a>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <section class="noel-introduction" aria-labelledby="titre-ateliers">
    <h2 id="titre-ateliers"><?= escape($programme['intro_titre']) ?></h2>
    <p><?= escape($programme['intro']) ?></p>
    <div class="noel-workshops">
      <?php foreach ($programme['ateliers'] as $id => $atelier): ?>
        <section class="noel-card" aria-labelledby="atelier-<?= escape($id) ?>">
          <h3 id="atelier-<?= escape($id) ?>"><?= escape($atelier['nom']) ?></h3>
          <p class="noel-ateliers-meta">De <?= $atelier['age_min'] ?> à <?= $atelier['age_max'] ?> ans
            <span><time datetime="<?= $atelier['debut'] ?>"><?= $hour($atelier['debut']) ?></time>–<time datetime="<?= $atelier['fin'] ?>"><?= $hour($atelier['fin']) ?></time></span></p>
          <p class="noel-quote">« <?= escape($atelier['citation']) ?> »</p>
          <p><?= escape($atelier['description']) ?></p>
          <p class="noel-workshop-content"><strong>Au programme</strong> <?= escape($atelier['programme']) ?></p>
        </section>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="noel-spectacle" aria-labelledby="titre-spectacle">
    <h2 id="titre-spectacle">Une création commune, un spectacle !</h2>
    <p><?= escape($programme['spectacle']) ?></p>
    <p class="noel-quote"><?= escape($programme['spectacle_citation']) ?></p>
  </section>

  <section aria-labelledby="titre-dates">
    <h2 id="titre-dates">Dates et temps forts</h2>
    <div class="noel-schedule">
      <section class="noel-card" aria-labelledby="titre-dates-ateliers">
        <h3 id="titre-dates-ateliers">Ateliers</h3>
        <p>Décembre 2026</p>
        <ul class="noel-days">
          <?php foreach ($programme['dates_ateliers'] as $date): ?>
            <li><time datetime="<?= $date ?>" aria-label="<?= (int) substr($date, -2) ?> décembre 2026"><?= (int) substr($date, -2) ?></time></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <dl class="noel-highlights">
        <?php foreach ($programme['temps_forts'] as $tempsFort): ?>
          <div>
            <dt><time datetime="<?= $tempsFort['date'] ?>"><?= escape($tempsFort['libelle_date']) ?></time></dt>
            <dd><?= escape($tempsFort['titre']) ?>
              <?php if ($tempsFort['horaire'] !== null): ?><small><?= escape($tempsFort['horaire']) ?></small><?php endif; ?>
            </dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </div>
  </section>

  <section aria-labelledby="titre-tarifs-noel">
    <h2 id="titre-tarifs-noel">Formules et tarifs</h2>
    <p>Des ateliers accessibles, avec un vrai temps de création et d’accompagnement.</p>
    <div class="noel-table-wrap">
      <table class="noel-table" aria-labelledby="titre-tarifs-noel">
        <thead><tr><th scope="col">Formule</th><th scope="col">Durée</th><th scope="col">Tarif</th></tr></thead>
        <tbody>
          <?php foreach ($programme['formules'] as $formule): ?>
            <tr>
              <th scope="row">
                <?php if (!$archived): ?>
                  <a class="noel-demande-formule" href="<?= escape(clientNoelDemandeUrl($formule['id'])) ?>"
                     aria-label="<?= escape('Simuler une demande pour ' . $formule['nom']) ?>"><?= escape($formule['nom']) ?></a>
                <?php else: ?>
                  <?= escape($formule['nom']) ?>
                <?php endif; ?>
                <?php if ($formule['atelier'] !== null): ?><small><?= escape($formule['atelier']) ?></small><?php endif; ?>
              </th>
              <td><?= $formule['heures'] ?> h</td>
              <td><strong><?= escape(clientPublicPrice($formule['centimes'])) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="noel-gouter"><strong><?= escape($programme['gouter']) ?></strong></p>
  </section>

  <section class="noel-card noel-lunch" aria-labelledby="titre-midi">
    <h2 id="titre-midi">Journée complète et pause du midi</h2>
    <p><?= escape($programme['midi']) ?></p>
  </section>

  <section class="noel-approach" aria-label="La démarche des ateliers">
    <div>
      <h2>Une démarche créative et éco-responsable</h2>
      <p><?= escape($programme['reemploi']) ?></p>
    </div>
    <div>
      <h2>Une approche centrée sur l’expression et les émotions</h2>
      <p><?= escape($programme['expression']) ?></p>
      <p class="noel-quote"><?= escape($programme['demarche']) ?></p>
    </div>
  </section>

  <section class="noel-venue" aria-labelledby="titre-venue-noel">
    <h2 id="titre-venue-noel"><?= $archived ? 'Lieu de l’événement' : 'Inscriptions et renseignements' ?></h2>
    <p>Le Haras · Chemin de la Princesse, 97118 Saint-François</p>
    <?php if ($archived): ?>
      <p>Cette édition est terminée.</p>
    <?php else: ?>
      <p>WhatsApp <strong><?= escape($programme['whatsapp']) ?></strong></p>
      <p><strong><?= $programme['places_par_atelier'] ?> places par atelier</strong></p>
      <div class="client-actions noel-venue-actions">
        <a class="client-button noel-demande-lien" href="<?= escape(clientNoelDemandeUrl()) ?>">Simuler une demande d’inscription</a>
      </div>
    <?php endif; ?>
  </section>
</article>
