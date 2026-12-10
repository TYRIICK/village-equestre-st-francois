<?php
declare(strict_types=1);

require_once __DIR__ . '/dictee-admin.php';
require_once __DIR__ . '/dictee-service.php';
require_once __DIR__ . '/dictee-voix.php';

function dicteeHttpListe(string $champ): array
{
    $brut = $_POST[$champ] ?? null;
    if (!is_string($brut) || strlen($brut) > 16000) {
        throw new InvalidArgumentException('Données de relecture invalides.');
    }
    $liste = json_decode($brut, true, 12, JSON_THROW_ON_ERROR);
    if (!is_array($liste)) {
        throw new InvalidArgumentException('Vérifiez les données de relecture.');
    }
    return $liste;
}

function traiterDicteeAdmin(string $method, array $user): void
{
    $db = localDatabase();
    migrateLocalDatabase($db);
    try {
        demandeAutoriserCapture($db, $user, 'karukera');
    } catch (DemandeCaptureInterdite $e) {
        abortRequest(403, $e->getMessage());
    }
    if ($method !== 'POST') {
        $title = 'Dictée';
        require __DIR__ . '/views/dictee-admin.php';
        return;
    }
    if (!validCsrf()) {
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > ini_parse_quantity(ini_get('post_max_size'))) {
            abortRequest(413, 'L’envoi est trop volumineux. Joignez un extrait de 16 Mio maximum.');
        }
        abortRequest(403, 'Formulaire expiré. Rouvrez votre session.');
    }
    header('Content-Type: application/json; charset=utf-8');
    try {
        $action = $_POST['operation'] ?? null;
        if (array_key_exists('project_id', $_POST) || array_key_exists('projet', $_POST)) {
            throw new DemandeCaptureInterdite('Le projet de cette session est fixé par le serveur.');
        }
        $autorises = match ($action) {
            'ouvrir' => [], 'demarrer_micro','transcrire' => ['cycle'], 'preparer' => ['cycle','texte'],
            'capturer' => ['cycle','commande','texte'], 'recu_capture'=>['commande','cycle'],
            'reviser' => ['proposition','revision','numero','champs','cible'],
            'confirmer' => ['proposition','revision','selection'],
            'annuler' => ['proposition','revision'], 'resultat' => ['proposition'],
            'reformuler' => ['proposition','revision','texte'],
            'complement' => ['proposition','numero','revision'],
            default => throw new InvalidArgumentException('Opération de dictée inconnue.'),
        };
        if (array_diff(array_keys($_POST), ['csrf','operation'], $autorises)
            || array_diff(array_keys($_FILES), $action === 'transcrire' ? ['audio'] : [])) {
            throw new InvalidArgumentException('Le formulaire contient des champs inconnus.');
        }
        $proposal = is_string($_POST['proposition'] ?? null) ? $_POST['proposition'] : '';
        $revision = filter_input(INPUT_POST, 'revision', FILTER_VALIDATE_INT) ?: 0;
        $zone = new DateTimeZone('America/Guadeloupe');
        if ($action === 'ouvrir') {
            $cycle = bin2hex(random_bytes(16));
            $cycles = array_filter($_SESSION['adm_cycles'] ?? [], static fn ($entry) => is_array($entry) && $entry['ouvert'] + 1800 > time());
            $cycles[$cycle] = ['ouvert'=>time(),'voix'=>voixOuvrir('neutral')];
            $_SESSION['adm_cycles'] = array_slice($cycles, -32, null, true);
            $resultat = ['cycle' => $cycle, 'commande'=>$cycles[$cycle]['voix']['commande']];
        } elseif ($action === 'recu_capture') {
            $cle=$_POST['commande'] ?? null;
            if (!is_string($cle) || !preg_match('/\A[a-f0-9]{32}\z/D',$cle)) throw new InvalidArgumentException('Référence de commande invalide.');
            $traceRecu=voixAuditOuvrir($cle,'panneau','relecture');
            voixAuditEtape($traceRecu,'reconciliation',['fonction'=>'voixRecu']);
            $resultat=voixRecu($db,$user,$cle) ?? ['execution_status'=>'pending_reconciliation','canonical_id'=>null];
            $origine=$resultat['canonical_id'] ? 'sqlite' : 'absent';
            $id=$_POST['cycle'] ?? null;
            if (is_string($id) && isset($_SESSION['adm_cycles'][$id]['voix']) && $_SESSION['adm_cycles'][$id]['ouvert']+1800>=time()) {
                $flux=&$_SESSION['adm_cycles'][$id]['voix'];
                if (($flux['lecture']['cle'] ?? null)===$cle) {
                    $resultat=$flux['lecture']['reponse'] + ['cycle'=>$id,'next_command'=>$flux['commande']];
                    $origine='session';
                }
                if ($resultat['canonical_id'] && $flux['commande']===$cle) {
                    $flux['dossier']=$resultat['canonical_id']; $flux['revision']=$resultat['operation_revision'];
                    $flux['ecran']='reservation'; $flux['commande']=bin2hex(random_bytes(16));
                    $flux['instant']=$flux['ambigu']=null; unset($flux['empreinte']);
                }
                if (($flux['commande']===$cle && !$resultat['canonical_id']) || ($resultat['canonical_id'] && $flux['dossier']===$resultat['canonical_id'])) {
                    $resultat['cycle']=$id;
                    $resultat['next_command']=$flux['commande'];
                }
            }
            if ($resultat['execution_status']==='pending_reconciliation' && !$id) {
                foreach ($_SESSION['dictees_adm01'] ?? [] as $cyclePage) {
                    $lecture=$cyclePage['voix']['lecture'] ?? null;
                    if (($lecture['cle'] ?? null)===$cle && $cyclePage['scope']===coordinationFingerprint(
                        ['karukera',$user['username'],$user['role'],$user['collaborateur_id'] ?? null])) {
                        $resultat=$lecture['reponse'];
                        $origine='session';
                        break;
                    }
                }
            }
            voixAuditEtape($traceRecu,'fin',['origine'=>$origine] + voixAuditResultat($resultat));
        } elseif (in_array($action, ['demarrer_micro','transcrire','preparer','capturer'], true)) {
            $cycle = $_POST['cycle'] ?? null;
            $entry = is_string($cycle) ? ($_SESSION['adm_cycles'][$cycle] ?? null) : null;
            if (!is_array($entry) || $entry['ouvert'] + 1800 < time()) {
                throw new CoordinationConflit('La dictée a expiré. Rouvrez le panneau pour reprendre la saisie.');
            }
            if ($action === 'capturer') {
                $cle=$_POST['commande'] ?? null;
                $texte=$_POST['texte'] ?? null;
                if (!is_string($cle) || !is_string($texte) || !isset($entry['voix'])) throw new InvalidArgumentException('La commande est illisible.');
                $reference=isset($entry['transcription'],$entry['capture']) ? (new DateTimeImmutable('@'.$entry['capture']))->setTimezone($zone)->format(DATE_ATOM) : null;
                $resultat=voixEnvoyer($db,$user,$_SESSION['adm_cycles'][$cycle]['voix'],$cle,$texte,$reference,
                    'panneau',isset($entry['transcription']) ? 'audio' : 'texte');
                unset($_SESSION['adm_cycles'][$cycle]['empreinte'],$_SESSION['adm_cycles'][$cycle]['transcription'],$_SESSION['adm_cycles'][$cycle]['capture']);
            } elseif ($action === 'demarrer_micro') {
                if (isset($entry['transcription'])) throw new CoordinationConflit('Un audio a déjà été transcrit dans cette préparation.');
                $_SESSION['adm_cycles'][$cycle]['capture'] = time();
                $resultat = ['cycle'=>$cycle];
            } elseif ($action === 'transcrire') {
                $file = $_FILES['audio'] ?? [];
                $tmp = $file['tmp_name'] ?? null;
                $digest = is_string($tmp) && is_uploaded_file($tmp) && ($file['size'] ?? 0) <= DICTEE_AUDIO_MAX_OCTETS
                    ? hash_file('sha256',$tmp) : false;
                if (isset($entry['transcription'])) {
                    if (!$digest || !hash_equals($entry['empreinte'],$digest)) throw new CoordinationConflit('Un autre audio a déjà été transcrit. Commencez une nouvelle préparation.');
                    $resultat = ['texte'=>$entry['transcription']];
                } else {
                    $capture = $entry['capture'] ?? time();
                    $transcript = dicteeTranscrireEnvoi($file);
                    $_SESSION['adm_cycles'][$cycle] = $entry + ['capture'=>$capture,'empreinte'=>$digest,'transcription'=>$transcript];
                    $resultat = ['texte'=>$transcript];
                }
            } else {
                $texte = $_POST['texte'] ?? '';
                if (!is_string($texte)) {
                    throw new InvalidArgumentException('Votre demande est illisible.');
                }
                $instant = isset($entry['transcription']) ? $entry['capture'] : time();
                $resultat = dicteeAdminPreparer($db, $user, $texte, (new DateTimeImmutable('@' . $instant))->setTimezone($zone),
                    [],null,isset($entry['transcription']) ? 'audio_relu' : 'texte');
                unset($_SESSION['adm_cycles'][$cycle]);
            }
        } elseif ($action === 'reformuler') {
            $source = dicteeAdminCharger($db, $user, $proposal);
            if (!is_string($_POST['texte'] ?? null)) {
                throw new InvalidArgumentException('Votre demande est illisible.');
            }
            $resultat = dicteeAdminPreparer($db, $user, $_POST['texte'], new DateTimeImmutable($source['reference']),
                [], ['id' => $proposal, 'revision' => $revision]);
        } else {
            $resultat = match ($action) {
                'reviser' => dicteeAdminReviser($db, $user, $proposal, $revision,
                    coordinationInteger($_POST['numero'] ?? null), dicteeHttpListe('champs'),
                    empty($_POST['cible']) ? null : coordinationInteger($_POST['cible'])),
                'confirmer' => dicteeAdminConfirmer($db, $user, $proposal, $revision, dicteeHttpListe('selection')),
                'resultat' => dicteeAdminResultat($db, $user, $proposal),
                'complement' => dicteeAdminComplement($db, $user, $proposal, coordinationInteger($_POST['numero'] ?? null)),
                'annuler' => dicteeAdminAnnuler($db, $user, $proposal, $revision),
                default => throw new InvalidArgumentException('Rouvrez la dictée pour préparer une proposition.'),
            };
        }
        if (isset($resultat['saved_fields'])) $resultat['saved_fields']=(object)$resultat['saved_fields'];
        echo json_encode($resultat ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $e) {
        if (isset($traceRecu)) voixAuditEtape($traceRecu,'erreur',['phase'=>'reconciliation',
            'code'=>'lecture_impossible','execution_status'=>'pending_reconciliation']);
        $status = match (true) {
            $e instanceof DemandeCaptureInterdite => 403,
            $e instanceof OutOfBoundsException => 404,
            $e instanceof CoordinationConflit => 409,
            $e instanceof InvalidArgumentException, $e instanceof JsonException, $e instanceof LengthException => 422,
            default => 503,
        };
        $message = $e->getMessage();
        if ($status === 503 && get_class($e) !== RuntimeException::class) {
            error_log('Dictée ADM-01 · ' . get_class($e) . ' · ' . $e->getCode());
            $message = 'Service momentanément indisponible. Vérifiez le résultat avant de reprendre.';
        }
        http_response_code($status);
        echo json_encode(['erreur' => $message], JSON_UNESCAPED_UNICODE);
    }
}
