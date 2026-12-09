<section class="prestations-publiees" id="prestations" aria-labelledby="titre-prestations" tabindex="-1">
  <div class="prestations-entete">
    <div class="intro-centree">
      <h2 id="titre-prestations">Durées et <em>tarifs.</em></h2>
      <p>Paiement sur place. Contactez le haras pour les disponibilités.</p>
    </div>
    <?php if ($phone = clientPublicPhone()): ?>
      <a class="client-button prestations-appel" href="tel:<?= escape($phone['dial']) ?>"><span>Appeler le haras</span><span><?= escape($phone['number']) ?></span></a>
    <?php endif; ?>
  </div>
  <ul class="prestations-liste">
    <?php foreach ($publishedOffers as $offer):
        $minutes = is_int($offer['minutes'] ?? null) ? $offer['minutes'] : 0;
        $hours = intdiv($minutes, 60);
        $duration = match (true) {
            $minutes <= 0 => 'Durée à préciser',
            $hours === 0 => $minutes . ' min',
            $minutes % 60 === 0 => $hours . ' h',
            default => $hours . ' h ' . ($minutes % 60),
        };
        $status = match ($offer['statut'] ?? null) {
            'a_venir' => 'À venir',
            'ouverte' => 'Ouverte',
            default => 'Disponibilité à confirmer',
        };
    ?>
      <li>
        <h3><?= escape($offer['nom']) ?></h3>
        <p class="prestations-statut"><?= escape($status) ?></p>
        <dl class="prestations-reperes">
          <div><dt>Durée</dt><dd><?= escape($duration) ?></dd></div>
          <div><dt>Tarif</dt><dd class="prestations-montant"><?= escape(clientPublicPrice($offer['centimes'])) ?></dd></div>
        </dl>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
