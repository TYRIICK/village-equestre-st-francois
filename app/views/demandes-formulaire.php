<?php
$errors = $data['erreurs'] ?? [];
$conflict = $data['conflit'] ?? null;
$valueOf = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';
$errorAttributes = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="erreur-' . escape($key) . '"' : '';
};
$fieldError = static function (string $key) use ($errors): void {
    if (isset($errors[$key])) { ?>
      <span class="error-msg" id="erreur-<?= escape($key) ?>"><?= escape($errors[$key]) ?></span>
    <?php }
};
$input = static function (string $key, string $label, string $type = 'text', string $mode = '') use (
    $values, $valueOf, $fieldError, $errorAttributes
): void { ?>
  <label for="<?= escape($key) ?>"><?= escape($label) ?>
    <input id="<?= escape($key) ?>" type="<?= escape($type) ?>" name="<?= escape($key) ?>"
      value="<?= escape($valueOf($values[$key] ?? '')) ?>" <?= $mode === '' ? '' : 'inputmode="' . escape($mode) . '"' ?>
      <?= $errorAttributes($key) ?>>
    <?php $fieldError($key); ?>
  </label>
<?php };
$riders = is_array($values['participants'] ?? null) ? $values['participants'] : [];
$adults = is_array($values['adultes'] ?? null) ? $values['adultes'] : [];
$adultOptions = $adultNames($adults);
$ponyWalk = ($values['activite'] ?? '') === 'balade_main';
$isEditing = $page === 'modifier';
$formUrl = $url($page, $isEditing ? $recordId : null);
if (isset($data['dictee_reprise'])) {
    $formUrl .= '&dictee=' . $data['dictee_reprise'];
}
if (isset($data['dictee_correction'])) {
    $formUrl .= '&correction_dictee=' . $data['dictee_correction'];
}
$searchTerm = $valueOf($values['recherche_contact'] ?? $data['recherche_contact'] ?? '');
?>
<?php if (!empty($data['dictee_notes'])): ?>
  <section class="paper-panel coordination-panel" aria-label="Précisions de la dictée">
    <h2>À vérifier pendant la saisie</h2>
    <ul><?php foreach ($data['dictee_notes'] as $note): ?><li><?= escape($note) ?></li><?php endforeach; ?></ul>
  </section>
<?php endif; ?>
<p class="coordination-meta">Appel fictif · La demande peut être enregistrée en cours de saisie et complétée plus tard.</p>
<?php if ($errors !== [] && $error === ''): ?>
  <p class="notice error-msg" role="alert">Vérifiez les champs signalés, puis enregistrez la demande.</p>
<?php endif; ?>
<?php if ($conflict): ?>
  <section class="paper-panel coordination-panel demandes-conflict" aria-labelledby="titre-conflit">
    <h2 id="titre-conflit">Une correction a été enregistrée entre-temps</h2>
    <p>Comparez la version enregistrée ci-dessous avec votre saisie conservée dans le formulaire.</p>
    <h3>Version enregistrée <?= (int) $conflict['revision'] ?></h3>
    <dl class="coordination-details">
      <?php foreach ([
          'Contact' => $conflict['contact_nom'] ?? null, 'Téléphone' => $conflict['telephone'] ?? null,
          'Courriel' => $conflict['courriel'] ?? null, 'Activité' => $activity($conflict),
          'Date souhaitée' => $dateLabel($conflict['date_souhaitee']), 'Arrivée' => $conflict['heure_arrivee'],
          'Heure souhaitée' => $conflict['heure_souhaitee'], $staffLabel($conflict) => $conflict['moniteur_nom'],
      ] as $label => $value): ?>
        <div><dt><?= escape($label) ?></dt><dd><?= escape($value ?? 'Non renseigné') ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <?php $currentAdults = $adultNames($conflict['adultes'] ?? []); ?>
    <?php if ($currentAdults): ?><p>Adultes présents · <?= escape(implode(' / ', $currentAdults)) ?></p><?php endif; ?>
    <?php if ($conflict['participants'] === []): ?><p>Aucun cavalier enregistré.</p><?php endif; ?>
    <ol class="demandes-conflict-riders">
      <?php foreach ($conflict['participants'] as $rider): ?>
        <li><?php $details = [];
          foreach ($riderFields as $field => [$label, $unit, $instruction]) {
              $value = $rider[$field] ?? '';
              $details[] = $value === '' ? $instruction : $label . ' · ' . ($unit ? $quantity($value, $unit) : $value);
          }
          if ($conflict['activite'] === 'balade_main') {
              $details[] = 'Meneur · ' . ($currentAdults[$rider['meneur_ref'] ?? ''] ?? 'À désigner');
          }
          echo escape(implode(' / ', $details)); ?></li>
      <?php endforeach; ?>
    </ol>
    <a class="btn outline" href="<?= escape($url('modifier', $recordId)) ?>" target="_blank" rel="noopener">Ouvrir la version enregistrée dans un nouvel onglet</a>
  </section>
<?php endif; ?>
<form class="coordination-form demandes-form" <?= !empty($record['capture_progressive']) ? 'data-reprise-locale' : '' ?> action="<?= escape($formUrl) ?>" method="post" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
  <input type="hidden" name="cle" value="<?= escape((string) $data['cle']) ?>">
  <?php if ($isEditing): ?>
    <input type="hidden" name="revision" value="<?= escape($valueOf($values['revision'] ?? '')) ?>">
  <?php endif; ?>
  <?php if (!empty($record['mentions'])): ?>
    <details class="paper-panel coordination-panel"><summary>Déclarations à vérifier (<?= count($record['mentions']) ?>)</summary>
      <?php foreach ($record['mentions'] as $champ => $mention): ?>
        <label><input type="checkbox" name="retirer_mentions[]" value="<?= escape($champ) ?>"
          <?= is_array($values['retirer_mentions'] ?? null) && in_array($champ, $values['retirer_mentions'], true) ? 'checked' : '' ?>>
          Retirer la déclaration · <?= escape(demandeLibelleMention($champ, $record) . ' · ' . $mention) ?></label>
      <?php endforeach; ?>
    </details>
  <?php endif; ?>
  <section class="paper-panel coordination-panel" aria-labelledby="titre-contact">
    <h2 id="titre-contact">Contact de réservation</h2>
    <div class="demandes-search">
      <label for="recherche_contact">Rechercher un contact connu
        <input id="recherche_contact" name="recherche_contact" value="<?= escape($searchTerm) ?>" placeholder="Nom, téléphone ou courriel" <?= $errorAttributes('recherche_contact') ?>>
      </label>
      <button class="btn outline" type="submit" name="action" value="chercher_contact" formaction="<?= escape($formUrl) ?>#titre-contact" formnovalidate>Rechercher</button>
    </div>
    <?php $fieldError('recherche_contact'); ?>
    <?php if (!empty($data['contacts'])): ?>
      <ul class="coordination-list">
        <?php foreach ($data['contacts'] as $contact): ?>
          <li class="box demandes-contact-choice">
            <div>
              <strong><?= escape($contact['contact_nom'] ?? 'Nom à renseigner') ?> · Contact n° <?= (int) $contact['id'] ?></strong>
              <p><?= escape(implode(' · ', array_filter([$contact['telephone'], $contact['courriel']])) ?: 'Coordonnées à renseigner') ?></p>
            </div>
            <button type="submit" name="choisir_contact" value="<?= (int) $contact['id'] ?>" class="btn outline" formaction="<?= escape($formUrl) ?>#titre-contact" formnovalidate>Utiliser ce contact</button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php elseif (!empty($data['recherche_effectuee'])): ?>
      <p class="plain-empty">Aucun contact trouvé. Vous pouvez saisir un nouveau contact ci-dessous.</p>
    <?php endif; ?>
    <input type="hidden" name="contact_id" value="<?= escape($valueOf($values['contact_id'] ?? '')) ?>">
    <input type="hidden" name="contact_version_id" value="<?= escape($valueOf($values['contact_version_id'] ?? '')) ?>">
    <?php if (!empty($values['contact_id'])): ?>
      <p class="demandes-selected">Contact n° <?= (int) $values['contact_id'] ?> sélectionné.
        <button type="submit" name="action" value="nouveau_contact" class="btn outline" formaction="<?= escape($formUrl) ?>#titre-contact" formnovalidate>Saisir un nouveau contact</button>
      </p>
    <?php endif; ?>
    <?php $fieldError('contact_id'); ?>
    <div class="form-grid">
      <?php $input('contact_nom', 'Nom du contact'); $input('telephone', 'Téléphone', 'tel'); $input('courriel', 'Courriel', 'email'); ?>
    </div>
    <?php if ($ponyWalk): ?>
      <button class="btn outline" type="submit" name="action" value="contact_accompagne" formaction="<?= escape($formUrl) ?>#titre-adultes" formnovalidate>Le contact accompagne</button>
    <?php else: ?>
      <button class="btn outline" type="submit" name="action" value="contact_participe" formaction="<?= escape($formUrl) ?>#titre-participants" formnovalidate>Le contact participe</button>
    <?php endif; ?>
  </section>
  <section class="paper-panel coordination-panel" aria-labelledby="titre-activite">
    <h2 id="titre-activite">Rendez-vous souhaité</h2>
    <p class="coordination-meta">Horaires locaux de Guadeloupe. Une demande sans horaire reste dans la liste à compléter.</p>
    <div class="form-grid">
      <label for="activite">Activité
        <select id="activite" name="activite" <?= $errorAttributes('activite') ?>>
          <option value="">À préciser</option>
          <?php foreach ($activityNames as $code => $name): ?>
            <option value="<?= escape($code) ?>" <?= ($values['activite'] ?? '') === $code ? 'selected' : '' ?>><?= escape($name) ?></option>
          <?php endforeach; ?>
        </select>
        <?php $fieldError('activite'); ?>
      </label>
      <div class="actions"><button type="submit" class="btn outline" name="action" value="actualiser_activite" formaction="<?= escape($formUrl) ?>#titre-activite" formnovalidate>Appliquer l’activité au formulaire</button></div>
      <?php $input('date_souhaitee', 'Date souhaitée', 'date'); ?>
      <?php $input('heure_arrivee', 'Arrivée prévue au haras', 'time'); ?>
      <?php $input('heure_souhaitee', 'Heure souhaitée de l’activité', 'time'); ?>
      <label for="moniteur_id"><?= escape($staffLabel($values)) ?>
        <select id="moniteur_id" name="moniteur_id" <?= $errorAttributes('moniteur_id') ?>>
          <option value="">À désigner</option>
          <?php foreach ($data['collaborateurs'] as $person): ?>
            <option value="<?= (int) $person['id'] ?>" <?= $valueOf($values['moniteur_id'] ?? '') === (string) $person['id'] ? 'selected' : '' ?>><?= escape($person['nom']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php $fieldError('moniteur_id'); ?>
      </label>
    </div>
    <?php if ($ponyWalk): ?><p>Chaque enfant monte un poney tenu à pied par son adulte meneur. La balade se déroule sans moniteur accompagnant.</p><?php endif; ?>
    <?php if (($values['activite'] ?? '') === 'balad'): ?><p>La balade en mer se déroule avec un moniteur.</p><?php endif; ?>
  </section>
  <?php if ($ponyWalk || $adults !== []): ?>
    <section class="paper-panel coordination-panel" aria-labelledby="titre-adultes">
      <h2 id="titre-adultes">Adultes accompagnateurs</h2>
      <?php if ($ponyWalk): ?><p>Ajoutez les adultes présents, puis choisissez pour chaque enfant celui qui tient son poney. Un adulte supplémentaire peut accompagner le groupe.</p><?php endif; ?>
      <?php $fieldError('adultes'); ?>
      <?php foreach ($adults as $index => $adult):
          if (!is_int($index) || !is_array($adult)) continue;
          $key = "adultes.$index.nom"; ?>
        <fieldset class="demandes-rider-form" id="adulte-<?= $index ?>">
          <legend>Adulte <?= $index + 1 ?></legend>
          <input type="hidden" name="adultes[<?= $index ?>][id]" value="<?= escape($valueOf($adult['id'] ?? '')) ?>">
          <input type="hidden" name="adultes[<?= $index ?>][ref]" value="<?= escape($valueOf($adult['ref'] ?? '')) ?>">
          <?php $fieldError("adultes.$index.id"); $fieldError("adultes.$index.ref"); ?>
          <label for="<?= escape($key) ?>">Nom de l’adulte
            <input id="<?= escape($key) ?>" name="adultes[<?= $index ?>][nom]" value="<?= escape($valueOf($adult['nom'] ?? '')) ?>" <?= $errorAttributes($key) ?>>
            <?php $fieldError($key); ?>
          </label>
          <?php if (empty($adult['id'])): ?><button type="submit" name="retirer_adulte" value="<?= $index ?>" class="btn outline" formaction="<?= escape($formUrl) ?>#titre-adultes" formnovalidate>Retirer cette ligne adulte</button><?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn outline" type="submit" name="action" value="ajouter_adulte" formaction="<?= escape($formUrl) ?>#adulte-<?= count($adults) ?>" formnovalidate>Ajouter un adulte</button>
    </section>
  <?php endif; ?>
  <section class="paper-panel coordination-panel" aria-labelledby="titre-participants">
    <h2 id="titre-participants"><?= $ponyWalk ? 'Enfants à poney' : 'Cavaliers' ?></h2>
    <p class="coordination-meta">Renseignez les caractéristiques déclarées pour cette demande. Laissez vides celles qui restent à préciser.</p>
    <?php $fieldError('participants'); ?>
    <?php foreach ($riders as $index => $rider):
        if (!is_array($rider) || !is_int($index)) continue; ?>
      <fieldset class="demandes-rider-form" id="cavalier-<?= $index ?>">
        <legend><?= $ponyWalk ? 'Enfant' : 'Cavalier' ?> <?= $index + 1 ?></legend>
        <input type="hidden" name="participants[<?= $index ?>][id]" value="<?= escape($valueOf($rider['id'] ?? '')) ?>">
        <?php $fieldError("participants.$index.id"); ?>
        <div class="demandes-rider-fields">
          <?php foreach ($riderFields as $field => [$label, $unit]):
              $key = "participants.$index.$field";
              $mode = match ($field) { 'age' => 'numeric', 'poids', 'taille' => 'decimal', default => 'text' }; ?>
            <label for="<?= escape($key) ?>"><?= escape($label . ($unit ? " ($unit)" : '')) ?>
              <input id="<?= escape($key) ?>" type="text" inputmode="<?= $mode ?>"
                name="participants[<?= $index ?>][<?= escape($field) ?>]" value="<?= escape($valueOf($rider[$field] ?? '')) ?>"
                <?= $errorAttributes($key) ?>>
              <?php $fieldError($key); ?>
            </label>
          <?php endforeach; ?>
        </div>
        <?php if ($ponyWalk || !empty($rider['meneur_ref'])):
            $key = "participants.$index.meneur_ref"; ?>
          <label for="<?= escape($key) ?>">Adulte meneur de cet enfant
            <select id="<?= escape($key) ?>" name="participants[<?= $index ?>][meneur_ref]" <?= $errorAttributes($key) ?>>
              <option value=""><?= $ponyWalk ? 'Meneur à désigner avant la balade' : 'Dissocier le meneur pour changer d’activité' ?></option>
              <?php foreach ($adultOptions as $ref => $name): ?>
                <option value="<?= escape((string) $ref) ?>" <?= $valueOf($rider['meneur_ref'] ?? '') === (string) $ref ? 'selected' : '' ?>><?= escape($name) ?></option>
              <?php endforeach; ?>
            </select>
            <?php $fieldError($key); ?>
          </label>
        <?php endif; ?>
        <?php if (empty($rider['id'])): ?>
          <button type="submit" name="retirer_participant" value="<?= $index ?>" class="btn outline" formaction="<?= escape($formUrl) ?>#titre-participants" formnovalidate>Retirer cette ligne</button>
        <?php endif; ?>
      </fieldset>
    <?php endforeach; ?>
    <button type="submit" name="action" value="ajouter_participant" class="btn outline" formaction="<?= escape($formUrl) ?>#cavalier-<?= count($riders) ?>" formnovalidate><?= $ponyWalk ? 'Ajouter un enfant' : 'Ajouter un cavalier' ?></button>
  </section>
  <div class="actions demandes-save">
    <?php if (isset($data['demande_enregistree'])): ?>
      <a class="btn solid" target="_blank" rel="noopener" href="<?= escape($url('fiche', $data['demande_enregistree'])) ?>">Ouvrir la demande déjà enregistrée pour la corriger (nouvel onglet)</a>
    <?php elseif ($conflict): ?>
      <button class="btn solid" type="submit" name="reprendre_revision" value="<?= (int) $conflict['revision'] ?>" formnovalidate>Enregistrer ma saisie sur la version <?= (int) $conflict['revision'] ?></button>
    <?php else: ?>
      <button class="btn solid" type="submit" name="action" value="enregistrer" formnovalidate>Enregistrer la demande</button>
    <?php endif; ?>
    <a class="btn outline" href="<?= escape($isEditing ? $url('fiche', $recordId) : $url()) ?>">Annuler</a>
  </div>
  <input type="hidden" name="fin_formulaire" value="1">
</form>
