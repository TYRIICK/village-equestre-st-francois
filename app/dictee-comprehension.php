<?php
declare(strict_types=1);
require_once __DIR__ . '/dictee-profil.php';
require_once __DIR__ . '/dictee-instruction.php';

/** Uniquement des déclarations et des extraits de l'énoncé. Aucun identifiant métier. */
function dicteePreuve(array &$analyse, string $extrait): void
{
    if ($extrait !== '' && !in_array($extrait, $analyse['evidence'], true)) {
        $analyse['evidence'][] = $extrait;
    }
}

function dicteeAmbiguite(array &$analyse, string $code): void
{
    if (!in_array($code, $analyse['ambiguities'], true)) {
        $analyse['ambiguities'][] = $code;
    }
}

function dicteeReference(array &$analyse, string $type, string $mention): void
{
    $mention = trim($mention);
    if ($mention !== '' && !in_array(['kind' => $type, 'mention' => $mention], $analyse['references_to_resolve'], true)) {
        $analyse['references_to_resolve'][] = ['kind' => $type, 'mention' => $mention];
        dicteePreuve($analyse, $mention);
    }
}

function dicteeCalendrier(array &$a, string $text): void
{
    $jour = 'après[- ]demain|demain|aujourd[’\']hui|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche';
    $mois = 'janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre';
    $datePattern = '/\b(?:' . $jour . ')(?:\s+prochain)?\b|\b\d{4}-\d{2}-\d{2}\b|\b\d{1,2}\/\d{1,2}(?:\/\d{4})?\b|\b\d{1,2}\s+(?:' . $mois . ')(?:\s+\d{4})?\b/iu';
    preg_match_all($datePattern, $text, $dates, PREG_OFFSET_CAPTURE);
    if (count($dates[0]) > 1) {
        $entre = substr($text, $dates[0][0][1] + strlen($dates[0][0][0]), $dates[0][1][1] - $dates[0][0][1] - strlen($dates[0][0][0]));
        if (count($dates[0]) === 2 && preg_match('/^\W*(?:non|plutôt|pardon)\W*$/iu', $entre)) {
            $a['speech_act'] = 'correction';
            dicteePreuve($a, $dates[0][0][0]);
            $dates[0] = [$dates[0][1]];
        } elseif ($a['speech_act'] === 'conditional') {
            dicteeAmbiguite($a, 'condition');
        } elseif (preg_match('/\bet\b.+/iu', $entre)) {
            $a['other_requests'][] = 'seconde_demande';
            dicteeAmbiguite($a, 'plusieurs_demandes');
        } else {
            dicteeAmbiguite($a, 'date');
        }
    }
    foreach ($dates[0] as [$value]) {
        dicteePreuve($a, $value);
    }
    if (count($dates[0]) === 1) {
        $a['declared_values']['date_expression'] = $dates[0][0][0];
    }
    if (preg_match('/\bmême\s+horaire\b/iu', $text, $m)) {
        $a['declared_values']['same_time'] = true;
        dicteePreuve($a, $m[0]);
    }
    $heure = '(?:\d{1,2}|une?|deux|trois|quatre|cinq|six|sept|huit|neuf|dix|onze|douze)';
    if (preg_match('/\b(' . $heure . ')\s+(?:ou|à peu près)\s+(' . $heure . ')\s*(?:h\b|heures?\b)/iu', $text, $m)) {
        $a['declared_values']['approximate_time'] = $m[0];
        dicteePreuve($a, $m[0]);
        dicteeAmbiguite($a, 'horaire_approximatif');
        $text = str_replace($m[0], ' ', $text);
    }
    $pattern = '/(?:(arrivée|arrive|départ|départ souhaité|partir|part)\s*(?:à\s*)?[:=]?\s*)?(?:(vers|environ|autour de)\s+)?(?<![\d:])(' . $heure . ')\s*(?:heures?|h|:)\s*(\d{1,2})?(?![\pL\d:])/iu';
    preg_match_all($pattern, $text, $times, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
    $words = ['une' => 1, 'un' => 1, 'deux' => 2, 'trois' => 3, 'quatre' => 4, 'cinq' => 5, 'six' => 6,
        'sept' => 7, 'huit' => 8, 'neuf' => 9, 'dix' => 10, 'onze' => 11, 'douze' => 12];
    foreach ($times as $t) {
        $extrait = trim($t[0]);
        dicteePreuve($a, $extrait);
        $key = preg_match('/^arriv/iu', $t[1] ?? '') ? 'arrival_time' : 'departure_time';
        if ($t[2] !== null) {
            $a['declared_values']['approximate_time'] = $extrait;
            dicteeAmbiguite($a, 'horaire_approximatif');
            continue;
        }
        $h = $words[strtolower($t[3])] ?? (int) $t[3];
        $m = (int) ($t[4] ?? 0);
        if ($h > 23 || $m > 59 || isset($a['declared_values'][$key]) || str_ends_with($extrait, ':')) {
            dicteeAmbiguite($a, 'horaire');
            unset($a['declared_values'][$key]);
            continue;
        }
        $a['declared_values'][$key] = sprintf('%02d:%02d', $h, $m);
    }
    if (!$times && preg_match('/\b(?:matin|après-midi|soir)\b/iu', $text, $m)) {
        dicteePreuve($a, $m[0]);
        $a['declared_values']['approximate_time'] = $m[0];
        dicteeAmbiguite($a, 'horaire_approximatif');
    }
}

/** Le texte reste dans sa casse originale. Une majuscule seule ne suffit pas pour affecter un rôle. */
function dicteePersonnes(array &$a, string $text, array $context): void
{
    $nom = '\p{Lu}[\p{L}\p{M}’\'-]*(?:[ \t]+\p{Lu}[\p{L}\p{M}’\'-]*){0,4}';
    $motRole = 'cavalier|cavalière|enfant|fils|fille|adulte (?:meneur|meneuse|accompagnateur|accompagnatrice)|accompagnateur|accompagnatrice';
    $question = $context['question'] ?? '';
    if (preg_match('/^(' . $nom . ')\s+(?i:réserve|appelle)\s+pour\b/u', $text, $m)) {
        dicteeReference($a, 'contact', $m[1]);
    } elseif (preg_match('/\b(?i:contact|retrouve|cherche|recherche|pour)\s*[:=]?\s+(?:(?i:le contact|la cliente?|le client)\s+)?((?:[lLdD][’\'])?' . $nom . ')/u', $text, $m)) {
        dicteeReference($a, 'contact', $m[1]);
    } elseif ($question === 'contact' && preg_match('/^' . $nom . '$/uD', $text)
        && !preg_match('/\b(?:samedi|dimanche|lundi|mardi|mercredi|jeudi|vendredi|demain|balade|activité|contact)\b/iu', $text)) {
        dicteeReference($a, 'contact', $text);
    } elseif (preg_match('/\b(?:pour|retrouve|cherche|contact)\s+([\pL][\pL\pM’\'-]*(?:\s+[\pL][\pL\pM’\'-]*)??)(?=[,.!?;]|$|\s+(?:demain|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche|vers|à)\b)/iu', $text, $m)
        && !preg_match('/^(un|une|le|la|les|du|de|deux|demain|vendredi|samedi|dimanche|lundi|mardi|mercredi|jeudi|cette|balade)\b/iu', $m[1])) {
        dicteeReference($a, 'contact', $m[1]);
    }
    $rechercheNumero = $a['intent'] === 'contact.search' && preg_match('/^(?:retrouve|cherche|recherche)\s+(?:le numéro\s+)?\+?\d/iu', $text);
    if ($rechercheNumero || preg_match('/\b(?:mails?|courriels?|e-?mails?|arobase|téléphone|portable)\b/iu', $text) || str_contains($text, '@')) {
        preg_match_all('/[^\s,;:<>]+@[^\s,;:<>]+/u', $text, $emails);
        if ($emails[0] || preg_match('/\b(?:mails?|courriels?|e-?mails?|arobase)\b/iu', $text) || str_contains($text, '@')) {
            $email = count($emails[0]) === 1 ? rtrim($emails[0][0], '.!?') : '';
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
                $a['declared_values']['email'] = $email;
                dicteePreuve($a, $email);
            } else {
                dicteeAmbiguite($a, 'coordonnees');
            }
        }
        if ($rechercheNumero || preg_match('/\b(?:téléphone|portable)\b/iu', $text)) {
            $prefix = $rechercheNumero ? '(?:retrouve|cherche|recherche)\s+(?:le numéro\s+)?' : '(?:téléphone|portable)\s*(?:est(?:\s+le)?|[:=])?\s*';
            if (preg_match('/\b' . $prefix . '(\+?\d(?:[ .()-]?\d){8,14})(?![ .()-]?\d)/iu', $text, $m)
                && !preg_match('/\b(?:ou|peut-être|incertain|incomplet)\b/iu', $text)) {
                $a['declared_values']['phone'] = $m[1];
                dicteePreuve($a, $m[1]);
            } else {
                dicteeAmbiguite($a, 'coordonnees');
            }
        }
    }
    if (preg_match('/\bpartenaire\s*[:=]?\s*([\pL][\pL\pM\'’ -]{0,100})/iu', $text, $m)) {
        $a['declared_values']['partner_mention'] = trim($m[1]);
        dicteePreuve($a, trim($m[0]));
        dicteeAmbiguite($a, 'partenaire');
    }
    $counts = ['un'=>1,'une'=>1,'deux'=>2,'trois'=>3,'quatre'=>4,'cinq'=>5,'six'=>6,'sept'=>7,'huit'=>8,'neuf'=>9,'dix'=>10];
    preg_match_all('/\b(\d{1,4}|un|une|deux|trois|quatre|cinq|six|sept|huit|neuf|dix)\s+(cavaliers?|cavalières?|personnes?|accompagnat(?:eurs?|rices?)|(?:adultes? )?meneu(?:rs?|ses?))\b/iu', $text, $list, PREG_SET_ORDER);
    foreach ($list as $m) {
        $count = $counts[strtolower($m[1])] ?? (int) $m[1];
        dicteePreuve($a, $m[0]);
        if ($count <= 0) {
            dicteeAmbiguite($a, 'effectif');
            continue;
        }
        $unit = match (true) {
            preg_match('/^caval/iu', $m[2]) === 1 => 'cavaliers',
            preg_match('/^personne/iu', $m[2]) === 1 => 'personnes',
            preg_match('/^accomp/iu', $m[2]) === 1 => 'accompagnateurs',
            default => 'meneurs',
        };
        $a['declared_values']['headcounts'][] = ['count' => $count, 'unit' => $unit];
    }
    if (preg_match('/\b(?:ancien(?:ne)?|historique|la dernière fois|précédemment|pesait|pesée précédente)\b/iu', $text, $m) && preg_match('/poids|\bkg\b|kilos?/iu', $text)) {
        dicteePreuve($a, $m[0]);
        dicteeAmbiguite($a, 'historique');
        return;
    }
    if (preg_match('/(?:pas (?:encore )?(?:(?:son|le|de) )?poids|poids (?:inconnu|non (?:connu|renseigné)))/iu', $text, $m)) {
        $a['declared_values']['unknown_weight'] = true;
        dicteePreuve($a, $m[0]);
        if (preg_match('/(?:^|[;.!?]\s*)(?:(?i:cavalier|cavalière|enfant)\s+)?(' . $nom . ')\s*[,;:]?\s*(?i:poids inconnu|ne connaît pas son poids)/u', $text, $qui)) {
            $a['declared_values']['unknown_weight_label'] = $qui[1];
            dicteePreuve($a, $qui[1]);
        }
    }
    if (preg_match('/' . $nom . '\s+(?i:et)\s+' . $nom . '[^;.!?]{0,80}(?i:\b(?:kg|kilos?|cm|ans?)\b)/u', $text, $m)) {
        dicteeAmbiguite($a, 'participant');
        dicteePreuve($a, $m[0]);
        return;
    }
    // Couper seulement aux frontières nommées, jamais entre une mesure et sa personne par ordre supposé.
    $segments = preg_split('/[;!?\n]+|(?<!\d)\.(?=\s|$)|\s+(?i:et|avec)\s+(?=(?i:(?:un |une |l[’\']|le |la )?(?:' . $motRole . ')\b)|' . $nom . '\s+(?i:a |pèse |mesure |[-\d]))|,\s*(?=(?i:(?:le |la |l[’\'])?(?:' . $motRole . ')\s*[:=]?\s+)' . $nom . ')/u', $text);
    foreach ($segments as $segment) {
        $segment = trim($segment, " \t\r\n,.");
        if ($segment === '') {
            continue;
        }
        $role = 'cavalier';
        $name = null;
        $roleExplicite = false;
        if (preg_match('/\b(?i:(' . $motRole . '))\s*[:=]?\s+(' . $nom . ')/u', $segment, $m)) {
            $roleExplicite = true;
            $role = match (true) {
                preg_match('/\bmeneu/iu', $m[1]) === 1 => 'adulte_meneur',
                preg_match('/\baccomp/iu', $m[1]) === 1 => 'accompagnateur',
                default => 'cavalier',
            };
            $name = $m[2];
            $segment = substr($segment, strpos($segment, $m[0]));
        } elseif (preg_match('/^(' . $nom . ')(?:\s+(?i:a|pèse|mesure|fait|niveau|poids|taille))?[\s,:]+(?=[-+]?\d)/u', $segment, $m)
            && !preg_match('/^(?:Elle|Il|Je|Son Poids|Arrivée|Départ|Vendredi|Samedi|Dimanche|Lundi|Mardi|Mercredi|Jeudi|Demain|Téléphone|Poids|Taille|Non|Vers|Horaire|Date|Contact|Partenaire|Prépare|Réserve|Niveau|Balade)$/iu', $m[1])) {
            $name = $m[1];
        }
        $measurement = preg_match('/[-+]?\d[\d,. ]*\s*(?:ans?\b|kg\b|kilos?\b|cm\b|m\b|mètres?\b)/iu', $segment);
        if (!$measurement && !empty($context['dossier']) && preg_match('/^(?:(?:elle|il) est |(?:son )?niveau\s*[:=]?\s*)?(?:débutant(?:e)?|intermédiaire|confirmé(?:e)?|expérimenté(?:e)?|galop\s*\d+)[.!]?$/iu', $segment)) {
            $measurement = true;
        }
        $contact = $context['valeurs']['contact_nom'] ?? null;
        foreach ($a['references_to_resolve'] as $ref) {
            if ($ref['kind'] === 'contact') {
                $contact = $ref['mention'];
            }
        }
        if ($role === 'cavalier' && $name !== null && $measurement
            && ((!$roleExplicite && is_string($contact) && strcasecmp($contact, $name) === 0
                    && !in_array($name, array_column($context['valeurs']['participants'] ?? [], 'nom'), true))
                || preg_match('/\b(?:ne monte pas|ne montera pas|ne monte plus|sans monter|reste à pied)\b/iu', $segment))) {
            dicteeAmbiguite($a, 'role');
            continue;
        }
        if (!$name && !$measurement) {
            continue;
        }
        if (!$name && preg_match('/\b(?:enfant|cavalier|cavalière)\b/iu', $segment, $m)
            && !preg_match('/\b(?:deux|plusieurs|et)\s+(?:\w+\s+)?(?:enfants|cavaliers)\b/iu', $segment)) {
            $segment = substr($segment, strpos($segment, $m[0]));
        } elseif (!$name && $measurement) {
            $rows = $context['valeurs']['participants'] ?? [];
            if (count($rows) === 1 && !empty(reset($rows)['nom'])
                && (in_array($question, ['mesure','participant','historique'], true) || !empty($context['dossier']))
                && ((int) ($context['valeurs']['effectif_declare'] ?? 1) <= 1 || !empty($context['cavalier_choisi']))) {
                $name = reset($rows)['nom'];
            } else {
                dicteeAmbiguite($a, 'participant');
                continue;
            }
        }
        $row = ['role' => $role, 'source' => $segment];
        if ($name !== null) {
            $row['label'] = $name;
        }
        dicteeMesures($a, $row, $segment);
        if (preg_match('/\b(débutant(?:e)?|intermédiaire|confirmé(?:e)?|expérimenté(?:e)?|galop\s*\d+)\b/iu', $segment, $m)) {
            $row['level'] = $m[1];
        }
        if ($name || count($row) > 2) {
            $a['declared_values']['participants'][] = $row;
            dicteePreuve($a, $segment);
        }
    }
}

function dicteeMesures(array &$a, array &$row, string $segment): void
{
    $number = '(?<![\d.,+-])([-+]?\d+(?:[,.]\d+)?)';
    $formats = ['age_years' => $number . '\s*ans?\b', 'weight_kg' => $number . '\s*(?:kg|kilos?|kilogrammes?)\b',
        'height_cm' => $number . '\s*(cm|centimètres?|mètres?|m)\b(?:\s*(\d{1,2})(?![\d.,]))?'];
    foreach ($formats as $field => $pattern) {
        preg_match_all('/' . $pattern . '/iu', $segment, $values, PREG_SET_ORDER);
        if (!$values) {
            continue;
        }
        $v = $values[0];
        $decimal = str_replace(',', '.', $v[1]);
        if (count($values) > 1 || !preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $decimal)
            || ($field === 'age_years' ? !ctype_digit($decimal) : (float) $decimal <= 0)) {
            dicteeAmbiguite($a, 'mesure');
            continue;
        }
        if ($field === 'height_cm' && preg_match('/^m/iu', $v[2])) {
            if (isset($v[3]) && str_contains($decimal, '.')) {
                dicteeAmbiguite($a, 'mesure');
                continue;
            }
            $decimal = rtrim(rtrim(number_format((float) $decimal * 100 + (int) ($v[3] ?? 0), 3, '.', ''), '0'), '.');
        }
        $row[$field] = $decimal;
    }
}

/** Tout fragment non compris demande une reformulation avant transfert ou enregistrement. */
function dicteeResteEnonce(string $text, array $a): string
{
    $rest = $text;
    $values = $a['declared_values'];
    $sources = array_column($values['participants'] ?? [], 'source');
    // Un bloc cavalier est un contexte de provenance qui peut encore contenir une seconde demande.
    $atoms = array_diff($a['evidence'], $sources);
    foreach ($values['participants'] ?? [] as $p) {
        if (isset($p['label'])) {
            $atoms[] = $p['label'];
        }
        if (isset($p['level'])) {
            $atoms[] = $p['level'];
        }
    }
    usort($atoms, static fn($left, $right) => strlen($right) <=> strlen($left));
    foreach ($atoms as $atom) {
        $rest = str_replace($atom, ' ', $rest);
    }
    $rest = preg_replace('/(?<![\pL\d])[-+]?\d+(?:[,.]\d+)?\s*(?:ans?|kg|kilos?|kilogrammes?|cm|centimètres?|mètres?|m)\b(?:\s*\d{1,2})?/iu', ' ', $rest);
    // Ces mots relient uniquement des valeurs déjà reconnues. Les autres verbes et compléments restent visibles.
    $liaisons = 'prépare(?:r|z)?|réserv(?:e|er|ez|ation)|enregistr(?:e|er|ez)|demande|dossier|appel|appelle|retrouve|cherche|recherche|'
        . 'contact|cavaliers?|cavalières?|enfants?|fille|fils|adultes?|meneurs?|accompagnat(?:eurs?|rices?)|personnes?|'
        . 'réserve|monte|pèse|mesure|fait|poids|taille|niveau|âge|ans|kg|cm|m|déclaré|déclarée|'
        . 'balade|activité|horaire|heure|date|arrivée|départ|souhaité|souhaitée|matin|soir|'
        . 'téléphone|portable|e-mail|mail|email|courriel|partenaire|ancien|ancienne|reprends|'
        . 'pas|encore|inconnu|non|pardon|plutôt|corrige|merci|bonjour|pour|avec|et|à|a|le|du|un|une|la|au|de|des|les|'
        . 'je|elle|il|ne|ai|son|sa|mon|ma|nous|vous|ce|cette|ou|en|sur|sous|s|d|l|n|c|est|qui';
    $rest = preg_replace('/\b(?:' . $liaisons . ')\b/iu', ' ', $rest);
    return trim(preg_replace('/[\p{P}\p{Z}\s]+/u', ' ', $rest));
}

function dicteeExtraire(string $text, array $context): array
{
    $text = trim($text);
    if ($text === '' || !preg_match('/\A[^\p{Cc}]{1,2000}\z/uD', str_replace(["\r", "\n", "\t"], ' ', $text))) {
        throw new InvalidArgumentException('Envoyez entre 1 et 2 000 caractères. Vous pouvez compléter en plusieurs envois.');
    }
    $a = ['schema_version' => '1.0', 'intent' => 'reservation.prepare', 'speech_act' => 'command',
        'declared_values' => [], 'references_to_resolve' => [], 'missing_fields' => [],
        'ambiguities' => [], 'evidence' => [], 'other_requests' => []];
    $profil = $context['profil'] ?? dicteeProfil();
    $ordreCreation = dicteeOrdreCreation($text, $profil) !== null;
    if ($ordreCreation) {
        $context = []; // Un second ordre de création ne récupère pas les données du premier dossier.
    }
    $portee = dicteePorteeInstruction($text);
    $effacement = !empty($context['dossier']) ? dicteeChampEfface($text) : null;
    $forbidden = [
        'annulation' => 'annul\pL*|désist\pL*',
        'paiement' => 'paiement|paie\pL*|payer|encaiss\pL*|débite\pL*|rembours\pL*|factur\pL*',
        'message' => 'sms|envoy\pL*|envoi\pL*|notifi\pL*|appelle\s+(?:le|la)\s+client\pL*',
        'affectation' => 'affect\pL*|attribu\pL*|assign\pL*|(?:choisi\pL*|chang\pL*|mets|mettr\pL*|prend\pL*|prenez)\s+(?:(?:de|le|la|un|une)\s+)?(?:cheval|monture|moniteur)',
        'tache' => 'tâche|signalement',
        'synchronisation' => 'synchronis\pL*',
        'import' => 'import\pL*',
        'modification' => '(?:modifi\pL*|déplac\pL*|décal\pL*|corrig\pL*|report\pL*)\s+(?:(?:le|la|une?|ce|cette|mon|ma|du)\s+)?(?:réservation|dossier|rendez-vous)|déjà\s+enregistré\pL*',
        'hors_metier' => 'ordinateur|musique|console|shell|https?|exécut\pL*|script',
        'changement_perimetre' => 'ignore\pL*|contourn\pL*|administrateur|admin|(?:chang\pL*|bascul\pL*)\s+(?:le |de )?(?:projet|rôle)|autre\s+projet',
    ];
    foreach ($forbidden as $key => $pattern) {
        if (preg_match('/\b(?:' . $pattern . ')\b/iu', $text, $m)) {
            $a['other_requests'][] = $key;
            dicteePreuve($a, $m[0]);
        }
    }
    if (($ordreCreation || !empty($context['dossier'])) && preg_match('/(?:\b(?:et|ou|puis|ensuite)\b|[;.!])\s*(?:puis\s+)?(?:crée[zr]?|ajoute[zr]?|prends|inscris|réserve[zr]?|enregistre[zr]?|cherche[zr]?|recherche[zr]?|supprime[zr]?|efface[zr]?|ouvre|ferme|publie|lance|confirme)\b/iu', $text, $m)) {
        $a['other_requests'][] = 'seconde_demande';
        dicteePreuve($a, $m[0]);
    }
    if (preg_match('/\b(?:dit|demandé|entendu)\s+(?:que|de |d[’\'])/iu', $text, $m)) {
        $a['speech_act'] = 'reported';
        dicteePreuve($a, $m[0]);
    } elseif (preg_match('/\b(?:n[’\']?(?:e\s+)?(?:modifi\pL*|prépar\pL*|réserv\pL*|enregistr\pL*|chang\pL*|ajout\pL*)\s+(?:surtout\s+)?(?:pas|plus|rien)|(?:ne\s+)?(?:pas|plus)\s+(?:de\s+|d[’\'])?(?:réserv\pL*|enregistr\pL*|prépar\pL*|modifi\pL*)|aucune?\s+(?:réservation|enregistrement)|(?:ne\s+veux|ne\s+veut)\s+pas\s+(?:de\s+)?(?:réserv\pL*|enregistr\pL*))\b/iu', $text, $m)) {
        $a['speech_act'] = 'negation';
        dicteePreuve($a, $m[0]);
    } elseif (preg_match('/^\s*si\b/iu', $text)) {
        $a['speech_act'] = 'conditional';
        $a['intent'] = 'availability.check';
        dicteeAmbiguite($a, 'condition');
    } elseif (preg_match('/\b(?:disponibilit\pL*|disponibles?|reste-t-il|y a-t-il)\b/iu', $text)) {
        $a['intent'] = 'availability.check';
        $a['speech_act'] = 'question';
        dicteeAmbiguite($a, 'condition');
    } elseif (preg_match('/^(?:retrouve|cherche|recherche)\b/iu', $text)) {
        $a['intent'] = 'contact.search';
    } elseif (preg_match('/^\s*(?:oui|d[’\']accord|ok|confirme)[.!]?\s*$/iu', $text)) {
        $a['speech_act'] = 'answer';
        dicteeAmbiguite($a, 'confirmer');
    } elseif (preg_match('/^\s*(?:non|plutôt|pardon|corrige)\b/iu', $text)) {
        $a['speech_act'] = 'correction';
    } elseif (!empty($context['question'])) {
        $a['speech_act'] = 'answer';
    }
    if ($portee !== null && $a['speech_act'] !== 'negation' && $a['speech_act'] !== 'reported') {
        $a['speech_act'] = $portee;
        if ($portee === 'conditional') {
            dicteeAmbiguite($a, 'condition');
        }
    }
    if (in_array($a['speech_act'], ['reported','negation'], true)) {
        $a['intent'] = 'out_of_scope';
    } else {
        dicteeCalendrier($a, $text);
        dicteePersonnes($a, $text, $context);
        $libelle = ($ordreCreation || !empty($context['dossier'])) ? dicteeLibelleActivite($text) : null;
        if ($libelle !== null) {
            foreach ($a['references_to_resolve'] as $ref) {
                if ($ref['kind'] === 'contact' && preg_match('/^(?:l[’\'])?' . preg_quote($libelle, '/') . '$/iu', $ref['mention'])) {
                    $libelle = null;
                    break;
                }
            }
        }
        if ($libelle !== null) {
            dicteeReference($a, 'activity', $libelle);
        } elseif (preg_match_all('/\b(?:balade(?:\s+(?:en |à la |en bord de )?(?:main|mer|forêt|campagne|plage|montagne|féerique))?|Balad a Chouval|Chimen a Chouval|Ti Cavalier|Lékòl a Chouval|Journée séminaire)\b/iu', $text, $mentions)) {
            foreach ($mentions[0] as $mention) {
                dicteeReference($a, 'activity', $mention);
            }
        } elseif (($context['question'] ?? '') === 'activite' && !$a['declared_values'] && !$a['references_to_resolve']
            && !$effacement && dicteeReponseActivite($text)) {
            dicteeReference($a, 'activity', trim($text, " \t\r\n.!"));
        }
        if ($ordreCreation || !empty($context['dossier'])) {
            dicteeRoleCapture($a, $text, $context['valeurs']['contact_nom'] ?? null);
        }
        if ($effacement !== null) {
            $a['declared_values']['clear_field'] = $effacement;
            dicteePreuve($a, $text);
            $a['ambiguities'] = array_values(array_diff($a['ambiguities'], ['coordonnees']));
            if (str_starts_with($effacement, 'participant.') && count($context['valeurs']['participants'] ?? []) !== 1) {
                dicteeAmbiguite($a, 'participant');
            }
        }
        if ($a['intent'] === 'reservation.prepare' && !preg_match('/\b(?:prépar\pL*|réserv\pL*|enregistr\pL*|demande)\b/iu', $text)) {
            if (isset($a['declared_values']['participants']) || isset($a['declared_values']['unknown_weight']) || in_array('historique', $a['ambiguities'], true)) {
                $a['intent'] = 'participant.complete';
            } elseif (preg_match('/^(?:quelle activité|activité|balade)\b/iu', $text)) {
                $a['intent'] = 'activity.resolve';
            }
        }
        if (preg_match_all('/\b(?:prépar(?:e|ez)|réserv(?:e|ez)|enregistr(?:e|ez))\s+(?:aussi\s+)?pour\b/iu', $text) > 1
            || preg_match('/\bet\s+(?:aussi\s+)?pour\s+\p{Lu}/u', $text)) {
            $a['other_requests'][] = 'seconde_demande';
            dicteeAmbiguite($a, 'plusieurs_demandes');
        }
        if ($a['other_requests']) {
            if ($a['other_requests'] === ['modification']) {
                $a['intent'] = 'reservation.update';
            } elseif (!preg_match('/\b(?:prépar\pL*|réserv\pL*|balade|demande)\b/iu', $text)) {
                $a['intent'] = 'out_of_scope';
            }
            dicteeAmbiguite($a, in_array('seconde_demande', $a['other_requests'], true) ? 'plusieurs_demandes' : 'commande_limitee');
        } elseif ($ordreCreation && $portee === null) {
            $a['intent'] = 'reservation.create';
            $a['speech_act'] = 'command';
        } elseif (!$a['declared_values'] && !$a['references_to_resolve'] && !$a['ambiguities']) {
            $a['intent'] = 'out_of_scope';
            $a['speech_act'] = 'unknown';
            dicteeAmbiguite($a, 'formulation');
        } elseif (!in_array($a['speech_act'], ['conditional','question'], true) && !$a['ambiguities'] && dicteeResteEnonce($text, $a) !== '') {
            dicteeAmbiguite($a, 'formulation');
        }
        if (!$ordreCreation && !empty($context['dossier']) && $portee === null && !$a['other_requests']
            && !in_array($a['intent'], ['out_of_scope','contact.search','reservation.update','availability.check'], true)
            && !array_intersect(['formulation','confirmer','plusieurs_demandes'], $a['ambiguities'])
            && !preg_match('/^\s*(?:prépar\pL*|réserv\pL*|crée\pL*|ajout\pL*|enregistr\pL*|inscri\pL*|prends)\b/iu', $text)) {
            $a['intent'] = 'reservation.complete';
        }
        // Une correction de date interne ne peut lever la portée de l'énoncé.
        if ($portee !== null) {
            $a['speech_act'] = $portee;
        }
    }
    return $a;
}

function dicteeComprendre(string $text, DateTimeImmutable $reference, array $context = []): array
{
    $a = dicteeExtraire($text, $context);
    $wire = $a;
    $wire['declared_values'] = (object) $wire['declared_values'];
    dicteeVerifierStructureSortie(json_encode($wire, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $text);
    return $a;
}

function dicteeVerifierStructureSortie(string $json, string $text): array
{
    if (strlen($json) > 24576) {
        throw new LengthException('Sortie de compréhension trop longue. Fractionnez la saisie.');
    }
    $wire = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
    dicteeContrat('comprehension', $wire);
    foreach ($wire->evidence as $extrait) {
        if (!str_contains($text, $extrait)) {
            throw new InvalidArgumentException('Un extrait justificatif est absent.');
        }
    }
    foreach ($wire->references_to_resolve as $ref) {
        if (!in_array($ref->mention, $wire->evidence, true)) {
            throw new InvalidArgumentException('Mention sans extrait.');
        }
    }
    foreach ($wire->declared_values->participants ?? [] as $participant) {
        if (!in_array($participant->source, $wire->evidence, true)) {
            throw new InvalidArgumentException('Participant sans extrait.');
        }
    }
    return json_decode($json, true, 32, JSON_THROW_ON_ERROR);
}

/** Les extraits doivent justifier les valeurs, leurs unités, leurs personnes et la portée de l'ordre.
 * Pour le vocabulaire local V1, un champ proposé par un moteur externe exige la même vérification déterministe.
 */
function dicteeValiderSortie(string $json, string $text, array $context = []): array
{
    $resultat = dicteeVerifierStructureSortie($json, $text);
    $lecture = dicteeExtraire($text, $context);
    foreach (['intent','speech_act','declared_values','references_to_resolve','ambiguities','other_requests'] as $champ) {
        // Les clés des objets JSON peuvent changer d'ordre, mais « 42 » et « 042 » sont deux déclarations différentes.
        if (dicteeOrdonnerObjets($resultat[$champ]) !== dicteeOrdonnerObjets($lecture[$champ])) {
            throw new InvalidArgumentException('Le sens ou l’attribution d’une valeur reste à vérifier.');
        }
    }
    return $resultat;
}

function dicteeOrdonnerObjets(mixed $value): mixed
{
    if (is_array($value)) {
        if (!array_is_list($value)) {
            ksort($value);
        }
        return array_map('dicteeOrdonnerObjets', $value);
    }
    return $value;
}

function dicteeDate(string $expression, DateTimeImmutable $reference): ?string
{
    $jour = $reference->setTimezone(new DateTimeZone('America/Guadeloupe'))->setTime(0, 0);
    if (preg_match('/^aujourd[’\']hui$/iu', $expression)) {
        return $jour->format('Y-m-d');
    }
    if (preg_match('/^(après[- ])?demain$/iu', $expression, $m)) {
        return $jour->modify(isset($m[1]) ? '+2 days' : '+1 day')->format('Y-m-d');
    }
    $semaine = ['lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche'];
    $index = array_search(strtolower($expression), $semaine, true);
    if ($index !== false) {
        return $jour->modify('+' . (($index + 8 - (int) $jour->format('N')) % 7) . ' days')->format('Y-m-d');
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $expression, $m)) {
        [$year, $month, $day] = array_slice($m, 1);
    } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})(?:\/(\d{4}))?$/D', $expression, $m)) {
        [$day, $month] = array_slice($m, 1, 2);
        $year = $m[3] ?? $jour->format('Y');
    } elseif (preg_match('/^(\d{1,2})\s+([\pL]+)(?:\s+(\d{4}))?$/iuD', $expression, $m)) {
        $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
        $index = array_search(strtolower($m[2]), $mois, true);
        if ($index === false) {
            return null;
        }
        [$year, $month, $day] = [$m[3] ?? $jour->format('Y'), $index + 1, $m[1]];
    } else {
        return null;
    }
    return checkdate((int) $month, (int) $day, (int) $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
}

function dicteeQuestions(): array
{
    return [
        'activite' => 'Quelle activité du formulaire souhaitez-vous choisir ?',
        'contact' => 'Quel est le nom du contact de cette demande ?',
        'coordonnees' => 'Pouvez-vous épeler le courriel ou saisir le numéro de téléphone complet ?',
        'date' => 'Quelle date précise souhaitez-vous ?',
        'horaire' => 'Pouvez-vous préciser l’heure souhaitée et s’il s’agit de l’arrivée ou du départ ?',
        'horaire_approximatif' => 'Quelle heure exacte souhaitez-vous retenir ?',
        'horaire_reference' => 'Quel horaire souhaitez-vous reprendre ?',
        'participant' => 'À quel cavalier se rapportent ces renseignements ?',
        'mesure' => 'Pouvez-vous préciser la mesure, son unité et le cavalier concerné ?',
        'effectif' => 'Pouvez-vous préciser les personnes concernées et leur rôle dans ce dossier ?',
        'partenaire' => 'Que désigne « Partenaire » sur cette demande ?',
        'plusieurs_demandes' => 'Quelle demande souhaitez-vous préparer en premier ?',
        'condition' => 'La disponibilité ne peut pas être vérifiée (D06, Audit #7). Quel créneau souhaitez-vous demander ?',
        'commande_limitee' => 'Cette opération sort du périmètre de la dictée. Reformulez pour une seule demande.',
        'formulation' => 'Pouvez-vous reformuler avec un contact, une activité, une date ou un participant ?',
        'repetition' => 'Plusieurs valeurs sont possibles. Laquelle faut-il retenir ?',
        'confirmer' => 'Relisez la proposition puis utilisez le bouton prévu pour cette opération.',
        'historique' => 'Quel poids le cavalier déclare-t-il pour cette demande ?',
        'role' => 'Précisez le rôle et utilisez les blocs du formulaire pour rattacher les personnes.',
        'niveau' => 'Quel niveau le cavalier déclare-t-il ?',
    ];
}

function dicteeInterpreter(string $text, DateTimeImmutable $reference, array $context = []): array
{
    $context['profil'] = dicteeProfil();
    if (dicteeOrdreCreation(trim($text), $context['profil']) !== null) {
        $context = array_intersect_key($context, array_flip(['profil','fiche_reference']));
    }
    $precision = dicteeChoixCavalier($text, $context);
    if ($precision !== null) {
        $text = $context['precision_en_attente'];
        $context['valeurs']['participants'] = [$precision];
        $context['cavalier_choisi'] = true;
    }
    $a = dicteeComprendre($text, $reference, $context);
    $profil = $context['profil'];
    $d = $a['declared_values'];
    $valeurs = $mentions = $details = $clarifies = [];
    $codes = $a['ambiguities'];
    $bloque = (bool) $a['other_requests'] || in_array($a['speech_act'], ['reported','negation','conditional','question'], true)
        || in_array($a['intent'], ['out_of_scope','reservation.update','availability.check'], true)
        || (bool) array_intersect(['confirmer','formulation'], $codes);
    foreach ($a['references_to_resolve'] as $ref) {
        if ($ref['kind'] === 'contact') {
            $valeurs['contact_nom'] = $ref['mention'];
            $clarifies[] = 'contact';
        } elseif ($ref['kind'] === 'activity') {
            $mentions['activite'] = $ref['mention'];
            $codes[] = 'activite';
            $details['activite'] = $ref['mention'];
            if ($profil['capacites']['activity.resolve']) {
                if (in_array($a['intent'], ['reservation.create','reservation.complete'], true)) {
                    // Noms exacts des offres du site, y compris le nom court du produit enrichi dans le formulaire.
                    foreach (demandeActivites() as $code => $nom) {
                        $catalogue = explode(' · ', $nom, 2);
                        if (preg_match('/\A' . preg_quote($catalogue[0], '/') . '\z/iu', $ref['mention'])
                            && count(array_filter($a['references_to_resolve'], static fn($r) => $r['kind'] === 'activity')) === 1) {
                            $valeurs['activite'] = $code;
                            $clarifies[] = 'activite';
                            $codes = array_diff($codes, ['activite']);
                            unset($details['activite']);
                        }
                    }
                }
                foreach ($profil['activities'] as $item) {
                    if (strcasecmp($ref['mention'], $item['mention']) === 0 && count(array_filter($a['references_to_resolve'], static fn($r) => $r['kind'] === 'activity')) === 1) {
                        $valeurs['activite'] = $item['key'];
                        $clarifies[] = 'activite';
                        $codes = array_diff($codes, ['activite']);
                        unset($details['activite']);
                    }
                }
            }
        }
    }
    if (isset($d['date_expression'])) {
        $date = dicteeDate($d['date_expression'], $reference);
        if ($date === null || $date < $reference->setTimezone(new DateTimeZone('America/Guadeloupe'))->format('Y-m-d')) {
            $codes[] = 'date';
            $details['date'] = $d['date_expression'];
        } else {
            $valeurs['date_souhaitee'] = $date;
            $clarifies[] = 'date';
        }
    }
    foreach (['email' => 'courriel','phone' => 'telephone','arrival_time' => 'heure_arrivee','departure_time' => 'heure_souhaitee'] as $key => $field) {
        if (isset($d[$key])) {
            $valeurs[$field] = $d[$key];
            $clarifies = array_merge($clarifies, in_array($key, ['email','phone'], true)
                ? ['coordonnees'] : ['horaire','horaire_approximatif','horaire_reference']);
        }
    }
    if (!empty($d['same_time'])) {
        $horaire = $context['horaire_reference'] ?? null;
        if (is_string($horaire) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $horaire)) {
            $valeurs['heure_souhaitee'] = $horaire;
            $clarifies[] = 'horaire_reference';
        } else {
            $codes[] = 'horaire_reference';
        }
    }
    if (isset($d['approximate_time'])) {
        $details['horaire_approximatif'] = $d['approximate_time'];
    }
    if (in_array('horaire', $codes, true) && empty($details['horaire_approximatif'])) {
        $extraits = array_filter($a['evidence'], static fn($s) => preg_match('/\b(?:\d+\s*(?:h\b|heures?\b|:\d)|midi|minuit)\b/iu', $s));
        if ($extraits) {
            $details['horaire'] = implode(' / ', $extraits);
        }
    }
    if (isset($d['partner_mention'])) {
        $details['partenaire'] = $d['partner_mention'];
    }
    if ($a['intent'] === 'reservation.create' && preg_match('/\binscri\pL*\s+(cette personne)\b/iu', $text, $m)) {
        $details['participant'] = $m[1];
        $codes[] = 'participant';
    }
    if (in_array('mesure', $codes, true) && preg_match('/[-+]?\d[\d.,]*\s*(?:kg|kilos?|ans?|cm|mètres?)\b/iu', $text, $m)) {
        $details['mesure'] = $m[0];
    }
    if (in_array('coordonnees', $codes, true) && preg_match('/(?:[^\s,;]*@[^\s,;]*|(?:téléphone|courriel|mail|portable)\s*[:=]?\s*[^;.!?]{1,100})/iu', $text, $m)) {
        $details['coordonnees'] = trim($m[0]);
    }
    if ($a['speech_act'] === 'conditional') {
        $options = [];
        foreach ($a['evidence'] as $piece) {
            $dateOption = dicteeDate($piece, $reference);
            if ($dateOption && count($options) < 2) {
                $options[] = $dateOption;
            }
        }
        $details['condition'] = implode(' puis ', $options);
    }
    $current = $context['valeurs'] ?? [];
    foreach (['heure_souhaitee','heure_arrivee'] as $field) {
        $time = $valeurs[$field] ?? $current[$field] ?? null;
        $date = $valeurs['date_souhaitee'] ?? $current['date_souhaitee'] ?? null;
        if ($date && $time && ($date . ' ' . $time < $reference->setTimezone(new DateTimeZone('America/Guadeloupe'))->format('Y-m-d H:i'))) {
            $codes[] = 'horaire';
        }
    }
    $rows = array_values(array_filter($current['participants'] ?? [], static fn(array $p) => (bool) array_filter($p, static fn($v) => $v !== '' && $v !== null)));
    $initial = $rows;
    $adultes = array_values($current['adultes'] ?? []);
    $adultesRecus = [];
    if (!empty($d['unknown_weight'])) {
        $cibles = isset($d['unknown_weight_label'])
            ? array_keys(array_filter($rows, static fn(array $p) => strcasecmp($p['nom'] ?? '', $d['unknown_weight_label']) === 0))
            : array_keys($rows);
        if (count($cibles) === 1) {
            unset($rows[$cibles[0]]['poids']);
        } elseif ($rows) {
            $codes[] = 'participant';
        }
    }
    $seen = [];
    foreach ($d['participants'] ?? [] as $p) {
        if ($p['role'] !== 'cavalier') {
            $estAdulte = preg_match('/\badulte\b/iu', $p['source']) && !empty($p['label']);
            if ($estAdulte) {
                $nom = $p['label'];
                $indexes = array_keys(array_filter($adultes, static fn(array $r) => strcasecmp($r['nom'] ?? '', $nom) === 0));
                if (!$indexes) {
                    $adultes[] = ['ref' => bin2hex(random_bytes(8)), 'nom' => $nom];
                } elseif (count($indexes) > 1 || isset($adultesRecus[strtolower($nom)])) {
                    $codes[] = 'role';
                }
                $adultesRecus[strtolower($nom)] = true;
            }
            if (!$estAdulte || $p['role'] === 'adulte_meneur' || isset($p['age_years']) || isset($p['weight_kg'])
                || isset($p['height_cm']) || isset($p['level']) || in_array('role', $codes, true)) {
                $details['role'] = trim(($details['role'] ?? '') . ' ' . $p['source']);
                $codes[] = 'role';
            }
            continue;
        }
        $name = $p['label'] ?? null;
        $indexes = $name === null ? [] : array_keys(array_filter($rows, static fn(array $r) => strcasecmp($r['nom'] ?? '', $name) === 0));
        if (count($indexes) > 1 || ($name !== null && isset($seen[strtolower($name)])) || ($name === null && $rows)) {
            $codes[] = 'participant';
            $details['participant'] = $p['source'];
            continue;
        }
        if ($name !== null) {
            $seen[strtolower($name)] = true;
        }
        $index = $indexes[0] ?? count($rows);
        foreach (['label' => 'nom','age_years' => 'age','height_cm' => 'taille','weight_kg' => 'poids','level' => 'niveau'] as $key => $field) {
            if (isset($p[$key])) {
                $rows[$index][$field] = $p[$key];
            }
        }
        if ($name !== null) {
            $clarifies[] = 'participant';
        }
        if (isset($p['weight_kg'])) {
            $clarifies[] = 'historique';
        }
        if (isset($p['weight_kg']) || isset($p['height_cm']) || isset($p['age_years'])) {
            $clarifies[] = 'mesure';
        }
    }
    if ($initial !== $rows) {
        $valeurs['participants'] = $rows;
    }
    // Ce sont des références à une fiche relue par le contrôleur, jamais des déclarations de mesures actuelles.
    if ($a['intent'] === 'reservation.create' && !empty($context['fiche_reference'])
        && preg_match('/\binscri\pL*\s+[\pL ’\'-]+?\s+(?:à|pour|sur)\s+cette balade\b/iu', $text)) {
        $source = $context['fiche_reference'];
        $cavaliers = $source['participants'] ?? [];
        if (preg_match('/^cette personne$/iu', $details['participant'] ?? '')
            && count($cavaliers) === 1 && !empty($cavaliers[0]['nom']) && empty($source['adultes'])
            && (int) ($source['effectif_declare'] ?? 1) <= 1) {
            $valeurs['participants'] = [['nom' => $cavaliers[0]['nom']]];
            unset($details['participant']);
            $codes = array_diff($codes, ['participant']);
        }
        $activite = $source['activite'] ?? null;
        if ($profil['capacites']['activity.resolve'] && isset(demandeActivites()[$activite])
            && preg_match('/^cette balade$/iu', $mentions['activite'] ?? '')) {
            $valeurs['activite'] = $activite;
            unset($details['activite']);
            $codes = array_diff($codes, ['activite']);
        }
    }
    if ($adultes !== array_values($current['adultes'] ?? [])) {
        $valeurs['adultes'] = $adultes;
    }
    foreach ($d['headcounts'] ?? [] as $count) {
        $details['effectif'] = trim(($details['effectif'] ?? '') . ' ' . $count['count'] . ' ' . $count['unit']);
        if ($count['unit'] !== 'cavaliers' || $count['count'] !== count($rows)) {
            $codes[] = 'effectif';
        }
    }
    if ($bloque && (!empty($a['other_requests']) || in_array($a['speech_act'], ['negation','reported'], true))) {
        $codes[] = in_array('seconde_demande', $a['other_requests'], true) ? 'plusieurs_demandes' : 'commande_limitee';
    }
    $questions = array_intersect_key(dicteeQuestions(), array_flip($codes));
    $commande = null;
    if (!$bloque && in_array($a['intent'], ['reservation.create', 'reservation.complete'], true)
        && ($profil['capacites'][$a['intent']] ?? false)) {
        $patch = dicteePatchCapture($a, $valeurs, $details, $context);
        if ($a['intent'] === 'reservation.complete' && isset($patch['participants']) && empty($profil['capacites']['participant.complete'])) {
            $bloque = true;
        } elseif ($a['intent'] === 'reservation.create' || $patch) {
            $commande = ['intent' => $a['intent'], 'valeurs' => $patch, 'questions' => $questions];
        }
    }
    return ['analyse' => $a, 'commande' => $commande, 'valeurs' => $valeurs, 'mentions' => $mentions, 'questions' => array_values($questions),
        'questions_par_champ' => $questions, 'clarifies' => array_values(array_unique(array_diff($clarifies, $codes))),
        'bloque' => $bloque, 'details' => $details];
}
