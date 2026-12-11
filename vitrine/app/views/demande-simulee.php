<?php
$calendar = $agendaDemo['calendrier'] ?? clientDemoCalendar($code);
$requestedSlot = $_GET['creneau'] ?? null;
$groupFields = $isGroup ? array_diff_key($fields, array_flip(['date', 'moment', 'tranche_age', 'objectifs'])) : [];
$simulationLabel = $isGroup ? 'Demande de devis simulée' : 'Demande simulée';
$commentLabel = match ($code) {
    'ti' => 'Tranche d’âge du groupe et précisions sur le goûter',
    'seminaire' => 'Objectifs ou besoins du groupe',
    default => 'Commentaire fictif',
};
?>
<link rel="stylesheet" href="<?= escape(clientAsset('/assets/demande-simulee.css')) ?>">
<script type="module" src="<?= escape(clientAsset('/js/demande-simulee.js')) ?>"></script>
<section class="client-wrap sim-layout" aria-labelledby="titre-simulation" data-sim-offer="<?= escape($code) ?>" data-sim-day="<?= $calendar['jour']->format('Y-m-d') ?>"
         <?php if ($agendaDemo !== null): ?>data-agenda-action="<?= escape($agendaDemo['action']) ?>" data-agenda-csrf="<?= escape(clientCsrfToken()) ?>"<?php endif; ?>>
  <nav class="client-breadcrumbs" aria-label="Fil d’Ariane">
    <a href="<?= escape($backUrl) ?>"><?= escape($backLabel) ?></a>
    <a href="<?= escape($offerUrl) ?>">Revoir la fiche</a>
  </nav>
  <div class="sim-columns">
    <header class="intro-centree">
      <p class="client-kicker"><?= $agendaDemo === null ? escape($simulationLabel) : 'Agenda d’essai' ?></p>
      <h1 id="titre-simulation"><?= escape($offer['nom']) ?></h1>
      <p><?= $agendaDemo === null
          ? 'Essayez le parcours avec des informations fictives. L’équipe du haras garde la décision sur chaque départ.'
          : 'Choisissez des places fictives, puis testez l’enregistrement de la demande et le dépôt de l’avis dans la boîte d’essai.' ?></p>
    </header>
    <div class="sim-panel">
      <p id="sim-fallback">Si la simulation interactive ne s’affiche pas, <a href="<?= escape($formUrl . '&mode=classique') ?>">ouvrez le formulaire classique</a>.</p>
      <form class="client-form" id="sim-form" autocomplete="off" hidden>
        <p id="sim-progress" class="client-kicker"></p>
        <section data-sim-step hidden>
          <h2 tabindex="-1">Choisir un créneau</h2>
          <p><?= $agendaDemo === null
              ? 'Horaires fictifs en heure de Guadeloupe. Choisissez une proposition à présenter au haras.'
              : ($calendar['creneaux'] === [] ? 'Aucun créneau dans l’agenda d’essai.' : 'Places d’essai disponibles en heure de Guadeloupe.') ?></p>
          <?php if ($agendaDemo !== null): ?>
            <label for="sim-niveau">Niveau d’essai du groupe</label>
            <select id="sim-niveau" required>
              <option value="">Choisir un niveau</option>
              <?php foreach ($calendar['niveaux'] as $level => $label): ?>
                <option value="<?= escape($level) ?>"><?= escape($label) ?></option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
          <label for="sim-slot">Créneau proposé</label>
          <select id="sim-slot" required>
            <option value="">Choisir un horaire</option>
            <?php foreach ($calendar['creneaux'] as $key => $slot): ?>
              <option value="<?= escape($key) ?>" data-start="<?= escape($slot['debut']) ?>"
                      data-end="<?= escape($slot['fin'] ?? '') ?>" data-offset="<?= $slot['decalage'] ?>"
                      <?php if ($agendaDemo !== null): ?>data-agenda-date="<?= $slot['date']->format('Y-m-d') ?>" data-places="<?= $slot['places'] ?>"
                      data-niveaux="<?= escape(implode(',', $slot['niveaux'])) ?>"<?php endif; ?>
                      <?= $requestedSlot === $slot['identifiant'] ? 'selected' : '' ?>><?= escape($slot['debut']) ?></option>
            <?php endforeach; ?>
            <?php if ($agendaDemo === null): ?><option disabled>Midi · indisponible dans la démo</option><?php endif; ?>
          </select>
          <?php if ($agendaDemo !== null): ?><p class="client-help" id="sim-places" role="status" hidden></p><?php endif; ?>
          <?php if ($code === 'balad' && $agendaDemo === null): ?>
            <p class="client-help">Scénario fictif de balade en mer avec un moniteur.</p>
          <?php endif; ?>
          <p id="sim-empty" class="client-help" role="status" hidden>Aucun créneau fictif disponible pour cette sélection.</p>
          <button type="button" class="client-button client-button-secondary" id="sim-more" hidden>Voir d’autres dates fictives</button>
        </section>
        <section data-sim-step hidden>
          <h2 tabindex="-1">Coordonnées du réservant</h2>
          <label for="sim-booker">Profil fictif du réservant</label>
          <select id="sim-booker" required>
            <option value="">Choisir un profil fictif</option>
            <option value="camille" data-contact="camille@example.invalid">Camille Démo</option>
            <option value="alex" data-contact="alex@example.invalid">Alex Démo</option>
          </select>
          <p id="sim-contact" class="client-help" aria-live="polite"></p>
          <label for="sim-role"><?= $isGroup ? 'Présence du réservant' : 'Participation du réservant' ?></label>
          <select id="sim-role" required>
            <option value="">Choisir son rôle</option>
            <?php if ($isGroup): ?>
              <option value="present">Participe avec le groupe</option>
            <?php else: ?>
              <option value="cavalier">Monte à cheval</option>
              <option value="pied">Accompagne à pied</option>
            <?php endif; ?>
            <option value="absent">Réserve pour d’autres et ne vient pas</option>
          </select>
        </section>
        <section data-sim-step hidden>
          <h2 tabindex="-1">Composer votre groupe</h2>
          <?php if ($isGroup): ?>
            <?php foreach ($groupFields as $key => $field):
                $id = 'sim-' . str_replace('_', '-', $key);
                $help = $field['help'] ?? '';
            ?>
              <label for="<?= escape($id) ?>"><?= escape($field['label']) ?></label>
              <?php if ($field['type'] === 'select'): ?>
                <select id="<?= escape($id) ?>" data-sim-group-field="<?= escape($key) ?>">
                  <option value="">À préciser</option>
                  <?php foreach ($field['choices'] as $value => $label): ?>
                    <option value="<?= escape($value) ?>"><?= escape($label) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <input id="<?= escape($id) ?>" data-sim-group-field="<?= escape($key) ?>"
                       type="number" inputmode="numeric" min="<?= (int) $field['min'] ?>" max="9999" step="1"
                       value="<?= escape($field['default']) ?>" required<?= $help === '' ? '' : ' aria-describedby="' . escape($id . '-aide') . '"' ?>>
              <?php endif; ?>
              <?php if ($help !== ''): ?><p class="client-help" id="<?= escape($id . '-aide') ?>"><?= escape($help) ?></p><?php endif; ?>
            <?php endforeach; ?>
          <?php else: ?>
          <p>Incluez le réservant dans les effectifs s’il participe à la sortie.</p>
          <label for="sim-riders"><?= $code === 'chimen' ? 'Enfants à poney' : 'Cavaliers' ?></label>
          <input id="sim-riders" type="number" inputmode="numeric" min="1" step="1" value="1" required>
          <?php if ($code === 'balad'): ?>
            <label for="sim-adults">Dont adultes à cheval</label>
            <input id="sim-adults" type="number" inputmode="numeric" min="0" step="1" value="1" required>
            <?php if ($agendaDemo === null): ?>
              <label for="sim-aisance">Aisance au pas du groupe (facultatif)</label>
              <select id="sim-aisance">
                <option value="">À préciser avec le haras</option>
                <option value="au-pas">À l’aise au pas</option>
                <option value="debutant">Débutant</option>
              </select>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($code === 'chimen'): ?>
            <label for="sim-leaders">Adultes meneurs dédiés</label>
            <p class="client-help">Prévoyez un adulte à pied par enfant à poney.</p>
            <input id="sim-leaders" type="number" inputmode="numeric" min="0" step="1" value="1" required>
          <?php endif; ?>
          <label for="sim-guests"><?= $code === 'chimen' ? 'Autres accompagnateurs à pied' : 'Participants à pied' ?></label>
          <input id="sim-guests" type="number" inputmode="numeric" min="0" step="1" value="0" required>
          <?php endif; ?>
        </section>
        <section data-sim-step hidden>
          <h2 tabindex="-1">Une précision pour le haras ?</h2>
          <label for="sim-comment"><?= escape($commentLabel) ?> (facultatif)</label>
          <textarea id="sim-comment" rows="3" maxlength="600"></textarea>
          <p class="client-help">Utilisez uniquement des informations inventées pour cet essai.</p>
        </section>
        <section id="sim-review" data-sim-step hidden>
          <h2 tabindex="-1"><?= $isGroup ? 'Relire la demande de devis' : 'Relire la demande' ?></h2>
          <dl class="client-facts" id="sim-facts"></dl>
          <p>Ce créneau reste une proposition. La demande fictive prend le statut « À valider ».</p>
          <?php if ($agendaDemo === null): ?><details class="sim-tests">
            <summary>Tester un incident de démo</summary>
            <label for="sim-fault">Prochain envoi</label>
            <select id="sim-fault">
              <option value="">Simulation normale</option>
              <option value="reseau">Erreur réseau avant envoi</option>
              <option value="reponse">Coupure après envoi · réponse inconnue</option>
              <option value="indisponible">Créneau devenu indisponible</option>
            </select>
          </details><?php endif; ?>
        </section>
        <p id="sim-error" class="client-field-error" role="alert" hidden></p>
        <div class="client-actions">
          <button type="button" class="client-button client-button-secondary" id="sim-back">Précédent</button>
          <button type="submit" class="client-button" id="sim-next">Continuer</button>
          <button type="button" class="client-button" id="sim-verify" hidden>Vérifier la demande</button>
        </div>
      </form>
      <section id="sim-status" hidden>
        <p class="client-kicker">À valider</p>
        <h2 tabindex="-1"><?= $agendaDemo === null ? ($isGroup ? 'Demande de devis simulée' : 'Demande simulée, aucune réservation effectuée') : 'Demande d’essai enregistrée' ?></h2>
        <?php if ($agendaDemo !== null): ?>
          <p>Aucune réservation réelle n’a été effectuée. Pour une sortie confirmée par le haras, le paiement se fait sur place.</p>
          <p id="sim-avis" role="status"></p>
        <?php else: ?>
          <p><?= $isGroup ? 'Le haras établit le prix et la date lors d’une demande réelle.' : 'Le haras décidera de la disponibilité lors d’une demande réelle.' ?> Cet essai utilise des données fictives.</p>
        <?php endif; ?>
        <p>Référence de l’essai <strong id="sim-reference"></strong></p>
        <dl class="client-facts" id="sim-receipt"></dl>
        <div class="client-actions">
          <a class="client-button" href="<?= escape($backUrl) ?>"><?= escape($backLabel) ?></a>
          <button type="button" class="client-button client-button-secondary" id="sim-again">Nouvel essai</button>
        </div>
      </section>
    </div>
  </div>
</section>
