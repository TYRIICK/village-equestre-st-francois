<section class="event-invite" id="noel-au-haras" aria-labelledby="titre-invite-noel" data-noel-motion>
  <?php require __DIR__ . '/decor-noel.php'; ?>
  <div class="noel-hero-copy">
    <p class="event-label"><?= escape($programme['periode']) ?></p>
    <h2 id="titre-invite-noel"><?= escape($programme['titre']) ?></h2>
    <p><?= $archived ? 'Programme de l’édition 2026–2027.' : 'Ateliers marionnettes et théâtre, puis un spectacle créé ensemble.' ?></p>
    <div class="noel-actions">
      <a class="client-button" href="<?= CLIENT_NOEL_PATH ?>"><?= $archived ? 'Relire le programme' : 'Voir le programme de Noël' ?></a>
      <?php if (!$archived): ?>
        <a class="client-button noel-button-secondary" href="<?= escape(clientNoelDemandeUrl()) ?>">Simuler une demande</a>
      <?php endif; ?>
    </div>
  </div>
</section>
