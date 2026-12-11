<?php
// Parcours, couches de visite et scénarios inspirés d’AURUM (f57770e).
// Les géométries, étapes et descriptions de cette démonstration sont fictives.
$places = [
    'prairie' => ['La prairie', 'Le parcours commence dans une clairière entourée de petits bosquets. Le sentier de sable conduit vers la carrière.'],
    'carriere' => ['La carrière', 'Une lice dessine le rectangle de la piste. Depuis son côté court, on aperçoit le toit de l’abri de l’autre côté du sentier.'],
    'abri' => ['L’abri', 'Cette petite construction en bois termine la promenade. Sa toiture à deux pans se reconnaît dans la vue en relief.'],
];
$versions = [
    'Terrain initial',
    'Une haie apparaît le long de la prairie.',
    'Un auvent prolonge le toit de l’abri.',
    'Un petit enclos borde la carrière.',
];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Maquette de démonstration · Le Haras</title>
  <link rel="icon" href="/assets/logo-haras-officiel-112.webp" type="image/webp">
  <link rel="stylesheet" href="/assets/visite-village.css">
  <link rel="stylesheet" href="/assets/titres-publics.css">
  <style media="(prefers-reduced-motion: no-preference)">@view-transition { navigation: auto; } ::view-transition { pointer-events: none; }</style>
  <script defer src="<?= escape(clientAsset('/js/titres-publics.js')) ?>"></script>
  <script defer src="/js/visite-village.js"></script>
</head>
<body class="visite-publique">
<header class="visit-header">
  <a class="visit-brand" href="/" aria-label="Le Haras, accueil">
    <img class="logo-haras-menu" src="<?= escape(clientAsset('/assets/logo-haras-h.webp')) ?>" width="44" height="44" alt="">
    <span>Le Haras</span>
  </a>
  <a href="<?= escape($visitReturn) ?>"><?= escape($visitReturnLabel) ?></a>
</header>
<main id="visite-village" data-visit data-view="plan" data-lieu="prairie" data-version="0">
  <div class="intro-centree">
    <h1>Maquette de démonstration</h1>
    <p class="visit-intro">Explorez trois lieux imaginaires du haras et leurs aménagements dans cette maquette de démonstration.</p>
    <p><a href="/client-reservation.html?produit=balad&amp;simulation=1">Tester une demande de balade</a></p>
  </div>
  <div class="visit-layout">
    <section class="visit-map" aria-label="Maquette du village">
      <div class="visit-controls" data-interactive role="group" aria-label="Vue de la maquette">
        <button type="button" data-visit-view="plan" aria-pressed="true">Plan</button>
        <button type="button" data-visit-view="3d" aria-pressed="false">Vue 3D</button>
      </div>
      <svg data-visit-scene viewBox="0 0 640 460" role="img" aria-labelledby="visit-map-title">
        <title id="visit-map-title">Plan fictif avec prairie, carrière et abri.</title>
        <g data-visit-drawing>
          <rect x="45" y="46" width="550" height="340" rx="14" fill="#dbe4c8"/>
          <rect x="82" y="85" width="190" height="128" rx="20" fill="#a5bf89"/>
          <rect x="342" y="83" width="200" height="118" fill="#dbb789" stroke="#795439" stroke-width="4"/>
          <path d="M75 248H454L503 308" fill="none" stroke="#efdab0" stroke-width="25"/>
          <path d="M320 276h102v57H320z" fill="#a35f45"/>
          <g fill="#203d2c" font-family="sans-serif" font-size="20" text-anchor="middle">
            <text x="177" y="155">La prairie</text><text x="441" y="150">La carrière</text><text x="369" y="362">L’abri</text>
          </g>
        </g>
      </svg>
      <div class="visit-rotation" data-visit-turn hidden role="group" aria-label="Rotation de la maquette">
        <button type="button" data-visit-rotate="-1" aria-label="Pivoter à gauche">↶ Gauche</button>
        <button type="button" data-visit-rotate="1" aria-label="Pivoter à droite">Droite ↷</button>
      </div>
    </section>
    <section class="visit-guide" aria-label="Parcours guidé">
      <h2>Parcours guidé</h2>
      <ol class="visit-stops">
      <?php foreach ($places as $id => [$label, $description]): ?>
        <li>
          <button type="button" data-interactive data-visit-place="<?= escape($id) ?>" aria-pressed="<?= $id === 'prairie' ? 'true' : 'false' ?>"><?= escape($label) ?></button>
          <span class="visit-static"><?= escape($label) ?></span>
          <p data-place-description="<?= escape($id) ?>" class="visit-static"><?= escape($description) ?></p>
        </li>
      <?php endforeach; ?>
      </ol>
      <div data-interactive aria-live="polite" aria-atomic="true">
        <h3 data-visit-title>La prairie</h3>
        <p data-visit-description><?= escape($places['prairie'][1]) ?></p>
      </div>
      <div data-interactive class="visit-steps">
        <button type="button" data-visit-prev disabled>Précédent</button>
        <button type="button" data-visit-next>Suivant</button>
      </div>
    </section>
  </div>
  <section class="visit-versions" aria-labelledby="visit-scenarios">
    <h2 id="visit-scenarios">Scénarios d’aménagement</h2>
    <div data-interactive class="visit-controls" role="group" aria-label="Version de la maquette">
      <?php foreach ($versions as $index => $description): ?>
        <button type="button" data-visit-version="<?= $index ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">V<?= $index ?></button>
      <?php endforeach; ?>
    </div>
    <p data-interactive data-visit-scenario aria-live="polite">Terrain initial</p>
    <ol class="visit-static" start="0">
      <?php foreach ($versions as $index => $description): ?>
        <li data-version-description="<?= $index ?>"><?= escape($description) ?></li>
      <?php endforeach; ?>
    </ol>
  </section>
</main>
</body>
</html>
