<?php
declare(strict_types=1);

require_once __DIR__ . '/demandes-data.php';

const CONTACT_LECTURE = 'SELECT c.id, c.archive_le, v.id AS revision, v.nom, v.telephone, v.courriel
    FROM contact c LEFT JOIN contact_version v ON v.id =
    (SELECT MAX(dernier.id) FROM contact_version dernier WHERE dernier.contact_id = c.id)';

function contactFiche(PDO $db, int $id): ?array
{
    $fiche = coordinationQuery($db, CONTACT_LECTURE . ' WHERE c.id = ?', [$id])->fetch();
    if (!$fiche) {
        return null;
    }
    $fiche['revision'] = (int) $fiche['revision'];
    $fiche['manques'] = [];
    if ($fiche['nom'] === null) {
        $fiche['manques'][] = 'Nom du contact';
    }
    if ($fiche['courriel'] === null && $fiche['telephone'] === null) {
        $fiche['manques'][] = 'Téléphone ou courriel';
    }
    return $fiche;
}

function contactValiderPatch(array $patch): array
{
    $limites = ['nom' => 160, 'telephone' => 60, 'courriel' => 254];
    if (array_diff_key($patch, $limites)) {
        throw new InvalidArgumentException('Champ de contact inconnu.');
    }
    $valeurs = $erreurs = [];
    foreach ($patch as $champ => $raw) {
        $valeur = demandeChamp($patch, $champ, $limites[$champ], $erreurs);
        if ($champ === 'courriel' && $valeur !== null && !filter_var($valeur, FILTER_VALIDATE_EMAIL)) {
            $erreurs[$champ] = 'Courriel à vérifier.';
        }
        if (!isset($erreurs[$champ])) {
            $valeurs[$champ] = $valeur;
        }
    }
    return [$valeurs, $erreurs];
}

/** Appel sous le verrou d'écriture du formulaire ou de la confirmation vocale. */
function contactEnregistrer(PDO $db, array $user, array $patch, ?int $id = null, ?int $revision = null): array
{
    demandeAutoriserCapture($db, $user, 'karukera');
    $fiche = $id === null ? null : contactFiche($db, $id);
    if ($id !== null && (!$fiche || $fiche['archive_le'] || $fiche['revision'] !== $revision)) {
        throw new CoordinationConflit('La fiche du contact a changé. Relisez sa version actuelle.');
    }
    [$champs,$erreurs] = contactValiderPatch($patch);
    $vides = ['nom'=>null,'telephone'=>null,'courriel'=>null];
    $avant = array_intersect_key($fiche ?? [],$vides) + $vides;
    $valeurs = array_replace($avant,$champs);
    if ($fiche && $erreurs && $valeurs === $avant) {
        throw new DemandeInvalide($erreurs);
    }
    if ($id === null) {
        $db->exec('INSERT INTO contact DEFAULT VALUES');
        $id = (int) $db->lastInsertId();
    }
    coordinationQuery($db, 'INSERT INTO contact_version (contact_id, nom, telephone, courriel) VALUES (?, ?, ?, ?)',
        [$id, $valeurs['nom'], $valeurs['telephone'], $valeurs['courriel']]);
    return contactFiche($db, $id) + ['avertissements' => array_values($erreurs),
        'a_revoir' => array_filter(array_intersect_key($patch, $erreurs), 'is_string')];
}

function traiterContacts(string $method, array $user): void
{
    $db = localDatabase();
    migrateLocalDatabase($db);
    try {
        demandeAutoriserCapture($db, $user, 'karukera');
    } catch (DemandeCaptureInterdite $e) {
        abortRequest(403, $e->getMessage());
    }
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $fiche = $id ? contactFiche($db, $id) : null;
    if (isset($_GET['id']) && !$fiche) {
        abortRequest(404, 'Contact introuvable.');
    }
    $form = $fiche || isset($_GET['nouveau']);
    $brouillon = $fiche ?? [];
    $error = '';
    $conflit = $dejaRecu = null;
    $notice = $_SESSION['contact_notice'] ?? '';
    unset($_SESSION['contact_notice']);
    if ($fiche && isset($_SESSION['contacts_a_revoir'][$id])) {
        $reprise = $_SESSION['contacts_a_revoir'][$id];
        unset($_SESSION['contacts_a_revoir'][$id]);
        if (!$fiche['archive_le'] && ($reprise['revision'] ?? null) === $fiche['revision']) {
            $brouillon = $reprise['champs'] + $brouillon;
        } elseif (!$fiche['archive_le'] && !isset($reprise['revision'])) {
            // Ancien message en session, sans révision : préserver toute coordonnée déjà renseignée.
            $brouillon = array_intersect_key($reprise, array_filter($fiche, static fn($v): bool => $v === null)) + $brouillon;
        } else {
            $notice = 'La fiche a changé depuis cet envoi. Les coordonnées enregistrées sont affichées.';
        }
    }
    $cle = bin2hex(random_bytes(16));
    if ($method === 'POST') {
        if (!validCsrf()) {
            abortRequest(403, 'Formulaire expiré.');
        }
        $action = $_POST['action'] ?? '';
        $cle = $_POST['cle'] ?? '';
        if (!$form || !in_array($action, ['enregistrer','archiver'], true)
            || !is_string($cle) || !preg_match('/\A[a-f0-9]{32}\z/D', $cle)) {
            abortRequest(400, 'Opération inconnue.');
        }
        $revision = filter_input(INPUT_POST, 'revision', FILTER_VALIDATE_INT);
        $patch = array_intersect_key($_POST, array_flip(['nom','courriel','telephone']));
        $brouillon = $patch + $brouillon;
        try {
            $resultat = coordinationTransaction($db, static function () use ($db, $action, $user, $id, $revision, $patch, $cle) {
                demandeAutoriserCapture($db, $user, 'karukera');
                $empreinte = coordinationFingerprint([$action, $id, $revision, $patch]);
                $recu = coordinationQuery($db, 'SELECT * FROM contact_operation WHERE acteur = ? AND cle = ?',
                    [$user['username'], $cle])->fetch();
                if ($recu) {
                    if ($recu['empreinte'] !== $empreinte) {
                        throw new CoordinationConflit('Cette opération a déjà enregistré une autre saisie.');
                    }
                    [, $erreurs] = $action === 'enregistrer' ? contactValiderPatch($patch) : [[], []];
                    $actuelle = contactFiche($db, (int) $recu['contact_id']);
                    if ($actuelle['archive_le']) $erreurs = [];
                    if ($erreurs) {
                        // L'écriture initiale a ajouté la première version suivant la révision du formulaire.
                        $enregistree = coordinationQuery($db, 'SELECT nom,telephone,courriel FROM contact_version
                            WHERE contact_id=? AND id>? ORDER BY id LIMIT 1', [$recu['contact_id'], $id ? $revision : 0])->fetch();
                        $erreurs = array_filter($erreurs, static fn(string $champ): bool =>
                            $enregistree && $enregistree[$champ] === $actuelle[$champ], ARRAY_FILTER_USE_KEY);
                    }
                    return ['id' => $recu['contact_id'], 'revision' => $actuelle['revision'], 'rejoue' => true,
                        'avertissements' => array_values($erreurs),
                        'a_revoir' => array_filter(array_intersect_key($patch, $erreurs), 'is_string')];
                }
                if ($action === 'archiver') {
                    $source = $id ? contactFiche($db, $id) : null;
                    if (!$source || $source['archive_le'] || $source['revision'] !== $revision) {
                        throw new CoordinationConflit('Le contact a changé. Relisez la fiche avant archivage.');
                    }
                    coordinationQuery($db, 'UPDATE contact SET archive_le = ? WHERE id = ?', [coordinationTimestamp(), $id]);
                    $saved = ['id' => $id, 'avertissements' => []];
                } else {
                    $saved = contactEnregistrer($db, $user, $patch, $id, $revision);
                }
                coordinationQuery($db, 'INSERT INTO contact_operation (acteur, cle, empreinte, contact_id) VALUES (?, ?, ?, ?)',
                    [$user['username'], $cle, $empreinte, $saved['id']]);
                return $saved;
            });
            $_SESSION['contact_notice'] = (!empty($resultat['rejoue']) ? 'Cet envoi a déjà été pris en compte.'
                : ($action === 'archiver' ? 'Contact archivé.' : 'Contact enregistré.'))
                . ' ' . implode(' ', $resultat['avertissements']);
            if (!empty($resultat['a_revoir'])) {
                $_SESSION['contacts_a_revoir'][$resultat['id']] = ['revision' => $resultat['revision'], 'champs' => $resultat['a_revoir']];
            } else {
                unset($_SESSION['contacts_a_revoir'][$resultat['id']]);
            }
            redirect('/admin/contacts?id=' . (int) $resultat['id']);
        } catch (CoordinationConflit $e) {
            http_response_code(409);
            $error = $e->getMessage();
            $dejaRecu = coordinationQuery($db, 'SELECT contact_id FROM contact_operation WHERE acteur = ? AND cle = ?',
                [$user['username'], $cle])->fetchColumn();
            $conflit = $id && !$dejaRecu ? contactFiche($db, $id) : null;
            if ($conflit) {
                $fiche = $conflit;
                $revision = $conflit['revision'];
                $cle = bin2hex(random_bytes(16));
            }
        } catch (DemandeInvalide $e) {
            http_response_code(422);
            $error = implode(' ', $e->errors);
        } catch (PDOException $e) {
            http_response_code(503);
            $error = 'Le répertoire est indisponible. Gardez cette saisie et réessayez avec la même opération.';
        }
    }
    $archives = ($_GET['archives'] ?? '') === '1';
    $contacts = $form ? [] : $db->query(CONTACT_LECTURE . ($archives ? ' WHERE c.archive_le IS NOT NULL' : ' WHERE c.archive_le IS NULL')
        . ' ORDER BY v.nom COLLATE NOCASE, c.id')->fetchAll();
    $title = 'Contacts';
    require __DIR__ . '/views/contacts.php';
}
