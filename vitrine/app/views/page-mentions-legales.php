<?php
$address = clientPublicAddress();
$phone = clientPublicPhone();
$contact = clientPublicContact();
$siret = $contact['siret'];
?>
<article class="client-wrap carnet-mentions" aria-labelledby="titre-mentions">
  <header class="intro-centree">
    <h1 id="titre-mentions">Mentions <em>légales.</em></h1>
  </header>
  <section aria-labelledby="mentions-haras">
    <h2 id="mentions-haras">Éditeur du site</h2>
    <p>EARL Village Équestre de Saint-François (V.E.S.F.) · Exploitation agricole à responsabilité limitée au capital de 29&nbsp;760&nbsp;€.</p>
    <?php if ($address !== null): ?>
      <p>Siège social · <?= escape($address) ?>, Guadeloupe</p>
    <?php endif; ?>
    <p>RCS de Pointe-à-Pitre 840 163 299 · SIRET <?= escape($siret ?? '840 163 299 00018') ?> · TVA FR05840163299</p>
    <p>Directrice de la publication · France-Aimée Catherine Djiha, gérante.</p>
    <p>Site officiel · <a href="<?= escape($contact['site']) ?>">leharasadventures.com</a></p>
    <p><a href="mailto:<?= escape($contact['courriel']) ?>">Courriel du Haras · <?= escape($contact['courriel']) ?></a></p>
    <?php if ($phone !== null): ?>
      <p><a href="tel:<?= escape($phone['dial']) ?>">Téléphone du haras · <?= escape($phone['number']) ?></a></p>
    <?php endif; ?>
  </section>
  <section aria-labelledby="mentions-hebergeur">
    <h2 id="mentions-hebergeur">Hébergement</h2>
    <p>Netlify, Inc. · 101 2nd Street, San Francisco, CA 94105, États-Unis.</p>
    <p><a href="tel:+14153233482">+1 415 323 3482</a> · <a href="https://www.netlify.com/support/">Assistance Netlify</a></p>
  </section>
  <?php if (getenv('HARAS_GOOGLE_RESERVATION_PREVIEW') === '1'): ?>
  <section aria-labelledby="mentions-reservation">
    <h2 id="mentions-reservation">Données de réservation</h2>
    <p>Le Haras utilise le nom, les coordonnées du réservant et les informations sur la sortie pour traiter la demande, recontacter le réservant et organiser l’activité. Les demandes sont transmises via Netlify et consignées dans le calendrier Google du Haras accessible à l’équipe habilitée.</p>
    <p>Vous pouvez écrire à <a href="mailto:<?= escape($contact['courriel']) ?>"><?= escape($contact['courriel']) ?></a> pour exercer vos droits sur vos données.</p>
  </section>
  <?php endif; ?>
  <section aria-labelledby="mentions-carte">
    <h2 id="mentions-carte">Crédits de la carte</h2>
    <p>Maquette du haras réalisée à partir de l’orthophoto, du LiDAR et de la BD TOPO de l’IGN, ainsi que des données Data ES.</p>
  </section>
</article>
