<article class="plan-guide" aria-labelledby="titre-plan">
  <div class="plan-ouverture">
    <header class="plan-intro intro-centree">
      <p class="plan-lieu">Saint-François · Guadeloupe</p>
      <h1 id="titre-plan">Plan <em>et accès.</em></h1>
      <p>Repérez la carrière, les bâtiments et les chemins du haras avant votre venue.</p>
      <a class="plan-repere" href="#arrivee">Préparer mon arrivée</a>
    </header>
    <?php if ($hasAurumVisit): ?>
      <figure class="plan-maquette">
        <a href="/visite-aurum?depuis=pratique" aria-labelledby="ouvrir-plan">
          <img src="<?= escape(clientAsset('/assets/visite-relief.webp')) ?>"
               srcset="<?= escape(clientAsset('/assets/visite-relief-600.webp')) ?> 600w, <?= escape(clientAsset('/assets/visite-relief.webp')) ?> 1248w"
               sizes="(max-width: 760px) calc(100vw - 2rem), (max-width: 1450px) 60vw, 52rem"
               width="1248" height="702" fetchpriority="high"
               alt="Maquette du haras vue en relief, avec ses bâtiments, sa carrière et ses chemins.">
          <span class="action-picto" id="ouvrir-plan"><?= clientIcon('compass') ?><span>Ouvrir le plan 3D</span></span>
        </a>
        <figcaption>Maquette du haras · IGN et Data ES</figcaption>
      </figure>
    <?php else: ?>
      <div class="plan-remplacement intro-centree">
        <h2>Une maquette <em>de démonstration.</em></h2>
        <p>Explorez trois lieux imaginaires inspirés du haras.</p>
        <a class="plan-repere action-picto" href="/visite-village?depuis=pratique"><?= clientIcon('compass') ?><span>Explorer la maquette</span></a>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($hasAurumVisit): ?>
    <section class="plan-modes" aria-label="Vues disponibles dans le plan interactif">
      <div class="intro-centree"><h2>En relief</h2><p>Tournez autour de la maquette pour découvrir le terrain et ses volumes.</p></div>
      <div class="intro-centree"><h2>Vue en plan</h2><p>Passez à la vue du dessus pour situer les espaces les uns par rapport aux autres.</p></div>
      <div class="intro-centree"><h2>Au sol · 360°</h2><p>Regardez autour de vous à hauteur de visiteur dans la maquette.</p></div>
    </section>
  <?php endif; ?>
  <section class="plan-arrivee" id="arrivee" aria-labelledby="titre-arrivee">
    <h2 class="titre-centre" id="titre-arrivee">Avant de <em>partir.</em></h2>
    <div class="intro-centree">
      <h3>Situer le haras</h3>
      <p><?= escape($publicAddress ?? 'Saint-François, Guadeloupe') ?></p>
      <p>Code de localisation <strong class="plan-code">7PJF+2P</strong></p>
      <p>Le point de rendez-vous et le stationnement sont à préciser avec l’équipe.</p>
    </div>
    <div class="intro-centree" id="contact">
      <h3>Contacter le haras</h3>
      <p><?= $publishedOffers === []
          ? 'Choisissez votre activité pour indiquer la composition de votre groupe et la date souhaitée. L’équipe doit confirmer le créneau et le tarif.'
          : 'Contactez le haras pour préparer votre sortie ou connaître les prochaines disponibilités.' ?></p>
      <p>Paiement sur place après confirmation de la sortie.</p>
      <div class="plan-contact-actions">
        <?php if ($phone = clientPublicPhone()): ?>
          <a class="client-button" href="tel:<?= escape($phone['dial']) ?>">Appeler · <?= escape($phone['number']) ?></a>
        <?php endif; ?>
        <?php if ($email = clientPublicContact()['courriel']): ?>
          <a class="client-button client-button-secondary" href="mailto:<?= escape($email) ?>">Écrire au haras</a>
        <?php endif; ?>
      </div>
      <a class="plan-repere" href="<?= $publishedOffers === [] ? '/activites' : '/activites#prestations' ?>">Voir les activités</a>
    </div>
  </section>
</article>
