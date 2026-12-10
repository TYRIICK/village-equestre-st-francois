<?php
declare(strict_types=1);

/** Un objet de réservation doit appartenir à l'ordre de l'opérateur, dans ce projet. */
function dicteeOrdreCreation(string $text, array $profil): ?string
{
    $verbs = $profil['creation_verbs'] ?? [];
    if (!$verbs || !preg_match('/^\s*(?:(?:bonjour|merci de|s[’\']il (?:te|vous) plaît)[, ]+\s*)*('
        . implode('|', array_map(static fn($v) => preg_quote($v, '/'), $verbs)) . ')\b(?:-moi)?\s*(.*)$/isu', $text, $m)) {
        return null;
    }
    $verb = $m[1];
    $rest = $m[2];
    $objet = '(?:(?:un|une|le|la)\s+)?(?:nouvel(?:le)?\s+)?(?:réservation|demande|dossier|rendez[- ]vous|rdv)\b';
    if (preg_match('/^inscri/iu', $verb)) {
        return preg_match('/\b(?:à|pour|sur)\s+(?:(?:cette|la|une|la prochaine)\s+)?(?:balade|réservation)\b/iu', $rest) ? $m[0] : null;
    }
    if (preg_match('/^pren/iu', $verb)) {
        return preg_match('/^(?:(?:un|le)\s+)?(?:rendez[- ]vous|rdv)\b/iu', $rest) ? $m[0] : null;
    }
    if (preg_match('/^réserv/iu', $verb) && preg_match('/^(?:pour\b|une?\s+balade\b|la\s+balade\b|demain\b|samedi\b)/iu', $rest)) {
        return $m[0];
    }
    return preg_match('/^' . $objet . '/iu', $rest) ? $m[0] : null;
}

/** Les qualificatifs de l'action priment sur une apparence d'impératif. */
function dicteePorteeInstruction(string $text): ?string
{
    if (preg_match('/\b(?:simul(?:e|ez|ation)|prévisualis\pL*|aperçu|sans\s+(?:l[’\'])?enregistrer|pour (?:voir|simuler))\b/iu', $text)) {
        return 'preview';
    }
    if (preg_match('/\b(?:finalement\s+non|ne\s+(?:le\s+)?fais\s+(?:rien|pas)|(?:ne\s+(?:l[’\']|la\s+|le\s+)?|n[’\'])(?:cré\pL*|inscri\pL*|prend\pL*|réserv\pL*|enregistr\pL*|ajout\pL*)\s+(?:surtout\s+)?(?:pas|rien|plus)|(?:ne\s+)?pas\s+(?:créer|ajouter|inscrire|prendre rendez-vous)|(?:crée|ajoute|inscris|réserve|enregistre)\s+pas)\b/iu', $text)) {
        return 'negation';
    }
    if (preg_match('/\b(?:il|elle|on)\s+(?:m[’\']a\s+dit|a\s+dit|dit|a\s+demandé)\b/iu', $text)) {
        return 'reported';
    }
    if (preg_match('/\b(?:si|au cas où|à condition|en supposant|supposons|imaginons)\b/iu', $text)) {
        return 'conditional';
    }
    if (preg_match('/^\s*(?:est-ce|peu[xt][-\s]|pou(?:vez|rrai[st])[-\s]|comment|pourquoi|faut-il|dois-je)\b/iu', $text)
        || preg_match('/^[^.!?;]*\?/u', $text)) {
        return 'question';
    }
    return null;
}

function dicteeChampEfface(string $text): ?string
{
    if (!preg_match('/^\s*(?:efface|retire|supprime)\s+(?:(?:le|la|son|sa|mon|ma)\s+|l[’\'])?(courriel|e-?mail|téléphone|numéro de téléphone|heure d[’\']arrivée|heure de départ|date|activité|poids|taille|âge|niveau)(?:\s+du (?:contact|dossier|cavalier))?[.!]?\s*$/iu', $text, $m)) {
        return null;
    }
    return match (true) {
        preg_match('/téléphone/iu', $m[1]) === 1 => 'telephone',
        preg_match('/arrivée/iu', $m[1]) === 1 => 'heure_arrivee',
        preg_match('/départ/iu', $m[1]) === 1 => 'heure_souhaitee',
        preg_match('/^date$/iu', $m[1]) === 1 => 'date_souhaitee',
        preg_match('/^activité$/iu', $m[1]) === 1 => 'activite',
        preg_match('/^poids$/iu', $m[1]) === 1 => 'participant.poids',
        preg_match('/^taille$/iu', $m[1]) === 1 => 'participant.taille',
        preg_match('/^âge$/iu', $m[1]) === 1 => 'participant.age',
        preg_match('/^niveau$/iu', $m[1]) === 1 => 'participant.niveau',
        default => 'courriel',
    };
}

function dicteeReponseActivite(string $text): bool
{
    $text = trim($text, " \t\r\n.!");
    foreach (demandeActivites() as $label) {
        if (preg_match('/^' . preg_quote(explode(' · ', $label, 2)[0], '/') . '$/iu', $text)) {
            return true;
        }
    }
    return preg_match('/^(?:(?:une?|la|le|du)\s+)?(?:balade|promenade|cours|stage|voltige|polo|dressage|randonnée|initiation|équitation|visite|attelage|saut|séminaire)\b[\pL\pM \t’\'-]{0,100}$/iuD', $text) === 1;
}

/** Complète la reconnaissance d'un libellé libre uniquement dans un contexte de capture. */
function dicteeLibelleActivite(string $text): ?string
{
    $fin = '(?=\s+(?:pour|demain|après[- ]demain|aujourd[’\']hui|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche|vers|à\s+\d|avec|téléphone|courriel)\b|[,;.!?\n]|$)';
    foreach ([
        '\bactivité\s*(?::|=|est|sera|souhaitée)?\s+(?:la\s+|le\s+|du\s+|de la\s+)?',
        '\bpour\s+(?:(?:une?|la|le|du|la prochaine)\s+|l[’\'])',
        '\bréservation\s+(?:pour de la |pour de l[’\']|de |d[’\'])',
        '\b(?:à|pour)\s+(?=cette balade\b)',
        '\b(?=balade\b)',
    ] as $prefix) {
        if (preg_match('/' . $prefix . '([\pL][\pL\pM \t’\'-]{0,120}?)' . $fin . '/iu', $text, $m)
            && !preg_match('/^(?:contact|cliente?|personne|cavalier|cavalière|enfant|groupe|dossier|réservation|demande)\b/iu', $m[1])
            && !preg_match('/\b(?:pour|si|envoie|confirme|crée)\b/iu', $m[1])) {
            return trim($m[1]);
        }
    }
    return null;
}

function dicteeRoleCapture(array &$a, string $text, ?string $contactConnu): void
{
    $contacts = array_values(array_filter($a['references_to_resolve'], static fn($ref) => $ref['kind'] === 'contact'));
    $name = $source = null;
    $contact = count($contacts) === 1 ? $contacts[0]['mention'] : $contactConnu;
    if ($contact && preg_match('/\bc[’\']est\s+(?:elle|lui)\s+qui\s+monte\b([^.!?;]*)([.!?;]|$)/iu', $text, $m)) {
        if ($m[2] === '?' || trim($m[1], " \t,") !== '' || !empty($a['declared_values']['participants'])
            || preg_match('/\bet\s+\p{Lu}/u', $text)) {
            dicteeAmbiguite($a, 'role');
            return;
        }
        $name = $contact;
        $source = $m[0];
    } elseif (preg_match('/^\s*(?i:inscris|inscrivez|inscrire)\s+(\p{Lu}[\pL\pM’\'-]*(?:\s+\p{Lu}[\pL\pM’\'-]*){0,3})\s+(?i:à|pour|sur)\b/u', $text, $m)) {
        $name = $m[1];
        $source = $m[0];
    }
    if ($name !== null) {
        $a['declared_values']['participants'][] = ['label' => $name, 'source' => $source, 'role' => 'cavalier'];
        dicteePreuve($a, $source);
    }
}

function dicteeChoixCavalier(string $text, array $context): ?array
{
    if (empty($context['dossier']) || ($context['question'] ?? '') !== 'participant'
        || !preg_match('/^(?:elle|il|son|sa|poids|taille|âge|niveau|efface|retire|supprime|\d+)\b/iu', $context['precision_en_attente'] ?? '')) {
        return null;
    }
    $name = trim($text, " \t\r\n.!");
    if ($name === '' || !preg_match('/^[\pL\pM ’\'-]{1,160}$/uD', $name)) {
        return null;
    }
    $matches = array_filter($context['valeurs']['participants'] ?? [], static fn($row) =>
        !empty($row['id']) && preg_match('/^' . preg_quote($name, '/') . '(?:\s|$)/iu', $row['nom'] ?? ''));
    return count($matches) === 1 ? reset($matches) : null;
}

/** Champs effectivement fournis à la commande canonique, sans recopier une fiche entière. */
function dicteePatchCapture(array $a, array $valeurs, array $details, array $context): array
{
    $patch = array_intersect_key($valeurs, array_flip(['contact_nom','courriel','telephone','date_souhaitee','heure_arrivee','heure_souhaitee','activite']));
    $before = $context['valeurs'] ?? [];
    $creating = $a['intent'] === 'reservation.create';
    foreach ($valeurs['participants'] ?? [] as $person) {
        $allowed = array_intersect_key($person, array_flip(['nom','age','poids','taille','niveau']));
        if (!$creating && isset($person['id'])) {
            foreach ($before['participants'] ?? [] as $old) {
                if (($old['id'] ?? null) == $person['id']) {
                    $allowed = array_diff_assoc($allowed, array_intersect_key($old, $allowed));
                    break;
                }
            }
            if ($allowed) {
                $allowed['id'] = (int) $person['id'];
            }
        }
        if ($allowed) {
            $patch['participants'][] = $allowed;
        }
    }
    foreach ($valeurs['adultes'] ?? [] as $adult) {
        if (!empty($adult['nom']) && !isset($adult['id'])) {
            $patch['adultes'][] = ['nom' => $adult['nom']];
        }
    }
    $counts = $a['declared_values']['headcounts'] ?? [];
    if (count($counts) === 1 && in_array($counts[0]['unit'], ['personnes','cavaliers'], true)) {
        $patch['effectif_declare'] = $counts[0]['count'];
    }
    $clear = $a['declared_values']['clear_field'] ?? null;
    if ($clear !== null && str_starts_with($clear, 'participant.')) {
        $rows = $before['participants'] ?? [];
        if (count($rows) === 1 && !empty($rows[0]['id'])) {
            $patch['participants'] = [['id'=>(int) $rows[0]['id'], substr($clear, 12)=>null]];
        }
    } elseif ($clear !== null) {
        $patch[$clear] = null;
    }
    foreach ($details as $field => $mention) {
        if (is_string($mention) && trim($mention) !== '') {
            $patch['mentions'][$field] = trim($mention);
        }
    }
    if (!$creating && isset($patch['mentions']['activite'], $before['activite'])) {
        $patch['activite'] = null;
    }
    if (!$creating && isset($patch['mentions']['horaire_approximatif'], $before['heure_souhaitee'])
        && !preg_match('/arriv/iu', $patch['mentions']['horaire_approximatif'])) {
        $patch['heure_souhaitee'] = null;
    }
    foreach (['activite'=>['activite'], 'heure_souhaitee'=>['horaire_approximatif','horaire'], 'date_souhaitee'=>['date']] as $field => $mentions) {
        if (array_key_exists($field, $patch)) {
            foreach ($mentions as $mention) {
                if (isset($before['mentions'][$mention]) && !isset($details[$mention])) {
                    $patch['mentions'][$mention] = null;
                }
            }
        }
    }
    $coordonneeEnAttente = $before['mentions']['coordonnees'] ?? null;
    if (is_string($coordonneeEnAttente) && !isset($details['coordonnees'])) {
        $mail = preg_match('/@|arobase|mail|courriel/iu', $coordonneeEnAttente);
        $phone = preg_match('/portable|téléphone/iu', $coordonneeEnAttente);
        if (($mail || $phone) && (!$mail || array_key_exists('courriel', $patch))
            && (!$phone || array_key_exists('telephone', $patch))) {
            $patch['mentions']['coordonnees'] = null;
        }
    }
    return $patch;
}
