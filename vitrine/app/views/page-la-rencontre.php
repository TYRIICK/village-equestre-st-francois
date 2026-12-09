<?php
$chimen = $offers['chimen'];
$photo = $chimen['image'];
$familySrcset = clientAsset(substr($photo, 0, -5) . '-600.webp') . ' 600w, ' . clientAsset($photo) . ' 1000w';
?>
<article class="client-editorial rencontre-reportage" aria-labelledby="titre-rencontre">
  <header class="rencontre-ouverture">
    <div class="sorties-format rencontre-couverture">
      <div class="rencontre-titre intro-centree">
        <p class="sorties-repere"><?= escape($chimen['nom']) ?> · <?= escape(clientOfferPublicLabel($chimen)) ?></p>
        <h1 id="titre-rencontre">La première <em>rencontre.</em></h1>
        <p>Avant le tour en main, la découverte se fait à pied. On observe les poneys, puis le pansage donne l’occasion de les approcher.</p>
        <a class="sorties-lien" href="#preparer-la-visite">Préparer la visite en famille</a>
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
    <h2 class="titre-centre" id="titre-gestes">Les gestes de <em>la visite.</em></h2>
    <ol class="rencontre-gestes">
      <li class="intro-centree">
        <h3>Observer.</h3>
        <p>La visite guidée permet de découvrir le haras et de prendre le temps de regarder les poneys avant de s’en approcher.</p>
      </li>
      <li class="intro-centree">
        <h3>Brosser.</h3>
        <p>À côté du poney, l’initiation au pansage fait découvrir le geste de la brosse. C’est le temps de la préparation, avant de monter.</p>
      </li>
      <li class="intro-centree">
        <h3>Faire le tour en main.</h3>
        <p>Le cavalier monte sur le poney. L’adulte meneur reste à pied et tient le poney pendant le tour.</p>
      </li>
    </ol>
  </section>

  <section class="sorties-format rencontre-preparer" id="preparer-la-visite" aria-labelledby="titre-famille">
    <div>
      <h2 class="titre-centre" id="titre-famille">Qui vient <em>avec vous&nbsp;?</em></h2>
      <dl class="rencontre-roles">
        <div><dt>Cavalier</dt><dd>La personne qui monte le poney.</dd></div>
        <div><dt>Adulte meneur</dt><dd>Accompagne et tient le poney à pied.</dd></div>
        <div><dt>Autre accompagnateur</dt><dd>Suit le groupe à pied pendant la visite.</dd></div>
      </dl>
    </div>
    <div class="rencontre-demande">
      <a class="client-button action-picto" href="/client-reservation.html?produit=chimen&amp;depuis=rencontre&amp;simulation=1"><?= clientIcon('calendar') ?><span>Préparer ma demande de visite</span></a>
      <a class="sorties-lien action-picto" href="/client-vitrine.html?activite=chimen&amp;depuis=rencontre"><?= clientIcon('book') ?><span>Lire la fiche <?= escape($chimen['nom']) ?></span></a>
      <p>La date et le déroulement de la sortie sont à confirmer avec le haras.</p>
    </div>
  </section>
</article>
