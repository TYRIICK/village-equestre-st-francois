<?php
declare(strict_types=1);

require_once __DIR__.'/dictee-confirmation.php';
require_once __DIR__.'/dictee-voix.php';

function dicteeCycle(array $user,?int $source,?array $target): array
{
    return ['id'=>dicteeId(),'scope'=>dicteePerimetre($user),'revision'=>0,'creation'=>time(),'actif'=>time(),
        'depuis'=>$source,'cible'=>$target,'texte'=>'','instant'=>null,'audio'=>false,'ops'=>[],
        'voix'=>voixOuvrir('reservation',$target), 'confirmation'=>null,'expiration'=>0,'profil'=>dicteeProfil()['empreinte']];
}

function dicteeVerifierPost(array $input): string
{
    $action=$input['action'] ?? '';
    if (!is_string($action)) abortRequest(400,'Action inconnue.');
    $extra=match ($action) {
        'comprendre','capturer'=>['text','commande'], 'audio'=>['draft_text'],
        'confirmer','reviser'=>['confirmation','champs','cible','choix'], 'recommencer'=>[],
        default=>abortRequest(400,'Opération de dictée inconnue.'),
    };
    if (array_diff(array_keys($input),array_merge(['csrf','action','session_id','expected_session_revision'],$extra))
        || !is_string($input['session_id'] ?? null) || !preg_match('/\A[a-f0-9]{32}\z/D',$input['session_id'])
        || !is_string($input['expected_session_revision'] ?? null) || !preg_match('/\A(?:0|[1-9]\d{0,8})\z/D',$input['expected_session_revision'])
        || ($action === 'confirmer' && (!is_string($input['confirmation'] ?? null) || !preg_match('/\A[a-f0-9]{32}\z/D',$input['confirmation'])))
        || ($action === 'comprendre' && !is_string($input['text'] ?? null))
        || ($action === 'audio' && !is_string($input['draft_text'] ?? ''))) abortRequest(400,'Formulaire de dictée illisible.');
    return $action;
}

function dicteePage(PDO $db,array $user,array &$data,string &$notice,string &$error,bool $post): void
{
    demandeAutoriserCapture($db,$user,'karukera');
    $cycles=&$_SESSION['dictees_adm01'];
    $cycles??=[];
    foreach ($cycles as $key=>$entry)
        if ($entry['scope']!==dicteePerimetre($user) || $entry['actif']+7200<time()) unset($cycles[$key]);
    $targetId=isset($_GET['dossier']) ? coordinationInteger($_GET['dossier']) : null;
    $sourceId=isset($_GET['depuis']) ? coordinationInteger($_GET['depuis']) : null;
    if ($sourceId && $targetId) abortRequest(400,'Choisissez une seule fiche de référence.');
    $source=($targetId || $sourceId) ? demandeFiche($db,$targetId ?? $sourceId) : null;
    if (($targetId || $sourceId) && (!$source || ($targetId && (empty($source['capture_progressive']) || $source['statut']!=='demande'))))
        abortRequest(404,'Cette demande est inaccessible.');
    $act=$post ? dicteeVerifierPost($_POST) : 'ouvrir';
    $id=$post ? $_POST['session_id'] : null;
    $recovery=$act==='confirmer' ? $_POST['confirmation'] : ($_GET['suivi'] ?? null);
    if ($recovery !== null && (!is_string($recovery) || !preg_match('/\A[a-f0-9]{32}\z/D',$recovery))) abortRequest(400,'Référence de résultat illisible.');
    if ($recovery && (!$post || !isset($cycles[$id]) || $cycles[$id]['confirmation']!==$recovery)) {
        $receipts=dicteeRecusLot($db,$user,$recovery);
        if (!$receipts) abortRequest($post ? 409 : 404,'Aucun résultat enregistré pour cette version. Reprenez l’aperçu courant.');
        $data['dictee']=['lecture_recus'=>$receipts];
        return;
    }
    if (!$post) {
        foreach ($cycles as $key=>$entry)
            if ($entry['depuis']===$sourceId && ($entry['cible']['id'] ?? null)===$targetId) $id=$key;
        if ($id === null) {
            if (count($cycles)>=32) throw new InvalidArgumentException('Terminez une préparation ouverte avant de commencer celle-ci.');
            $new=dicteeCycle($user,$sourceId,$targetId ? $source : null);
            $id=$new['id']; $cycles[$id]=$new;
        }
    }
    if (!isset($cycles[$id]) || $cycles[$id]['depuis']!==$sourceId || ($cycles[$id]['cible']['id'] ?? null)!==$targetId)
        abortRequest(409,'Cette préparation est expirée ou appartient à un autre contexte. Rouvrez la dictée.');
    $cycle=&$cycles[$id];
    $data['dictee']=&$cycle;
    $cycle['actif']=time();
    $cycle['voix'] ??= voixOuvrir('reservation',$cycle['cible']);
    if (!$post) return;
    if ($act==='capturer') {
        if (!is_string($_POST['commande'] ?? null) || !is_string($_POST['text'] ?? null)) {
            throw new InvalidArgumentException('La commande ou son texte est illisible.');
        }
        unset($cycle['recu_capture']);
        $data['texte_en_attente'] = $_POST['text'];
        try {
            $cycle['recu_capture'] = voixEnvoyer($db,$user,$cycle['voix'],$_POST['commande'],$_POST['text'],$cycle['instant'],
                'agenda',$cycle['audio'] ? 'audio' : 'texte');
            unset($data['texte_en_attente']);
        } catch (RuntimeException $exception) {
            if ($exception instanceof CoordinationConflit || $exception instanceof PDOException || $exception instanceof DemandeCaptureInterdite) throw $exception;
            $error = $exception->getMessage();
            $data['texte_en_attente'] = $_POST['text'];
            http_response_code(503);
            return;
        }
        $cycle['texte']=''; $cycle['audio']=false; $cycle['instant']=null;
        $cycle['revision']++;
        return;
    }
    if ((int)$_POST['expected_session_revision']!==$cycle['revision']) {
        $data['texte_en_attente']=$_POST['text'] ?? $_POST['draft_text'] ?? '';
        throw new CoordinationConflit('La proposition a changé dans une autre fenêtre. Relisez la version affichée.');
    }
    if ($act==='recommencer') {
        if ($cycle['confirmation'] && $cycle['expiration']>time()
            && array_filter($cycle['ops'],static fn($op)=>!isset($op['resultat']))) {
            dicteeAdminAnnuler($db,$user,$cycle['confirmation'],$cycle['version_proposition']);
        }
        $new=dicteeCycle($user,$sourceId,$targetId ? $source : null);
        unset($cycles[$id]); $cycles[$new['id']]=$new; $data['dictee']=&$cycles[$new['id']];
        return;
    }
    if ($act==='audio') {
        if ($cycle['audio'] || $cycle['ops']) throw new CoordinationConflit('Ce cycle contient déjà une dictée. Corrigez la transcription ou commencez une autre préparation.');
        $cycle['texte']=$_POST['draft_text'] ?? '';
        if (preg_match('/\A.{0,2000}\z/us',$cycle['texte'])!==1) throw new InvalidArgumentException('Le brouillon dépasse 2 000 caractères.');
        $instant=dicteeInstantCapture();
        $draft=['revision'=>$cycle['revision']];
        $cycle['texte']=dicteeTexteAudio($draft,['draft_text'=>$cycle['texte']]);
        $cycle['instant']=$instant->format(DATE_ATOM); $cycle['audio']=true; $cycle['revision']++;
        $notice='Transcription reçue. Relisez le texte puis envoyez votre instruction.';
        return;
    }
    if ($act==='comprendre') {
        if (array_filter($cycle['ops'],static fn($op)=>isset($op['resultat'])) || !empty($cycle['issue_inconnue']))
            throw new CoordinationConflit('Une confirmation a déjà été envoyée. Reprenez son résultat avant une autre préparation.');
        $cycle['texte']=$_POST['text'];
        $cycle['instant']??=dicteeInstantCapture()->format(DATE_ATOM);
        $context=['fiche_reference'=>$source,'dossier'=>$cycle['cible']['id'] ?? null,'valeurs'=>$cycle['cible'] ?? [],
            'horaire_reference'=>$source['heure_souhaitee'] ?? null];
        $previous=$cycle['confirmation'] ? ['id'=>$cycle['confirmation'],'revision'=>$cycle['version_proposition']] : null;
        $proposal=dicteeAdminPreparer($db,$user,$cycle['texte'],new DateTimeImmutable($cycle['instant']),$context,$previous,
            $cycle['audio'] ? 'audio_relu' : 'texte');
        dicteePresenterProposition($cycle,$proposal);
    } elseif ($act==='reviser') {
        if (!$cycle['ops']) throw new CoordinationConflit('Préparez les opérations avant de les corriger.');
        if (!empty($cycle['issue_inconnue'])) throw new CoordinationConflit('Renvoyez la même confirmation pour vérifier son résultat avant de corriger les opérations restantes.');
        dicteeReviserLot($db,$user,$cycle,$_POST);
    } elseif ($act==='confirmer') {
        if (!$cycle['confirmation'] || !hash_equals($cycle['confirmation'],$_POST['confirmation'])) throw new CoordinationConflit('Cette version ne correspond plus à la proposition affichée.');
        if (isset($_POST['champs']) || isset($_POST['choix']) || isset($_POST['cible'])) {
            $version=$cycle['version_proposition'];
            dicteeReviserLot($db,$user,$cycle,$_POST);
            if ($cycle['version_proposition']!==$version) {
                $cycle['revision']++;
                $notice='Vos corrections figurent dans ce nouvel aperçu. Relisez-les puis confirmez.';
                return;
            }
        }
        $todo=array_filter($cycle['ops'],static fn($op)=>$op['choisie'] && !isset($op['resultat']));
        if (!$todo && !array_filter($cycle['ops'],static fn($op)=>isset($op['resultat']))) throw new CoordinationConflit('Aucune opération prête à enregistrer.');
        if ($todo && $cycle['expiration']<time() && empty($cycle['issue_inconnue'])) throw new CoordinationConflit('Le délai de relecture est écoulé. Recommencez la préparation avec le texte affiché.');
        $cycle['confirmation_tentee']=true;
        try {
            if ($todo) {
                $selection=array_keys($todo);
                $proposal=dicteeAdminConfirmer($db,$user,$cycle['confirmation'],$cycle['version_proposition'],
                    array_map(static fn($i)=>$i+1,$selection));
                dicteePresenterProposition($cycle,$proposal,array_fill_keys($selection,true));
                foreach ($proposal['actions'] as $entry) {
                    if ($entry['etat']==='conflit') throw new CoordinationConflit(implode(' ',$entry['avertissements']));
                    if ($entry['etat']==='erreur') throw new InvalidArgumentException(implode(' ',$entry['avertissements']));
                }
            } else {
                dicteeAuditConfirmationEnSession($cycle['confirmation'],$cycle['version_proposition']);
            }
            unset($cycle['issue_inconnue']);
        } catch (PDOException $failure) {
            $cycle['issue_inconnue']=true;
            throw $failure;
        }
        $notice='Résultat de l’enregistrement disponible.';
        return;
    }
    $cycle['revision']++;
}
