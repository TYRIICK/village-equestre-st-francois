<section id="visite-suivi" class="panel" aria-labelledby="suivi-titre" data-scope="<?= escape($visitScope) ?>">
  <h2 id="suivi-titre">Suivi des lieux fictifs</h2>
  <p>Les notes de ce compte sont conservées dans ce navigateur. Utilisez des exemples fictifs.</p>
  <form id="suivi-formulaire">
    <fieldset id="suivi-champs" disabled>
      <legend id="suivi-selection">Lieu sélectionné</legend>
      <label for="suivi-statut">Statut</label>
      <select id="suivi-statut" required></select>
      <label for="suivi-note">Note de suivi</label>
      <textarea id="suivi-note" rows="3" maxlength="2400"></textarea>
      <button id="suivi-enregistrer" class="btn" type="submit">Enregistrer la fiche</button>
    </fieldset>
  </form>
  <p id="suivi-message" role="status" aria-live="polite"></p>
  <label for="suivi-import">Importer un suivi JSON</label>
  <p id="suivi-import-aide">L’import met à jour les fiches du fichier et conserve les autres lieux et versions.</p>
  <input id="suivi-import" type="file" accept=".json,application/json" aria-describedby="suivi-import-aide" disabled>
  <button id="suivi-export" type="button" class="btn" disabled>Exporter le suivi JSON</button>
  <noscript>Activez JavaScript pour utiliser le suivi local.</noscript>
</section>
<script type="module" src="/admin/visite/suivi.js"></script>
