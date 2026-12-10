<?php
declare(strict_types=1);

require_once __DIR__ . '/dictee-service.php';
require_once __DIR__ . '/dictee-profil.php';
require_once __DIR__ . '/dictee-capture.php';
require_once __DIR__ . '/dictee-audit.php';

const VOIX_DATES = ['day'=>'jour_souhaite', 'month'=>'mois_souhaite', 'year'=>'annee_souhaitee'];
const VOIX_CHAMPS = ['time'=>'heure_souhaitee', 'activity'=>'activite', 'contact_name'=>'contact_nom'];

function voixOuvrir(string $ecran, ?array $fiche = null): array
{
    return ['id'=>bin2hex(random_bytes(16)), 'commande'=>bin2hex(random_bytes(16)), 'ecran'=>$ecran,
        'dossier'=>$fiche['id'] ?? null, 'revision'=>$fiche['revision'] ?? null, 'ambigu'=>null, 'instant'=>null];
}

function voixChampsRelus(array $fiche): array
{
    $champs = [];
    if (!empty($fiche['date_souhaitee'])) {
        [$annee, $mois, $jour] = array_map('intval', explode('-', $fiche['date_souhaitee']));
        $champs = ['day'=>$jour, 'month'=>$mois, 'year'=>$annee];
    } else {
        foreach (VOIX_DATES as $champ=>$mention) {
            if (isset($fiche['mentions'][$mention])) $champs[$champ] = (int)$fiche['mentions'][$mention];
        }
    }
    foreach (VOIX_CHAMPS as $champ=>$colonne) {
        $valeur = $fiche[$colonne] ?? ($champ === 'time' ? ($fiche['mentions']['heure_souhaitee_sans_date'] ?? null) : null);
        if ($valeur !== null) $champs[$champ] = $valeur;
    }
    return $champs;
}

function voixVerifierChamps(array $champs, array $effacements): void
{
    $permis = array_keys(VOIX_DATES + VOIX_CHAMPS);
    if (array_diff(array_keys($champs), $permis) || !array_is_list($effacements)
        || array_filter($effacements, static fn($c)=>!is_string($c) || !in_array($c,$permis,true))
        || array_intersect(array_keys($champs), $effacements)) {
        throw new RuntimeException('Champs de compréhension non pris en charge.');
    }
    foreach ($champs as $champ=>$valeur) {
        $valide = match ($champ) {
            'day' => is_int($valeur) && $valeur >= 1 && $valeur <= 31,
            'month' => is_int($valeur) && $valeur >= 1 && $valeur <= 12,
            'year' => is_int($valeur) && $valeur >= 1000 && $valeur <= 9999,
            'time' => is_string($valeur) && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/D', $valeur),
            'activity' => is_string($valeur) && isset(demandeActivites()[$valeur]),
            'contact_name' => is_string($valeur) && preg_match('/\A[^\p{C}]{1,120}\z/u', $valeur),
        };
        if (!$valide) throw new InvalidArgumentException('La valeur fournie doit être précisée avant la saisie.');
    }
}

function voixPatch(array $champs, array $effacements, array $connus, string $instant, array $provenance): array
{
    voixVerifierChamps($champs, $effacements);
    $changements = $champs + array_fill_keys($effacements, null);
    $patch = [];
    foreach (array_intersect_key($changements, VOIX_CHAMPS) as $champ=>$valeur) {
        $patch[VOIX_CHAMPS[$champ]] = $valeur;
    }
    if (!array_intersect_key($changements, VOIX_DATES)) return $patch;
    $date = array_replace(array_intersect_key($connus, VOIX_DATES), array_intersect_key($changements, VOIX_DATES));
    $complete = isset($date['day'], $date['month'], $date['year']);
    if (isset($date['day'],$date['month']) && !checkdate($date['month'], $date['day'], $date['year'] ?? 2000)) {
        throw new InvalidArgumentException('Le jour et le mois indiqués sont incompatibles.');
    }
    $patch['date_souhaitee'] = $complete ? sprintf('%04d-%02d-%02d',$date['year'],$date['month'],$date['day']) : null;
    foreach (VOIX_DATES as $champ=>$mention) {
        $patch['mentions'][$mention] = !$complete && isset($date[$champ]) ? (string)$date[$champ] : null;
    }
    foreach (array_intersect_key($changements, VOIX_DATES) as $champ=>$valeur) {
        $mode = $provenance[$champ]['source'] ?? null;
        $type = match ($mode) {
            'utterance'=>'Déclaré', 'reference_at'=>'Date relative résolue', 'context'=>'Repris de la clarification',
            default=>null,
        };
        if ($valeur !== null && $type === null) throw new RuntimeException('Provenance du champ de date inconnue.');
        $patch['mentions']['source_'.VOIX_DATES[$champ]] = $valeur===null ? null : $type.' · '.$instant;
    }
    return $patch;
}

function voixRecu(PDO $db, array $user, string $cle, ?string $empreinte = null): ?array
{
    $recu = demandeLectureRecuCapture($db, $user, 'karukera', $cle);
    if (!$recu) return null;
    if ($empreinte !== null && !hash_equals((string)$recu['empreinte_instruction'], $empreinte)) {
        throw new CoordinationConflit('Cette commande a déjà été utilisée avec une autre instruction.');
    }
    $fiche = demandeFiche($db, (int)$recu['id']);
    if (!$fiche) throw new RuntimeException('Le dossier enregistré ne peut pas être relu.');
    $manques = demandeManquesCapture($fiche);
    $champs = voixChampsRelus($fiche);
    if (isset($champs['time'])) unset($manques['heure_souhaitee']);
    $manques = array_values($manques);
    $question = match (true) {
        isset($champs['day']) && !isset($champs['month']) => 'De quel mois s’agit-il ?',
        isset($champs['day'],$champs['month']) && !isset($champs['year']) => 'De quelle année s’agit-il ?',
        isset($champs['month']) && !isset($champs['day']) => 'Quel jour souhaitez-vous ?',
        (bool)$manques => 'Pouvez-vous préciser ce renseignement : '.$manques[0].' ?', default=>null,
    };
    return ['intent_status'=>'recognized', 'action'=>$recu['execution_status']==='created' ? 'reservation.create' : 'reservation.complete',
        'execution_status'=>$recu['execution_status'], 'canonical_id'=>(int)$recu['id'], 'revision'=>(int)$fiche['revision'],
        'operation_revision'=>(int)$recu['revision'], 'business_status'=>$fiche['statut'], 'saved_fields'=>voixChampsRelus($fiche),
        'completion_status'=>$manques ? 'incomplete' : 'complete', 'missing_fields'=>$manques,
        'link'=>'/admin/demandes/fiche?id='.(int)$recu['id'],
        'next_question'=>$question];
}

/** Écriture exclusive de la demande canonique. Le navigateur fournit la phrase et les jetons du formulaire. */
function voixEnvoyer(PDO $db, array $user, array &$flux, string $cle, string $texte, ?string $instantAudio = null,
    string $entree = 'agenda', string $source = 'texte'): array
{
    $choixDomaine = !empty($flux['ambigu']) && preg_match('/\A(?:une |la )?réservation client[e]?[.!]?\z/iu', trim($texte));
    if (!hash_equals($flux['commande'], $cle)) $source = 'rejeu';
    elseif ($choixDomaine) $source = 'clarification';
    $trace = voixAuditOuvrir($cle, $entree, $source);
    voixAuditEtape($trace,'envoi',['fonction'=>'voixEnvoyer','ecran'=>$flux['ecran']]);
    try {
        $resultat = voixTraiterEnvoi($db,$user,$flux,$cle,$texte,$instantAudio,$choixDomaine,$trace);
        voixAuditEtape($trace,'fin',voixAuditResultat($resultat));
        return $resultat;
    } catch (Throwable $e) {
        $phase = $trace['etape'];
        $code = match(true) {
            $e instanceof DemandeCaptureInterdite=>'permission_refusee',
            $e instanceof CoordinationConflit=>'conflit',
            $e instanceof DemandeInvalide, $e instanceof InvalidArgumentException=>'donnees_invalides',
            $e instanceof PDOException=>'erreur_base', default=>'echec_traitement',
        };
        $incertain = in_array($phase,['recherche_recu','appel_metier','relecture_recu'],true)
            && !in_array($code,['conflit','donnees_invalides','permission_refusee'],true);
        voixAuditEtape($trace,'erreur',['phase'=>$phase,'code'=>$code,
            'execution_status'=>$incertain ? 'pending_reconciliation' : 'failed']);
        throw $e;
    }
}

function voixTraiterEnvoi(PDO $db, array $user, array &$flux, string $cle, string $texte, ?string $instantAudio,
    bool $choixDomaine, array &$trace): array
{
    demandeAutoriserCapture($db, $user, 'karukera');
    voixAuditEtape($trace,'droits',['fonction'=>'demandeAutoriserCapture','autorise'=>true]);
    if (!preg_match('/\A[a-f0-9]{32}\z/D', $cle) || !preg_match('/\A.{1,2000}\z/us', $texte) || trim($texte) === '') {
        throw new InvalidArgumentException('Saisissez une instruction de 1 à 2 000 caractères.');
    }
    $empreinte = coordinationFingerprint(['voix/1',$flux['id'],$cle,$texte]);
    // Relire même après perte réseau, avant de rappeler Ubuntu. Une autre connexion peut avoir avancé la fiche.
    if (($flux['lecture']['cle'] ?? null)===$cle) {
        if (!hash_equals($flux['lecture']['empreinte'],$empreinte)) throw new CoordinationConflit('La commande précédente avait un autre contenu.');
        voixAuditEtape($trace,'recherche_recu',['origine'=>'session','trouve'=>true]);
        return $flux['lecture']['reponse'] + ['next_command'=>$flux['commande']];
    }
    $trace['etape'] = 'recherche_recu';
    $reponse = voixRecu($db, $user, $cle, $empreinte);
    voixAuditEtape($trace,'recherche_recu',['fonction'=>'voixRecu','origine'=>'sqlite','trouve'=>$reponse !== null]);
    if ($reponse === null && !hash_equals($flux['commande'], $cle)) {
        throw new CoordinationConflit('Le tour a changé. Rechargez la dictée avant de la compléter.');
    }
    if ($reponse === null) {
        if (isset($flux['empreinte']) && !hash_equals($flux['empreinte'],$empreinte)) {
            throw new CoordinationConflit('La commande précédente doit être réconciliée avec son contenu initial.');
        }
        $flux['empreinte'] = $empreinte;
        $fiche = $flux['dossier'] !== null ? demandeFiche($db, (int)$flux['dossier']) : null;
        if ($flux['dossier'] !== null && (!$fiche || !$fiche['capture_progressive'] || $fiche['archivee_le'] || $fiche['statut'] !== 'demande')) {
            throw new CoordinationConflit('Cette demande ne peut plus être complétée dans ce parcours.');
        }
        $flux['instant'] ??= $instantAudio ?? dicteeInstantCapture()->format(DATE_ATOM);
        $profil = dicteeProfil()['version'];
        $connus = $fiche ? voixChampsRelus($fiche) : ($flux['ambigu']['fields'] ?? []);
        $requete = ['command_id'=>$cle, 'session'=>$flux['id'], 'profile_version'=>$profil, 'screen'=>$flux['ecran'],
            'reference_at'=>$flux['ambigu']['instant'] ?? $flux['instant'], 'text'=>$texte, 'final'=>true,
            'known'=>(object)$connus, 'dossier_id'=>$flux['dossier'], 'participants'=>array_map(
                static fn($p)=>(string)$p['id'], $fiche['participants'] ?? [])];
        if ($choixDomaine) {
            // Le choix précise le domaine d'une instruction déjà envoyée, y compris sans champ initial.
            $requete['screen']='reservation';
            $requete['text']=$flux['ambigu']['texte'];
            $requete['known']=(object)[];
        }
        voixAuditEtape($trace,'appel_ubuntu',['fonction'=>'dicteeServiceInterpreter','profil'=>$profil,
            'ecran'=>$requete['screen'],'contexte_dossier'=>$flux['dossier'],'instant_reference'=>$requete['reference_at']]);
        $debut = hrtime(true);
        $r = dicteeServiceInterpreter($requete);
        $transport = (hrtime(true)-$debut)/1e6;
        dicteeMesure('transport', $transport);
        dicteeMesure('interpret', $r['timing_ms'] ?? null);
        if (($r['command_id'] ?? null) !== $cle || ($r['profile_version'] ?? null) !== $profil
            || ($r['execution_status'] ?? null) !== 'not_requested' || !array_key_exists('canonical_id',$r) || $r['canonical_id'] !== null
            || !in_array($r['intent_status'] ?? '', ['recognized','ambiguous','unsupported','no_intent'],true)
            || !is_array($r['fields'] ?? null) || !is_array($r['clear_fields'] ?? null) || !is_array($r['references'] ?? null)) {
            throw new RuntimeException('Compréhension Ubuntu indisponible ou réponse illisible. La saisie peut être reprise.');
        }
        voixAuditEtape($trace,'interpretation',voixAuditInterpretation($r) + ['transport_ms'=>round($transport,3)]);
        $action = $r['action'] ?? null;
        if ($r['intent_status'] === 'recognized' && in_array($action, ['reservation.create','reservation.complete'], true)
            && !$r['references']) {
            $modifier = $action === 'reservation.complete';
            if ($modifier && !$fiche) throw new CoordinationConflit('Aucune demande accessible à compléter.');
            $patch = voixPatch($r['fields'], $r['clear_fields'], $modifier ? $connus : [], $requete['reference_at'], $r['provenance'] ?? []);
            voixAuditEtape($trace,'appel_metier',['fonction'=>'demandeCapturer','action'=>$action,
                'cible'=>$modifier ? (int)$flux['dossier'] : null,'revision_attendue'=>$modifier ? (int)$flux['revision'] : null]);
            $debut = hrtime(true);
            $operation = demandeCapturer($db,$user,'karukera',$cle,$patch,$modifier ? $flux['dossier'] : null,
                $modifier ? $flux['revision'] : null,$empreinte,$rejeu);
            $metierMs = (hrtime(true)-$debut)/1e6;
            // coordinationTransaction a exécuté COMMIT avant de rendre la main.
            voixAuditEtape($trace,'retour_metier',['fonction'=>'coordinationTransaction','transaction'=>'commit',
                'nouvelle_ecriture'=>!$rejeu,'dossier'=>(int)$operation['record_id'],
                'revision_operation'=>(int)$operation['operation_revision'],'metier_ms'=>round($metierMs,3)]);
            $trace['etape'] = 'relecture_recu';
            $debut = hrtime(true);
            $reponse = voixRecu($db,$user,$cle,$empreinte);
            $relectureMs = (hrtime(true)-$debut)/1e6;
            dicteeMesure('persist',$metierMs + $relectureMs);
            if (!$reponse) throw new RuntimeException('Résultat incertain. Vérifiez le reçu avant de reprendre.');
            voixAuditEtape($trace,'relecture_recu',['fonction'=>'voixRecu','origine'=>'sqlite',
                'relecture_ms'=>round($relectureMs,3)] + voixAuditResultat($reponse));
        } else {
            $ambigu = $r['intent_status'] === 'ambiguous' && ($r['reason'] ?? '')==='appointment_domain' && !$fiche && $flux['ecran'] === 'neutral'
                && in_array('reservation.create',$r['candidates'] ?? [],true);
            if ($ambigu) voixVerifierChamps($r['fields'], []);
            $flux['ambigu'] = $ambigu ? ['fields'=>$r['fields'],'instant'=>$requete['reference_at'],'texte'=>$texte] : null;
            $reponse = ['intent_status'=>$r['intent_status'],'execution_status'=>'not_requested','canonical_id'=>null,
                'next_question'=>$r['next_question'] ?? null, 'reason'=>$r['reason'] ?? null, 'choix_reservation'=>$ambigu,
                'message'=>match($r['reason'] ?? null) {
                    'adapter_inactive','participant_patch_outside_adapter'=>'Action reconnue. Elle n’est pas raccordée à la saisie des réservations.',
                    default=>'Aucune écriture effectuée.',
                }];
        }
    }
    if (hash_equals($flux['commande'], $cle)) {
        if ($reponse['canonical_id'] !== null) {
            $flux['dossier'] = $reponse['canonical_id'];
            $flux['revision'] = $reponse['operation_revision'];
            $flux['ecran'] = 'reservation';
            $flux['ambigu'] = null;
        }
        if ($reponse['canonical_id']===null) {
            $flux['lecture']=['cle'=>$cle,'empreinte'=>$empreinte,'reponse'=>$reponse];
        } else {
            unset($flux['lecture']);
        }
        $flux['commande'] = bin2hex(random_bytes(16));
        $flux['instant'] = null;
        unset($flux['empreinte']);
    }
    return $reponse + ['next_command'=>$flux['commande']];
}
