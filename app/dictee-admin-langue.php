<?php
declare(strict_types=1);
require_once __DIR__ . '/dictee-comprehension.php';

/** Une proposition par ordre explicite. Une proposition subordonnée à une hypothèse reste indivisible. */
function dicteeAdminSegments(string $texte): array
{
    $texte = trim($texte);
    if ($texte === '' || !preg_match('/\A[^\p{Cc}]{1,2000}\z/uD', str_replace(["\r","\n","\t"], ' ', $texte))) {
        throw new InvalidArgumentException('Saisissez entre 1 et 2 000 caractères.');
    }
    if (preg_match('/^(?:si\b|au cas où|imaginons|supposons|(?:il|elle|on) (?:m[’\']a dit|a dit|dit|a demandé)|comment\b|pourquoi\b)/iu', $texte)) {
        return [$texte];
    }
    $separateur = '(?:\s*;\s*|[.!]\s+|,\s*|\s+(?:et puis|et|puis|ensuite)\s+)';
    $ordre = '(?:puis\s+|ensuite\s+)?(?:ne\s+|n[’\'])?(?:cr[ée]+\pL*|ajout\pL*|enregistr\pL*|modifi\pL*|corrig\pL*|compl[èe]t\pL*|prépar\pL*|prends|prenez|r[ée]serv\pL*|inscri\pL*|cherch\pL*|recherch\pL*|supprim\pL*|envoi\pL*|affect\pL*|attribu\pL*|encaiss\pL*|rembours\pL*|paie\pL*|factur\pL*|invit\pL*|confirm\pL*|publi\pL*)\b';
    $segments = preg_split('~' . $separateur . '(?=' . $ordre . ')~iu', $texte);
    if (count($segments) > 12) {
        throw new LengthException('Fractionnez cette instruction en groupes de douze actions au maximum.');
    }
    return array_map(static fn(string $s): string => trim(preg_replace('/^(?:puis|ensuite)\s+/iu', '', trim($s))), $segments);
}

function dicteeAdminValeur(string $texte, string $pattern, int $index = 1): ?string
{
    if (!preg_match('~' . $pattern . '~iu', $texte, $m)) {
        return null;
    }
    $value = trim($m[$index], " \t\r\n,.;:!«»\"");
    return $value === '' ? null : $value;
}

function dicteeAdminSeance(string $reste,bool $creation,DateTimeImmutable $reference): array
{
    $suite = trim(preg_replace('/^(?:(?:une|la|cette)\s+)?(?:fiche\s+(?:de\s+)?)?séance\s*(?:(?:nommée|intitulée)\s+)?/iu','',$reste));
    $jour = "(?:après[- ]demain|demain|aujourd[’']hui|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche|\d{4}-\d{2}-\d{2}|\d{1,2}\/\d{1,2}\/\d{4})";
    $heure = '(?:[01]?\d|2[0-3])\s*(?:h(?:eures?)?\s*(?:[0-5]\d)?|:[0-5]\d)';
    $stop = "/(?:[,;.!]|\s*(?:^|\b)(?:(?:le|pour)\s+)?$jour\b|\s*(?:^|\b)(?:de|à|vers|environ|avant|après|début(?:\s+à)?|fin(?:\s+à)?)\s+$heure\b|\bnotes?\s*:)/iu";
    $nom=trim(preg_split($stop,$suite,2)[0]);
    $champs=[];
    if ($creation && $nom!=='' && !preg_match('/^(?:sans (?:nom|titre)|à compléter)$/iu',$nom)) $champs['titre']=$nom;
    $aPreciser=false;
    $jours=preg_match_all("/\b$jour\b/iu",$suite,$dates);
    if ($jours===1) {
        $date=dicteeDate($dates[0][0],$reference);
        if ($date!==null) $champs['date_prevue']=$date;
        else $aPreciser=true;
    } elseif ($jours>1) $aPreciser=true;
    $heures=preg_match_all("/(?<![\d:])($heure)\b/iu",$suite,$hours,PREG_OFFSET_CAPTURE);
    $plageExplicite=$heures===2 && preg_match("/\b(?:de|début(?:\s+à)?)\s+$heure\s*[,]?\s*(?:à|jusqu[’']à|fin(?:\s+à)?)\s+$heure\b/iu",$suite);
    if ($heures>1 && !$plageExplicite) {
        $aPreciser=true;
    } else {
        foreach ($hours[1] as $i=>[$raw,$position]) {
            preg_match('/^(\d+)\s*(?:heures?|h|:)\s*(\d+)?$/iu',trim($raw),$parts);
            $prefix=substr($suite,0,$position);
            if (preg_match('/(?:vers|environ|peut-être|avant|après)\s*$/iu',$prefix)) {
                $aPreciser=true;
                continue;
            }
            $fin=$i===1 || preg_match('/(?:fin(?:\s+à)?|jusqu[’\']à)\s*$/iu',$prefix);
            $champs[$fin ? 'heure_fin' : 'heure_debut']=sprintf('%02d:%02d',(int)$parts[1],(int)($parts[2] ?? 0));
        }
    }
    if ($aPreciser) $champs['notes']='À préciser · '.$suite;
    elseif ($notes=dicteeAdminValeur($suite,'\bnotes?\s*:\s*([^;!]+)')) $champs['notes']=$notes;
    $id=dicteeAdminValeur($suite,'^(?:#|n[°º]\s*)(\d+)\b');
    return ['champs'=>$champs,'recherche'=>$creation ? null : ($id ? '#'.$id : $nom),'designation'=>$suite];
}

/** Identité et attributs déclarés sont séparés avant toute recherche de référence. */
function dicteeAdminRegistreLangue(string $domaine, string $reste, bool $creation, DateTimeImmutable $reference): array
{
    $champs = [];
    $preambule = '(?:^|\b)(?:(?:une?|le|la|ce|cette|du)\s+|l[’\'])?(?:(?:nouveau|nouvelle)\s+)?(?:fiche\s+(?:de\s+)?)?';
    $objets = ['equide'=>'cheval|monture|poney|jument|équidé','collaborateur'=>'collaborat(?:eur|rice)|employé[e]?|membre(?: de l[’\']équipe)?',
        'tache'=>'tâche(?: d[’\']entretien)?','contact'=>'contact'];
    $suffixe = '\s*(?:(?:nommé[e]?|appelé[e]?|intitulé[e]?|qui s[’\']appelle|au nom de|du nom de)\s+)?';
    $suite = preg_replace('~^' . $preambule . '(?:' . $objets[$domaine] . ')\b' . $suffixe . '~iu', '', $reste);
    $designation = $suite;
    $suite = preg_replace('/\s+(?:dans|à)\s+l[’\']équipe\b/iu', ',', $suite);
    $limiteNom = '(?=\s*(?:[,;!:]|$)|\s+(?:avec|pour|qui|de type|type\b|âgé|âgée|environ|(?:de\s+)?\d+\s*(?:ans?|kg)|fonction|sa fonction|son rôle|son âge|elle a|il a|pèse|poids|identifi\pL*|référence|téléphone|courriel|email|priorité|échéance|demain|aujourd[’\']hui)\b)';
    if ($domaine === 'equide') {
        $mesure = '(?:(?:de|environ)\s+)?\d+(?:[.,]\d+)?\s*(?:ans?|kg|kilos?|kilogrammes?)';
        $attribut = '(?:de\s+)?type|(?:âgé[e]?|né[e]?)\s+(?:de|le)|(?:elle|il|qui)\s+(?:a|pèse)|pèse|poids|identifi\pL*|référence|passeport|palmarès';
        $marqueur = '(?:avec\s+(?:une?\s+)?)?(?:' . $attribut . '|' . $mesure . '|renomm\pL*|nouveau nom|nom devient)\b';
        $limiteNom = '(?=\s*(?:[,;]|$)|(?:[.!:]\s*|\s+)(?:et\s+)?(?:son\s+|sa\s+)?' . $marqueur . ')';
        if (!$creation) {
            // Une deuxième désignation isolée ou un nom accolé à un numéro exige une reformulation.
            $parties = preg_split('/\s*(?:;|(?<!\d),|,(?!\d))\s*/u', $suite);
            $identite = array_shift($parties);
            if (preg_match('/^(?:n[°º]\s*|#)\d+\b(.+)$/iu', $identite, $resteNumero)) {
                $parties[] = ltrim($resteNumero[1], " .!:\t");
            }
            foreach ($parties as $partie) {
                if ($partie !== '' && !preg_match('~^(?:et\s+)?(?:son\s+|sa\s+)?' . $marqueur . '~iu', $partie)) {
                    return ['champs'=>[], 'recherche'=>null];
                }
            }
        }
    }
    // Un point interne, y compris devant une espace (« St. Elmo »), appartient à l'identité.
    $name = preg_match('~^([^,;\n]+?)' . $limiteNom . '~iu', $suite, $nomLu) ? trim($nomLu[1], " \t\r\n«»\"") : null;
    if ($name !== null && preg_match('/^(?:sans (?:nom|titre)|(?:à|a) compléter|dont|avec|de(?:$|\s+(?:type\b|\d))|qui\b|âgé[e]?\b|pèse\b|environ\b|il\b|elle\b|passeport\b|poids\b|âge\b|identification\b|référence\b|nom inconnu|type\b|fonction\b|n[°º]\s*\d|#\d|\d+\s*(?:kg|ans?)\b)/iu', $name)) {
        $name = null;
    }
    $id = dicteeAdminValeur($suite, '^(?:n[°º]\s*|#)(\d+)\b');
    if ($creation && $name !== null) {
        $champs[$domaine === 'tache' ? 'titre' : 'nom'] = $name;
    }
    if ($domaine === 'equide') {
        $properties = ['type_equide'=>'\b(?:de\s+)?type(?: d[’\']équidé)?\s*[:=]?\s*([^,;.!\n]+)',
            'reference_identification'=>'\b(?:référence(?: d[’\']identification)?|identification|identifiant)\s*[:=]?\s*([\pL\d_-]+)',
            'age_declare'=>'(?<![\d.,-])(\d+)\s*ans?\b',
            'poids_kg'=>'(?<![\d.,-])(\d+(?:[.,]\d+)?)\s*(?:kg|kilogrammes?|kilos?)\b',
            'date_naissance'=>'\b(?:né[e]? le|naissance)\s*[:=]?\s*(\d{4}-\d{2}-\d{2})\b',
            'passeport_note'=>'\b(passeport\b[^,;.!]{0,100})',
            'palmares'=>'\bpalmarès\s*[:=]?\s*([^;.!]+)'];
        foreach ($properties as $field => $pattern) {
            if (($value = dicteeAdminValeur($reste, $pattern)) !== null) {
                $champs[$field] = $value;
            }
        }
        if (preg_match('/\bcavalier|poids\s+(?:limite|maxim)/iu',$reste)) {
            unset($champs['poids_kg']);
        }
        if (isset($champs['age_declare'])) {
            $champs['age_precision'] = preg_match('/\b(?:environ|estimé[e]?|approximatif)\b/iu', $reste) ? 'estime' : 'declare';
            $champs['age_reference'] = $reference->format('Y-m-d');
        }
        if (isset($champs['poids_kg'])) {
            $champs['poids_kg'] = str_replace(',', '.', $champs['poids_kg']);
            $champs['poids_reference'] = $reference->format('Y-m-d');
        }
    } elseif ($domaine === 'collaborateur') {
        $fonction = dicteeAdminValeur($reste, '(?:\bfonction\b|\brôle\b|\ben tant que|\bs[’\']occupe de)\s*(?:(?:c[’\']est|est|sera)\s+|[:=]\s*)?(?:l[’\']|le\s+|la\s+)?([^,;.!\n]+)');
        $fonction ??= dicteeAdminValeur($reste, '(?:s[’\']occupe\s+(?:de\s+|du\s+|des\s+)?(?:l[’\']|la\s+|les\s+)?|\bcomme\s+)([^,;.!\n]+)');
        if ($fonction !== null) {
            $champs['fonction'] = $fonction;
        }
    } elseif ($domaine === 'contact') {
        foreach (['courriel'=>'\b([^\s,;:]+@[^\s,;:]+)', 'telephone'=>'\b(?:téléphone|portable|tél)\s*[:=]?\s*([+\d][\d .()-]{3,30})'] as $field=>$pattern) {
            if (($value = dicteeAdminValeur($reste, $pattern)) !== null) {
                $champs[$field] = $value;
            }
        }
    } elseif ($domaine === 'tache') {
        $titre = preg_replace('/\s+pour\s+(?:ce collaborateur|cette collaboratrice|ce nouvel employé|cette nouvelle employée|lui|elle)\b.*$/iu', '', $suite);
        $titre = preg_replace('/\s*(?:[,;.!]|(?:\s+|^)(?:demain|aujourd[’\']hui|échéance|priorité)\b).*$/iu', '', $titre);
        if ($creation && trim($titre) !== '' && !preg_match('/^(?:sans titre|à compléter)$/iu', trim($titre))) {
            $champs['titre'] = trim($titre);
        }
        if (($date = dicteeAdminValeur($reste, '\b(demain|après[- ]demain|aujourd[’\']hui|\d{4}-\d{2}-\d{2})\b')) !== null) {
            $champs['echeance'] = dicteeDate($date, $reference);
        }
        if (($prio = dicteeAdminValeur($reste, '\bpriorité\s+([\pL]+)')) !== null) {
            $champs['priorite'] = $prio;
        }
    }
    if (!$creation && ($nom = dicteeAdminValeur($reste, '(?:\brenomme[rz]? (?:en\s+)?|\b(?:nouveau nom|nouveau titre|nom devient)\s*[:=]?\s*)([^,;.!\n]+)')) !== null) {
        $champs[$domaine === 'tache' ? 'titre' : 'nom'] = $nom;
    }
    return ['champs'=>$champs,'recherche'=>$creation ? null : ($id === null ? $name : '#' . $id),'designation'=>$designation];
}

function dicteeAdminCibleAmbigue(string $texte): bool
{
    $identifiants = preg_match_all('/(?:n[°º]\s*|#)\d+\b/iu', $texte);
    $identite = preg_split('/[,;.!:]|\b(?:passeport|palmarès|notes?)\b/iu', $texte, 2)[0];
    return $identifiants > 1 || preg_match('/\bou\b/iu', $identite)
        || preg_match('/\b(?:pardon|plutôt|rectification|je voulais dire|je corrige)\b|,\s*(?:non|ou)\b/iu', $texte)
        || preg_match('/(?:,|\bet)\s+(?:(?:le|la|une?|cette|ce)\s+|l[’\'])?(?:monture|cheval|poney|jument|équidé|séance|contact|collaborat(?:eur|rice)|tâche|dossier|demande)\b/iu', $texte);
}

function dicteeAdminAnalyser(string $texte, DateTimeImmutable $reference, array $contexte=[]): array
{
    $indisponible = ['domaine'=>'','operation'=>'aucune','champs'=>[],'recherche'=>null,
        'message'=>'Cette demande n’a pas d’action applicable.'];
    if (dicteePorteeInstruction($texte)==='preview' || preg_match('/^(?:cherche|recherche)\b/iu',trim($texte))) {
        $read=dicteeInterpreter($texte,$reference,$contexte);
        if ($read['analyse']['speech_act']==='preview') {
            $indisponible['message']='Simulation de la demande.';
            $indisponible['simulation']=$read['valeurs'];
        } elseif ($read['analyse']['intent']==='contact.search' && !$read['bloque']) {
            $indisponible['recherche_contact']=$read['valeurs']['contact_nom'] ?? $read['valeurs']['courriel'] ?? $read['valeurs']['telephone'] ?? '';
        }
        return $indisponible;
    }
    if (dicteePorteeInstruction($texte) !== null || preg_match('/\b(?:autre projet|si possible|sans enregistrer|ou bien|a dit|a demandé)\b/iu', $texte)) {
        return $indisponible;
    }
    $texte = preg_replace('/^\s*(?:bonjour,\s*|merci de\s+)/iu', '', trim($texte));
    if (!empty($contexte['dossier']) || !empty($contexte['fiche_reference'])) {
        $contextuel=dicteeInterpreter($texte,$reference,$contexte)['commande'] ?? null;
        if ($contextuel) {
            $miseAJour=$contextuel['intent']==='reservation.complete';
            if ($miseAJour && (dicteeAdminCibleAmbigue($texte)
                || (preg_match('/\b(?:dossier|demande|réservation)\s*(?:n[°º]\s*|#)(\d+)/iu', $texte, $m)
                    && (int) $m[1] !== (int) $contexte['dossier']))) {
                $indisponible['message'] = 'Précisez une seule personne et le dossier concerné.';
                return $indisponible;
            }
            return ['domaine'=>'reservation','operation'=>$miseAJour ? 'modifier' : 'creer',
                'champs'=>$contextuel['valeurs'],'recherche'=>$miseAJour ? '#'.$contexte['dossier'] : null];
        }
    }
    if (preg_match('/^(?:rendez[- ]vous|rdv)\b/iu', $texte)) {
        $texte = 'Prends un ' . $texte;
    }
    if (preg_match('/^réserv(?:e|ez|er)\s+(?:une|cette|la)\s+séance\b(.*)$/iu',$texte,$souhait)) {
        $texte='Crée une réservation '.trim($souhait[1]);
    }
    if (preg_match('/^(?:publi\pL*|ouvre|confirm\pL*)\b.*\bséance\b/iu',$texte)) {
        $indisponible['message']='La publication d’une séance demande un créneau, une capacité et un encadrement validés.';
        return $indisponible;
    }
    if (!preg_match('/^(cr[ée]e[zr]?|ajout(?:e[zr]?)|enregistr(?:e[zr]?)|prépare[zr]?|prends|prenez|réserve[zr]?|inscri\pL*|modifi(?:e[zr]?)|corrig(?:e[zr]?)|compl[èe]t(?:e[zr]?))\s+(.+)$/isu', $texte, $m)) {
        return $indisponible;
    }
    $creation = !preg_match('/^(?:modifi|corrig|compl)/iu', $m[1]);
    if (!$creation && dicteeAdminCibleAmbigue($m[2])) {
        $indisponible['message'] = 'Précisez une seule fiche à modifier.';
        return $indisponible;
    }
    $reste = trim($m[2], " \t\r\n.!;");
    if (!$creation && preg_match('/^(?:le poids|l[’\']âge)\s+(?:du|de la)\s+((?:cheval|monture|poney|jument) .+?)\s+(?:à|en|pour)\s+(\d+(?:[.,]\d+)?\s*(?:ans?|kg|kilos?))$/iu',$reste,$cible)) {
        $reste = $cible[1] . ', ' . $cible[2];
    }
    // L'objet principal doit suivre le verbe. Une mention ultérieure de cheval ne transforme pas une affectation en création.
    $objet = preg_replace('/^(?:(?:un|une|le|la|ce|cette)\s+|l[’\'])?(?:(?:nouveau|nouvelle)\s+)?(?:fiche\s+(?:de\s+)?)?/iu', '', $reste);
    $domaine = match (true) {
        preg_match('/^(?:cheval|équidé|monture|poney|jument)\b/iu', $objet) === 1 => 'equide',
        preg_match('/^(?:membre|collaborat(?:eur|rice)|employé[e]?)\b/iu', $objet) === 1,
        preg_match('/^[\pL\pM ’\'-]{1,120}\s+(?:dans|à)\s+l[’\']équipe\b/iu', $objet) === 1 => 'collaborateur',
        preg_match('/^tâche\b/iu', $objet) === 1 => 'tache',
        preg_match('/^séance\b/iu', $objet) === 1 => 'seance',
        preg_match('/^contact\b/iu', $objet) === 1 => 'contact',
        preg_match('/^(?:rendez[- ]vous|rdv|réservation|dossier|demande)\b/iu', $objet) === 1,
        dicteeOrdreCreation($texte, dicteeProfil()) !== null => 'reservation',
        default => '',
    };
    if ($domaine === '') {
        if (preg_match('/\bséance\b/iu',$objet)) $indisponible['message']='La publication d’une séance demande un créneau, une capacité et un encadrement validés. Consultez le planning.';
        return $indisponible;
    }
    if ($domaine === 'reservation') {
        if (!$creation || preg_match('/\b(?:cette balade|ce départ|départ (?:commun|existant)|cette séance)\b/iu', $texte)) {
            $indisponible['message'] = 'Ouvrez la demande ou le départ concerné dans l’agenda pour cette opération.';
            return $indisponible;
        }
        $analyse = dicteeInterpreter($texte, $reference);
        if (!isset($analyse['commande'])) {
            return $indisponible;
        }
        return ['domaine'=>$domaine,'operation'=>'creer','champs'=>$analyse['commande']['valeurs'],'recherche'=>null];
    }
    if ($domaine === 'seance') {
        return ['domaine'=>'seance','operation'=>$creation ? 'creer' : 'modifier'] + dicteeAdminSeance($reste,$creation,$reference);
    }
    return ['domaine'=>$domaine,'operation'=>$creation ? 'creer' : 'modifier']
        + dicteeAdminRegistreLangue($domaine, $reste, $creation, $reference);
}
