<?php
$d=$data['dictee'];
$catalogue=dicteeAdminOutils();
if (isset($d['lecture_recus'])): ?>
<section class="paper-panel coordination-panel" aria-label="Résultat enregistré">
  <h2>Opérations enregistrées</h2>
  <?php foreach ($d['lecture_recus'] as $receipt): $id=(int)$receipt['fiche_id']; ?>
    <p><a href="<?= escape(dicteeFicheUrl($receipt['objet'],$id)) ?>"><?= escape($catalogue[$receipt['objet']]['libelle']) ?> n° <?= $id ?></a></p>
  <?php endforeach; ?>
  <a class="btn outline" href="<?= escape($url('dictee')) ?>">Revenir à la préparation</a>
</section>
<?php return; endif;
$actionUrl=$url('dictee').($d['cible'] ? '&dossier='.(int)$d['cible']['id'] : ($d['depuis'] ? '&depuis='.(int)$d['depuis'] : ''));
$transport=static function(string $action) use($d): void {
    foreach (['action'=>$action,'csrf'=>csrfToken(),'session_id'=>$d['id'],'expected_session_revision'=>$d['revision']] as $name=>$value): ?>
      <input type="hidden" name="<?= escape($name) ?>" value="<?= escape((string)$value) ?>">
    <?php endforeach;
};
$completed=count(array_filter($d['ops'],static fn($op)=>isset($op['resultat'])));
$todo=array_filter($d['ops'],static fn($op)=>$op['choisie'] && !isset($op['resultat']));
$pending=$data['texte_en_attente'] ?? $d['texte'];
?>
<div id="dictee-cycle" data-revision="<?= (int)$d['revision'] ?>">
<p id="statut-envoi-dictee" role="status" aria-live="polite"></p>
<script defer src="/js/dictee-saisie.js"></script>
<script defer src="/js/dictee-audio.js"></script>
<?php if (isset($d['recu_capture'])): $recu=$d['recu_capture']; ?>
<section id="recu-capture" class="paper-panel coordination-panel" role="status">
  <?php if ($recu['canonical_id']): ?>
    <h2><?= $recu['execution_status']==='created' ? 'Demande enregistrée' : 'Demande mise à jour' ?></h2>
    <a data-fiche-capture href="<?= escape($recu['link']) ?>">Ouvrir la demande n° <?= (int)$recu['canonical_id'] ?></a>
    <p><?= $recu['completion_status']==='incomplete' ? 'Demande à compléter.' : 'Demande renseignée.' ?></p>
  <?php else: ?><p><?= escape($recu['message'] ?? 'Aucune écriture effectuée.') ?></p><?php endif; ?>
  <p><?= escape($recu['next_question'] ?? ($recu['canonical_id'] ? '' : 'Cette instruction ne permet pas de saisir une demande de réservation.')) ?></p>
</section>
<?php endif; ?>
<?php if (!$completed && empty($d['issue_inconnue'])): ?>
<section class="paper-panel coordination-panel" aria-labelledby="titre-saisie">
  <h2 id="titre-saisie"><?= $d['voix']['dossier'] ? 'Compléter la demande n° '.(int)$d['voix']['dossier'] : 'Dicter une demande' ?></h2>
  <?php if (!$d['audio'] && !$d['ops']): $hasAudio=dicteeAudioDisponible(); ?>
    <div id="dictee-enregistreur">
      <button class="btn solid" type="button" aria-describedby="statut-micro" disabled>Dicter au microphone</button>
      <button class="btn outline" type="button" data-annuler-audio hidden>Annuler l’enregistrement</button>
      <p id="statut-micro" role="status"><?= $hasAudio ? 'Un enregistrement de 30 secondes maximum.' : 'Transcription indisponible sur cette copie. Saisissez votre instruction ci-dessous.' ?></p>
      <output data-duree-audio aria-label="Durée de l’enregistrement" hidden></output>
    </div>
    <?php if ($hasAudio): ?>
    <form class="coordination-form" method="post" enctype="multipart/form-data" action="<?= escape($actionUrl) ?>">
      <?php $transport('audio'); ?>
      <label for="dictee-audio">Joindre un fichier audio</label>
      <p id="formats-dictee" class="coordination-meta">30 secondes et 16 Mio maximum. WAV, M4A, MP3, Opus, FLAC et autres formats courants.</p>
      <input id="dictee-audio" name="audio" type="file" required accept="audio/*,.m4a,.mp4,.opus,.webm,.flac,.wav,.mp3,.ogg" data-max-bytes="<?= DICTEE_AUDIO_MAX_OCTETS ?>" aria-describedby="formats-dictee">
      <button class="btn outline" type="submit">Transcrire cet audio</button>
    </form>
    <?php endif; ?>
  <?php endif; ?>
  <form method="post" class="coordination-form" action="<?= escape($actionUrl) ?>">
    <?php $transport('comprendre'); ?>
    <input type="hidden" name="commande" value="<?= escape($d['voix']['commande']) ?>">
    <label for="texte-dictee"><?= $d['audio'] ? 'Transcription à relire' : 'Texte de l’instruction' ?></label>
    <textarea id="texte-dictee" rows="3" name="text" required maxlength="2000" aria-describedby="aide-dictee"><?= escape($pending) ?></textarea>
    <p id="aide-dictee" class="coordination-meta">Exemple · « Je veux prendre un rendez-vous le 16. » L’envoi enregistre une demande provisoire. Vous pourrez ensuite préciser le nom ou l’heure.</p>
    <button class="btn solid" type="submit" name="action" value="capturer" data-envoyer-capture>Envoyer l’instruction de réservation</button>
    <button class="btn outline" type="submit" name="action" value="comprendre">Préparer un aperçu</button>
  </form>
</section>
<?php endif; ?>
<?php if ($d['ops']): ?>
<section id="proposition" class="paper-panel coordination-panel" aria-labelledby="titre-proposition" data-state="<?= $completed && !$todo ? 'executed' : 'confirmation_required' ?>">
  <h2 id="titre-proposition" tabindex="-1"><?= $completed ? 'Résultat des opérations' : 'Voici les modifications proposées' ?></h2>
  <p class="coordination-meta">Date de référence · <?= escape((new DateTimeImmutable($d['instant']))->format('d/m/Y à H:i')) ?> · Guadeloupe</p>
  <form method="post" class="coordination-form" action="<?= escape($actionUrl) ?>" data-revision-form>
    <?php $transport('reviser'); $editable=false; ?>
    <input type="hidden" name="confirmation" value="<?= escape($d['confirmation']) ?>">
    <?php foreach ($d['ops'] as $i=>$op): $kind=$op['objet']; ?>
      <?php if (!$kind): ?><div><strong>Lecture de l’instruction</strong><p><?= escape($op['texte']) ?></p><p><?= escape($op['note']) ?></p>
        <?php if (isset($op['simulation'])): foreach ($op['simulation'] as $key=>$v): if (is_scalar($v)): ?><p><?= escape(($catalogue['reservation']['libelles'][$key] ?? $key).' · '.$v) ?></p><?php endif; endforeach; endif; ?>
        <?php if ($op['url']): ?><a href="<?= escape($op['url']) ?>">Ouvrir le planning</a><?php endif; ?></div>
      <?php elseif (isset($op['resultat'])): $oid=(int)$op['resultat']['fiche_id']; ?>
        <div data-record-id="<?= $oid ?>" data-objet="<?= escape($kind) ?>"><h3><?= escape($catalogue[$kind]['libelle']) ?> n° <?= $oid ?></h3>
          <p><?= $op['action']==='creer' ? 'Création enregistrée.' : 'Modification enregistrée.' ?> <?= $op['incomplet'] ? 'À compléter.' : 'Renseignée.' ?></p>
          <?php if ($op['manques']): ?><p>Informations à compléter · <?= escape(implode(', ', $op['manques'])) ?></p><?php endif; ?>
          <a href="<?= escape(dicteeFicheUrl($kind,$oid)) ?>">Consulter la fiche</a> ·
          <a data-completer-manuel href="<?= escape(dicteeFicheUrl($kind,$oid,true)) ?>"><?= $op['incomplet'] ? 'Compléter maintenant' : 'Modifier la fiche' ?></a>
        </div>
      <?php else: $editable=true; $fields=dicteeChampsApercu($op); ?>
        <fieldset><legend><?= escape(($op['action']==='creer' ? 'Créer' : 'Modifier').' · '.$catalogue[$kind]['libelle']) ?></legend>
          <p><?= escape($op['texte']) ?></p>
          <?php if ($op['cible']): ?><strong>Fiche n° <?= (int)$op['cible'] ?></strong><?php endif; ?>
          <?php if ($op['depend']!==null): ?><p>Cette modification porte sur la fiche créée par l’opération <?= (int)$op['depend']+1 ?>.</p><?php endif; ?>
          <?php if ($op['note']): ?><p><?= escape($op['note']) ?></p><?php endif; ?>
          <?php if (isset($op['erreur'])): ?><p class="notice error-msg"><?= escape($op['erreur']) ?></p><?php endif; ?>
          <?php if ($op['candidats']): ?><label>Fiche à modifier
            <select name="cible[<?= $i ?>]"><option value="">Choisir une fiche</option>
            <?php foreach ($op['candidats'] as $cid=>$entry): ?><option value="<?= (int)$cid ?>" <?= $cid===$op['cible'] ? 'selected' : '' ?>><?= escape($entry) ?></option><?php endforeach; ?></select></label>
          <?php endif; ?>
          <dl class="coordination-details">
          <?php foreach ($fields as $field): $path=$field['chemin']; $value=$field['valeur'];
              $exists=array_key_exists($path[0],$op['champs']); if ($value==='' && !$exists) continue;
              if ($value==='' && count($path)>1) continue; ?>
            <div><dt><?= escape($field['label']) ?></dt><dd><?php if ($op['action']==='modifier'): $before=$op['avant'];
                  foreach ($path as $piece) $before=is_array($before) ? ($before[$piece] ?? null) : null; ?>
                  <?= escape((string)($before ?? 'À renseigner')) ?> → <?php endif; ?>
                <?= escape((string)($value==='' || $value===null ? 'À renseigner' : $value)) ?></dd></div>
          <?php endforeach; ?></dl>
          <?php $missing=$op['manques']; ?>
          <?php if ($missing): ?><p>À renseigner · <?= escape(implode(', ',$missing)) ?></p><?php endif; ?>
          <?php if ($kind==='reservation'): ?><p>Demande provisoire. Disponibilité à vérifier.</p><?php endif; ?>
          <?php if ($kind==='collaborateur'): ?><p>Fiche de personnel. Les droits de connexion se gèrent séparément.</p><?php endif; ?>
          <label><input type="checkbox" name="choix[<?= $i ?>]" value="1" <?= $op['choisie'] ? 'checked' : '' ?>> Inclure cette opération</label>
          <details><summary>Corriger les informations</summary>
          <?php foreach ($fields as $key=>$field): if (!$field['modifiable']) continue; ?><label><?= escape($field['label']) ?>
            <?php if ($key==='activite'): ?><select name="champs[<?= $i ?>][activite]"><option value="">À renseigner</option>
              <?php foreach ($activityNames as $aid=>$alabel): ?><option value="<?= escape($aid) ?>" <?= $aid===$field['valeur'] ? 'selected' : '' ?>><?= escape($alabel) ?></option><?php endforeach; ?></select>
            <?php else: ?><input name="champs[<?= $i ?>][<?= escape($key) ?>]" value="<?= escape((string)$field['valeur']) ?>"><?php endif; ?></label>
          <?php endforeach; ?></details>
        </fieldset>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($editable): ?><button type="submit" class="btn outline">Actualiser l’aperçu</button><?php endif; ?>
    <?php if ($todo): ?><button type="submit" name="action" value="confirmer" class="btn solid" data-confirmation>Confirmer et enregistrer</button><?php endif; ?>
  </form>
  <?php if (!empty($d['confirmation_tentee'])): ?><a class="dictee-suivi" href="<?= escape($actionUrl.'&suivi='.$d['confirmation']) ?>">Vérifier le résultat de cette confirmation</a><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($d['texte']!=='' || $d['audio'] || $d['ops'] || isset($d['recu_capture'])): ?>
<form method="post" action="<?= escape($actionUrl) ?>"><?php $transport('recommencer'); ?>
  <button type="submit" class="btn outline"><?= isset($d['recu_capture']) ? 'Commencer une nouvelle demande' : ($completed ? 'Plus tard · terminer la dictée' : 'Recommencer la préparation') ?></button></form>
<?php endif; ?>
</div>
