<article class="plan-guide" aria-labelledby="titre-plan">
  <div class="plan-ouverture">
    <header class="plan-intro">
      <p class="plan-lieu">Saint-François · Guadeloupe</p>
      <h1 id="titre-plan">Plan <em>et accès.</em></h1>
      <p>Repérez la carrière, les bâtiments et les chemins du haras avant votre venue.</p>
      <a class="plan-repere" href="#arrivee">Préparer mon arrivée <span aria-hidden="true">↓</span></a>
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
      <div class="plan-remplacement">
        <h2>Un aperçu <em>du village.</em></h2>
        <p>La maquette du haras est indisponible sur cet aperçu. Vous pouvez explorer un village équestre fictif en attendant.</p>
        <a class="plan-repere action-picto" href="/visite-village?depuis=pratique"><?= clientIcon('compass') ?><span>Explorer le village fictif</span></a>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($hasAurumVisit): ?>
    <section class="plan-modes" aria-label="Vues disponibles dans le plan interactif">
      <div><h2>En relief</h2><p>Tournez autour de la maquette pour découvrir le terrain et ses volumes.</p></div>
      <div><h2>Vue en plan</h2><p>Passez à la vue du dessus pour situer les espaces les uns par rapport aux autres.</p></div>
      <div><h2>Au sol · 360°</h2><p>Regardez autour de vous à hauteur de visiteur dans la maquette.</p></div>
    </section>
  <?php endif; ?>
  <section class="plan-arrivee" id="arrivee" aria-labelledby="titre-arrivee">
    <h2 id="titre-arrivee">Avant de <em>partir.</em></h2>
    <div>
      <h3>Situer le haras</h3>
      <p>Saint-François, Guadeloupe</p>
      <p>Code de localisation <strong class="plan-code">7PJF+2P</strong></p>
      <p>Le point de rendez-vous et le stationnement sont à préciser avec l’équipe.</p>
    </div>
    <div id="contact">
      <h3>Préparer sa demande</h3>
      <p>Choisissez votre activité pour indiquer la composition de votre groupe et la date souhaitée. L’équipe doit confirmer le créneau et le tarif.</p>
      <a class="plan-repere" href="/activites">Choisir une activité <span aria-hidden="true">→</span></a>
    </div>
  </section>
</article>
