<?php
declare(strict_types=1);

require_once __DIR__ . '/dictee-comprehension.php';
require_once __DIR__ . '/dictee-service.php';
require_once __DIR__ . '/dictee-capture.php';
require_once __DIR__ . '/dictee-page.php';

const DICTEE_PROJET = 'karukera';
const DICTEE_ACTIONS_PROPOSITION = ['manuel', 'confirmer'];

function dicteeDemoAutorisee(): bool
{
    return getenv('KARUKERA_ENV') === 'local' && getenv('KARUKERA_DICTEE_DEMO') === '1'
        && is_file(localDirectory() . '/dictee-demo');
}

function dicteeId(): string
{
    return bin2hex(random_bytes(16));
}

function dicteePerimetre(array $user): string
{
    return coordinationFingerprint([DICTEE_PROJET, $user['username'], $user['role'], $user['collaborateur_id']]);
}

function dicteeCle(array $user, string $proposal, int $revision): string
{
    return substr(coordinationFingerprint(['dictee/1', dicteePerimetre($user), $proposal, $revision]), 0, 32);
}

function dicteeRecu(PDO $db, array $user, string $key): ?int
{
    $id = coordinationQuery($db, 'SELECT reservation_id FROM reservation_ecriture
        WHERE auteur = ? AND cle_requete = ? AND revision = 1', [$user['username'], $key])->fetchColumn();
    return $id === false ? null : (int) $id;
}

function dicteeJournal(array $user, array $dialogue, string $action, string $code, int $debut): void
{
    $dir = localDirectory() . '/dictee-journal';
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
        return;
    }
    $today = $dir . '/' . gmdate('Y-m-d') . '.jsonl';
    if (!is_file($today)) {
        foreach (glob($dir . '/????-??-??.jsonl') ?: [] as $old) {
            if (basename($old) < gmdate('Y-m-d', time() - 29 * 86400) . '.jsonl') {
                unlink($old);
            }
        }
    }
    $record = ['instant' => gmdate(DATE_ATOM), 'projet' => DICTEE_PROJET, 'acteur' => dicteePerimetre($user),
        'action' => $action, 'resultat' => $code, 'intention' => $dialogue['intent'] ?? null,
        'requete' => $dialogue['last_request'] ?? null, 'proposition' => $dialogue['proposal_id'] ?? null,
        'revision' => $dialogue['revision'] ?? null, 'profil' => $dialogue['profil'] ?? null,
        'version_profil' => $dialogue['version'] ?? null, 'operation' => $dialogue['key'] ?? null,
        'source' => $dialogue['source'] ?? null,
        'dossier' => $dialogue['dossier'] ?? null, 'ms' => round((hrtime(true) - $debut) / 1e6, 3),
        'etapes_ms' => $dialogue['etapes_ms'] ?? []];
    file_put_contents($today, json_encode($record, JSON_THROW_ON_ERROR) . "\n", FILE_APPEND | LOCK_EX);
}

/** Les champs de transport HTML restent distincts des contrats de compréhension et d'écriture. */
function dicteeVerifierEnveloppe(array $input): string
{
    $action = $input['action'] ?? null;
    $extra = match ($action) {
        'comprendre' => ['text'], 'contact' => ['contact_id'],
        'manuel', 'confirmer', 'resultat' => ['proposal_id', 'proposal_revision', 'operation_key'],
        'audio' => array_keys(array_intersect_key($input, ['draft_text' => true, 'execution' => true])),
        'relire', 'recommencer', 'reprendre_capture' => [],
        default => abortRequest(400, 'Opération de dictée inconnue.'),
    };
    $common = $action === 'resultat' ? ['action', 'csrf']
        : ['action', 'csrf', 'session_id', 'ui_context_ref', 'expected_session_revision', 'schema_version', 'request_id'];
    $keys = array_merge($common, $extra);
    if (array_diff(array_keys($input), $keys) || array_diff($keys, array_keys($input))
        || count(array_filter($input, 'is_string')) !== count($input)) {
        abortRequest(400, 'Les champs reçus ne correspondent pas au formulaire de dictée.');
    }
    if (isset($input['execution']) && $input['execution'] !== 'envoyer') {
        abortRequest(400, 'Commande audio inconnue.');
    }
    foreach (['session_id', 'ui_context_ref', 'proposal_id', 'operation_key'] as $name) {
        if (isset($input[$name]) && !preg_match('/\A[0-9a-f]{32}\z/D', $input[$name])) {
            abortRequest(400, 'Référence de dictée illisible.');
        }
    }
    foreach (['expected_session_revision', 'proposal_revision', 'contact_id'] as $name) {
        if (isset($input[$name]) && (!preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/D', $input[$name])
            || ($name !== 'expected_session_revision' && (int) $input[$name] === 0))) {
            abortRequest(400, 'Révision ou choix illisible.');
        }
    }
    if ($action !== 'resultat' && ($input['schema_version'] !== '1.0'
        || !preg_match('/\A[A-Za-z0-9_-]{1,96}\z/', $input['request_id']))) {
        abortRequest(400, 'Version ou identifiant de requête inconnu.');
    }
    return $action;
}

function dicteeNouveau(array $user, array $profile, array $data, ?int $source): array
{
    return ['id' => dicteeId(), 'context' => dicteeId(), 'proposal_id' => dicteeId(), 'revision' => 0,
        'scope' => dicteePerimetre($user), 'profil' => $profile['empreinte'], 'version' => $profile['version'],
        'depuis' => $source, 'jour' => $data['jour'], 'semaine' => $data['semaine'],
        'creation' => time(), 'activite_le' => time(), 'expire' => 0, 'etat' => 'initial',
        'valeurs' => [], 'questions' => [], 'details' => [], 'choix' => [], 'requests' => [],
        'objectif_demande' => false, 'bloque' => false, 'manuel' => false, 'dossier' => null];
}

function dicteeContacts(PDO $db, array &$d): void
{
    $v = &$d['valeurs'];
    unset($d['questions']['choix_contact'], $d['questions']['version_contact']);
    $d['choix'] = [];
    if (!empty($v['contact_id'])) {
        $contact = demandeContact($db, (int) $v['contact_id']);
        if (!$contact || (int) $contact['contact_version_id'] !== (int) $v['contact_version_id']) {
            $d['questions']['version_contact'] = 'Les coordonnées du contact ont changé. Vérifiez le contact dans le formulaire.';
        } else {
            foreach (['contact_nom', 'courriel', 'telephone'] as $field) {
                if (($v[$field] ?? null) !== ($contact[$field] ?? null)) {
                    $d['questions']['version_contact'] = 'Les coordonnées déclarées diffèrent de la fiche. Vérifiez-les dans le formulaire.';
                }
            }
        }
        return;
    }
    $mentions = array_filter(array_intersect_key($v, array_flip(['contact_nom', 'courriel', 'telephone'])),
        static fn ($value) => $value !== null && $value !== '');
    $candidates = [];
    foreach ($mentions as $mention) {
        foreach (demandeContacts($db, $mention, 13) as $candidate) {
            $candidates[$candidate['id']] = $candidate;
        }
    }
    $matches = array_values($candidates);
    if (!$matches) {
        return;
    }
    $match = $matches[0];
    $exact = true;
    foreach ($mentions as $field => $mention) {
        if (preg_match('/\A' . preg_quote($mention, '/') . '\z/iu', (string) $match[$field]) !== 1) {
            $exact = false;
            break;
        }
    }
    if (count($matches) === 1 && $exact) {
        dicteePrendreContact($d, $match);
        dicteeContacts($db, $d);
        return;
    }
    $d['questions']['choix_contact'] = count($matches) > 12
        ? 'Plusieurs contacts correspondent. Précisez le nom ou les coordonnées.'
        : 'Quel contact correspond à cette demande ?';
    $d['choix'] = count($matches) > 12 ? [] : array_map(static fn ($row) => [
        'id' => (int) $row['id'], 'version' => (int) $row['contact_version_id'],
        'nom' => $row['contact_nom'] ?? 'Sans nom', 'indice' => $row['courriel'] ?? $row['telephone'] ?? '',
    ], $matches);
}

function dicteePrendreContact(array &$d, array $contact): void
{
    $v = &$d['valeurs'];
    $v['contact_id'] = (int) $contact['id'];
    $v['contact_version_id'] = (int) $contact['contact_version_id'];
    $v['contact_nom'] = $contact['contact_nom'];
    foreach (['telephone', 'courriel'] as $field) {
        $v[$field] ??= $contact[$field];
    }
    $d['choix'] = [];
    unset($d['questions']['choix_contact'], $d['questions']['contact']);
}

function dicteeContexteTour(array $d, ?array $source): array
{
    $question = array_key_first($d['questions']);
    $hours = array_values(array_unique(array_filter([$source['heure_souhaitee'] ?? null, $d['valeurs']['heure_souhaitee'] ?? null])));
    return ['valeurs' => $d['valeurs'], 'question' => $question, 'dossier' => $d['dossier'],
        'horaire_reference' => count($hours) === 1 ? $hours[0] : null];
}

function dicteeInterpreterTour(PDO $db, array &$d, string $text, DateTimeImmutable $reference, ?array $source, ?array $result = null): void
{
    if ($result === null) {
        $start = hrtime(true);
        $result = dicteeInterpreter($text, $reference, dicteeContexteTour($d, $source));
        $d['etapes_ms']['comprehension'] = round((hrtime(true) - $start) / 1e6, 3);
    }
    $d['intent'] = $result['analyse']['intent'];
    $d['reference'] = $reference->format(DATE_ATOM);
    $d['bloque'] = $result['bloque'] || $result['analyse']['other_requests'] !== [];
    unset($d['fragment']);
    if ($d['bloque'] && $result['analyse']['other_requests'] && $result['valeurs']) {
        $d['fragment'] = $result['valeurs'];
    }
    foreach (['formulation', 'commande_limitee', 'confirmer', 'plusieurs_demandes', 'repetition'] as $transient) {
        unset($d['questions'][$transient]);
    }
    if (!$d['bloque']) {
        $patch = $result['valeurs'];
        if (array_key_exists('heure_souhaitee', $patch)) {
            unset($d['horaire_source']);
            if (!empty($result['analyse']['declared_values']['same_time']) && !empty($source['heure_souhaitee'])) {
                $d['horaire_source'] = ['id' => (int) $source['id'], 'revision' => (int) $source['revision']];
            }
        } elseif (isset($result['questions_par_champ']['horaire_approximatif'])) {
            unset($d['valeurs']['heure_souhaitee'], $d['horaire_source']);
        }
        $previousName = $d['valeurs']['contact_nom'] ?? '';
        if (!empty($patch['contact_nom']) && $previousName !== ''
            && preg_match('/\A' . preg_quote($previousName, '/') . '\z/iu', $patch['contact_nom']) !== 1) {
            foreach (['contact_id', 'contact_version_id', 'contact_nom', 'courriel', 'telephone'] as $key) {
                unset($d['valeurs'][$key]);
            }
        }
        $d['valeurs'] = array_replace($d['valeurs'], $patch);
        if ($d['intent'] === 'reservation.prepare' && preg_match('/\b(?:prépar\pL*|réserv\pL*|enregistr\pL*|demande)\b/iu', $text)) {
            $d['objectif_demande'] = true;
            if (isset($patch['date_souhaitee']) || isset($patch['heure_souhaitee'])) {
                unset($d['questions']['condition'], $d['details']['condition']);
            }
        }
        foreach ($result['clarifies'] ?? [] as $field) {
            unset($d['questions'][$field], $d['details'][$field]);
        }
        $mention = $result['mentions']['activite'] ?? '';
        if ($mention !== '' && empty($patch['activite'])) {
            unset($d['valeurs']['activite']);
            $d['details']['activite'] = $mention;
        }
    }
    $d['details'] = array_replace($d['details'], $result['details']);
    $d['questions'] = array_replace($d['questions'], $result['questions_par_champ']);
    if ($d['bloque']) {
        $d['questions']['commande_limitee'] ??= 'Reformulez une seule demande de réservation pour poursuivre.';
        return;
    }
    if (dicteeProfil()['capacites']['contact.search']) {
        dicteeContacts($db, $d);
    }
}

function dicteeHorairePasse(array $values, DateTimeImmutable $now): bool
{
    $day = $values['date_souhaitee'] ?? '';
    if ($day === '') {
        return false;
    }
    $local = $now->setTimezone(new DateTimeZone('America/Guadeloupe'));
    if ($day < $local->format('Y-m-d')) {
        return true;
    }
    if ($day === $local->format('Y-m-d')) {
        foreach (['heure_arrivee', 'heure_souhaitee'] as $field) {
            if (!empty($values[$field]) && $values[$field] < $local->format('H:i')) {
                return true;
            }
        }
    }
    return false;
}

function dicteeEvaluer(array &$d, array $user): void
{
    $d['revision']++;
    $d['expire'] = time() + 300;
    $d['key'] = dicteeCle($user, $d['proposal_id'], $d['revision']);
    unset($d['questions']['validation'], $d['proposition']);
    unset($d['questions']['horaire_passe']);
    if (dicteeHorairePasse($d['valeurs'], new DateTimeImmutable())) {
        $d['questions']['horaire_passe'] = 'Cet horaire ou cette date est déjà passé. Quelle date et quelle heure souhaitez-vous retenir ?';
    }
    try {
        $canonical = demandeValider($d['valeurs'] + ['fin_formulaire' => '1'], null);
        $d['empreinte'] = coordinationFingerprint([null, $canonical]);
        $payload = array_filter($canonical, static fn ($value) => $value !== null);
        foreach (['participants', 'adultes'] as $list) {
            if (isset($payload[$list])) {
                $payload[$list] = array_map(static fn ($row) => (object) array_filter($row, static fn ($v) => $v !== null),
                    array_values($payload[$list]));
            }
        }
        $manifest = ['schema_version' => '1.0', 'project' => DICTEE_PROJET, 'actor_scope' => $d['scope'],
            'profile_version' => $d['version'], 'profile_hash' => $d['profil'], 'proposal_id' => $d['proposal_id'],
            'proposal_revision' => $d['revision'], 'operation_key' => $d['key'], 'expires_at' => gmdate(DATE_ATOM, $d['expire']),
            'target_state' => 'demande', 'payload_hash' => $d['empreinte'], 'payload' => (object) $payload,
            'source' => $d['source'] ?? 'texte_operateur', 'reference_instant' => $d['reference'],
            'rules' => ['S01-03', 'D01', 'D03', 'D04', 'D07', 'V10']];
        dicteeContrat('proposition', (object) $manifest);
        // Stocker seulement des tableaux dans la session PHP du projet.
        $d['proposition'] = json_decode(json_encode($manifest, JSON_THROW_ON_ERROR), true, 16, JSON_THROW_ON_ERROR);
    } catch (DemandeInvalide $invalid) {
        $d['questions']['validation'] = array_values($invalid->errors)[0] ?? $invalid->getMessage();
        $d['empreinte'] = null;
    }
    $cap = dicteeProfil()['capacites'];
    $d['politique'] = null;
    if (!$cap['contact.search'] && !empty(array_filter(array_intersect_key($d['valeurs'], array_flip(['contact_nom', 'courriel', 'telephone']))))) {
        $d['politique'] = 'Le rapprochement de contact est indisponible. Vérifiez le contact dans le formulaire.';
    }
    if (!$cap['reservation.prepare'] || (!$cap['participant.complete'] && (!empty($d['valeurs']['participants']) || !empty($d['valeurs']['adultes'])))
        || (count($d['valeurs']['participants'] ?? []) > 1
        && ($d['valeurs']['activite'] ?? null) !== 'balade_main')) {
        $d['politique'] = 'La capture de ce dossier par dictée requiert une vérification manuelle (D01/D04).';
    }
    $d['etat'] = match (true) {
        $d['politique'] !== null || $d['intent'] === 'availability.check' => 'blocked_by_policy',
        $d['bloque'] => 'out_of_scope',
        $d['questions'] !== [] => 'clarification_required',
        $d['objectif_demande'] && dicteeDemoAutorisee() && $cap['reservation.create'] => 'confirmation_required',
        default => 'draft_ready',
    };
}

function dicteeVerifierEcriture(PDO $db, array $user, array $d): void
{
    $active = currentUser();
    if (!$active || dicteePerimetre($active) !== $d['scope']
        || ($active['role'] !== LOCAL_ROLE && !$active['saisie_demandes']) || !dicteeDemoAutorisee()) {
        throw new CoordinationConflit('La proposition doit être revue sous les habilitations actuelles.');
    }
    if ($d['expire'] <= time() || $d['profil'] !== dicteeProfil()['empreinte']) {
        throw new CoordinationConflit('La proposition a expiré ou son profil a changé.');
    }
    if (dicteeHorairePasse($d['valeurs'], new DateTimeImmutable())) {
        throw new CoordinationConflit('Le créneau demandé est passé. Précisez le rendez-vous souhaité.');
    }
    $checked = $d;
    dicteeContacts($db, $checked);
    if (isset($d['horaire_source'])) {
        $source = demandeFiche($db, $d['horaire_source']['id']);
        if (!$source || (int) $source['revision'] !== $d['horaire_source']['revision']) {
            throw new CoordinationConflit('La fiche utilisée pour reprendre l’heure a changé. Indiquez de nouveau le départ souhaité.');
        }
    }
    if ($checked['questions'] || $d['valeurs'] !== $checked['valeurs']) {
        throw new CoordinationConflit('Le contact a changé. Relisez la proposition avant de la reprendre.');
    }
    $canonical = demandeValider($d['valeurs'] + ['fin_formulaire' => '1'], null);
    if (coordinationFingerprint([null, $canonical]) !== ($d['proposition']['payload_hash'] ?? null)
        || $d['key'] !== dicteeCle($user, $d['proposal_id'], $d['revision'])) {
        throw new CoordinationConflit('Le contenu de la proposition a changé.');
    }
}

function dicteeReprendreFormulaire(PDO $db, array $user, array &$data, bool $post): void
{
    $id = $_GET['dictee'];
    $d = is_string($id) ? ($_SESSION['dictees'][$id] ?? null) : null;
    if (!$d || !$d['manuel'] || $d['scope'] !== dicteePerimetre($user)) {
        abortRequest(409, 'Cette reprise a expiré. Vérifiez l’agenda avant de commencer une nouvelle demande.');
    }
    if ($d['creation'] + 7200 <= time() || $d['activite_le'] + 1800 <= time()) {
        unset($_SESSION['dictees'][$id]);
        abortRequest(410, 'La reprise a expiré. Vérifiez le résultat dans l’agenda.');
    }
    $_SESSION['dictees'][$id]['activite_le'] = time();
    if ($post && ($data['cle'] !== $d['key'])) {
        abortRequest(409, 'La clé de reprise ne correspond pas au formulaire.');
    }
    $data['dictee_reprise'] = $id;
    $data['dictee_notes'] = array_merge(array_values($d['details']), array_values($d['questions']));
    if (!$post) {
        if ($saved = dicteeRecu($db, $user, $d['key'])) {
            redirect(demandesUrl('fiche', $saved, $data['semaine'], $data['jour']));
        }
        $data['cle'] = $d['key'];
        $data['valeurs'] = $d['valeurs'] + ['participants' => [[]]];
    }
}
