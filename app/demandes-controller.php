<?php
declare(strict_types=1);

require_once __DIR__ . '/demandes-data.php';

function demandesLundi(mixed $date): string
{
    $zone = new DateTimeZone('America/Guadeloupe');
    $day = $date === null ? new DateTimeImmutable('today', $zone)
        : new DateTimeImmutable(coordinationDate($date), $zone);
    return $day->modify('monday this week')->format('Y-m-d');
}

function demandesUrl(string $page, ?int $id, string $week, ?string $day = null, string $return = ''): string
{
    $params = $id === null ? [] : ['id' => $id];
    $params += $day === null ? ['semaine' => $week] : ['jour' => $day];
    $path = $page === 'agenda' ? '/admin/demandes' : '/admin/demandes/' . $page;
    $url = $path . '?' . http_build_query($params);
    return in_array($page, ['fiche', 'modifier'], true) ? adminContextUrl($url, $return) : $url;
}

function demandesChangerDepart(PDO $db, int $id, string $actor, array $input, string $returnUrl): never
{
    $revision = coordinationInteger($input['revision'] ?? null);
    $key = is_string($input['cle'] ?? null) ? $input['cle'] : '';
    switch ($input['action'] ?? '') {
        case 'archiver':
            demandeArchiver($db, $id, $revision, $actor);
            $_SESSION['demande_notice'] = 'Demande archivée. Son historique est conservé.';
            break;
        case 'regrouper':
            $choice = $input['cible'] ?? '';
            if (!is_string($choice) || !preg_match('/\A([1-9][0-9]*):([1-9][0-9]*)\z/', $choice, $parts)) {
                throw new DemandeInvalide(['cible' => 'Choisissez une demande ou un départ de la liste.']);
            }
            demandeRegrouper($db, $id, $revision, coordinationInteger($parts[1]), coordinationInteger($parts[2]),
                $actor, $key, ($input['equipe_verifiee'] ?? '') === '1');
            $_SESSION['demande_notice'] = 'Les demandes sont rattachées au même départ.';
            break;
        case 'quitter_depart':
            demandeQuitterDepart($db, $id, $revision, $actor, $key);
            $_SESSION['demande_notice'] = 'Cette demande reste dans l’agenda avec son horaire souhaité.';
            break;
        default:
            abortRequest(400, 'Opération inconnue.');
    }
    redirect($returnUrl);
}

function demandesPost(PDO $db, array &$data, array $user, array $input): string
{
    $actor = $user['username'];
    if (($input['fin_formulaire'] ?? '') !== '1') {
        throw new DemandeInvalide(['formulaire' => 'La transmission du formulaire est incomplète. Vérifiez la saisie avant de la renvoyer.']);
    }
    if (isset($input['choisir_contact']) || isset($input['retirer_participant']) || isset($input['retirer_adulte'])
        || (!isset($input['reprendre_revision']) && ($input['action'] ?? '') !== 'enregistrer')) {
        return demandesFormAction($db, $data, $input);
    }
    $id = $data['id'];
    if ($id !== null && isset($input['reprendre_revision'])) {
        $input['revision'] = $input['reprendre_revision'];
        $data['valeurs']['revision'] = $input['revision'];
    }
    try {
        $canal = isset($data['dictee_reprise']) ? 'dictee_reprise_manuelle' : 'telephone';
        $savedId = demandeEnregistrer($db, $input, $actor, $data['cle'], $id, $canal,
            static fn(PDO $db) => demandeAutoriserCapture($db, $user, 'karukera'));
    } catch (CoordinationConflit $exception) {
        $original = coordinationQuery($db, 'SELECT reservation_id FROM reservation_ecriture
            WHERE auteur = ? AND cle_requete = ?', [$actor, $data['cle']])->fetchColumn();
        if ($original !== false) {
            // Une écriture déjà reçue peut avoir créé des participations sans identifiant dans l'ancien formulaire.
            $data['demande_enregistree'] = (int) $original;
        } elseif ($id !== null) {
            $data['conflit'] = demandeFiche($db, $id);
            // Une correction partielle conserve les valeurs et les personnes non soumises,
            // y compris celles arrivées depuis l’ouverture de la fiche.
            $current = demandeValeursFormulaire($data['conflit']);
            $data['valeurs'] = array_replace($current, $input);
            foreach (['participants', 'adultes'] as $group) {
                $restants = array_column($current[$group], null, 'id');
                $lignes = [];
                foreach ($input[$group] ?? [] as $row) {
                    $key = $row['id'] ?? '';
                    $lignes[] = array_replace($restants[$key] ?? [], $row);
                    unset($restants[$key]);
                }
                $data['valeurs'][$group] = array_merge($lignes, array_values($restants));
            }
            $data['cle'] = bin2hex(random_bytes(16));
        }
        throw $exception;
    }
    $week = $data['semaine'];
    if ($id === null && !empty($input['date_souhaitee'])) {
        try {
            $week = demandesLundi($input['date_souhaitee']);
        } catch (InvalidArgumentException) {
            // Une date à préciser n’identifie aucune semaine de l’agenda.
        }
    }
    $_SESSION['demande_notice'] = $id === null ? 'Demande enregistrée.' : 'Correction enregistrée.';
    redirect(demandesUrl('fiche', $savedId, $week, $data['jour'], $data['retour'] ?? ''));
}

/** Ces actions intermédiaires conservent la saisie de l'appel sans écrire en base. */
function demandesFormAction(PDO $db, array &$data, array $input): string
{
    $values = &$data['valeurs'];
    $rows = $values['participants'] ?? [];
    if (!is_array($rows) || array_filter($rows, static fn ($row) => !is_array($row))) {
        throw new InvalidArgumentException('Les champs des cavaliers sont illisibles.');
    }
    if (isset($input['choisir_contact'])) {
        $contact = demandeContact($db, coordinationInteger($input['choisir_contact']));
        if ($contact === null) {
            throw new InvalidArgumentException('Ce contact est introuvable. Relancez la recherche.');
        }
        $values['contact_id'] = $contact['id'];
        foreach (['contact_version_id', 'contact_nom', 'telephone', 'courriel'] as $field) {
            $values[$field] = $contact[$field];
        }
        return 'Contact repris pour cette demande.';
    }
    if (isset($input['retirer_participant'])) {
        $i = coordinationInteger($input['retirer_participant'], minimum: 0);
        if (!isset($rows[$i]) || !empty($rows[$i]['id'])) {
            throw new InvalidArgumentException('Seule une nouvelle ligne peut être retirée pendant la saisie.');
        }
        unset($rows[$i]);
        $values['participants'] = array_values($rows);
        return 'Ligne retirée du formulaire.';
    }
    if (isset($input['retirer_adulte'])) {
        $i = coordinationInteger($input['retirer_adulte'], minimum: 0);
        $adult = $values['adultes'][$i] ?? null;
        if (!is_array($adult) || !empty($adult['id'])) {
            throw new InvalidArgumentException('Seule une nouvelle ligne adulte peut être retirée.');
        }
        if (in_array($adult['ref'] ?? '', array_column($rows, 'meneur_ref'), true)) {
            throw new InvalidArgumentException('Retirez le lien de cet adulte avec le cavalier avant de retirer la ligne.');
        }
        unset($values['adultes'][$i]);
        $values['adultes'] = array_values($values['adultes']);
        return 'Ligne adulte retirée du formulaire.';
    }
    switch ($input['action'] ?? '') {
        case 'chercher_contact':
            $query = coordinationText($input, 'recherche_contact', 'Recherche de contact', 180, true);
            $data['contacts'] = demandeContacts($db, $query);
            $data['recherche_effectuee'] = true;
            return $data['contacts'] ? 'Choisissez le contact correspondant à l’appel.' : 'Aucun contact trouvé.';
        case 'nouveau_contact':
            foreach (['contact_id', 'contact_version_id', 'contact_nom', 'telephone', 'courriel'] as $field) {
                $values[$field] = '';
            }
            return 'Renseignez le nouveau contact.';
        case 'ajouter_participant':
            $values['participants'][] = [];
            return 'Un cavalier peut être renseigné.';
        case 'ajouter_adulte':
        case 'contact_accompagne':
            if (!is_array($values['adultes'] ?? [])) {
                throw new InvalidArgumentException('Vérifiez les lignes des adultes accompagnateurs.');
            }
            $name = $input['action'] === 'contact_accompagne'
                ? coordinationText($input, 'contact_nom', 'Nom du contact', 160, true) : '';
            $values['adultes'][] = ['ref' => bin2hex(random_bytes(8)), 'nom' => $name];
            return 'Renseignez l’adulte et indiquez quel poney il tient, le cas échéant.';
        case 'actualiser_activite':
            return 'Formulaire actualisé pour l’activité choisie.';
        case 'contact_participe':
            $name = coordinationText($input, 'contact_nom', 'Nom du contact', 160, true);
            // Réutiliser une ligne encore vide sans écraser un cavalier déjà renseigné.
            foreach ($rows as $i => $row) {
                if (!array_filter($row, static fn ($value) => $value !== '' && $value !== null)) {
                    $values['participants'][$i]['nom'] = $name;
                    return 'Le nom du contact a été repris pour ce cavalier.';
                }
            }
            $values['participants'][] = ['nom' => $name];
            return 'Le contact a été ajouté aux cavaliers.';
        default:
            abortRequest(400, 'Opération inconnue.');
    }
}

function handleDemandes(string $page, string $method, array $user): void
{
    $writer = $user['role'] === LOCAL_ROLE || $user['saisie_demandes'];
    $readerId = $writer ? null : $user['collaborateur_id'];
    $form = in_array($page, ['nouvelle', 'modifier'], true);
    if (($form || $page === 'dictee' || $method === 'POST') && !$writer) {
        abortRequest(403, 'La saisie est réservée aux comptes habilités.');
    }
    $post = $method === 'POST';
    if ($post && !validCsrf()) {
        // Au-delà de post_max_size, PHP écarte aussi le jeton du formulaire multipart.
        $postLimit = ini_parse_quantity(ini_get('post_max_size'));
        if ($page === 'dictee' && !$_POST && !$_FILES
            && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')
            && $postLimit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit) {
            abortRequest(413, 'L’envoi est trop volumineux. Revenez à la dictée et choisissez un fichier de 16 Mio maximum.');
        }
        abortRequest(403, 'Formulaire expiré. Rechargez la page.');
    }
    try {
        $day = isset($_GET['jour']) ? coordinationDate($_GET['jour']) : null;
        $week = demandesLundi($day ?? $_GET['semaine'] ?? null);
        if ($page === 'agenda' && $day !== null) {
            $page = 'jour';
        }
        $id = in_array($page, ['fiche', 'modifier'], true) ? coordinationInteger($_GET['id'] ?? null) : null;
    } catch (InvalidArgumentException $exception) {
        abortRequest(400, $exception->getMessage());
    }
    $notice = $_SESSION['demande_notice'] ?? '';
    unset($_SESSION['demande_notice']);
    $return = adminReturnUrl($_GET['retour'] ?? null, '');
    if ($user['role'] !== LOCAL_ROLE || !in_array(parse_url($return, PHP_URL_PATH), ['/admin','/admin/coordination/aujourd-hui'], true)) {
        $return = '';
    }
    $error = '';
    $data = [
        'semaine' => $week, 'jour' => $day, 'id' => $id, 'peut_ecrire' => $writer, 'retour' => $return,
        'activites' => demandeActivites(),
        'valeurs' => $post ? $_POST : ['participants' => [[]], 'date_souhaitee' => $day], 'erreurs' => [],
        'contacts' => [], 'collaborateurs' => [], 'conflit' => null,
        'cle' => $post ? (is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '') : bin2hex(random_bytes(16)),
    ];
    try {
        $db = localDatabase();
        migrateLocalDatabase($db);
        if ($page === 'dictee') {
            require_once __DIR__ . '/dictee-dialogue.php';
            dicteePage($db, $user, $data, $notice, $error, $post);
        }
        if ($id !== null) {
            $data['dossier'] = demandeFiche($db, $id, $readerId);
            if ($data['dossier'] === null) {
                abortRequest(404, 'Demande introuvable.');
            }
        }
        if ($page === 'fiche' && $writer) {
            $data['cibles_depart'] = demandeOptionsDepart($db, $id);
            $data['cle_depart'] = bin2hex(random_bytes(16));
            if ($post) {
                demandesChangerDepart($db, $id, $user['username'], $_POST, demandesUrl('fiche', $id, $week, $day, $return));
            }
        } elseif ($page === 'agenda') {
            if ($writer) {
                $data['archives'] = coordinationQuery($db, 'SELECT r.id,
                    CASE WHEN r.capture_progressive=1 THEN r.contact_nom_declare ELSE v.nom END AS nom
                    FROM reservation r LEFT JOIN contact_version v ON v.id=r.contact_version_id
                    WHERE r.archivee_le IS NOT NULL ORDER BY r.archivee_le DESC, r.id DESC')->fetchAll();
            }
            $data['evenements'] = demandesSemaine($db, $week, $readerId);
            $data['sans_horaire'] = demandesSansHoraire($db, $readerId);
        } elseif ($page === 'jour') {
            $data['evenements'] = demandesJour($db, $day, $readerId);
        } elseif ($form) {
            if (!empty($data['dossier']['archivee_le'])) {
                abortRequest(409, 'Cette demande est archivée.');
            }
            $data['collaborateurs'] = coordinationQuery($db,
                "SELECT id, COALESCE(nom,'Collaborateur n° '||id) AS nom FROM collaborateur
                 WHERE archive_le IS NULL OR id=? ORDER BY nom COLLATE NOCASE, id",
                 [$data['dossier']['moniteur_id'] ?? null])->fetchAll();
            if ($page === 'nouvelle' && isset($_GET['dictee'])) {
                require_once __DIR__ . '/dictee-dialogue.php';
                dicteeReprendreFormulaire($db, $user, $data, $post);
            }
            if ($page === 'modifier' && is_string($_GET['correction_dictee'] ?? null)) {
                require_once __DIR__ . '/dictee-dialogue.php';
                $source = $_SESSION['dictees'][$_GET['correction_dictee']] ?? null;
                if ($source && $source['scope'] === dicteePerimetre($user) && $source['dossier'] === $id
                    && $source['creation'] + 7200 > time() && $source['activite_le'] + 1800 > time()
                    && !empty($source['correction_en_attente'])) {
                    $data['dictee_correction'] = $source['id'];
                    $data['dictee_notes'] = [$source['correction_en_attente']];
                }
            }
            if (!$post && $id !== null) {
                $data['valeurs'] = demandeValeursFormulaire($data['dossier']);
            }
            if ($post) {
                $notice = demandesPost($db, $data, $user, $_POST);
            }
        }
    } catch (DemandeCaptureInterdite $exception) {
        abortRequest(403, $exception->getMessage());
    } catch (DemandeInvalide $exception) {
        http_response_code(422);
        $data['erreurs'] = $exception->errors;
        $error = $exception->getMessage();
        if (!preg_match('/\A[a-f0-9]{32}\z/', $data['cle'])) {
            $data['cle'] = bin2hex(random_bytes(16));
        }
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    } catch (CoordinationConflit $exception) {
        http_response_code(409);
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log('Demandes SQLite : ' . $exception->getCode());
        http_response_code(503);
        $error = $post
            ? 'L’enregistrement a échoué. Vérifiez les valeurs conservées et réessayez.'
            : 'Les demandes sont momentanément inaccessibles. Réessayez dans un instant.';
        if (!$post) {
            $page = 'erreur';
        }
    }
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/views/demandes.php';
}
