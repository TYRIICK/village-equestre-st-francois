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
    <path d="M2 142C137 123 195 31 281 32c83 1 43 114 130 106 64-5 102-94 226-126" vector-effect="non-scaling-stroke"/>
  </svg>
<?php };

$explorer = static function (bool $home) use (
    $catalogueUrl, $previewUrl, $offerUrl, $imageSources, $image, $previewSizes, $visibleOffers, $previewCode, $audience,
    $audiences
): void {
    $filter = $home ? 'toutes' : $audience;
    $selectionBase = $home ? '/' : $catalogueUrl($filter);
    $preview = $visibleOffers[$previewCode];
?>
  <section class="client-wrap carnet-explorer" id="activites" aria-labelledby="titre-exploration" data-carnet-explorer>
    <div class="carnet-section-head">
      <?php if ($home): ?>
        <h2 id="titre-exploration">À chacun <em>son échappée.</em></h2>
      <?php else: ?>
        <h1 id="titre-exploration">Les activités <em>du haras.</em></h1>
      <?php endif; ?>
      <p class="client-lede">En famille, à cheval ou à plusieurs. Choisissez une activité pour en voir l’aperçu.</p>
      <a class="carnet-preview-jump" href="#apercu-activite">Aller à l’aperçu <span aria-hidden="true">↓</span></a>
    </div>
    <?php if (!$home): ?>
      <nav class="client-filters" aria-label="Filtrer les activités">
        <?php foreach ($audiences as $name => $label): ?>
          <a class="client-button client-button-secondary" href="<?= escape($catalogueUrl($name) . '#activites') ?>"
             <?= $filter === $name ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <div class="carnet-explorer-layout">
      <ol class="carnet-choices" aria-label="Activités à explorer">
        <?php foreach ($visibleOffers as $code => $item): ?>
          <li id="<?= escape('activite-' . $code) ?>">
            <a class="carnet-choice" href="<?= escape($previewUrl($selectionBase, $code) . '#activites') ?>"
               data-carnet-choice="<?= escape($code) ?>" data-image="<?= escape(clientAsset($item['image'])) ?>"
               data-srcset="<?= escape($imageSources($item['image'], 1000)) ?>" data-sizes="<?= escape($previewSizes) ?>"
               data-height="<?= (int) $item['hauteur'] ?>"
               data-alt="<?= escape($item['alt']) ?>" data-title="<?= escape($item['nom']) ?>"
               data-description="<?= escape($item['description']) ?>" data-meta="<?= escape($item['orientation']) ?>"
               data-destination="<?= escape($offerUrl($code, $filter)) ?>"
               <?= $code === $previewCode ? 'aria-current="true"' : '' ?>>
              <span class="carnet-choice-meta"><?= escape($item['repere']) ?></span>
              <span class="carnet-choice-title"><?= escape($item['nom']) ?></span>
              <span class="carnet-choice-arrow" aria-hidden="true">↗</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
      <article class="carnet-preview" id="apercu-activite">
        <figure class="carnet-preview-media">
          <?php $image($preview['image'], 1000, $preview['hauteur'], $preview['alt'], $previewSizes, !$home, true); ?>
          <span class="carnet-preview-image-message" data-carnet-image-message hidden>Illustration indisponible</span>
          <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
        </figure>
        <div class="carnet-preview-copy">
          <div>
            <p class="client-kicker" data-carnet-meta><?= escape($preview['orientation']) ?></p>
            <?php if ($home): ?>
              <h3 data-carnet-title><?= escape($preview['nom']) ?></h3>
            <?php else: ?>
              <h2 data-carnet-title><?= escape($preview['nom']) ?></h2>
            <?php endif; ?>
            <p data-carnet-description><?= escape($preview['description']) ?></p>
          </div>
          <a class="client-button" href="<?= escape($offerUrl($previewCode, $filter)) ?>" data-carnet-destination>
            <span data-carnet-destination-label><?= escape('Découvrir ' . $preview['nom']) ?></span>
            <span aria-hidden="true">↗</span>
          </a>
        </div>
        <p class="client-sr-only" role="status" data-carnet-status></p>
      </article>
    </div>
  </section>
<?php };

if ($mode === 'accueil'): ?>
  <section class="client-wrap carnet-hero" aria-labelledby="titre-accueil">
    <div class="carnet-hero-copy">
      <p class="client-kicker">Saint-François · Guadeloupe</p>
      <h1 id="titre-accueil"><span>L’île,</span> <span>au rythme</span> <em>du cheval.</em></h1>
      <p class="client-lede">Le temps d’une rencontre avec les chevaux. Le plaisir d’être dehors.</p>
      <div class="client-actions">
        <a class="client-button" href="#activites">Explorer les activités <span aria-hidden="true">↓</span></a>
        <a class="client-button client-button-secondary" href="#infos-pratiques">Préparer votre visite</a>
      </div>
    </div>
    <figure class="carnet-hero-media">
      <?php $image('/assets/domaine.webp', 1774, 887, 'Un cheval alezan dans la lumière dorée d’un pâturage tropical.', $mainSizes, true); ?>
      <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
    </figure>
    <?php $trail('carnet-trait-hero'); ?>
  </section>

  <?php $explorer(true); ?>

  <section class="carnet-pause" id="histoire" aria-labelledby="titre-histoire">
    <div class="client-wrap carnet-pause-layout">
      <figure class="carnet-pause-media">
        <?php $image($offers['chimen']['image'], 1000, 667, $offers['chimen']['alt'], $mainSizes); ?>
        <figcaption class="client-note">Illustration du pansage · visuel d’ambiance généré</figcaption>
      </figure>
      <div class="carnet-pause-copy">
        <p class="client-kicker">Chimen a Chouval</p>
        <h2 id="titre-histoire">D’abord, <em>le lien.</em></h2>
        <p>Avant le tour en main, il y a la rencontre. Le parcours invite à observer les poneys, découvrir les gestes du pansage et se préparer ensemble.</p>
        <a class="client-button" href="/client-vitrine.html?activite=chimen">Suivre le parcours en famille <span aria-hidden="true">↗</span></a>
      </div>
      <?php $trail('carnet-trait-pause'); ?>
    </div>
  </section>

  <section class="client-wrap carnet-pratique" id="infos-pratiques" aria-labelledby="titre-infos">
    <div class="carnet-section-head"><h2 id="titre-infos">Préparer <em>votre venue.</em></h2></div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Situer le haras</h3>
        <p>Saint-François, Guadeloupe</p>
        <p>Code de localisation <strong>7PJF+2P</strong></p>
        <p class="client-note">Demandez le point d’accueil et les indications de stationnement avant de venir.</p>
        <a class="client-button client-button-secondary" href="/visite-village?depuis=accueil">Explorer le village fictif</a>
      </article>
      <article id="contact">
        <h3>Échanger avec l’équipe</h3>
        <p>Préparez le récapitulatif de votre projet pour en parler avec le haras. La date, le prix et les conditions restent à confirmer.</p>
        <p class="client-note">Les coordonnées de contact en ligne restent à confirmer.</p>
        <a class="client-button client-button-secondary" href="/client-vitrine.html">Accéder au catalogue des activités</a>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'catalogue'): ?>
  <?php $explorer(false); ?>
  <section class="client-wrap carnet-pratique" id="parcours" aria-labelledby="titre-parcours">
    <div class="carnet-section-head"><h2 id="titre-parcours">Préparer <em>votre venue.</em></h2></div>
    <div class="carnet-pratique-grid">
      <article>
        <h3>Pour une visite en famille</h3>
        <p>La fiche Chimen a Chouval explique comment distinguer les cavaliers, les adultes qui mènent les poneys et les autres visiteurs.</p>
        <a class="client-button client-button-secondary" href="/client-vitrine.html?activite=chimen">Voir le parcours en famille</a>
      </article>
      <article>
        <h3>Avant de vous déplacer</h3>
        <p>Retrouvez le code de localisation du haras et les points à préciser avant votre sortie.</p>
        <a class="client-button client-button-secondary" href="/#infos-pratiques">Informations pratiques</a>
      </article>
      <article>
        <h3>Visiter le village équestre</h3>
        <p>Explorez un domaine fictif en plan et en 3D.</p>
        <a class="client-button client-button-secondary" href="/visite-village">Découvrir la visite interactive</a>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'fiche'): ?>
  <div class="client-wrap carnet-fiche">
    <nav class="client-breadcrumbs" aria-label="Retour au catalogue">
      <a href="<?= escape($previewUrl($catalogueUrl($audience), $offerCode) . '#activite-' . $offerCode) ?>">Revenir aux activités</a>
    </nav>
    <section class="carnet-hero carnet-detail-hero" aria-labelledby="titre-fiche">
      <div class="carnet-hero-copy">
        <p class="client-kicker"><?= escape($offer['repere']) ?></p>
        <h1 id="titre-fiche"><?= escape($offer['nom']) ?></h1>
        <p class="client-lede"><?= escape($offer['orientation']) ?></p>
        <p><?= escape($offer['description']) ?></p>
        <p class="client-note">La date, le tarif et les conditions de l’activité restent à confirmer avec l’équipe.</p>
        <div class="client-actions">
          <a class="client-button" href="<?= escape($requestUrl($offerCode, $offer['public'], $audience)) ?>">
            <?= $offer['public'] === 'groupe' ? 'Préparer une demande de devis' : 'Préparer une demande de visite' ?>
            <span aria-hidden="true">↗</span>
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
      <article id="roles-visite-famille">
        <h3>Les informations utiles</h3>
        <p><?= escape($offer['preparation']) ?></p>
        <?php if ($offerCode === 'chimen'): ?>
          <a href="#roles-visite-famille" data-client-dialog="participants-famille" class="client-button client-button-secondary">Comprendre les rôles des participants</a>
          <dialog id="participants-famille" class="client-dialog" aria-labelledby="titre-participants-famille">
            <h2 id="titre-participants-famille" tabindex="-1" data-client-dialog-focus>Les participants à Chimen</h2>
            <dl class="client-facts">
              <dt>Cavalier</dt><dd>La personne qui monte le poney pendant le tour.</dd>
              <dt>Adulte meneur</dt><dd>L’adulte qui accompagne à pied et tient le poney pendant le tour.</dd>
              <dt>Visiteur supplémentaire</dt><dd>Une autre personne présente qui accompagne le groupe à pied.</dd>
            </dl>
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
        <a class="client-button client-button-secondary" href="/#infos-pratiques">Informations pratiques</a>
      </article>
    </div>
    <div class="client-actions">
      <a class="client-button" href="<?= escape($requestUrl($offerCode, $offer['public'], $audience)) ?>">
        <?= $offer['public'] === 'groupe' ? 'Préparer une demande de devis' : 'Préparer une demande de visite' ?>
      </a>
      <?php $nextOffer = $offerCode === 'chimen' ? 'balad' : 'chimen'; ?>
      <a class="client-button client-button-secondary" href="<?= escape($offerUrl($nextOffer, 'toutes')) ?>"><?= escape('Découvrir aussi ' . $offers[$nextOffer]['nom']) ?></a>
    </div>
  </section>
<?php else: ?>
  <section class="client-wrap client-section">
    <h1>Activité introuvable</h1>
    <p>Choisissez une activité dans le catalogue pour retrouver sa fiche.</p>
    <a class="client-button" href="/client-vitrine.html">Voir les activités</a>
  </section>
<?php endif; ?>
