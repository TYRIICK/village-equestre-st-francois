<?php
$offerImage = static function (array $offer, string $sizes, bool $priority = false): void {
    $file = $offer['image'];
    $stem = substr($file, 0, -5);
    $srcset = clientAsset($stem . '-vignette.webp') . ' 144w, '
        . clientAsset($stem . '-600.webp') . ' 600w, ' . clientAsset($file) . ' 1000w';
    ?>
    <img src="<?= escape(clientAsset($file)) ?>" srcset="<?= escape($srcset) ?>" sizes="<?= escape($sizes) ?>"
         width="1000" height="<?= (int) $offer['hauteur'] ?>" alt="<?= escape($offer['alt']) ?>"
         <?= $priority ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
<?php };
$offerLink = static fn(string $code): string =>
    '/client-vitrine.html?activite=' . rawurlencode($code) . '&depuis=activites';
?>
<section class="activites-edition" aria-labelledby="titre-activites" aria-describedby="credit-activites">
  <header class="activites-titre intro-centree">
    <?php if ($publishedOffers === []): ?>
      <h1 id="titre-activites">Les cinq <em>expériences.</em></h1>
      <p>Rencontrer les poneys, partir à cheval vers le bord de mer ou se retrouver au haras en groupe.</p>
    <?php else: ?>
      <h1 id="titre-activites">Les activités <em>du haras.</em></h1>
      <p>Consultez les tarifs affichés et les informations pour préparer votre visite à Saint-François.</p>
    <?php endif; ?>
  </header>

  <?php if ($publishedOffers !== []): ?>
    <?php require __DIR__ . '/prestations-publiees.php'; ?>
    <h2 class="prestations-demo titre-centre">Fiches de démonstration</h2>
  <?php endif; ?>

  <div class="activites-sommaire">
    <?php foreach (['chimen', 'balad'] as $code): $offer = $offers[$code]; ?>
      <article class="activites-reportage" id="<?= escape('offre-' . $code) ?>">
        <a class="activites-fiche" href="<?= escape($offerLink($code)) ?>" aria-labelledby="<?= escape('nom-' . $code) ?>">
          <div class="activites-photo">
            <?php $offerImage($offer, '(max-width: 34rem) calc(100vw - 2rem), (max-width: 1199px) 45vw, 32vw', $code === 'chimen'); ?>
          </div>
          <div class="activites-legende">
            <p class="activites-public"><?= escape(clientOfferPublicLabel($offer)) ?></p>
            <h2 id="<?= escape('nom-' . $code) ?>"><?= escape($offer['nom']) ?></h2>
            <p class="activites-description"><?= escape($offer['description']) ?></p>
          </div>
        </a>
      </article>
    <?php endforeach; ?>

    <section class="activites-ensemble" aria-labelledby="titre-ensemble">
      <h2 class="titre-centre" id="titre-ensemble"><a href="/groupes" aria-label="Découvrir les sorties en groupe">En groupe</a></h2>
      <div class="activites-groupe">
        <?php foreach (['ti', 'lekol', 'seminaire'] as $code): $offer = $offers[$code]; ?>
          <article id="<?= escape('offre-' . $code) ?>">
            <a class="activites-fiche" href="<?= escape($offerLink($code)) ?>" aria-labelledby="<?= escape('nom-' . $code) ?>">
              <div class="activites-photo">
                <?php $offerImage($offer, '(max-width: 640px) 35vw, (max-width: 1199px) 28vw, 11rem'); ?>
              </div>
              <div class="activites-legende">
                <p class="activites-public"><?= escape(clientOfferPublicLabel($offer)) ?></p>
                <h3 id="<?= escape('nom-' . $code) ?>"><?= escape($offer['nom']) ?></h3>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <div class="activites-reperes">
    <p id="credit-activites">Illustrations d’ambiance générées.</p>
    <a class="action-picto" href="/client-vitrine.html"><?= clientIcon('book') ?><span>Filtrer les activités par public</span></a>
  </div>
</section>
