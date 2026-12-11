<?php
$phone = clientPublicPhone();
$canContact = $phone !== null || clientPublicContact()['courriel'] !== null;
$illustrations = [
    'Balade campagne' => ['balade-campagne', 'Cavaliers à cheval sur un chemin de campagne.'],
    'Balade mer' => ['balade', 'Deux cavaliers longent le bord de mer.'],
    'Tour en main' => ['tour-en-main', 'Un adulte mène à pied le poney monté par un enfant.'],
    'Cours d’essai' => ['cours-essai', 'Une séance d’initiation avec un moniteur et un cavalier en carrière.'],
];
?>
<section class="prestations-publiees" id="prestations" aria-labelledby="titre-prestations" tabindex="-1">
  <div class="prestations-entete">
    <div class="intro-centree">
      <h2 id="titre-prestations">Durées et <em>tarifs.</em></h2>
      <p>Paiement sur place après validation de la demande par le haras.</p>
    </div>
    <?php if ($phone !== null): ?>
      <a class="client-button prestations-appel" href="tel:<?= escape($phone['dial']) ?>"><span>Appeler le haras</span><span><?= escape($phone['number']) ?></span></a>
    <?php endif; ?>
  </div>
  <ul class="prestations-liste">
    <?php foreach ($publishedOffers as $offer):
        $state = $offer['statut'] ?? null;
        $illustration = $illustrations[$offer['nom']] ?? null;
        $status = match ($state) {
            'a_venir' => 'À venir',
            'ouverte' => 'Ouverte',
            default => 'Disponibilité à confirmer',
        };
        $simulation = $state === 'ouverte' ? match ($offer['nom']) {
            'Balade mer' => 'balad',
            'Tour en main' => 'chimen',
            default => null,
        } : null;
        $actionLabel = $state === 'ouverte' ? 'Demander des disponibilités' : 'Se renseigner';
    ?>
      <li>
        <?php if ($illustration !== null): [$imageStem, $alternative] = $illustration; ?>
          <?php $asset = '/assets/' . $imageStem; ?>
          <img class="prestations-photo" src="<?= escape(clientAsset($asset . '-600.webp')) ?>"
               srcset="<?= escape(clientAsset($asset . '-600.webp')) ?> 600w, <?= escape(clientAsset($asset . '.webp')) ?> 1000w"
               sizes="(max-width: 32rem) calc(100vw - 5rem), (max-width: 62rem) 43vw, 22vw"
               width="600" height="400" alt="<?= escape($alternative) ?>" loading="lazy" decoding="async">
        <?php endif; ?>
        <h3><?= escape($offer['nom']) ?></h3>
        <p class="prestations-statut<?= $state === 'ouverte' ? ' prestations-statut-ouvert' : '' ?>"><?= escape($status) ?></p>
        <dl class="prestations-reperes">
          <div><dt>Durée</dt><dd><?= escape(clientPublishedDuration($offer)) ?></dd></div>
          <div><dt>Tarif</dt><dd class="prestations-montant"><?= escape(clientPublicPrice($offer['centimes'])) ?></dd></div>
        </dl>
        <?php if ($simulation !== null): ?>
          <a class="client-button client-button-secondary prestations-demande"
             href="/client-reservation.html?produit=<?= escape($simulation) ?>&amp;simulation=1"
             aria-label="<?= escape('Tester une demande · ' . $offer['nom']) ?>">Tester une demande</a>
        <?php elseif ($canContact && $state !== 'a_venir'): ?>
          <a class="client-button client-button-secondary prestations-demande"
             href="<?= escape('/plan-et-acces?prestation=' . rawurlencode($offer['nom']) . '#contact') ?>"
             aria-label="<?= escape($actionLabel . ' · ' . $offer['nom']) ?>"><?= escape($actionLabel) ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if (array_intersect(array_column($publishedOffers, 'nom'), array_keys($illustrations)) !== []): ?>
    <p class="prestations-credit">Illustrations d’ambiance générées.</p>
  <?php endif; ?>
</section>
