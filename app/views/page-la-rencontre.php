<?php
$chimen = $offers['chimen'];
$photo = $chimen['image'];
$familySrcset = clientAsset(substr($photo, 0, -5) . '-600.webp') . ' 600w, ' . clientAsset($photo) . ' 1000w';
?>
<article class="client-editorial rencontre-reportage" aria-labelledby="titre-rencontre">
  <header class="rencontre-ouverture">
    <div class="sorties-format rencontre-couverture">
      <div class="rencontre-titre">
        <p class="sorties-repere"><?= escape($chimen['nom']) ?> · <?= escape($chimen['repere']) ?></p>
        <h1 id="titre-rencontre">La première <em>rencontre.</em></h1>
        <p>Avant le tour en main, la découverte se fait à pied. On observe les poneys, puis le pansage donne l’occasion de les approcher.</p>
        <a class="sorties-lien" href="#preparer-la-visite">Préparer la visite en famille <span aria-hidden="true">↓</span></a>
      </div>
      <figure class="rencontre-photo sorties-photo">
        <img src="<?= escape(clientAsset($photo)) ?>" srcset="<?= escape($familySrcset) ?>"
             sizes="(min-width: 1280px) 48rem, (min-width: 760px) 60vw, calc(100vw - 2rem)"
             width="1000" height="<?= (int) $chimen['hauteur'] ?>" alt="<?= escape($chimen['alt']) ?>" fetchpriority="high">
        <figcaption>Le pansage du poney · Illustration d’ambiance générée.</figcaption>
      </figure>
    </div>
  </header>

  <section class="sorties-format rencontre-recit" aria-labelledby="titre-gestes">
    <h2 id="titre-gestes">Les gestes de <em>la visite.</em></h2>
    <ol class="rencontre-gestes">
      <li>
        <h3>Observer.</h3>
        <p>La visite guidée permet de découvrir le haras et de prendre le temps de regarder les poneys avant de s’en approcher.</p>
      </li>
      <li>
        <h3>Brosser.</h3>
        <p>À côté du poney, l’initiation au pansage fait découvrir le geste de la brosse. C’est le temps de la préparation, avant de monter.</p>
      </li>
      <li>
        <h3>Faire le tour en main.</h3>
        <p>Le cavalier monte sur le poney. L’adulte meneur reste à pied et tient le poney pendant le tour.</p>
      </li>
    </ol>
  </section>

  <section class="sorties-format rencontre-preparer" id="preparer-la-visite" aria-labelledby="titre-famille">
    <div>
      <h2 id="titre-famille">Qui vient <em>avec vous&nbsp;?</em></h2>
      <p>Pour préparer la demande, comptez séparément les cavaliers, les adultes qui mènent les poneys et les autres visiteurs qui accompagnent à pied.</p>
    </div>
    <div class="rencontre-demande">
      <a class="client-button action-picto" href="/client-reservation.html?produit=chimen&amp;depuis=rencontre"><?= clientIcon('calendar') ?><span>Préparer ma demande de visite</span></a>
      <a class="sorties-lien action-picto" href="/client-vitrine.html?activite=chimen&amp;depuis=rencontre"><?= clientIcon('book') ?><span>Lire la fiche <?= escape($chimen['nom']) ?></span></a>
      <p>La date et le déroulement de la sortie sont à confirmer avec le haras.</p>
    </div>
  </section>
</article>
