<?php
$programmeUrl = CLIENT_NOEL_PATH;
$expire = (new DateTimeImmutable($programme['fin'], new DateTimeZone('America/Guadeloupe')))->modify('+1 day');
$formatDate = static fn(string $date): string => (new DateTimeImmutable($date))->format('d/m/Y');
$formatHour = static fn(string $hour): string => rtrim((int) substr($hour, 0, 2) . ' h ' . (substr($hour, 3) === '00' ? '' : substr($hour, 3)));
?>
<?php if ($demandeOuverte): ?>
  <link rel="stylesheet" href="<?= escape(clientAsset('/assets/noel-demande.css')) ?>">
  <script defer src="<?= escape(clientAsset('/js/noel-demande.js')) ?>"></script>
<?php endif; ?>
<article class="client-wrap events-page noel-demande-page" aria-labelledby="titre-demande-noel" data-noel-demande
         data-expiration="<?= escape($expire->format(DATE_ATOM)) ?>">
  <header class="intro-centree events-heading">
    <p class="event-label">Les vacances de Noël au Haras</p>
    <h1 id="titre-demande-noel">Demande de Noël</h1>
    <p><?= $demandeOuverte ? 'Testez une demande pour un enfant en choisissant une formule, des dates et un profil fictif.' : 'Cette édition est terminée.' ?></p>
  </header>

  <p><a href="<?= escape($programmeUrl) ?>">Retour au programme de Noël</a></p>
  <?php if ($demandeOuverte): ?>
    <noscript><p>Activez JavaScript pour essayer le formulaire de simulation.</p></noscript>
    <form class="noel-card noel-demande-form" id="noel-demande-form" method="post" autocomplete="off" hidden>
      <div class="noel-demande-field">
        <label for="noel-formule">Formule</label>
        <select id="noel-formule" required>
          <option value="">Choisir une formule</option>
          <?php foreach ($programme['formules'] as $formule): ?>
            <option value="<?= escape($formule['id']) ?>" data-name="<?= escape($formule['nom']) ?>"
                    data-sessions="<?= $formule['seances'] ?>" data-per-day="<?= $formule['ateliers_par_jour'] ?>"
                    data-hours="<?= $formule['heures'] ?>" data-price="<?= escape(clientPublicPrice($formule['centimes'])) ?>"
                    <?= $formuleChoisie === $formule['id'] ? 'selected' : '' ?>><?= escape($formule['nom'] . ' · ' . clientPublicPrice($formule['centimes'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="noel-demande-field" id="noel-atelier-field" hidden>
        <label for="noel-atelier">Atelier</label>
        <select id="noel-atelier">
          <option value="">Choisir un atelier</option>
          <?php foreach ($programme['ateliers'] as $id => $atelier):
              $horaires = $formatHour($atelier['debut']) . ' à ' . $formatHour($atelier['fin']);
          ?>
            <option value="<?= escape($id) ?>" data-label="<?= escape($atelier['nom'] . ' de ' . $horaires) ?>">
              <?= escape($atelier['nom'] . ' · ' . $horaires) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <p id="noel-atelier-combine" hidden>Marionnettes le matin et théâtre l’après-midi.</p>

      <fieldset id="noel-dates" hidden>
        <legend>Dates d’atelier</legend>
        <p id="noel-dates-consigne"></p>
        <div class="noel-demande-dates">
          <?php foreach ($programme['dates_ateliers'] as $date): ?>
            <label>
              <input type="checkbox" value="<?= escape($date) ?>" aria-describedby="noel-dates-consigne">
              <time datetime="<?= escape($date) ?>"><?= escape($formatDate($date)) ?></time>
            </label>
          <?php endforeach; ?>
        </div>
        <p id="noel-dates-compteur" role="status"></p>
      </fieldset>

      <div class="noel-demande-field">
        <label for="noel-profil">Profil fictif de l’adulte</label>
        <select id="noel-profil" required>
          <option value="">Choisir un profil fictif</option>
          <option value="camille">Camille Démo</option>
          <option value="alex">Alex Démo</option>
        </select>
      </div>
      <p class="noel-demande-note">Simulation locale. La demande sert à un essai et ne sera pas transmise au haras.</p>
      <p class="noel-demande-erreur" id="noel-demande-erreur" role="alert" hidden></p>
      <div class="client-actions">
        <button type="submit" class="client-button">Vérifier la demande</button>
      </div>
    </form>

    <section class="noel-card" id="noel-demande-recapitulatif" aria-labelledby="titre-noel-recapitulatif" hidden>
      <h2 id="titre-noel-recapitulatif" tabindex="-1">Récapitulatif de la demande</h2>
      <dl class="noel-demande-recap" id="noel-detail-demande"></dl>
      <p class="noel-demande-erreur" id="noel-confirmation-erreur" role="alert" hidden></p>
      <div class="client-actions">
        <button type="button" class="client-button" id="noel-confirmer-demande">Simuler la demande d’inscription</button>
        <button type="button" class="client-button client-button-secondary" id="noel-modifier-demande">Modifier ma sélection</button>
      </div>
    </section>

    <section class="noel-card" id="noel-demande-confirmee" aria-labelledby="titre-noel-confirmation" hidden>
      <h2 id="titre-noel-confirmation" tabindex="-1">Demande simulée</h2>
      <p>Cet essai n’a transmis aucune demande au haras. Aucune inscription ni aucun paiement n’a été effectué.</p>
      <a class="client-button" href="<?= escape($programmeUrl) ?>">Revenir au programme de Noël</a>
    </section>
  <?php endif; ?>
</article>
