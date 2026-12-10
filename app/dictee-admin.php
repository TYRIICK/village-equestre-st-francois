<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dictee-admin-outils.php';
require_once __DIR__ . '/dictee-audit-apercu.php';

function dicteeAdminPortee(array $user): string
{
    return coordinationFingerprint(['karukera',$user['role'],$user['username'],$user['collaborateur_id'] ?? null]);
}

function dicteeAdminCharger(PDO $db, array $user, string $id): array
{
    demandeAutoriserCapture($db,$user,'karukera');
    $row = coordinationQuery($db, "SELECT id,revision,profil,reference,expire,actions FROM dictee_proposition
        WHERE id=? AND projet='karukera' AND auteur=? AND perimetre=?", [$id,$user['username'],dicteeAdminPortee($user)])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new OutOfBoundsException('Cette proposition est introuvable pour ce compte.');
    }
    $row['actions'] = json_decode($row['actions'],true,32,JSON_THROW_ON_ERROR);
    $row['revision'] = (int)$row['revision'];
    $row['expire'] = (int)$row['expire'];
    return $row;
}

function dicteeAdminPublic(array $proposition): array
{
    unset($proposition['profil']);
    foreach ($proposition['actions'] as &$action) {
        if ($action['domaine'] === 'reservation') {
            $action['champs'] = dicteeAdminChampsDemande($action['champs']);
        }
        $action['options'] = match ($action['domaine']) {
            'equide'=>['disponibilite'=>REGISTRE_DISPONIBILITES,'age_precision'=>['declare'=>'Déclaré','estime'=>'Estimé']],
            'tache'=>['domaine'=>REGISTRE_DOMAINES_TACHE],
            'reservation'=>['activite'=>demandeActivites()],
            default=>isset($action['simulation']) ? ['activite'=>demandeActivites()] : [],
        };
        unset($action['version_cible'],$action['champs_valides'],$action['lien_contact'],$action['liaison_inconnue'],
            $action['chemins'],$action['completude_manuelle'],$action['nom_cible_auto'],$action['designation_lue']);
    }
    unset($action);
    return $proposition;
}

function dicteeAdminVerifierVersion(array $p, int $revision): void
{
    if ($revision !== $p['revision']) {
        throw new CoordinationConflit('La proposition a changé. Relisez sa version actuelle avant de confirmer.');
    }
    if ($p['expire'] <= time()) {
        throw new CoordinationConflit('La proposition a expiré. Préparez un nouvel aperçu depuis votre texte.');
    }
    if (!hash_equals($p['profil'],dicteeProfil()['empreinte'])) {
        throw new CoordinationConflit('Les règles de dictée ont changé. Préparez un nouvel aperçu.');
    }
}

function dicteeAdminSauver(PDO $db, array $p): void
{
    coordinationQuery($db,'UPDATE dictee_proposition SET revision=?, expire=?, actions=? WHERE id=?',
        [$p['revision'],$p['expire'],json_encode($p['actions'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$p['id']]);
}

function dicteeAdminPreparer(PDO $db,array $user,string $text,?DateTimeImmutable $instant=null,array $contexte=[],
    ?array $remplace=null,string $source='texte'): array
{
    $id = bin2hex(random_bytes(16));
    $trace = voixAuditOuvrir($id, 'preparation', $source === 'audio_relu' ? 'audio_relu' : 'texte');
    voixAuditEtape($trace, 'apercu_soumis');
    try {
        $p = dicteeAdminConstruireProposition($db,$user,$text,$instant,$contexte,$remplace,$id,$trace);
    } catch (Throwable $e) {
        voixAuditEtape($trace, 'apercu_echec', ['cause'=>dicteeAuditErreur($e)]);
        throw $e;
    }
    voixAuditEtape($trace, 'apercu_enregistre', ['revision'=>$p['revision'], 'nombre_actions'=>count($p['actions']),
        'ecriture_metier'=>false]);
    return dicteeAdminPublic($p);
}

function dicteeAdminConstruireProposition(PDO $db,array $user,string $text,?DateTimeImmutable $instant,array $contexte,
    ?array $remplace,string $id,array &$trace): array
{
    demandeAutoriserCapture($db,$user,'karukera');
    $zone = new DateTimeZone('America/Guadeloupe');
    $instant = ($instant ?? new DateTimeImmutable('now',$zone))->setTimezone($zone);
    $profil = dicteeProfil();
    if (($profil['confirmation'] ?? null) !== 'selection_revision') {
        throw new CoordinationConflit('Le profil actif ne permet pas la confirmation de cette dictée.');
    }
    $p = ['id'=>$id, 'revision'=>1, 'reference'=>$instant->format(DateTimeInterface::ATOM),
        'profil'=>$profil['empreinte'],'expire'=>time()+1800,'actions'=>[]];
    foreach (dicteeAdminSegments($text) as $segment) {
        $action = dicteeAdminAction($db,$user,$segment,$instant,$p['actions'],$profil,$contexte);
        $p['actions'][] = $action;
        voixAuditEtape($trace, 'apercu_action_interpretee', dicteeAuditAction($action) + ['fonction'=>'dicteeAdminAction',
            'profil'=>$profil['version']]);
    }
    coordinationTransaction($db, static function() use ($db,$p,$user,$remplace) {
        if ($remplace) {
            $ancienne = dicteeAdminCharger($db,$user,$remplace['id']);
            if ($ancienne['revision'] !== $remplace['revision'] || array_filter($ancienne['actions'],static fn($a)=>isset($a['resultat']))) {
                throw new CoordinationConflit('La proposition précédente a changé. Vérifiez son résultat avant de la remplacer.');
            }
            dicteeAdminFermerProposition($db,$ancienne);
        }
        // Les données transcrites sont privées et temporaires. Les fiches restent dans leur propre registre.
        coordinationQuery($db,'DELETE FROM dictee_proposition WHERE expire < ?', [time()-30*86400]);
        dicteeAdminInserer($db,$user,$p);
    });
    return $p;
}

function dicteeAdminInserer(PDO $db,array $user,array $p): void
{
    coordinationQuery($db,"INSERT INTO dictee_proposition
        (id,projet,auteur,perimetre,profil,revision,reference,expire,actions) VALUES (?,'karukera',?,?,?,?,?,?,?)",
        [$p['id'],$user['username'],dicteeAdminPortee($user),$p['profil'],1,$p['reference'],$p['expire'],
        json_encode($p['actions'],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}

function dicteeAdminComplement(PDO $db,array $user,string $proposal,int $actionId): array
{
    return coordinationTransaction($db,static function() use ($db,$user,$proposal,$actionId) {
        $source = dicteeAdminCharger($db,$user,$proposal);
        $action = $source['actions'][$actionId-1] ?? null;
        if (($action['etat'] ?? '') !== 'executee') {
            throw new InvalidArgumentException('Le complément exige une fiche enregistrée.');
        }
        $domaine = $action['domaine'];
        dicteeAdminDroit($db,$user,$domaine);
        $profil = dicteeProfil();
        if (($profil['confirmation'] ?? null) !== 'selection_revision' || !in_array($domaine,$profil['domaines'],true)) {
            throw new CoordinationConflit('Le profil actif ne permet pas de compléter cette fiche ici.');
        }
        $id = $action['resultat']['id'];
        $row = dicteeAdminChercher($db,$domaine,'#' . $id)[0] ?? null;
        if (!$row) {
            throw new CoordinationConflit('Cette fiche a été archivée ou a changé de statut.');
        }
        $a = ['id'=>1,'domaine'=>$domaine,'operation'=>'modifier','texte'=>'Complément manuel','libelle'=>$action['libelle'],
            'choix'=>[['id'=>$id,'libelle'=>$action['libelle'] . ' n° ' . $id]],'champs'=>[],
            'libelles'=>dicteeAdminOutils()[$domaine]['libelles'],'dependances'=>[]];
        dicteeAdminChoisir($a,$row);
        dicteeAdminEvaluer($db,$a);
        $p = ['id'=>bin2hex(random_bytes(16)),'revision'=>1,'profil'=>$profil['empreinte'],
            'reference'=>(new DateTimeImmutable('now',new DateTimeZone('America/Guadeloupe')))->format(DateTimeInterface::ATOM),
            'expire'=>time()+1800,'actions'=>[$a]];
        dicteeAdminInserer($db,$user,$p);
        return dicteeAdminPublic($p);
    });
}

function dicteeAdminReviser(PDO $db,array $user,string $proposal,int $revision,int $actionId,array $fields,?int $target=null): array
{
    $trace = voixAuditOuvrir($proposal, 'revision', 'correction_operateur');
    voixAuditEtape($trace, 'apercu_correction_soumise', ['revision'=>$revision, 'numero'=>$actionId]);
    try {
        $p = dicteeAdminCorrigerProposition($db,$user,$proposal,$revision,$actionId,$fields,$target);
    } catch (Throwable $e) {
        voixAuditEtape($trace, 'apercu_correction_echec', ['cause'=>dicteeAuditErreur($e)]);
        throw $e;
    }
    voixAuditEtape($trace, 'apercu_corrige', dicteeAuditAction($p['actions'][$actionId-1])
        + ['revision'=>$p['revision'], 'ecriture_metier'=>false]);
    return $p;
}

function dicteeAdminCorrigerProposition(PDO $db,array $user,string $proposal,int $revision,int $actionId,array $fields,?int $target): array
{
    return coordinationTransaction($db, static function() use ($db,$user,$proposal,$revision,$actionId,$fields,$target) {
        $p = dicteeAdminCharger($db,$user,$proposal);
        dicteeAdminVerifierVersion($p,$revision);
        $index = $actionId - 1;
        if (!isset($p['actions'][$index]) || in_array($p['actions'][$index]['etat'],['executee','indisponible'],true)) {
            throw new InvalidArgumentException('Cette action ne peut plus être corrigée.');
        }
        $a = &$p['actions'][$index];
        dicteeAdminDroit($db,$user,$a['domaine']);
        if (array_diff_key($fields,$a['libelles'])) {
            throw new InvalidArgumentException('Un champ de la correction est inconnu.');
        }
        foreach ($fields as $field=>$value) {
            if ($value !== null && (!is_string($value) || !preg_match('/\A.{0,3000}\z/usD',$value))) {
                throw new InvalidArgumentException('Un champ de la correction est illisible ou trop long.');
            }
            dicteeAdminCorrigerChamp($a,$field,$value === '' ? null : $value);
        }
        if ($target !== null) {
            if (!in_array($target,array_column($a['choix'],'id'),true)) {
                throw new InvalidArgumentException('Sélectionnez une fiche parmi les correspondances proposées.');
            }
            $rows = dicteeAdminChercher($db,$a['domaine'],'#' . $target);
            if (!$rows) {
                throw new CoordinationConflit('Cette fiche a été archivée ou a changé de statut.');
            }
            dicteeAdminChoisir($a,$rows[0]);
            unset($a['nom_cible_auto']);
        } elseif ($a['etat'] === 'conflit' && $a['cible']) {
            $rows = dicteeAdminChercher($db,$a['domaine'],$a['nom_cible_auto'] ?? '#' . $a['cible']);
            if (isset($a['nom_cible_auto']) && (count($rows) !== 1 || (int) $rows[0]['id'] !== $a['cible'])) {
                $a['choix'] = dicteeAdminChoix($rows, $a['libelle']);
                $a['avant'] = [];
                $a['cible'] = null;
                unset($a['nom_cible_auto'], $a['version_cible'], $a['completude_manuelle']);
            } elseif (!$rows) {
                throw new CoordinationConflit('Cette fiche a été archivée ou a changé de statut.');
            } else {
                dicteeAdminChoisir($a,$rows[0]);
            }
        }
        dicteeAdminEvaluer($db,$a);
        unset($a);
        // Une correction de la création doit aussi actualiser l'aperçu de chaque complément lié.
        foreach ($p['actions'] as &$dependante) {
            if ($dependante['operation'] === 'modifier' && in_array($actionId,$dependante['dependances'],true)
                && $dependante['etat'] !== 'executee') {
                $dependante['avant'] = array_replace($p['actions'][$index]['avant'],$p['actions'][$index]['champs']);
                dicteeAdminEvaluer($db,$dependante);
            }
        }
        unset($dependante);
        $p['revision']++;
        dicteeAdminSauver($db,$p);
        return dicteeAdminPublic($p);
    });
}

function dicteeAdminResultat(PDO $db,array $user,string $proposal): array
{
    $trace = voixAuditOuvrir($proposal, 'lecture_resultat', 'relecture');
    // Attendre le COMMIT ou le ROLLBACK d'un envoi concurrent avant d'annoncer le résultat.
    try {
        $p = coordinationTransaction($db,static fn()=>dicteeAdminPublic(dicteeAdminCharger($db,$user,$proposal)));
    } catch (Throwable $e) {
        voixAuditEtape($trace, 'apercu_lecture_echec', ['cause'=>dicteeAuditErreur($e)]);
        throw $e;
    }
    $recus = count(array_filter($p['actions'],static fn($a)=>isset($a['resultat'])));
    voixAuditEtape($trace, 'apercu_relu', ['origine'=>'sqlite','revision'=>$p['revision'],'nombre_recus'=>$recus,
        'ecriture_metier'=>false]);
    return $p;
}

function dicteeAdminAnnuler(PDO $db,array $user,string $proposal,int $revision): void
{
    coordinationTransaction($db, static function() use ($db,$user,$proposal,$revision) {
        $p = dicteeAdminCharger($db,$user,$proposal);
        dicteeAdminVerifierVersion($p,$revision);
        dicteeAdminFermerProposition($db,$p);
    });
}

function dicteeAdminFermerProposition(PDO $db,array $p): void
{
    $p['expire'] = time();
    $p['revision']++;
    foreach ($p['actions'] as &$a) {
        if ($a['etat'] !== 'executee') {
            $a['etat'] = 'indisponible';
            $a['avertissements'] = ['Action annulée.'];
        }
    }
    unset($a);
    dicteeAdminSauver($db,$p);
}

function dicteeAdminGroupes(array $actions, array $selection): array
{
    if (!$selection || !array_is_list($selection) || count($selection) > count($actions)) {
        throw new InvalidArgumentException('Choisissez les actions à enregistrer.');
    }
    $ids = [];
    foreach ($selection as $id) {
        if (!is_int($id) || !isset($actions[$id-1]) || isset($ids[$id])) {
            throw new InvalidArgumentException('Une action sélectionnée est invalide.');
        }
        $ids[$id] = true;
    }
    $groupes = $racines = [];
    foreach ($actions as $action) {
        $id = $action['id'];
        if (!isset($ids[$id]) || $action['etat'] === 'executee') {
            continue;
        }
        if ($action['etat'] !== 'prete') {
            throw new CoordinationConflit('Une action sélectionnée doit être précisée avant confirmation.');
        }
        $racine = $id;
        foreach ($action['dependances'] as $parent) {
            if (!isset($ids[$parent]) && $actions[$parent-1]['etat'] !== 'executee') {
                throw new CoordinationConflit('Sélectionnez également la création dont dépend cette action.');
            }
            $racine = $racines[$parent] ?? $parent;
        }
        $racines[$id] = $racine;
        $groupes[$racine][] = $id;
    }
    return $groupes;
}

function dicteeAdminConfirmer(PDO $db,array $user,string $proposal,int $revision,array $selection): array
{
    $trace = voixAuditOuvrir($proposal, 'confirmation', 'selection_operateur');
    voixAuditEtape($trace, 'confirmation_soumise', ['revision'=>$revision, 'nombre_selection'=>count($selection)]);
    $dejaExecutees = [];
    try {
        $p = dicteeAdminAppliquerSelection($db,$user,$proposal,$revision,$selection,$dejaExecutees);
    } catch (Throwable $e) {
        voixAuditEtape($trace, 'confirmation_echec', ['cause'=>dicteeAuditErreur($e)]);
        throw $e;
    }
    // La transaction externe a validé tous les groupes retenus à ce point.
    $bilan = ['appliquees'=>0, 'relues'=>0, 'annulees'=>0];
    foreach ($selection as $numero) {
        $a = $p['actions'][$numero-1];
        $details = dicteeAuditAction($a);
        if (isset($a['resultat'])) {
            $issue = isset($dejaExecutees[$numero]) ? 'relues' : 'appliquees';
            $details += ['objet_id'=>(int)$a['resultat']['id'], 'revision_objet'=>(int)$a['resultat']['revision']];
            if ($issue === 'appliquees') $details['service_metier'] = dicteeAdminOutils()[$a['domaine']]['service'];
        } else {
            $issue = 'annulees';
        }
        $bilan[$issue]++;
        voixAuditEtape($trace, 'confirmation_action', $details + ['issue'=>$issue]);
    }
    voixAuditEtape($trace, 'confirmation_terminee', $bilan + ['revision'=>$p['revision']]);
    return $p;
}

function dicteeAdminAppliquerSelection(PDO $db,array $user,string $proposal,int $revision,array $selection,array &$dejaExecutees): array
{
    return coordinationTransaction($db, static function() use ($db,$user,$proposal,$revision,$selection,&$dejaExecutees) {
        $p = dicteeAdminCharger($db,$user,$proposal);
        if ($revision !== $p['revision']) {
            throw new CoordinationConflit('Cette confirmation vise une ancienne version de l’aperçu.');
        }
        $groupes = dicteeAdminGroupes($p['actions'],$selection);
        foreach ($selection as $numero) {
            if ($p['actions'][$numero-1]['etat'] === 'executee') $dejaExecutees[$numero] = true;
        }
        if (!$groupes) {
            return dicteeAdminPublic($p);
        }
        dicteeAdminVerifierVersion($p,$revision);
        foreach ($groupes as $groupe) {
            $db->exec('SAVEPOINT groupe_dictee');
            $resultats = [];
            try {
                foreach ($groupe as $id) {
                    $action = $p['actions'][$id-1];
                    $parent = $action['dependances'][0] ?? null;
                    $resultatParent = $parent === null ? null : ($resultats[$parent] ?? $p['actions'][$parent-1]['resultat']);
                    $cle = substr(coordinationFingerprint(['adm-01',$proposal,$id]),0,32);
                    $resultats[$id] = dicteeAdminAppliquer($db,$user,$action,$cle,$resultatParent);
                }
                $db->exec('RELEASE groupe_dictee');
                foreach ($resultats as $id=>$row) {
                    $p['actions'][$id-1]['resultat'] = $row;
                    $p['actions'][$id-1]['etat'] = 'executee';
                }
            } catch (CoordinationConflit|InvalidArgumentException|DemandeInvalide|PDOException $e) {
                if ($e instanceof PDOException && ($e->errorInfo[0] ?? '') !== '23000') {
                    throw $e;
                }
                $db->exec('ROLLBACK TO groupe_dictee');
                $db->exec('RELEASE groupe_dictee');
                $message = match(true) {
                    $e instanceof PDOException=>'La base a refusé cette opération. Les fiches de ce groupe ont été conservées dans leur état précédent.',
                    $e instanceof DemandeInvalide=>implode(' ', $e->errors),
                    default=>$e->getMessage(),
                };
                foreach ($groupe as $id) {
                    $p['actions'][$id-1]['etat'] = $e instanceof CoordinationConflit ? 'conflit' : 'erreur';
                    $p['actions'][$id-1]['avertissements'][] = $message;
                }
            }
        }
        dicteeAdminSauver($db,$p);
        return dicteeAdminPublic($p);
    });
}
