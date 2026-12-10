<?php
declare(strict_types=1);

require_once __DIR__.'/dictee-admin.php';

/** Présentation HTML de la proposition canonique, également utilisée par le panneau AJAX. */
function dicteePresenterProposition(array &$cycle,array $proposal,?array $selection=null): void
{
    $cycle['confirmation']=$proposal['id'];
    $cycle['version_proposition']=$proposal['revision'];
    $cycle['expiration']=$proposal['expire'];
    $ops=[];
    foreach ($proposal['actions'] as $entry) {
        $i=$entry['id']-1;
        $receipt=$entry['resultat'] ?? null;
        $choices=[];
        foreach ($entry['choix'] as $choice) $choices[$choice['id']]=$choice['libelle'];
        $op=['objet'=>$entry['domaine'] ?: null,'texte'=>$entry['texte'],'action'=>$entry['operation'],
            'champs'=>$entry['champs'],'libelles'=>$entry['libelles'],'editeur'=>$entry['valeurs_editeur'] ?? [],
            'avant'=>$entry['avant'],'cible'=>$entry['cible'],
            'depend'=>isset($entry['dependances'][0]) ? $entry['dependances'][0]-1 : null,
            'note'=>implode(' ', $entry['avertissements']),'candidats'=>$choices,'manques'=>$entry['manques'],
            'statut_attendu'=>$entry['statut_attendu'],'etat'=>$entry['etat'],
            'choisie'=>$entry['etat']==='prete' && ($selection===null || isset($selection[$i])),
            'url'=>''];
        if (isset($entry['simulation'])) $op['simulation']=$entry['simulation'];
        if ($entry['etat']==='executee' && $receipt) {
            $op['resultat']=['fiche_id'=>$receipt['id'],'url'=>$receipt['url'],'statut'=>$receipt['statut']];
            $op['manques']=$receipt['manques'];
            $op['incomplet']=isset($receipt['completude']) ? $receipt['completude']==='À compléter' : (bool)$op['manques'];
        }
        $ops[]=$op;
    }
    $cycle['ops']=$ops;
}

function dicteeFicheUrl(string $kind,int $id,bool $edit=false): string
{
    if ($edit && $kind==='equide') return '/admin/montures/'.$id.'/modifier';
    if ($edit && $kind==='reservation') return '/admin/demandes/modifier?id='.$id;
    return dicteeAdminOutils()[$kind]['url'].$id.($edit && $kind==='collaborateur' ? '#completer' : '');
}

function dicteeRecusLot(PDO $db,array $user,string $token): array
{
    try {
        $proposal=dicteeAdminResultat($db,$user,$token);
    } catch (OutOfBoundsException) {
        return [];
    }
    $rows=[];
    foreach ($proposal['actions'] as $entry) {
        if (!empty($entry['resultat'])) {
            dicteeAdminDroit($db,$user,$entry['domaine']);
            $rows[]=['objet'=>$entry['domaine'],'fiche_id'=>$entry['resultat']['id']];
        }
    }
    return $rows;
}

function dicteeChampsApercu(array $op): array
{
    $fields=[];
    foreach ($op['libelles'] as $key=>$label) {
        $path=[$key];
        if (preg_match('/\A(participants|adultes)_(\d+)_(nom|age|poids|taille|niveau)\z/D',$key,$m)) {
            $path=[$m[1],(int)$m[2],$m[3]];
        } elseif (str_starts_with($key,'mention_')) {
            $path=['mentions',substr($key,8)];
        }
        $fields[$key]=['chemin'=>$path,'label'=>$label,'valeur'=>$op['editeur'][$key] ?? $op['champs'][$key] ?? '','modifiable'=>true];
    }
    return $fields;
}

function dicteeReviserLot(PDO $db,array $user,array &$cycle,array $input): void
{
    $ops=$cycle['ops'];
    foreach (['champs','choix','cible'] as $key) {
        if (isset($input[$key]) && (!is_array($input[$key]) || array_diff_key($input[$key],$ops))) throw new InvalidArgumentException('Une opération de la correction est inconnue.');
    }
    $proposal=dicteeAdminResultat($db,$user,$cycle['confirmation']);
    if ($proposal['revision']!==$cycle['version_proposition']) throw new CoordinationConflit('La proposition a changé. Rouvrez l’aperçu courant.');
    $selection=$input['choix'] ?? [];
    foreach ($ops as $i=>$op) {
        if (!$op['objet'] || isset($op['resultat'])) continue;
        $target=$input['cible'][$i] ?? '';
        if (!is_string($target) || ($target!=='' && (!ctype_digit($target) || !isset($op['candidats'][(int)$target]))))
            throw new InvalidArgumentException('Choisissez une des fiches proposées.');
        $fields=$input['champs'][$i] ?? [];
        if (!is_array($fields) || array_diff_key($fields,$op['libelles'])) throw new InvalidArgumentException('Un champ de la correction est inconnu.');
        $changes=[];
        foreach ($fields as $key=>$value) {
            if (!is_string($value) || preg_match('/\A.{0,3000}\z/us',$value)!==1) throw new InvalidArgumentException('Valeur de correction illisible ou trop longue.');
            $value=trim($value);
            if ($value!==(string)($op['editeur'][$key] ?? $op['champs'][$key] ?? '')) $changes[$key]=$value;
        }
        if ($changes || ($target!=='' && (int)$target!==$op['cible']) || in_array($op['etat'],['erreur','conflit'],true)) {
            $choixExplicite = $target !== '' && (int) $target !== $op['cible'];
            $proposal=dicteeAdminReviser($db,$user,$cycle['confirmation'],$proposal['revision'],$i+1,$changes,$choixExplicite ? (int)$target : null);
            if ($target!=='') $selection[$i]=true;
            // Une deuxième correction refusée conserve la première version effectivement acceptée.
            dicteePresenterProposition($cycle,$proposal,$selection);
        }
    }
    dicteePresenterProposition($cycle,$proposal,$selection);
}
