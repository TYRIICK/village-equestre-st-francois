<?php
$offer = $offers[$code];
$offerUrl = '/client-vitrine.html?activite=' . rawurlencode($code) . $filterQuery . $originQuery;
[$backUrl, $backLabel] = clientOfferReturn($code, $filterQuery === '' ? '' : $offer['public'], $originPage);
?>
<section class="client-wrap client-section parcours-demarche" aria-labelledby="titre-demarche">
  <nav class="client-breadcrumbs" aria-label="Fil d’Ariane">
    <a href="<?= escape($backUrl) ?>"><?= escape($backLabel) ?></a>
    <a href="<?= escape($offerUrl) ?>"><?= escape($offer['nom']) ?></a>
  </nav>
  <div class="parcours-guide">
    <header class="client-section-head">
      <h1 id="titre-demarche"><?= escape($title) ?></h1>
      <p><?= escape($offer['nom']) ?></p>
    </header>

    <?php if (!$review): ?>
      <figure class="demarche-photo">
        <img src="<?= escape(clientAsset($offer['image'])) ?>"
             srcset="<?= escape(clientAsset(substr($offer['image'], 0, -5) . '-600.webp')) ?> 600w, <?= escape(clientAsset($offer['image'])) ?> 1000w"
             sizes="(min-width: 760px) 25rem, calc(100vw - 2rem)"
             width="1000" height="<?= (int) $offer['hauteur'] ?>" alt="<?= escape($offer['alt']) ?>" decoding="async">
        <figcaption>Illustration d’ambiance générée.</figcaption>
      </figure>
      <nav class="client-actions" aria-label="<?= $isGroup ? 'Choisir une démarche de groupe' : 'Choisir une sortie' ?>">
        <?php foreach ($codes as $choice):
            [, $choiceOrigin] = clientOfferOrigin($source, $choice, $offers[$choice]);
            $choiceFilter = $filterQuery === '' ? '' : '&public=' . rawurlencode($offers[$choice]['public']);
            ?>
          <a class="client-button<?= $choice === $code ? '' : ' client-button-secondary' ?>"
             <?= $choice === $code ? 'aria-current="page"' : '' ?>
             href="<?= escape($path . '?produit=' . rawurlencode($choice) . $choiceFilter . $choiceOrigin) ?>"><?= escape($offers[$choice]['nom']) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <ol class="client-steps" aria-label="Étapes de la démarche">
      <li <?= !$review ? 'aria-current="step"' : '' ?>>Renseigner votre projet</li>
      <li <?= $review ? 'aria-current="step"' : '' ?>>Relire le récapitulatif</li>
    </ol>

    <?php if ($notice !== ''): ?>
      <p class="client-note" role="status"><?= escape($notice) ?></p>
    <?php endif; ?>
  </div>

  <?php if ($review): ?>
    <section class="client-card client-review" aria-labelledby="titre-recapitulatif" data-client-draft-clear="<?= escape($code) ?>">
      <h2 id="titre-recapitulatif">Détails de votre projet</h2>
      <p class="client-note client-note-success">Ce récapitulatif reste dans votre session. Il n’a pas été transmis au haras. Aucune réservation, demande de devis ou transaction n’a été effectuée. Votre session conserve les <?= CLIENT_RECAP_LIMITE ?> derniers récapitulatifs pendant <?= CLIENT_RECAP_MINUTES ?> minutes au maximum. Si vous en avez déjà <?= CLIENT_RECAP_LIMITE ?>, en créer un nouveau efface le plus ancien.</p>
      <dl class="client-facts">
        <?php foreach ($fields as $key => $field):
            $value = $values[$key] ?? '';
            if ($value === '') {
                continue;
            }
            if ($field['type'] === 'date') {
                $value = DateTimeImmutable::createFromFormat('!Y-m-d', $value)->format('d/m/Y');
            } elseif ($field['type'] === 'select') {
                $value = $field['choices'][$value];
            }
            ?>
          <div>
            <dt><?= escape($field['label']) ?></dt>
            <dd><?= nl2br(escape($value), false) ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
      <div class="client-actions">
        <a class="client-button action-picto" href="<?= escape($previousUrl . '&modifier=1') ?>"><?= clientIcon('pen') ?><span>Modifier les informations</span></a>
        <button type="button" class="client-button client-button-secondary action-picto" data-client-print hidden><?= clientIcon('printer') ?><span>Imprimer</span></button>
        <a class="client-button client-button-secondary action-picto" href="<?= escape($offerUrl) ?>"><?= clientIcon('book') ?><span>Revoir l’expérience</span></a>
      </div>
      <p class="client-help">Vous pouvez aussi imprimer ce récapitulatif depuis le menu de votre navigateur.</p>
    </section>
  <?php else: ?>
    <div class="client-card client-panel">
      <h2>Les informations utiles</h2>
      <p id="aide-demarche">Indiquez vos préférences pour obtenir un récapitulatif. Les informations restent dans cette session et ne sont pas envoyées au haras. Les <?= CLIENT_RECAP_LIMITE ?> derniers récapitulatifs sont consultables pendant <?= CLIENT_RECAP_MINUTES ?> minutes au maximum. Le suivant remplace le plus ancien.</p>
      <?php if ($errors !== [] || $formError !== ''): ?>
        <div class="client-error-summary" role="alert" aria-labelledby="titre-erreurs">
          <h3 id="titre-erreurs"><?= $formError === '' ? 'Vérifiez les champs signalés' : 'Récapitulatif déjà préparé' ?></h3>
          <?php if ($formError !== ''): ?>
            <p><?= escape($formError) ?></p>
          <?php else: ?>
            <ul>
              <?php foreach ($errors as $key => $error): ?>
                <li><a href="#client-<?= escape($key) ?>"><?= escape($fields[$key]['label']) ?> · <?= escape($error) ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <form class="client-form" action="<?= escape($previousUrl === '' ? $formUrl : $previousUrl . '&modifier=1') ?>"
            method="post" aria-describedby="aide-demarche" data-client-pending="Préparation du récapitulatif…"
            <?= $previousUrl === '' && $errors === [] && $formError === '' ? 'data-client-draft="' . escape($code) . '"' : '' ?>>
        <input type="hidden" name="csrf" value="<?= escape(clientCsrfToken()) ?>">
        <input type="hidden" name="produit" value="<?= escape($code) ?>">
        <input type="hidden" name="brouillon" value="<?= escape($reference) ?>">
        <div class="client-form-grid">
          <?php foreach ($fields as $key => $field):
              $id = 'client-' . $key;
              $value = $values[$key] ?? $field['default'] ?? '';
              $help = $field['help'] ?? '';
              $isRequired = $field['required'] ?? false;
              $invalid = isset($errors[$key]);
              $descriptionIds = trim(($help === '' ? '' : $id . '-aide') . ($invalid ? ' ' . $id . '-erreur' : ''));
              $attributes = ' id="' . escape($id) . '" name="' . escape($key) . '"'
                  . ($isRequired ? ' required' : '')
                  . ($invalid ? ' aria-invalid="true"' : '')
                  . (in_array($field['type'], ['select', 'number', 'date'], true) ? ' data-client-draft-field' : '')
                  . ($descriptionIds === '' ? '' : ' aria-describedby="' . escape($descriptionIds) . '"');
              ?>
            <div class="client-field<?= $field['type'] === 'textarea' ? ' client-field-wide' : '' ?>">
              <label for="<?= escape($id) ?>"><?= escape($field['label']) ?><?= $isRequired ? '' : ' (facultatif)' ?></label>
              <?php if ($field['type'] === 'select'): ?>
                <select<?= $attributes ?>>
                  <option value="">Non renseigné</option>
                  <?php foreach ($field['choices'] as $option => $label): ?>
                    <option value="<?= escape($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= escape($label) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php elseif ($field['type'] === 'textarea'): ?>
                <textarea<?= $attributes ?> rows="3" maxlength="600"><?= escape($value) ?></textarea>
              <?php else: ?>
                <input<?= $attributes ?> type="<?= escape($field['type']) ?>" value="<?= escape($value) ?>"
                  <?php if ($field['type'] === 'number'): ?> min="<?= (int) $field['min'] ?>" max="9999" step="1" inputmode="numeric"
                  <?php else: ?> min="<?= escape(clientDemarcheToday()) ?>"
                  <?php endif; ?>>
              <?php endif; ?>
              <?php if ($help !== ''): ?><p class="client-help" id="<?= escape($id . '-aide') ?>"><?= escape($help) ?></p><?php endif; ?>
              <?php if ($invalid): ?><p class="client-field-error" id="<?= escape($id . '-erreur') ?>"><?= escape($errors[$key]) ?></p><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="client-actions">
          <button type="submit" class="client-button action-picto"><?= clientIcon('check') ?><span>Voir le récapitulatif</span></button>
          <?php if ($previousUrl !== ''): ?>
            <a class="client-button client-button-secondary action-picto" href="<?= escape($previousUrl) ?>"><?= clientIcon('back') ?><span>Revenir au récapitulatif</span></a>
          <?php endif; ?>
        </div>
        <p class="client-pending" data-client-status role="status" hidden></p>
      </form>
    </div>
  <?php endif; ?>
</section>
