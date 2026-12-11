<article class="client-wrap client-section" aria-labelledby="titre-demande-reservation">
  <header class="intro-centree">
    <h1 id="titre-demande-reservation">Demander une <em>réservation.</em></h1>
    <p>Indiquez la date souhaitée. Le Haras vous recontactera pour confirmer la disponibilité.</p>
  </header>
  <noscript><p>Pour organiser votre sortie, <a href="/plan-et-acces#contact">contactez le Haras</a>.</p></noscript>
  <form class="client-form" id="demande-reservation" hidden>
    <div class="client-form-grid">
      <label>Activité
        <select name="offerId" required>
          <option value="">Choisir une activité</option>
          <option value="balad">Balade à cheval</option>
          <option value="chimen">Tour en main</option>
          <option value="ti">Anniversaire</option>
          <option value="lekol">Sortie scolaire</option>
          <option value="seminaire">Séminaire</option>
        </select>
      </label>
      <label>Participants <input type="number" name="participants" min="1" step="1" required></label>
      <label>Date souhaitée <input type="date" name="date" required></label>
      <label>Moment souhaité
        <select name="period">
          <option value="indifferent">Sans préférence</option>
          <option value="matin">Matin</option>
          <option value="apres-midi">Après-midi</option>
        </select>
      </label>
      <label>Votre nom <input name="name" autocomplete="name" minlength="2" maxlength="100" required></label>
      <label>Votre courriel <input name="email" type="email" autocomplete="email" maxlength="254" required></label>
      <label>Téléphone (facultatif) <input name="phone" type="tel" autocomplete="tel" maxlength="32"></label>
    </div>
    <p>Le Haras utilise ces coordonnées pour traiter votre demande et vous recontacter.</p>
    <div class="client-actions">
      <button class="client-button" type="submit">Envoyer la demande</button>
      <button class="client-button client-button-secondary" type="button" id="verifier-reservation" hidden>Vérifier la demande</button>
    </div>
  </form>
  <p id="statut-reservation" role="status" aria-live="polite"></p>
  <p><a href="/plan-et-acces#contact">Horaires et contact du Haras</a></p>
</article>
<script type="module" src="<?= escape(clientAsset('/js/reservation-google.js')) ?>"></script>
