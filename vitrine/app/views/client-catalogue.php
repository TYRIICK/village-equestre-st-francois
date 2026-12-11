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

$publicPhone = static function (): void {
    if ($phone = clientPublicPhone()): ?>
      <a class="catalogue-telephone action-picto" href="tel:<?= escape($phone['dial']) ?>"><?= clientIcon('phone') ?><span>Appeler le Haras · <?= escape($phone['number']) ?></span></a>
    <?php endif;
};

$compareOffer = static function (array $item): void { ?>
  <dl class="catalogue-reperes">
    <dt>Public</dt><dd><?= escape($item['repere']) ?></dd>
    <dt>Durée</dt><dd><?= escape($item['duree']) ?></dd>
    <dt>Départ</dt><dd><?= escape($item['depart']) ?></dd>
    <dt>Conditions</dt><dd><?= escape($item['conditions']) ?></dd>
    <dt>Ouverture</dt><dd><?= escape($item['statut_public'] ?? 'À confirmer') ?></dd>
    <dt>Tarif</dt><dd><?= escape($item['tarif_public'] ?? 'À confirmer par le haras') ?></dd>
  </dl>
<?php };

$image = static function (
    string $file, int $width, int $height, string $alt, string $sizes, bool $priority = false, bool $preview = false
) use ($imageSources): void { ?>
  <img src="<?= escape(clientAsset($file)) ?>" width="<?= $width ?>" height="<?= $height ?>"
       <?= $priority ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>
       srcset="<?= escape($imageSources($file, $width)) ?>" sizes="<?= escape($sizes) ?>" alt="<?= escape($alt) ?>"
       <?= $preview ? 'data-carnet-image' : '' ?>>
<?php };

$explorer = static function (bool $home) use (
    $catalogueUrl, $previewUrl, $offerUrl, $imageSources, $image, $previewSizes, $visibleOffers, $previewCode, $audience,
    $audiences, $compareOffer, $publishedOffers
): void {
    $filter = $home ? 'toutes' : $audience;
    $selectionBase = $home ? '/' : $catalogueUrl($filter);
    $origin = $home ? '&depuis=accueil' : '';
    $preview = $visibleOffers[$previewCode];
    $sizes = $home ? '(max-width: 760px) calc(100vw - 2rem), (max-width: 1310px) 57vw, 710px' : $previewSizes;
    $detailLabel = static fn(string $name): string => $home ? 'Voir la fiche « ' . $name . ' »' : 'Découvrir ' . $name;
    $previewMeta = static fn(array $item): string =>
        isset($item['statut_public']) ? $item['statut_public'] . ' · ' . $item['orientation'] : $item['orientation'];
?>
  <section class="carnet-explorer <?= $home ? 'carnet-activities' : 'client-wrap' ?>" id="activites" aria-labelledby="titre-exploration" data-carnet-explorer>
    <?php if (!$home): ?>
      <header class="carnet-section-head intro-centree">
        <h1 id="titre-exploration">Le catalogue <em>du haras.</em></h1>
        <p class="client-lede"><?= $publishedOffers !== [] && $filter === 'toutes'
            ? 'Retrouvez les prestations annoncées et les conditions pour préparer votre venue.'
            : 'Les créneaux et les demandes en ligne sont proposés en démonstration.' ?></p>
        <a class="carnet-preview-jump" href="#apercu-activite">Aller à l’aperçu</a>
      </header>
      <?php if ($publishedOffers !== [] && $filter === 'toutes'): ?>
        <?php require __DIR__ . '/prestations-publiees.php'; ?>
        <h2 class="prestations-demo titre-centre">Fiches de démonstration</h2>
      <?php endif; ?>
      <nav class="client-filters" aria-label="Filtrer les activités">
        <?php foreach ($audiences as $name => $label): ?>
          <a class="client-button client-button-secondary" href="<?= escape($catalogueUrl($name) . '#activites') ?>"
             <?= $filter === $name ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <div class="carnet-explorer-layout<?= $home ? ' client-wrap carnet-activities-spread' : '' ?>">
      <?php if ($home): ?>
      <header class="carnet-section-head carnet-activities-intro intro-centree">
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
               data-description="<?= escape($item['description']) ?>" data-meta="<?= escape($previewMeta($item)) ?>"
               data-destination="<?= escape($offerUrl($code, $filter) . $origin) ?>"
               data-destination-label="<?= escape($detailLabel($item['nom'])) ?>"
               <?= $code === $previewCode ? 'aria-current="true"' : '' ?>>
              <?php if ($home): ?>
                <img class="carnet-choice-thumbnail" src="<?= escape(clientAsset(substr($item['image'], 0, -5) . '-vignette.webp')) ?>"
                     width="144" height="108" loading="lazy" decoding="async" alt="">
              <?php endif; ?>
              <span class="carnet-choice-meta"><?= escape(clientOfferPublicLabel($item)) ?></span>
              <span class="carnet-choice-title"><?= escape($item['nom']) ?></span>
            </a>
            <?php if (!$home): ?>
              <div class="catalogue-comparer">
                <details>
                  <summary aria-label="<?= escape('Comparer les repères de ' . $item['nom']) ?>">Comparer les repères</summary>
                  <?php $compareOffer($item); ?>
                </details>
                <a class="catalogue-fiche-lien" href="<?= escape($offerUrl($code, $filter)) ?>" aria-label="<?= escape('Lire la fiche ' . $item['nom']) ?>">Lire la fiche</a>
              </div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($home): ?>
        <a class="carnet-preview-jump" href="#apercu-activite">Aller à l’aperçu</a>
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
          <div class="intro-centree">
            <p class="client-kicker" data-carnet-meta><?= escape($previewMeta($preview)) ?></p>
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
      <div class="carnet-hero-copy intro-centree">
        <p class="client-kicker">Saint-François · Guadeloupe</p>
        <h1 id="titre-accueil">L’île, au rythme <em>du cheval.</em></h1>
        <p class="client-lede">Le temps d’une rencontre avec les chevaux. Le plaisir d’être dehors.</p>
        <div class="client-actions">
        <a class="client-button action-picto" href="<?= $publishedOffers === [] ? '/activites' : '/activites#prestations' ?>">
          <?= clientIcon('compass') ?><span><?= $publishedOffers === [] ? 'Explorer les activités' : 'Prestations et tarifs' ?></span>
        </a>
          <a class="client-button client-button-secondary action-picto" href="/plan-et-acces"><?= clientIcon('pin') ?><span>Préparer votre visite</span></a>
        </div>
        <p class="carnet-site-note">Site en cours de développement.</p>
      </div>
      <figure class="carnet-hero-media">
        <div class="carnet-opening-shot">
          <?php $image('/assets/domaine.webp', 1774, 887, 'Un cheval alezan dans la lumière dorée d’un pâturage tropical.', '(min-width: 860px) and (min-height: 560px) 100vw, ' . $mainSizes, true); ?>
        </div>
        <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
      </figure>
    </div>
  </section>

  <?php $explorer(true); ?>

  <?php if (($programme = clientNoelProgramme()) !== null && !clientNoelArchive($programme)): ?>
    <div class="client-wrap">
      <?php
        $archived = false;
        require __DIR__ . '/encart-noel.php';
      ?>
    </div>
  <?php endif; ?>

  <section class="carnet-pause" id="histoire" aria-labelledby="titre-histoire">
    <div class="client-wrap carnet-pause-layout">
      <header class="carnet-pause-heading intro-centree">
        <p class="client-kicker">Chimen a Chouval</p>
        <h2 id="titre-histoire">D’abord, <em>le lien.</em></h2>
      </header>
      <figure class="carnet-pause-media">
        <div class="carnet-grooming-shot">
          <?php $image($offers['chimen']['image'], 1000, 667, $offers['chimen']['alt'], '(max-width: 700px) calc(100vw - 2rem), (max-width: 1500px) 60vw, 52rem'); ?>
        </div>
        <figcaption class="client-note">Illustration du pansage · visuel d’ambiance généré</figcaption>
      </figure>
      <div class="carnet-pause-copy intro-centree">
        <p>Avant le tour en main, il y a la rencontre. Le parcours invite à observer les poneys, découvrir les gestes du pansage et se préparer ensemble.</p>
        <a class="client-button action-picto" href="/la-rencontre"><?= clientIcon('horse') ?><span>Suivre le parcours en famille</span></a>
      </div>
    </div>
  </section>

  <section class="client-wrap carnet-pratique carnet-arrival" id="infos-pratiques" aria-labelledby="titre-infos">
    <div class="carnet-arrival-feature">
      <header class="carnet-section-head carnet-arrival-intro intro-centree">
        <h2 id="titre-infos">Préparer <em>votre venue.</em></h2>
        <p>Repérez le Haras sur la carte ou consultez les accès et la visite 3D.</p>
        <a class="client-button action-picto" href="/plan-et-acces"><?= clientIcon('compass') ?><span>Consulter le plan</span></a>
      </header>
      <?php
      $directions = clientPublicDirections();
      $googleMap = $directions['map'];
      ?>
      <figure class="carnet-atlas" data-carte-accueil>
        <div class="carnet-atlas-card">
          <div class="carnet-atlas-actions" role="group" aria-label="Échelle de la carte">
            <button type="button" class="carnet-plan-action" aria-controls="carte-accueil" aria-pressed="true" data-carte-source="<?= escape($googleMap . '&z=13') ?>" hidden>Vue d’ensemble</button>
            <button type="button" class="carnet-plan-action" aria-controls="carte-accueil" aria-pressed="false" data-carte-source="<?= escape($googleMap . '&z=17') ?>" hidden>Zoom sur le Haras</button>
          </div>
          <iframe id="carte-accueil" class="carnet-plan-frame" src="<?= escape($googleMap . '&z=13') ?>"
                  title="Carte pour situer Le Haras à Saint-François" loading="lazy" referrerpolicy="no-referrer"></iframe>
        </div>
        <figcaption class="carnet-itineraires">
          <strong>Itinéraire</strong>
          <a class="client-button client-button-secondary action-picto" href="<?= escape($directions['google']) ?>" target="_blank" rel="noopener noreferrer"><?= clientIcon('pin') ?><span>Google Maps</span></a>
          <a class="client-button client-button-secondary action-picto" href="<?= escape($directions['waze']) ?>" target="_blank" rel="noopener noreferrer"><?= clientIcon('pin') ?><span>Waze</span></a>
        </figcaption>
      </figure>
    </div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Venir au Haras</h3>
        <p><?= escape($publicAddress ?? 'Saint-François, Guadeloupe') ?></p>
        <p class="carnet-location-code">Code de localisation <strong>7PJF+2P</strong></p>
        <a class="client-button client-button-secondary action-picto" href="/plan-et-acces#arrivee"><?= clientIcon('pin') ?><span>Préparer mon arrivée</span></a>
      </article>
      <article id="contact">
        <h3>Choisir votre sortie</h3>
        <p>Comparez les activités et leurs tarifs. Le haras vous confirme les disponibilités et les conditions de la sortie.</p>
        <p class="client-note">Le règlement se fait sur place.</p>
        <div class="carnet-contact-actions">
          <a class="client-button action-picto" href="<?= $publishedOffers === [] ? '/activites' : '/activites#prestations' ?>"><?= clientIcon('compass') ?><span>Voir les activités</span></a>
          <a class="client-button client-button-secondary action-picto" href="/plan-et-acces#contact"><?= clientIcon('clock') ?><span>Horaires et contact</span></a>
        </div>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'catalogue'): ?>
  <?php $explorer(false); ?>
  <section class="client-wrap carnet-pratique" id="parcours" aria-labelledby="titre-parcours">
    <div class="carnet-section-head intro-centree"><h2 id="titre-parcours">Préparer <em>votre venue.</em></h2></div>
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
        <p>Retrouvez le code de localisation et les indications pour votre venue. Le spectacle équestre reste un projet pour une prochaine saison.</p>
        <?php $publicPhone(); ?>
        <a class="client-button client-button-secondary action-picto" href="/plan-et-acces"><?= clientIcon('pin') ?><span>Informations pratiques</span></a>
      </article>
      <article>
        <h3>Explorer le haras</h3>
        <?php if ($hasAurumVisit): ?>
          <p>Explorez le terrain en plan, en 3D et au sol.</p>
          <a class="client-button client-button-secondary action-picto" href="/visite-aurum"><?= clientIcon('compass') ?><span>Découvrir le plan 3D</span></a>
        <?php else: ?>
          <p>Explorez un domaine fictif en plan et en 3D.</p>
          <a class="client-button client-button-secondary action-picto" href="/visite-village"><?= clientIcon('compass') ?><span>Découvrir la visite interactive</span></a>
        <?php endif; ?>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'fiche'): ?>
  <?php
    $demandLink = $requestUrl($offerCode, $offer['public'], $audience) . $originQuery . '&simulation=1';
    $demandLabel = match ($offer['public']) {
        'cavalier' => 'Simuler une demande de balade',
        'groupe' => 'Simuler une demande de devis',
        default => 'Simuler une demande de visite',
    };
    $demandIcon = $offer['public'] === 'groupe' ? 'file' : 'calendar';
    $calendar = $offer['public'] === 'groupe' ? null : clientDemoCalendar($offerCode);
  ?>
  <div class="client-wrap carnet-fiche">
    <?php [$backLink, $backLabel] = clientOfferReturn($offerCode, $audience, $navigationPath); ?>
    <nav class="client-breadcrumbs" aria-label="Retour à la sélection">
      <a href="<?= escape($backLink) ?>"><?= escape($backLabel) ?></a>
    </nav>
    <section class="carnet-hero carnet-detail-hero" aria-labelledby="titre-fiche">
      <div class="carnet-hero-copy intro-centree">
        <p class="client-kicker"><?= escape(clientOfferPublicLabel($offer)) ?></p>
        <h1 id="titre-fiche"><?= escape($offer['nom']) ?></h1>
        <p class="client-lede"><?= escape($offer['orientation']) ?></p>
        <p><?= escape($offer['description']) ?></p>
        <p class="client-note">Fiche de démonstration · demande fictive soumise à validation.</p>
        <?php $compareOffer($offer); ?>
        <div class="client-actions">
          <a class="client-button action-picto" href="<?= escape($calendar === null ? $demandLink : '#creneaux') ?>">
            <?= clientIcon($demandIcon) ?><span><?= escape($demandLabel) ?></span>
          </a>
        </div>
      </div>
      <figure class="carnet-hero-media">
        <?php $image($offer['image'], 1000, $offer['hauteur'], $offer['alt'], $mainSizes, true); ?>
        <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
      </figure>
    </section>
  </div>

  <?php if ($calendar !== null): ?>
    <section class="client-wrap carnet-creneaux" id="creneaux" aria-labelledby="titre-creneaux" tabindex="-1">
      <header class="carnet-section-head intro-centree">
        <h2 id="titre-creneaux">Choisir un <em>créneau d’essai.</em></h2>
        <p>Exemples fictifs en heure de Guadeloupe.</p>
      </header>
      <ul class="carnet-horaires">
        <?php foreach ($calendar['creneaux'] as $slot): ?>
          <li>
            <a href="<?= escape($demandLink . '&creneau=' . rawurlencode($slot['identifiant'])) ?>">
              <?= clientIcon('calendar') ?>
              <span>
                <time datetime="<?= $slot['date']->format('Y-m-d') ?>"><?= $slot['date']->format('d/m/Y') ?></time>
                <strong><?= escape($slot['debut'] . ($slot['fin'] === null ? ' · fin à préciser' : ' – ' . $slot['fin'])) ?></strong>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php if ($offerCode === 'chimen'): ?>
    <section class="client-wrap carnet-recits" aria-labelledby="titre-recits">
      <div class="carnet-section-head intro-centree">
        <h2 id="titre-recits">Une visite <em>en trois temps.</em></h2>
        <p class="client-lede">Voici comment le parcours Chimen a Chouval est présenté.</p>
      </div>
      <article class="carnet-recit carnet-recit-premier">
        <div class="carnet-recit-copy intro-centree">
          <h3>Rencontrer.</h3>
          <p>La visite guidée donne d’abord le temps d’observer les poneys et de découvrir le haras.</p>
        </div>
      </article>
      <article class="carnet-recit carnet-recit-alt">
        <div class="carnet-recit-copy intro-centree">
          <h3>Préparer.</h3>
          <p>Le pansage, qui comprend le brossage du poney, fait partie de la préparation présentée pendant la visite.</p>
        </div>
        <figure class="carnet-recit-media">
          <?php $image($offer['image'], 1000, 667, $offer['alt'], $mainSizes); ?>
          <figcaption class="client-note">Illustration du pansage · visuel d’ambiance généré</figcaption>
        </figure>
      </article>
      <article class="carnet-recit carnet-recit-dernier">
        <div class="carnet-recit-copy intro-centree">
          <h3>Partager.</h3>
          <p>Pendant le tour en main, le cavalier monte et l’adulte meneur accompagne le poney à pied.</p>
        </div>
      </article>
    </section>
  <?php endif; ?>

  <section class="client-wrap carnet-pratique carnet-detail-end" aria-labelledby="titre-preparation">
    <div class="carnet-section-head intro-centree"><h2 id="titre-preparation">Préparer <em>la sortie.</em></h2></div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Les informations utiles</h3>
        <p><?= escape($offer['preparation']) ?></p>
        <p class="client-note">Paiement sur place après confirmation de la sortie.</p>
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
            <h2 class="titre-centre" id="titre-participants-famille" tabindex="-1" data-client-dialog-focus>Les participants à Chimen</h2>
            <div data-client-dialog-body></div>
            <button type="button" class="client-button client-button-secondary" data-client-dialog-close>Fermer</button>
          </dialog>
        <?php endif; ?>
        <?php $publicPhone(); ?>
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
        <?= clientIcon($demandIcon) ?><span><?= escape($calendar === null ? $demandLabel : 'Ouvrir le formulaire d’essai') ?></span>
      </a>
      <?php if ($relatedCode !== null): ?>
        <a class="client-button client-button-secondary" href="<?= escape($offerUrl($relatedCode, $audience) . $originQuery) ?>">Découvrir aussi <?= escape($offers[$relatedCode]['nom']) ?></a>
      <?php else: ?>
        <a class="client-button client-button-secondary" href="/activites">Voir les cinq activités</a>
      <?php endif; ?>
    </div>
  </section>
<?php else: ?>
  <section class="client-wrap client-section intro-centree">
    <h1>Activité introuvable</h1>
    <p>Choisissez une activité dans le catalogue pour retrouver sa fiche.</p>
    <a class="client-button" href="/client-vitrine.html">Voir les activités</a>
  </section>
<?php endif; ?>
