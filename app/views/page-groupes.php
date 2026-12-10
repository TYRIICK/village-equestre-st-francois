<?php
$groupOffers = array_filter($offers, static fn(array $offer): bool => $offer['public'] === 'groupe');
?>
<article class="client-editorial sorties-groupes" aria-labelledby="titre-groupes">
  <header class="sorties-format groupes-entete">
    <div>
      <h1 id="titre-groupes">Venir <em>en groupe.</em></h1>
      <p>Un anniversaire, une sortie de classe ou une journée d’équipe. Choisissez la formule qui correspond à votre groupe et préparez votre demande de devis.</p>
    </div>
    <nav class="groupes-sommaire" aria-label="Aller à une formule de groupe">
      <?php foreach ($groupOffers as $code => $offer): ?>
        <a href="<?= escape('#offre-' . $code) ?>"><?= escape($offer['repere']) ?> <span aria-hidden="true">↓</span></a>
      <?php endforeach; ?>
    </nav>
  </header>

  <div class="sorties-format groupes-formules">
    <?php foreach ($groupOffers as $code => $offer):
        $photo = $offer['image'];
        $srcset = clientAsset(substr($photo, 0, -5) . '-600.webp') . ' 600w, ' . clientAsset($photo) . ' 1000w';
    ?>
      <section class="groupes-formule" id="<?= escape('offre-' . $code) ?>" aria-labelledby="<?= escape('titre-' . $code) ?>">
        <figure class="sorties-photo groupes-photo">
          <img src="<?= escape(clientAsset($photo)) ?>" srcset="<?= escape($srcset) ?>"
               sizes="(min-width: 1200px) 45rem, (min-width: 700px) 60vw, calc(100vw - 2rem)"
               width="1000" height="<?= (int) $offer['hauteur'] ?>" alt="<?= escape($offer['alt']) ?>"
               <?= $code === array_key_first($groupOffers) ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"' ?>>
          <figcaption>Illustration d’ambiance générée.</figcaption>
        </figure>
        <div class="groupes-proposition">
          <p class="sorties-repere"><?= escape($offer['repere']) ?></p>
          <h2 id="<?= escape('titre-' . $code) ?>"><?= escape($offer['nom']) ?></h2>
          <p><?= escape($offer['description']) ?></p>
          <a class="sorties-lien action-picto" href="<?= escape('/client-vitrine.html?activite=' . rawurlencode($code) . '&depuis=groupes') ?>"
             aria-label="<?= escape('Lire la fiche ' . $offer['nom']) ?>"><?= clientIcon('book') ?><span>Lire la fiche</span></a>
        </div>
        <div class="groupes-devis">
          <h3>Pour votre <em>devis.</em></h3>
          <p><?= escape($offer['preparation']) ?></p>
          <a class="client-button action-picto" href="<?= escape('/client-groupes.html?produit=' . rawurlencode($code) . '&depuis=groupes') ?>"
             aria-label="<?= escape('Préparer une demande de devis pour ' . $offer['nom']) ?>"><?= clientIcon('file') ?><span>Préparer ma demande de devis</span></a>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</article>
