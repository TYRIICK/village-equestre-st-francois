<?php
$catalogueUrl = static fn(string $filter): string =>
    '/client-vitrine.html' . ($filter === 'toutes' ? '' : '?public=' . rawurlencode($filter));
$previewUrl = static fn(string $base, string $code): string =>
    $base . (str_contains($base, '?') ? '&' : '?') . 'apercu=' . rawurlencode($code);
$offerUrl = static fn(string $code, string $filter): string =>
    '/client-vitrine.html?activite=' . rawurlencode($code) . ($filter === 'toutes' ? '' : '&public=' . rawurlencode($filter));
$requestUrl = static fn(string $code, string $public, string $filter): string =>
    ($public === 'groupe' ? '/client-groupes.html' : '/client-reservation.html') . '?produit=' . rawurlencode($code)
    . ($filter === 'toutes' ? '' : '&public=' . rawurlencode($filter));
$imageSources = static function (string $file, int $width): string {
    $sources = clientAsset(substr($file, 0, -5) . '-600.webp') . ' 600w, ';
    if ($file === '/assets/domaine.webp') {
        $sources .= clientAsset('/assets/domaine-1000.webp') . ' 1000w, ';
    }
    return $sources . clientAsset($file) . ' ' . $width . 'w';
};
$mainSizes = '(max-width: 760px) calc(100vw - 2rem), (max-width: 1300px) 57vw, 780px';
$previewSizes = '(max-width: 760px) calc(100vw - 2rem), (max-width: 1300px) 52vw, 690px';

$image = static function (
    string $file, int $width, int $height, string $alt, string $sizes, bool $priority = false, bool $preview = false
) use ($imageSources): void { ?>
  <img src="<?= escape(clientAsset($file)) ?>" width="<?= $width ?>" height="<?= $height ?>"
       <?= $priority ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>
       srcset="<?= escape($imageSources($file, $width)) ?>" sizes="<?= escape($sizes) ?>" alt="<?= escape($alt) ?>"
       <?= $preview ? 'data-carnet-image' : '' ?>>
<?php };

$trail = static function (string $class = ''): void { ?>
  <svg class="carnet-trait<?= $class !== '' ? ' ' . escape($class) : '' ?>" viewBox="0 0 640 160" fill="none" aria-hidden="true" focusable="false">
    <path d="M2 142C137 123 195 31 281 32c83 1 43 114 130 106 64-5 102-94 226-126" pathLength="1" vector-effect="non-scaling-stroke"/>
  </svg>
<?php };

$explorer = static function (bool $home) use (
    $catalogueUrl, $previewUrl, $offerUrl, $imageSources, $image, $previewSizes, $visibleOffers, $previewCode, $audience,
    $audiences
): void {
    $filter = $home ? 'toutes' : $audience;
    $selectionBase = $home ? '/' : $catalogueUrl($filter);
    $origin = $home ? '&depuis=accueil' : '';
    $preview = $visibleOffers[$previewCode];
    $sizes = $home ? '(max-width: 760px) calc(100vw - 2rem), (max-width: 1310px) 57vw, 710px' : $previewSizes;
    $detailLabel = static fn(string $name): string => $home ? 'Voir la fiche « ' . $name . ' »' : 'Découvrir ' . $name;
?>
  <section class="carnet-explorer <?= $home ? 'carnet-activities' : 'client-wrap' ?>" id="activites" aria-labelledby="titre-exploration" data-carnet-explorer>
    <?php if (!$home): ?>
      <header class="carnet-section-head">
        <h1 id="titre-exploration">Le catalogue <em>du haras.</em></h1>
        <p class="client-lede">Filtrez les offres par public, puis choisissez une activité pour en découvrir la fiche.</p>
        <a class="carnet-preview-jump" href="#apercu-activite">Aller à l’aperçu <span aria-hidden="true">↓</span></a>
      </header>
      <nav class="client-filters" aria-label="Filtrer les activités">
        <?php foreach ($audiences as $name => $label): ?>
          <a class="client-button client-button-secondary" href="<?= escape($catalogueUrl($name) . '#activites') ?>"
             <?= $filter === $name ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <div class="carnet-explorer-layout<?= $home ? ' client-wrap carnet-activities-spread' : '' ?>">
      <?php if ($home): ?>
      <header class="carnet-section-head carnet-activities-intro">
        <h2 id="titre-exploration">À chacun <em>son échappée.</em></h2>
        <p class="client-lede">Cinq activités à découvrir en famille, à cheval ou en groupe.</p>
      </header>
      <?php endif; ?>
      <div class="carnet-choice-index">
      <ol class="carnet-choices" aria-label="Activités à explorer">
        <?php foreach ($visibleOffers as $code => $item): ?>
          <li id="<?= escape('activite-' . $code) ?>">
            <a class="carnet-choice" href="<?= escape($previewUrl($selectionBase, $code) . '#activites') ?>"
               aria-controls="apercu-activite"
               data-carnet-choice="<?= escape($code) ?>" data-image="<?= escape(clientAsset($item['image'])) ?>"
               data-srcset="<?= escape($imageSources($item['image'], 1000)) ?>" data-sizes="<?= escape($sizes) ?>"
               data-height="<?= (int) $item['hauteur'] ?>"
               data-alt="<?= escape($item['alt']) ?>" data-title="<?= escape($item['nom']) ?>"
               data-description="<?= escape($item['description']) ?>" data-meta="<?= escape($item['orientation']) ?>"
               data-destination="<?= escape($offerUrl($code, $filter) . $origin) ?>"
               data-destination-label="<?= escape($detailLabel($item['nom'])) ?>"
               <?= $code === $previewCode ? 'aria-current="true"' : '' ?>>
              <?php if ($home): ?>
                <img class="carnet-choice-thumbnail" src="<?= escape(clientAsset(substr($item['image'], 0, -5) . '-vignette.webp')) ?>"
                     width="144" height="108" loading="lazy" decoding="async" alt="">
              <?php endif; ?>
              <span class="carnet-choice-meta"><?= escape($item['repere']) ?></span>
              <span class="carnet-choice-title"><?= escape($item['nom']) ?></span>
              <span class="carnet-choice-arrow" aria-hidden="true"><?= $home ? '→' : '↗' ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($home): ?>
        <a class="carnet-preview-jump" href="#apercu-activite">Aller à l’aperçu <span aria-hidden="true">↓</span></a>
      <?php endif; ?>
      </div>
      <article class="carnet-preview" id="apercu-activite" aria-labelledby="titre-apercu" tabindex="-1">
        <figure class="carnet-preview-media">
          <?php if ($home): ?>
          <div class="carnet-activities-panorama">
            <div class="carnet-activities-camera">
          <?php endif; ?>
          <?php $image($preview['image'], 1000, $preview['hauteur'], $preview['alt'], $sizes, !$home, true); ?>
          <?php if ($home): ?>
            </div>
          </div>
          <?php endif; ?>
          <span class="carnet-preview-image-message" data-carnet-image-message hidden>Illustration indisponible</span>
          <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
        </figure>
        <div class="carnet-preview-copy">
          <div>
            <p class="client-kicker" data-carnet-meta><?= escape($preview['orientation']) ?></p>
            <?php if ($home): ?>
              <h3 id="titre-apercu" data-carnet-title><?= escape($preview['nom']) ?></h3>
            <?php else: ?>
              <h2 id="titre-apercu" data-carnet-title><?= escape($preview['nom']) ?></h2>
            <?php endif; ?>
            <p data-carnet-description><?= escape($preview['description']) ?></p>
          </div>
          <a class="client-button action-picto" href="<?= escape($offerUrl($previewCode, $filter) . $origin) ?>" data-carnet-destination>
            <?= clientIcon('book') ?>
            <span <?= $home ? 'class="client-sr-only" ' : '' ?>data-carnet-destination-label><?= escape($detailLabel($preview['nom'])) ?></span>
            <?php if ($home): ?><span aria-hidden="true">Voir la fiche</span><?php endif; ?>
          </a>
        </div>
        <p class="client-sr-only" role="status" data-carnet-status></p>
      </article>
    </div>
  </section>
<?php };

if ($mode === 'accueil'): ?>
  <section class="carnet-opening" id="decouvrir" tabindex="-1" data-carnet-opening aria-labelledby="titre-accueil">
    <div class="client-wrap carnet-hero">
      <div class="carnet-hero-copy">
        <p class="client-kicker">Saint-François · Guadeloupe</p>
        <h1 id="titre-accueil"><span>L’île,</span> <span>au rythme</span> <em>du cheval.</em></h1>
        <p class="client-lede">Le temps d’une rencontre avec les chevaux. Le plaisir d’être dehors.</p>
        <div class="client-actions">
          <a class="client-button action-picto" href="/activites"><?= clientIcon('compass') ?><span>Explorer les activités</span></a>
          <a class="client-button client-button-secondary action-picto" href="/plan-et-acces"><?= clientIcon('pin') ?><span>Préparer votre visite</span></a>
        </div>
      </div>
      <figure class="carnet-hero-media">
        <div class="carnet-opening-shot">
          <?php $image('/assets/domaine.webp', 1774, 887, 'Un cheval alezan dans la lumière dorée d’un pâturage tropical.', '(min-width: 860px) and (min-height: 560px) 100vw, ' . $mainSizes, true); ?>
        </div>
        <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
      </figure>
      <?php $trail('carnet-trait-hero'); ?>
    </div>
  </section>

  <?php $explorer(true); ?>

  <section class="carnet-pause" id="histoire" aria-labelledby="titre-histoire">
    <span class="carnet-pause-lisiere" aria-hidden="true"></span>
    <div class="client-wrap carnet-pause-layout">
      <header class="carnet-pause-heading">
        <div class="carnet-pause-signature">
          <p class="client-kicker">Chimen a Chouval</p>
          <?php $trail('carnet-trait-pause'); ?>
        </div>
        <h2 id="titre-histoire">D’abord, <em>le lien.</em></h2>
      </header>
      <figure class="carnet-pause-media">
        <div class="carnet-grooming-shot">
          <?php $image($offers['chimen']['image'], 1000, 667, 'Une enfant passe la brosse sur l’encolure d’un poney alezan.', '(max-width: 700px) 224vw, (max-width: 1300px) 125vw, 1000px'); ?>
        </div>
        <figcaption class="client-note">Illustration du pansage · visuel d’ambiance généré</figcaption>
      </figure>
      <div class="carnet-pause-copy">
        <p>Avant le tour en main, il y a la rencontre. Le parcours invite à observer les poneys, découvrir les gestes du pansage et se préparer ensemble.</p>
        <a class="client-button action-picto" href="/la-rencontre"><?= clientIcon('horse') ?><span>Suivre le parcours en famille</span></a>
      </div>
    </div>
  </section>

  <section class="client-wrap carnet-pratique carnet-arrival" id="infos-pratiques" aria-labelledby="titre-infos">
    <div class="carnet-arrival-feature">
      <header class="carnet-section-head carnet-arrival-intro">
        <h2 id="titre-infos">Préparer <em>votre venue.</em></h2>
        <?php if ($hasAurumVisit): ?>
          <p>Survolez le haras, consultez le plan ou explorez le terrain au sol.</p>
        <?php else: ?>
          <p>Découvrez les lieux du parcours sur la maquette de démonstration.</p>
        <?php endif; ?>
      </header>
      <?php if ($hasAurumVisit): ?>
        <figure class="carnet-atlas">
          <a class="carnet-plan-link" href="/visite-aurum?depuis=accueil">
            <span class="carnet-plan-window">
              <span class="carnet-plan-print">
                <img src="<?= escape(clientAsset('/assets/visite-relief.webp')) ?>" alt=""
                  srcset="<?= escape(clientAsset('/assets/visite-relief-600.webp')) ?> 600w, <?= escape(clientAsset('/assets/visite-relief.webp')) ?> 1248w"
                  sizes="(orientation: portrait) min(calc(100vw - 2rem), 76rem), (max-width: 700px) calc(100vw - 2rem), (max-width: 1300px) 57vw, 710px"
                  width="1248" height="702" loading="lazy" decoding="async">
              </span>
            </span>
            <span class="carnet-plan-action action-picto"><?= clientIcon('compass') ?><span>Ouvrir le plan 3D</span></span>
          </a>
          <figcaption>Maquette du haras · Données IGN et Data ES</figcaption>
        </figure>
      <?php else: ?>
        <a class="client-button carnet-plan-fallback action-picto" href="/visite-village?depuis=accueil"><?= clientIcon('compass') ?><span>Explorer le village fictif</span></a>
      <?php endif; ?>
    </div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Situer le haras</h3>
        <p>Saint-François, Guadeloupe</p>
        <p class="carnet-location-code">Code de localisation <strong>7PJF+2P</strong></p>
        <p class="client-note">Le point d’accueil et le stationnement sont à préciser avec l’équipe avant de venir.</p>
      </article>
      <article id="contact">
        <h3>Échanger avec l’équipe</h3>
        <p>Choisissez une activité pour préparer votre demande. La date, le tarif et les conditions sont à confirmer avec le haras.</p>
        <p class="client-note">Les coordonnées de contact en ligne restent à confirmer.</p>
        <a class="carnet-catalogue-link action-picto" href="/activites"><?= clientIcon('compass') ?><span>Choisir une activité</span></a>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'catalogue'): ?>
  <?php $explorer(false); ?>
  <section class="client-wrap carnet-pratique" id="parcours" aria-labelledby="titre-parcours">
    <div class="carnet-section-head"><h2 id="titre-parcours">Préparer <em>votre venue.</em></h2></div>
    <div class="carnet-pratique-grid">
      <article>
        <?php if ($audience === 'groupe'): ?>
          <h3>Pour une sortie en groupe</h3>
          <p>Comparez les trois formules pour un anniversaire, une classe ou une journée d’équipe.</p>
          <a class="client-button client-button-secondary action-picto" href="/groupes"><?= clientIcon('people') ?><span>Préparer une sortie en groupe</span></a>
        <?php elseif ($audience === 'cavalier'): ?>
          <h3>Les autres activités du haras</h3>
          <p>Découvrez aussi les rencontres avec les poneys et les sorties en groupe.</p>
          <a class="client-button client-button-secondary action-picto" href="/activites"><?= clientIcon('book') ?><span>Voir les cinq activités</span></a>
        <?php else: ?>
          <h3>Pour une visite en famille</h3>
          <p>Découvrez les gestes du pansage et le rôle de chacun pendant la visite Chimen a Chouval.</p>
          <a class="client-button client-button-secondary action-picto" href="/la-rencontre"><?= clientIcon('horse') ?><span>Voir le parcours en famille</span></a>
        <?php endif; ?>
      </article>
      <article>
        <h3>Avant de vous déplacer</h3>
        <p>Retrouvez le code de localisation du haras et les points à préciser avant votre sortie.</p>
        <a class="client-button client-button-secondary action-picto" href="/plan-et-acces"><?= clientIcon('pin') ?><span>Informations pratiques</span></a>
      </article>
      <article>
        <h3>Visiter le village équestre</h3>
        <?php $visitQuery = http_build_query(['depuis' => 'catalogue', 'public' => $audience, 'apercu' => $previewCode]); ?>
        <?php if ($hasAurumVisit): ?>
          <p>Explorez le terrain en plan, en 3D et au sol.</p>
          <a class="client-button client-button-secondary action-picto" data-catalogue-visite href="/visite-aurum?<?= escape($visitQuery) ?>"><?= clientIcon('compass') ?><span>Découvrir le plan 3D</span></a>
        <?php else: ?>
          <p>Explorez un domaine fictif en plan et en 3D.</p>
          <a class="client-button client-button-secondary action-picto" data-catalogue-visite href="/visite-village?<?= escape($visitQuery) ?>"><?= clientIcon('compass') ?><span>Découvrir la visite interactive</span></a>
        <?php endif; ?>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'fiche'): ?>
  <?php
    $demandLink = $requestUrl($offerCode, $offer['public'], $audience) . $originQuery;
    $demandLabel = $offer['public'] === 'groupe' ? 'Préparer une demande de devis' : 'Préparer une demande de visite';
    $demandIcon = $offer['public'] === 'groupe' ? 'file' : 'calendar';
  ?>
  <div class="client-wrap carnet-fiche">
    <?php [$backLink, $backLabel] = clientOfferReturn($offerCode, $audience, $navigationPath); ?>
    <nav class="client-breadcrumbs" aria-label="Retour à la sélection">
      <a href="<?= escape($backLink) ?>"><?= escape($backLabel) ?></a>
    </nav>
    <section class="carnet-hero carnet-detail-hero" aria-labelledby="titre-fiche">
      <div class="carnet-hero-copy">
        <p class="client-kicker"><?= escape($offer['repere']) ?></p>
        <h1 id="titre-fiche"><?= escape($offer['nom']) ?></h1>
        <p class="client-lede"><?= escape($offer['orientation']) ?></p>
        <p><?= escape($offer['description']) ?></p>
        <p class="client-note">La date, le tarif et les conditions de l’activité restent à confirmer avec l’équipe.</p>
        <div class="client-actions">
          <a class="client-button action-picto" href="<?= escape($demandLink) ?>">
            <?= clientIcon($demandIcon) ?><span><?= escape($demandLabel) ?></span>
          </a>
        </div>
      </div>
      <figure class="carnet-hero-media">
        <?php $image($offer['image'], 1000, $offer['hauteur'], $offer['alt'], $mainSizes, true); ?>
        <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
      </figure>
      <?php $trail('carnet-trait-hero'); ?>
    </section>
  </div>

  <?php if ($offerCode === 'chimen'): ?>
    <section class="client-wrap carnet-recits" aria-labelledby="titre-recits">
      <div class="carnet-section-head">
        <h2 id="titre-recits">Une visite <em>en trois temps.</em></h2>
        <p class="client-lede">Voici comment le parcours Chimen a Chouval est présenté.</p>
      </div>
      <article class="carnet-recit carnet-recit-premier">
        <div class="carnet-recit-copy">
          <h3>Rencontrer.</h3>
          <p>La visite guidée donne d’abord le temps d’observer les poneys et de découvrir le haras.</p>
        </div>
      </article>
      <article class="carnet-recit carnet-recit-alt">
        <div class="carnet-recit-copy">
          <h3>Préparer.</h3>
          <p>Le pansage, qui comprend le brossage du poney, fait partie de la préparation présentée pendant la visite.</p>
        </div>
        <figure class="carnet-recit-media">
          <?php $image($offer['image'], 1000, 667, $offer['alt'], $mainSizes); ?>
          <figcaption class="client-note">Illustration du pansage · visuel d’ambiance généré</figcaption>
        </figure>
      </article>
      <article class="carnet-recit carnet-recit-dernier">
        <div class="carnet-recit-copy">
          <h3>Partager.</h3>
          <p>Pendant le tour en main, le cavalier monte et l’adulte meneur accompagne le poney à pied.</p>
        </div>
      </article>
    </section>
  <?php endif; ?>

  <section class="client-wrap carnet-pratique carnet-detail-end" aria-labelledby="titre-preparation">
    <div class="carnet-section-head"><h2 id="titre-preparation">Préparer <em>la sortie.</em></h2></div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Les informations utiles</h3>
        <p><?= escape($offer['preparation']) ?></p>
        <?php if ($offerCode === 'chimen'): ?>
          <details class="client-details" id="roles-visite-famille">
            <summary data-client-dialog="participants-famille">Comprendre les rôles des participants</summary>
            <dl class="client-facts">
              <dt>Cavalier</dt><dd>La personne qui monte le poney pendant le tour.</dd>
              <dt>Adulte meneur</dt><dd>L’adulte qui accompagne à pied et tient le poney pendant le tour.</dd>
              <dt>Visiteur supplémentaire</dt><dd>Une autre personne présente qui accompagne le groupe à pied.</dd>
            </dl>
          </details>
          <dialog id="participants-famille" class="client-dialog" aria-labelledby="titre-participants-famille">
            <h2 id="titre-participants-famille" tabindex="-1" data-client-dialog-focus>Les participants à Chimen</h2>
            <div data-client-dialog-body></div>
            <button type="button" class="client-button client-button-secondary" data-client-dialog-close>Fermer</button>
          </dialog>
        <?php endif; ?>
      </article>
      <article>
        <h3>Vos questions</h3>
        <?php foreach ($offer['questions'] as $question => $answer): ?>
          <details class="client-details">
            <summary><?= escape($question) ?></summary>
            <p><?= escape($answer) ?></p>
          </details>
        <?php endforeach; ?>
        <a class="client-button client-button-secondary action-picto" href="/plan-et-acces"><?= clientIcon('pin') ?><span>Informations pratiques</span></a>
      </article>
    </div>
    <div class="client-actions">
      <a class="client-button action-picto" href="<?= escape($demandLink) ?>">
        <?= clientIcon($demandIcon) ?><span><?= escape($demandLabel) ?></span>
      </a>
      <?php if ($relatedCode !== null): ?>
        <a class="client-button client-button-secondary" href="<?= escape($offerUrl($relatedCode, $audience) . $originQuery) ?>">Découvrir aussi <?= escape($offers[$relatedCode]['nom']) ?></a>
      <?php else: ?>
        <a class="client-button client-button-secondary" href="/activites">Voir les cinq activités</a>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <section class="client-wrap client-section">
    <h1>Activité introuvable</h1>
    <p>Choisissez une activité dans le catalogue pour retrouver sa fiche.</p>
    <a class="client-button" href="/client-vitrine.html">Voir les activités</a>
  </section>
<?php endif; ?>
