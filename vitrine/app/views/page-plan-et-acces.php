<?php
$phone = clientPublicPhone();
$contact = clientPublicContact();
$directions = clientPublicDirections();
?>
<article class="plan-guide" aria-labelledby="titre-plan">
  <div class="plan-ouverture">
    <header class="plan-intro intro-centree">
      <p class="plan-lieu">Saint-François · Guadeloupe</p>
      <h1 id="titre-plan">Plan <em>et accès.</em></h1>
      <p>Repérez la carrière, les bâtiments et les chemins du haras.</p>
    </header>
    <?php if ($hasAurumVisit): ?>
      <figure class="plan-maquette" data-visite-cadre>
        <button class="plan-hauteur" type="button" aria-controls="plan-interactif" aria-pressed="false" data-plan-height hidden>Hauteur compacte</button>
        <iframe id="plan-interactif" class="plan-maquette-cadre" src="/visite-integree?depuis=pratique"
                title="Plan interactif du haras" loading="eager"></iframe>
        <figcaption>
          <span>Maquette du haras · IGN et Data ES</span>
          <div class="plan-maquette-actions">
            <a class="plan-repere" href="#arrivee">Préparer mon arrivée</a>
            <a class="plan-repere" href="/visite-aurum?depuis=pratique" data-visite-pleine-page>Voir en pleine page</a>
          </div>
        </figcaption>
      </figure>
    <?php else: ?>
      <div class="plan-remplacement intro-centree">
        <h2>Une maquette <em>de démonstration.</em></h2>
        <p>Explorez trois lieux imaginaires inspirés du haras.</p>
        <a class="plan-repere action-picto" href="/visite-village?depuis=pratique"><?= clientIcon('compass') ?><span>Explorer la maquette</span></a>
        <a class="plan-repere" href="#arrivee">Préparer mon arrivée</a>
      </div>
    <?php endif; ?>
  </div>
  <section class="plan-arrivee" id="arrivee" aria-labelledby="titre-arrivee" tabindex="-1">
    <h2 class="titre-centre" id="titre-arrivee">Avant de <em>partir.</em></h2>
    <div class="intro-centree">
      <h3>Situer le haras</h3>
      <p><?= escape($publicAddress ?? 'Saint-François, Guadeloupe') ?></p>
      <p>Code de localisation <strong class="plan-code">7PJF+2P</strong></p>
      <p>Le point de rendez-vous et le stationnement sont à préciser avec l’équipe.</p>
      <div class="plan-contact-actions">
        <a class="client-button client-button-secondary action-picto" href="<?= escape($directions['google']) ?>" target="_blank" rel="noopener noreferrer"><?= clientIcon('pin') ?><span>Google Maps</span></a>
        <a class="client-button client-button-secondary action-picto" href="<?= escape($directions['waze']) ?>" target="_blank" rel="noopener noreferrer"><?= clientIcon('pin') ?><span>Waze</span></a>
      </div>
    </div>
    <section class="plan-contact intro-centree" id="contact" aria-labelledby="titre-contact-plan" tabindex="-1">
      <?php if ($contactOffer !== null): ?>
        <h3 id="titre-contact-plan"><?= escape($contactOffer['nom']) ?></h3>
        <p class="plan-prestation-reperes"><?= escape(clientPublishedDuration($contactOffer)) ?> · <?= escape(clientPublicPrice($contactOffer['centimes'])) ?></p>
        <p><?= ($contactOffer['statut'] ?? null) === 'ouverte'
            ? 'Indiquez la date souhaitée, le nombre de participants et leur niveau. Le haras confirme le créneau et les places.'
            : 'Renseignez-vous auprès du haras sur les prochaines disponibilités et les conditions de cette prestation.' ?></p>
      <?php else: ?>
        <h3 id="titre-contact-plan">Contacter le Haras</h3>
      <?php endif; ?>
      <?php if ($contactOffer !== null): ?>
        <p>Paiement sur place après confirmation de la sortie.</p>
      <?php endif; ?>
      <p class="plan-horaires action-picto">
        <?= clientIcon('clock') ?><span>Du mercredi au dimanche<br><strong><time datetime="08:30">8 h 30</time> – <time datetime="19:00">19 h</time></strong></span>
      </p>
      <div class="plan-contact-actions">
        <?php if (getenv('HARAS_GOOGLE_RESERVATION_PREVIEW') === '1'): ?>
          <a class="client-button action-picto" href="/demande-reservation"><?= clientIcon('calendar') ?><span>Demander une réservation</span></a>
        <?php endif; ?>
        <?php if ($phone !== null): ?>
          <a class="client-button client-button-secondary action-picto" href="tel:<?= escape($phone['dial']) ?>"><?= clientIcon('phone') ?><span><?= escape($phone['number']) ?></span></a>
        <?php endif; ?>
        <a class="client-button client-button-secondary action-picto" href="mailto:<?= escape($contact['courriel']) ?>"><?= clientIcon('mail') ?><span>Nous écrire</span></a>
        <a class="client-button client-button-secondary action-picto" href="<?= escape($contact['facebook']) ?>"><?= clientIcon('facebook') ?><span>Facebook</span></a>
      </div>
      <?php if ($contactOffer !== null): ?>
        <a class="plan-repere" href="<?= $publishedOffers === [] ? '/activites' : '/activites#prestations' ?>">Voir les activités</a>
      <?php endif; ?>
    </section>
  </section>
</article>
