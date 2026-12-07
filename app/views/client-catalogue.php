<?php
$catalogueUrl = static fn(string $filter): string =>
    '/client-vitrine.html' . ($filter === 'toutes' ? '' : '?public=' . rawurlencode($filter));
$offerUrl = static fn(string $code, string $filter): string =>
    '/client-vitrine.html?activite=' . rawurlencode($code) . ($filter === 'toutes' ? '' : '&public=' . rawurlencode($filter));
$requestUrl = static fn(string $code, string $public, string $filter): string =>
    ($public === 'groupe' ? '/client-groupes.html' : '/client-reservation.html') . '?produit=' . rawurlencode($code)
    . ($filter === 'toutes' ? '' : '&public=' . rawurlencode($filter));
$imageSources = static fn(string $file, int $width): string =>
    clientAsset(substr($file, 0, -5) . '-600.webp') . ' 600w, ' . clientAsset($file) . ' ' . $width . 'w';
?>
<?php if ($mode === 'accueil'): ?>
  <section class="client-wrap client-hero" aria-labelledby="titre-accueil">
    <div class="client-hero-copy">
      <p class="client-kicker">Saint-François · Guadeloupe</p>
      <h1 id="titre-accueil">Le Haras de Saint-François</h1>
      <p class="client-lede">Découvrez le monde des chevaux en famille, préparez une balade ou imaginez une sortie avec votre groupe.</p>
      <div class="client-actions">
        <a class="client-button" href="/client-vitrine.html">Découvrir les activités</a>
        <a class="client-button client-button-secondary" href="#infos-pratiques">Préparer votre visite</a>
      </div>
    </div>
    <figure class="client-hero-media">
      <img src="<?= escape(clientAsset('/assets/domaine.webp')) ?>" width="1774" height="887" fetchpriority="high"
           srcset="<?= escape($imageSources('/assets/domaine.webp', 1774)) ?>"
           sizes="(max-width: 740px) calc(100vw - 2rem), (max-width: 1200px) 50vw, 600px"
           alt="Un cheval alezan dans la lumière dorée d’un pâturage tropical.">
      <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
    </figure>
  </section>

  <section class="client-wrap client-section" id="activites" aria-labelledby="titre-activites">
    <div class="client-section-head"><h2 id="titre-activites">Quelle visite préparez-vous ?</h2></div>
    <div class="client-card-grid">
      <?php
      $entryPoints = [
          'famille' => ['En famille', 'Observer, brosser et découvrir le tour à poney avec Chimen a Chouval.'],
          'cavalier' => ['À cheval', 'Découvrir le projet de promenade accompagnée de Balad a Chouval.'],
          'groupe' => ['En groupe', 'Préparer un anniversaire, une sortie scolaire ou une journée pour votre organisation.'],
      ];
      foreach ($entryPoints as $filter => [$heading, $summary]): ?>
        <article class="client-card">
          <div class="client-card-copy">
            <h3><?= escape($heading) ?></h3>
            <p><?= escape($summary) ?></p>
            <a class="client-button client-button-secondary" href="<?= escape($catalogueUrl($filter) . '#activites') ?>"><?= escape('Voir les activités · ' . $heading) ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="client-wrap client-section" id="infos-pratiques" aria-labelledby="titre-infos">
    <div class="client-section-head"><h2 id="titre-infos">Informations pratiques</h2></div>
    <div class="client-columns">
      <article class="client-card">
        <div class="client-card-copy">
          <h3>Situer le haras</h3>
          <p>Saint-François, Guadeloupe</p>
          <p>Code de localisation <strong>7PJF+2P</strong></p>
          <p class="client-note">Demandez le point d’accueil et les indications de stationnement avant de venir.</p>
        </div>
      </article>
      <article class="client-card" id="contact">
        <div class="client-card-copy">
          <h3>Échanger avec l’équipe</h3>
          <p>Retrouvez le récapitulatif de votre projet pour en parler avec l’équipe. La date, le prix et les conditions se précisent avec le haras.</p>
          <p class="client-note">Les coordonnées de contact en ligne restent à confirmer.</p>
          <a class="client-button client-button-secondary" href="/client-vitrine.html">Choisir une activité</a>
        </div>
      </article>
    </div>
  </section>
<?php elseif ($mode === 'catalogue'): ?>
  <section class="client-wrap client-section" id="activites" aria-labelledby="titre-catalogue">
    <div class="client-section-head">
      <h1 id="titre-catalogue">Les activités du haras</h1>
      <p class="client-lede">Choisissez une activité pour découvrir son déroulement et les informations utiles à votre demande.</p>
    </div>
    <nav class="client-filters" aria-label="Filtrer les activités">
      <?php foreach ($audiences as $filter => $label): ?>
        <a class="client-button client-button-secondary" href="<?= escape($catalogueUrl($filter) . '#activites') ?>"
           <?= $audience === $filter ? 'aria-current="true"' : '' ?>><?= escape($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php $filtered = $audience === 'toutes' ? $offers : array_filter($offers, static fn(array $item): bool => $item['public'] === $audience); ?>
    <p class="client-meta"><?= count($filtered) ?> <?= count($filtered) === 1 ? 'activité' : 'activités' ?></p>
    <div class="client-card-grid client-catalogue-grid">
      <?php foreach ($filtered as $index => $item): ?>
        <article id="<?= escape('activite-' . $index) ?>" class="client-card">
          <figure class="client-card-media">
            <img src="<?= escape(clientAsset($item['image'])) ?>" width="1000" height="<?= (int) $item['hauteur'] ?>"
                 srcset="<?= escape($imageSources($item['image'], 1000)) ?>"
                 sizes="(max-width: 640px) calc(100vw - 2rem), (max-width: 960px) 48vw, 410px"
                 alt="<?= escape($item['alt']) ?>" loading="lazy" decoding="async">
            <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
          </figure>
          <div class="client-card-copy">
            <h2><?= escape($item['nom']) ?></h2>
            <p><?= escape($item['orientation']) ?></p>
            <a class="client-button" href="<?= escape($offerUrl($index, $audience)) ?>"
               aria-label="<?= escape('Découvrir l’activité · ' . $item['nom']) ?>">Découvrir l’activité</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="client-wrap client-section" id="parcours" aria-labelledby="titre-parcours">
    <div class="client-section-head">
      <h2 id="titre-parcours">Préparer votre venue</h2>
      <p>Si vous venez pour Chimen a Chouval, la fiche explique comment distinguer les cavaliers, les adultes qui mènent les poneys et les autres visiteurs.</p>
    </div>
    <div class="client-actions">
      <a class="client-button client-button-secondary" href="/client-vitrine.html?activite=chimen">Voir le parcours en famille</a>
      <a class="client-button client-button-secondary" href="/#infos-pratiques">Infos pratiques</a>
    </div>
  </section>
<?php elseif ($mode === 'fiche'): ?>
  <div class="client-wrap client-section">
    <nav class="client-breadcrumbs" aria-label="Retour au catalogue">
      <a href="<?= escape($catalogueUrl($audience) . '#activite-' . $offerCode) ?>">Revenir aux activités</a>
    </nav>
    <section class="client-hero" aria-labelledby="titre-fiche">
      <div class="client-hero-copy">
        <p class="client-kicker"><?= escape($audiences[$offer['public']]) ?></p>
        <h1 id="titre-fiche"><?= escape($offer['nom']) ?></h1>
        <p class="client-lede"><?= escape($offer['orientation']) ?></p>
        <p><?= escape($offer['description']) ?></p>
        <p class="client-note">La date, le tarif et les conditions de l’activité restent à confirmer avec l’équipe.</p>
        <div class="client-actions">
          <a class="client-button" href="<?= escape($requestUrl($offerCode, $offer['public'], $audience)) ?>">
            <?= $offer['public'] === 'groupe' ? 'Préparer une demande de devis' : 'Préparer une demande de visite' ?>
          </a>
        </div>
      </div>
      <figure class="client-hero-media">
        <img src="<?= escape(clientAsset($offer['image'])) ?>" width="1000" height="<?= (int) $offer['hauteur'] ?>"
             srcset="<?= escape($imageSources($offer['image'], 1000)) ?>"
             sizes="(max-width: 740px) calc(100vw - 2rem), (max-width: 1200px) 50vw, 600px"
             alt="<?= escape($offer['alt']) ?>" fetchpriority="high">
        <figcaption class="client-note">Illustration d’ambiance générée</figcaption>
      </figure>
    </section>
  </div>
  <section class="client-wrap client-section client-columns" aria-label="Informations sur l’activité">
    <article class="client-card" id="roles-visite-famille">
      <div class="client-card-copy">
        <h2>À préparer</h2>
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
      </div>
    </article>
    <section aria-labelledby="titre-questions">
      <h2 id="titre-questions">Vos questions</h2>
      <?php foreach ($offer['questions'] as $question => $answer): ?>
        <details class="client-details">
          <summary><?= escape($question) ?></summary>
          <p><?= escape($answer) ?></p>
        </details>
      <?php endforeach; ?>
      <div class="client-actions"><a class="client-button client-button-secondary" href="/#infos-pratiques">Infos pratiques</a></div>
    </section>
  </section>
<?php else: ?>
  <section class="client-wrap client-section">
    <h1>Activité introuvable</h1>
    <p>Choisissez une activité dans le catalogue pour retrouver sa fiche.</p>
    <a class="client-button" href="/client-vitrine.html">Voir les activités</a>
  </section>
<?php endif; ?>
