<?php
declare(strict_types=1);
require_once __DIR__ . '/dictee-admin-langue.php';
require_once __DIR__ . '/registre-capture.php';
require_once __DIR__ . '/contacts.php';

/** Le service, sa portée et l'écran de restitution proviennent exclusivement du serveur. */
function dicteeAdminOutils(): array
{
    $registre = static fn(string $nom, string $table, string $url, string $exemple, string $effet): array =>
        ['libelle'=>$nom,'objet'=>$table,'intentions'=>[$table . '.creer',$table . '.modifier'],'exemple'=>$exemple,
            'effet'=>$effet,'service'=>'registreEnregistrer','droit'=>'administration','libelles'=>registreChamps($table),'url'=>$url];
    return [
        'equide'=>$registre('Monture','equide','/admin/montures/','Ajoute une monture nommée Tango','Fiche descriptive du registre des montures'),
        'collaborateur'=>$registre('Personnel','collaborateur','/admin/coordination/collaborateur?id=',
            'Ajoute Paul dans l’équipe, fonction entretien','Fiche du personnel'),
        'tache'=>$registre('Tâche','tache','/admin/coordination/tache?suivi=','Crée une tâche de nettoyage demain','Tâche en préparation'),
        'seance'=>$registre('Séance','seance','/admin/seances?id=','Prépare une séance Initiation demain à 14 h','Séance interne en préparation'),
        'contact'=>['libelle'=>'Contact','objet'=>'contact','intentions'=>['contact.creer','contact.modifier'],
            'exemple'=>'Ajoute un contact nommé Lina Exemple','effet'=>'Fiche du répertoire et version des coordonnées',
            'service'=>'contactEnregistrer','droit'=>'saisie_demandes','url'=>'/admin/contacts?id=',
            'libelles'=>['nom'=>'Nom','telephone'=>'Téléphone','courriel'=>'Courriel']],
        'reservation'=>['libelle'=>'Demande de rendez-vous','objet'=>'reservation','intentions'=>['reservation.creer','reservation.modifier'],
            'exemple'=>'Prends un rendez-vous demain à 18 h','effet'=>'Demande provisoire et participations déclarées',
            'service'=>'demandeEcrireVersion','droit'=>'saisie_demandes',
            'url'=>'/admin/demandes/fiche?id=','libelles'=>['contact_nom'=>'Nom du contact','telephone'=>'Téléphone','courriel'=>'Courriel',
                'activite'=>'Activité','date_souhaitee'=>'Date souhaitée','heure_souhaitee'=>'Heure de départ souhaitée',
                'heure_arrivee'=>'Heure d’arrivée souhaitée','effectif_declare'=>'Effectif déclaré']],
    ];
}

function dicteeAdminDroit(PDO $db, array $user, string $domaine): void
{
    demandeAutoriserCapture($db, $user, 'karukera');
    $outil = dicteeAdminOutils()[$domaine] ?? null;
    if (!$outil || ($outil['droit'] === 'administration' && $user['role'] !== LOCAL_ROLE)) {
        throw new DemandeCaptureInterdite('Votre compte ne permet pas cette opération.');
    }
}

function dicteeAdminChercher(PDO $db, string $domaine, ?string $nom): array
{
    if ($nom === null || $nom === '') {
        return [];
    }
    $id = preg_match('/^#([1-9]\d*)$/D', $nom, $m) ? (int)$m[1] : null;
    if ($domaine === 'reservation') {
        $row = $id ? demandeFiche($db,$id) : null;
        return $row && $row['capture_progressive'] && $row['statut'] === 'demande' && !$row['archivee_le'] ? [$row] : [];
    }
    if ($domaine === 'contact') {
        $rows = $id !== null ? [['id'=>$id]] : demandeContacts($db, $nom);
        $hits = [];
        foreach ($rows as $item) {
            $row = contactFiche($db, (int)$item['id']);
            if ($row && !$row['archive_le'] && ($id || preg_match('/\A' . preg_quote($nom, '/') . '\z/iu', $row['nom'] ?? ''))) {
                $hits[] = $row;
            }
        }
        return $hits;
    }
    [$table,$champ,$filtre] = match ($domaine) {
        'equide'=>['equide','nom','archive_le IS NULL'],
        'collaborateur'=>['collaborateur','nom','archive_le IS NULL'],
        'tache'=>['tache','titre',"preparation = 'a_completer'"],
        'seance'=>['seance','titre','archive_le IS NULL'],
        default=>throw new InvalidArgumentException('Domaine invalide.'),
    };
    $db->sqliteCreateFunction('dictee_egalite',static fn(?string $v,string $n): int =>
        (int)(preg_match('/\A' . preg_quote($n, '/') . '\z/iu', trim($v ?? '')) === 1), 2);
    $condition = $id ? 'id = ?' : "dictee_egalite($champ, ?)";
    return coordinationQuery($db, "SELECT * FROM $table WHERE $filtre AND $condition ORDER BY id", [$id ?? $nom])->fetchAll(PDO::FETCH_ASSOC);
}

function dicteeAdminChoisir(array &$action, array $ligne): void
{
    $action['cible'] = (int)$ligne['id'];
    $action['version_cible'] = (int)$ligne['revision'];
    $action['avant'] = array_intersect_key($ligne,$action['libelles']);
    $action['completude_manuelle'] = !empty($ligne['a_completer']);
    if ($action['domaine'] === 'reservation') {
        foreach (['participants','adultes','mentions'] as $groupe) {
            $action['avant'][$groupe] = $ligne[$groupe] ?? [];
        }
        foreach (['heure_souhaitee','heure_arrivee'] as $champ) {
            $action['avant'][$champ] ??= $ligne['mentions'][$champ . '_sans_date'] ?? null;
        }
    }
}

/** Les chemins de correction viennent des lignes actuellement visibles, jamais d'un ID transmis par le navigateur. */
function dicteeAdminEditeurDemande(array &$action, ?array $dossier): void
{
    $action['libelles'] = dicteeAdminOutils()['reservation']['libelles'];
    $action['chemins'] = $action['valeurs_editeur'] = [];
    foreach (['participants'=>'Cavalier','adultes'=>'Adulte'] as $groupe=>$libelle) {
        $avant = $dossier[$groupe] ?? [];
        $patch = $action['champs'][$groupe] ?? [];
        $lignes = $avant;
        foreach ($patch as $ligne) {
            $index = isset($ligne['id']) ? array_search($ligne['id'],array_column($avant,'id')) : false;
            if ($index === false) {
                $lignes[] = $ligne;
            } else {
                $lignes[$index] = array_replace($lignes[$index],$ligne);
            }
        }
        if (!$lignes && $groupe === 'participants') {
            $lignes[] = [];
        }
        $champs = $groupe === 'adultes' ? ['nom'=>'Nom'] :
            ['nom'=>'Nom','age'=>'Âge (ans)','poids'=>'Poids (kg)','taille'=>'Taille (cm)','niveau'=>'Niveau'];
        foreach ($lignes as $index=>$ligne) {
            foreach ($champs as $champ=>$titre) {
                $key = $groupe . '_' . $index . '_' . $champ;
                $action['libelles'][$key] = $libelle . ' ' . ($index+1) . ' · ' . $titre;
                $action['valeurs_editeur'][$key] = $ligne[$champ] ?? null;
                $action['chemins'][$key] = [$groupe,$index,$champ,$ligne['id'] ?? null];
            }
        }
    }
    foreach (array_replace($dossier['mentions'] ?? [],$action['champs']['mentions'] ?? []) as $champ=>$valeur) {
        if (str_ends_with($champ,'_sans_date')) continue;
        $key = 'mention_' . $champ;
        $action['libelles'][$key] = 'Mention à vérifier · ' . str_replace('_',' ',$champ);
        $action['valeurs_editeur'][$key] = $valeur;
        $action['chemins'][$key] = ['mentions',$champ];
    }
}

function dicteeAdminCorrigerChamp(array &$a, string $field, ?string $value): void
{
    $chemin = $a['chemins'][$field] ?? null;
    if ($chemin === null) {
        $a['champs'][$field] = $value;
        return;
    }
    if ($chemin[0] === 'mentions') {
        $a['champs']['mentions'][$chemin[1]] = $value;
        return;
    }
    [$groupe,$position,$nom,$id] = $chemin;
    $rows = &$a['champs'][$groupe];
    $rows ??= [];
    if ($id === null) {
        $rows[$position][$nom] = $value;
    } else {
        foreach ($rows as $i=>$row) {
            if (($row['id'] ?? null) == $id) {
                $rows[$i][$nom] = $value;
                return;
            }
        }
        $rows[] = ['id'=>(int)$id,$nom=>$value];
    }
}

function dicteeAdminEvaluer(PDO $db, array &$action): void
{
    $domaine = $action['domaine'];
    $action['avertissements'] = [];
    $action['etat'] = 'prete';
    $patch = $action['champs'];
    if ($domaine === 'reservation') {
        $dossier = $action['cible'] ? (dicteeAdminChercher($db,'reservation','#' . $action['cible'])[0] ?? null) : null;
        if ($action['cible'] && (!$dossier || (int)$dossier['revision'] !== $action['version_cible'])) {
            $action['etat'] = 'conflit';
            $action['avertissements'][] = 'La demande a changé. Relisez la version actuelle avant de poursuivre.';
            return;
        }
        dicteeAdminEditeurDemande($action,$dossier);
        [$v,$capture] = demandePreparerCapture($db,$dossier,$patch);
        $action['lien_contact'] = [$v['contact_id'], $v['contact_version_id']];
        if ($v['contact_id'] !== null) {
            $action['avertissements'][] = 'Rattachée au contact n° ' . $v['contact_id'] . ' (version ' . $v['contact_version_id'] . ').';
        }
        foreach ($capture['mentions'] as $champ=>$valeur) {
            if (str_ends_with($champ,'_sans_date')) {
                $action['avertissements'][] = 'Heure déclarée sans date · ' . $valeur;
            } else {
                $action['avertissements'][] = 'À vérifier · ' . $valeur;
            }
        }
        $participants = $v['participants'];
        foreach ($participants as &$participant) {
            $participant['age'] = $participant['age_ans'];
            $participant['poids'] = $participant['poids_g'];
            $participant['taille'] = $participant['taille_milli_cm'];
        }
        unset($participant);
        $v['participants'] = $participants;
        $action['manques'] = array_values(demandeManquesCapture($v));
        if (isset($capture['mentions']['heure_souhaitee_sans_date'])) {
            $action['manques'] = array_values(array_diff($action['manques'],['Heure de départ souhaitée']));
        }
    } elseif ($domaine === 'contact') {
        [$valides,$erreurs] = contactValiderPatch($patch);
        $action['champs_valides'] = $valides;
        $action['avertissements'] = array_values($erreurs);
        $v = array_replace($action['avant'],$valides);
        if ($erreurs && $v === $action['avant']) {
            $action['champs_valides'] = [];
        }
        $action['manques'] = array_values(array_filter([empty($v['nom']) ? 'Nom' : null,
            empty($v['telephone']) && empty($v['courriel']) ? 'Téléphone ou courriel' : null]));
    } else {
        [$values,$errors] = registreValider($domaine, $patch);
        $action['avertissements'] = array_values($errors);
        $action['champs_valides'] = $values;
        $row = array_replace($action['avant'],$values);
        $manques = registreManques($domaine,$row);
        $action['manques'] = array_map(static fn(string $k): string=>$action['libelles'][$k] ?? $k, array_values($manques));
    }
    $patchApplicable = $action['champs_valides'] ?? $patch;
    if ($action['operation'] === 'modifier' && (!$action['cible'] && !$action['dependances'] || !$patchApplicable)) {
        $action['etat'] = 'a_preciser';
        $action['avertissements'][] = !$patchApplicable ? 'Indiquez les champs à modifier.'
            : ($action['choix'] ? 'Choisissez la fiche concernée.' : 'Aucune fiche active ne correspond à la cible.');
    }
    if (!empty($action['liaison_inconnue'])) {
        $action['etat'] = 'a_preciser';
        $action['avertissements'][] = 'La personne à laquelle cette tâche est destinée reste à identifier.';
    }
    $action['statut_attendu'] = match($domaine) {
        'reservation'=>'Demande provisoire',
        'tache'=>'Tâche en préparation',
        'seance'=>'Séance interne en préparation',
        'equide','collaborateur'=>$action['operation'] === 'creer' || $action['dependances']
            || !empty($action['completude_manuelle']) || !($row['nom'] ?? null) ? 'Fiche à compléter' : 'Fiche renseignée',
        default=>$action['manques'] ? 'Fiche à compléter' : 'Fiche renseignée',
    };
}

function dicteeAdminAction(PDO $db, array $user, string $texte, DateTimeImmutable $reference, array $precedentes, array $profil, array $contexte=[]): array
{
    $commande = dicteeAdminAnalyser($texte,$reference,$contexte);
    $domaine = $commande['domaine'];
    $base = ['id'=>count($precedentes)+1,'domaine'=>$domaine,'operation'=>$commande['operation'],'texte'=>$texte,
        'libelle'=>'Action indisponible','cible'=>null,'avant'=>[],'champs'=>[],'libelles'=>[],'choix'=>[],
        'manques'=>[],'dependances'=>[],'avertissements'=>[],'etat'=>'indisponible','statut_attendu'=>'Aucune écriture'];
    if ($domaine === '' || !in_array($domaine, $profil['domaines'] ?? [], true)) {
        $base['avertissements'][] = $commande['message'] ?? 'Ce domaine est indisponible avec le profil actif.';
        if (isset($commande['simulation'])) $base['simulation'] = $commande['simulation'];
        if (!empty($commande['recherche_contact']) && $profil['capacites']['contact.search']) {
            $hits = demandeContacts($db,$commande['recherche_contact'],12);
            $base['avertissements'] = [$hits ? 'Contacts correspondants · '.implode(' · ',array_map(
                static fn($v)=>$v['contact_nom'].' (n° '.$v['id'].')',$hits)) : 'Aucun contact correspondant.'];
        }
        return $base;
    }
    try {
        dicteeAdminDroit($db,$user,$domaine);
    } catch (DemandeCaptureInterdite $e) {
        $base['avertissements'][] = $e->getMessage();
        return $base;
    }
    $outil = dicteeAdminOutils()[$domaine];
    $base['libelle'] = $outil['libelle'];
    $base['libelles'] = $outil['libelles'];
    $base['champs'] = $commande['champs'];
    if ($base['operation'] === 'modifier') {
        $rows = dicteeAdminChercher($db,$domaine,$commande['recherche']);
        foreach ($rows as $row) {
            $base['choix'][] = ['id'=>(int)$row['id'],'libelle'=>($row['nom'] ?? $row['titre'] ?? $outil['libelle']) . ' · n° ' . $row['id']];
        }
        if (count($rows) === 1) {
            dicteeAdminChoisir($base, $rows[0]);
        } elseif (!$rows && $commande['recherche'] !== null) {
            $name = $commande['recherche'];
            $candidates = array_filter($precedentes, static fn(array $a): bool =>
                $a['domaine'] === $domaine && $a['operation'] === 'creer' && $a['etat'] === 'prete'
                && preg_match('/\A' . preg_quote($name, '/') . '\z/iu', $a['champs']['nom'] ?? $a['champs']['titre'] ?? '') === 1);
            if (count($candidates) === 1) {
                $parent = reset($candidates);
                $base['dependances'] = [$parent['id']];
                $base['avant'] = $parent['champs'];
            }
        }
    }
    if ($domaine === 'tache' && $base['operation'] === 'creer'
        && preg_match('/\bpour\s+(?:ce collaborateur|cette collaboratrice|ce nouvel employé|cette nouvelle employée|lui|elle)\b/iu',$texte)) {
        $personnes = array_values(array_filter($precedentes, static fn(array $a): bool =>
            $a['domaine'] === 'collaborateur' && $a['operation'] === 'creer' && $a['etat'] === 'prete'));
        if (count($personnes) === 1) {
            $base['dependances'] = [$personnes[0]['id']];
        } else {
            $base['liaison_inconnue'] = true;
        }
    }
    dicteeAdminEvaluer($db,$base);
    return $base;
}

/** Appelée avec le verrou d'écriture. La preuve et la mutation font partie du même COMMIT. */
function dicteeAdminAppliquer(PDO $db, array $user, array $action, string $cle, ?array $parent): array
{
    $domaine = $action['domaine'];
    dicteeAdminDroit($db,$user,$domaine);
    $id = $action['cible'];
    $version = $action['version_cible'] ?? null;
    $responsable = null;
    if ($parent) {
        if ($action['operation'] === 'modifier') {
            [$id,$version] = [$parent['id'],$parent['revision']];
        } else {
            $responsable = $parent['id'];
            $personne = dicteeAdminChercher($db,'collaborateur','#' . $responsable)[0] ?? null;
            if (!$personne || (int)$personne['revision'] !== $parent['revision']) {
                throw new CoordinationConflit('La fiche du responsable a changé depuis sa création. Reprenez la tâche depuis sa fiche.');
            }
        }
    }
    $patch = $action['champs'];
    if ($domaine === 'reservation') {
        $dossier = $id === null ? null : (dicteeAdminChercher($db,'reservation','#' . $id)[0] ?? null);
        if ($id !== null && (!$dossier || (int)$dossier['revision'] !== $version)) {
            throw new CoordinationConflit('La demande a changé ou a été archivée. Vérifiez sa version actuelle.');
        }
        [$values,$capture] = demandePreparerCapture($db,$dossier,$patch);
        if ($action['lien_contact'] !== [$values['contact_id'],$values['contact_version_id']]) {
            throw new CoordinationConflit('La correspondance du contact a changé. Vérifiez à nouveau les coordonnées.');
        }
        $empreinte = coordinationFingerprint([$domaine,$patch]);
        $capture['empreinte_instruction'] = $empreinte;
        $created = $id === null;
        $id = demandeEcrireVersion($db,$id,$user['username'],$cle,$values,$empreinte,'dictee_operateur',$capture);
        $row = demandeResultatCapture($db,$id,$created ? 'created' : 'updated',($version ?? 0)+1);
        $champs = $row['saved_fields'];
        if ($row['mentions']) {
            $champs['mentions'] = $row['mentions'];
        }
        $manques = array_values(demandeManquesCapture($row));
    } elseif ($domaine === 'contact') {
        $row = contactEnregistrer($db,$user,$patch,$id,$version);
        $champs = array_intersect_key($row, $action['libelles']);
        $manques = array_values($row['manques']);
    } else {
        $row = registreEnregistrer($db,$domaine,$action['champs_valides'],$user['username'],$id,$version,$cle,$responsable);
        $champs = array_intersect_key($row,$action['libelles']);
        if ($responsable !== null) {
            $champs['collaborateur_id'] = $row['collaborateur_id'];
        }
        $manques = array_map(static fn(string $k): string=>$action['libelles'][$k] ?? $k, array_values(registreManques($domaine,$row)));
    }
    $id = (int)$row['id'];
    $etat = $action['operation'] === 'creer' ? 'Créé' : 'Modifié';
    $incomplet = match ($domaine) {
        'equide','collaborateur'=>(bool)$row['a_completer'],
        'reservation'=>$row['completion_status'] === 'incomplete',
        'tache'=>$row['preparation'] === 'a_completer',
        default=>(bool)$manques,
    };
    return ['id'=>$id,'revision'=>(int)$row['revision'],'champs'=>array_filter($champs,static fn($v)=>$v !== null && $v !== []),
        'url'=>dicteeAdminOutils()[$domaine]['url'] . $id,'statut'=>$etat . ($incomplet ? ' et à compléter' : ''),
        'completude'=>$incomplet ? 'À compléter' : 'Renseignée',
        'etat_metier'=>$action['statut_attendu'],'manques'=>$manques,'avertissements'=>$row['avertissements'] ?? $action['avertissements']];
}
