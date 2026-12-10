<link rel="stylesheet" href="/assets/dictee-admin.css">
<dialog id="adm-dictee" aria-labelledby="adm-voix-titre" data-csrf="<?= escape(csrfToken()) ?>">
  <div class="adm-voix-entete"><h2 id="adm-voix-titre" tabindex="-1">Votre demande</h2>
    <button class="btn outline" type="button" data-fermer>Fermer</button></div>
  <p data-statut role="status" aria-live="polite"></p>
  <div data-saisie>
    <div data-en-attente></div>
    <div data-recu-capture aria-live="polite"></div>
    <div class="adm-micro">
      <button class="btn solid" type="button" data-micro>Dicter au microphone</button>
      <span data-duree aria-hidden="true"></span>
      <button class="btn outline" type="button" data-abandon-audio hidden>Annuler l’enregistrement</button>
    </div>
    <form data-form-audio>
      <label>Joindre un fichier audio<input type="file" name="audio" accept="audio/*,.m4a,.mp4,.ogg,.webm,.flac,.aac"></label>
      <button class="btn outline" type="submit">Transcrire cet audio</button>
    </form>
    <form data-form-texte>
      <label>Votre instruction<textarea name="texte" maxlength="2000" rows="3" placeholder="Ajoute une monture nommée Tango"></textarea></label>
      <button class="btn solid" type="submit" data-envoyer-capture>Envoyer l’instruction</button>
      <button class="btn outline" type="submit" data-preparer-apercu>Préparer un aperçu</button>
    </form>
  </div>
  <div data-apercu hidden></div>
  <div data-reprise hidden><button class="btn outline" type="button">Vérifier l’enregistrement</button></div>
</dialog>
<script defer src="/js/dictee-micro.js"></script>
<script defer src="/js/dictee-admin.js"></script>
