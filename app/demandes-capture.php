<?php
declare(strict_types=1);

final class DemandeCaptureInterdite extends RuntimeException
{
}

/** Une écriture vocale n'accorde aucun droit implicite sur les demandes. */
function demandeAutoriserCapture(PDO $db, array $user, string $projet): void
{
    $nom = $user['username'] ?? '';
    $admin = ($user['role'] ?? '') === LOCAL_ROLE;
    $actif = $admin
        ? coordinationQuery($db, 'SELECT 1 FROM local_admin WHERE username = ? AND role = ?', [$nom, LOCAL_ROLE])
        : coordinationQuery($db, 'SELECT 1 FROM equipe_compte WHERE username = ? AND collaborateur_id = ?
            AND actif = 1 AND saisie_demandes = 1', [$nom, $user['collaborateur_id'] ?? null]);
    if ($projet !== 'karukera' || (!$admin && (($user['role'] ?? '') !== TEAM_ROLE || empty($user['saisie_demandes'])))
        || !$actif->fetchColumn()) {
        throw new DemandeCaptureInterdite('Ce compte ou ce projet ne permet pas la saisie des demandes.');
    }
}

function demandeLectureRecuCapture(PDO $db, array $user, string $projet, string $cle): ?array
{
    demandeAutoriserCapture($db, $user, $projet);
    return coordinationQuery($db, 'SELECT reservation_id AS id, revision, commande_capture AS execution_status,
        empreinte_requete, empreinte_instruction FROM reservation_ecriture
        WHERE auteur = ? AND cle_requete = ? AND commande_capture IS NOT NULL', [$user['username'], $cle])
        ->fetch(PDO::FETCH_ASSOC) ?: null;
}

function demandeVersionContactCapture(PDO $db, array $form): ?int
{
    if ($form['contact_id'] === null) {
        return null;
    }
    $version = coordinationQuery($db, 'SELECT id FROM contact_version WHERE id = ? AND contact_id = ?',
        [$form['contact_version_id'], $form['contact_id']])->fetchColumn();
    if (!$version) {
        throw new DemandeInvalide(['contact_id' => 'Vérifiez la référence du contact choisi.']);
    }
    return (int) $version;
}

/** Uniquement les coordonnées effectivement déclarées. Une homonymie laisse la référence libre. */
function demandeResoudreIdentiteCapture(PDO $db, array &$form, array &$mentions): void
{
    $champs = ['contact_nom' => 'v.nom', 'courriel' => 'v.courriel', 'telephone' => 'v.telephone'];
    $conditions = $params = [];
    foreach ($champs as $champ => $colonne) {
        if (isset($form[$champ]) && $form[$champ] !== '') {
            $conditions[] = "capture_identique($colonne, ?) = 1";
            $params[] = $form[$champ];
        }
    }
    unset($mentions['contact_identite']);
    if (!$conditions || !empty($form['contact_id'])) {
        return;
    }
    $db->sqliteCreateFunction('capture_identique', static fn (?string $value, string $mention): int =>
        preg_match('/\A' . preg_quote($mention, '/') . '\z/iu', $value ?? '') === 1 ? 1 : 0, 2);
    $rows = coordinationQuery($db, DEMANDE_CONTACT_SELECT . ' WHERE ' . implode(' AND ', $conditions)
        . ' LIMIT 2', $params)->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) === 1) {
        $form['contact_id'] = (int) $rows[0]['id'];
        $form['contact_version_id'] = (int) $rows[0]['contact_version_id'];
    } elseif (count($rows) === 2 || (!empty($form['contact_nom']) && count(coordinationQuery($db,
        DEMANDE_CONTACT_SELECT . ' WHERE capture_identique(v.nom, ?) LIMIT 2', [$form['contact_nom']])->fetchAll()) === 2)) {
        $mentions['contact_identite'] = 'Plusieurs contacts correspondent à la déclaration. Identité à préciser.';
    }
}

function demandeManquesCapture(array $fiche): array
{
    $manques = [];
    foreach (['contact_nom'=>'Nom du contact', 'activite'=>'Activité souhaitée',
        'date_souhaitee'=>'Date souhaitée', 'heure_souhaitee'=>'Heure de départ souhaitée'] as $champ => $label) {
        if (($fiche[$champ] ?? null) === null) {
            $manques[$champ] = $label;
        }
    }
    if (!$fiche['telephone'] && !$fiche['courriel']) {
        $manques['coordonnees'] = 'Téléphone ou courriel du contact';
    }
    if (!$fiche['participants']) {
        $manques['participants'] = 'Cavaliers à renseigner (nom, âge, poids, taille et niveau)';
    }
    foreach ($fiche['participants'] as $i => $row) {
        $personne = $row['id'] ?? "bloc_$i";
        foreach (['nom'=>'Nom', 'age'=>'Âge', 'poids'=>'Poids', 'taille'=>'Taille', 'niveau'=>'Niveau'] as $champ => $label) {
            if ($row[$champ] === null) {
                $manques["participants.$personne.$champ"] = $label . ' du cavalier ' . ($i + 1);
            }
        }
        if ($fiche['activite'] === 'balade_main' && empty($row['meneur_ref'])) {
            $manques["participants.$personne.meneur_ref"] = 'Adulte meneur à désigner pour le cavalier ' . ($i + 1);
        }
    }
    return $manques;
}

function demandeMentionsCapture(array $anciennes, array $patch): array
{
    foreach ($patch as $champ => $mention) {
        if (!is_string($champ) || !preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $champ)
            || ($mention !== null && (!is_string($mention) || !preg_match('/\A[^\p{Cc}]{1,500}\z/u', $mention)))) {
            throw new DemandeInvalide(['mentions' => 'La mention déclarée ne correspond pas au champ attendu.']);
        }
        if ($mention === null) {
            unset($anciennes[$champ]);
        } else {
            $anciennes[$champ] = $mention;
        }
    }
    return $anciennes;
}

/** Les IDs de participation proviennent de la fiche en cours et sont vérifiés dans la transaction. */
function demandeFusionnerParticipantsCapture(array $actuels, mixed $patch, bool $adultes, array &$mentions, bool $manuel = false): array
{
    if (!is_array($patch) || !array_is_list($patch)) {
        throw new DemandeInvalide(['participants' => 'Les personnes déclarées sont illisibles.']);
    }
    $index = [];
    foreach ($actuels as $i => $row) {
        $index[(int) $row['id']] = $i;
    }
    $champs = $adultes ? ['id','ref','nom'] : ['id','nom','age','poids','taille','niveau','meneur_ref'];
    $vus = [];
    foreach ($patch as $row) {
        if (!is_array($row) || array_diff(array_keys($row), $champs)) {
            throw new DemandeInvalide(['participants' => 'Vérifiez les champs de la personne déclarée.']);
        }
        if (isset($row['id'])) {
            $id = filter_var($row['id'], FILTER_VALIDATE_INT);
            if (!$id || !isset($index[$id]) || isset($vus[$id])) {
                throw new DemandeInvalide(['participants' => 'La personne ciblée doit appartenir à ce dossier.']);
            }
            $vus[$id] = true;
            foreach ($row as $champ => $valeur) {
                if (!$manuel || (string) ($actuels[$index[$id]][$champ] ?? '') !== (is_scalar($valeur) ? (string) $valeur : '')) {
                    unset($mentions["participation_{$id}_$champ"]);
                }
            }
            $actuels[$index[$id]] = array_replace($actuels[$index[$id]], $row);
        } else {
            if (!$manuel && $index && empty($row['nom'])) {
                throw new DemandeInvalide(['participants' => 'Précisez la personne à compléter.']);
            }
            if ($adultes && !$manuel) {
                $row['ref'] ??= bin2hex(random_bytes(8));
            }
            $actuels[] = $row;
        }
    }
    return $actuels;
}

function demandePreparerCapture(PDO $db, ?array $dossier, array $patch, bool $manuel = false): array
{
    $scalaires = ['contact_nom','telephone','courriel','contact_id','contact_version_id','activite',
        'date_souhaitee','heure_arrivee','heure_souhaitee'];
    if ($manuel) $scalaires[] = 'moniteur_id';
    $autres = ['participants','adultes','mentions','effectif_declare'];
    if (array_diff(array_keys($patch), $scalaires, $autres) || !is_array($patch['mentions'] ?? [])) {
        throw new DemandeInvalide(['formulaire' => 'La commande contient un champ non reconnu.']);
    }
    $ancien = $dossier ?? [];
    $form = array_replace(array_intersect_key($ancien, array_flip($scalaires)),
        array_intersect_key($patch, array_flip($scalaires)));
    $form['fin_formulaire'] = '1';
    $form['revision'] = $ancien['revision'] ?? null;
    $form['moniteur_id'] = $manuel && array_key_exists('moniteur_id', $patch) ? $patch['moniteur_id'] : ($ancien['moniteur_id'] ?? null);
    $mentions = demandeMentionsCapture($ancien['mentions'] ?? [], $patch['mentions'] ?? []);
    foreach (['participants','adultes'] as $groupe) {
        $form[$groupe] = demandeFusionnerParticipantsCapture($ancien[$groupe] ?? [], $patch[$groupe] ?? [], $groupe === 'adultes', $mentions, $manuel);
    }
    foreach (array_intersect($scalaires, array_keys($patch)) as $champ) {
        if (!array_key_exists($champ, $patch['mentions'] ?? [])) {
            unset($mentions[$champ]);
        }
    }
    $effectif = array_key_exists('effectif_declare', $patch) ? $patch['effectif_declare'] : ($ancien['effectif_declare'] ?? null);
    if ($effectif !== null && filter_var($effectif, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) {
        if ((!is_string($effectif) && !is_int($effectif)) || !preg_match('/\A[^\p{Cc}]{1,60}\z/u', (string) $effectif)) {
            throw new DemandeInvalide(['effectif' => 'Le champ d’effectif est illisible.']);
        }
        $mentions['effectif'] = (string) $effectif;
        $effectif = $ancien['effectif_declare'] ?? null;
    }
    if (!$manuel && array_key_exists('contact_nom', $patch) && ($ancien['contact_nom'] ?? null) !== $patch['contact_nom']
        && !array_key_exists('contact_id', $patch)) {
        unset($form['contact_id'], $form['contact_version_id']);
    }
    demandeAjusterHeuresCapture($form, $patch, $mentions);
    $declarations = [];
    try {
        $values = demandeValider($form, $ancien['id'] ?? null, true);
    } catch (DemandeInvalide $invalides) {
        // Une déclaration inexploitable reste à vérifier. Les IDs, droits et contraintes de liens restent bloquants.
        foreach (array_keys($invalides->errors) as $champ) {
            $cleMention = null;
            if (in_array($champ, ['contact_nom','telephone','courriel','activite','date_souhaitee','heure_arrivee','heure_souhaitee'], true)) {
                if (!isset($form[$champ])) {
                    if ($champ === 'date_souhaitee') {
                        continue; // Le formulaire S01 demande aussi une date pour une heure illisible.
                    }
                    throw $invalides;
                }
                $brut = $form[$champ];
                $form[$champ] = $ancien[$champ] ?? null;
                $cleMention = $champ;
            } elseif (preg_match('/\A(participants|adultes)\.(\d+)\.(nom|age|poids|taille|niveau)\z/D', $champ, $m)) {
                [, $groupe, $i, $attribut] = $m;
                $brut = $form[$groupe][$i][$attribut];
                $personne = $form[$groupe][$i]['id'] ?? null;
                $inscrits = array_column($ancien[$groupe] ?? [], null, 'id');
                $form[$groupe][$i][$attribut] = $inscrits[$personne][$attribut] ?? null;
            } else {
                throw $invalides;
            }
            if (!is_string($brut) && !is_int($brut)) {
                throw $invalides;
            }
            $mention = (string) $brut;
            if (!preg_match('/\A[^\p{Cc}]{1,500}\z/u', $mention)) {
                if (!$manuel) throw $invalides;
                $mention = 'Valeur à ressaisir. ' . $invalides->errors[$champ];
            }
            if ($cleMention !== null) {
                $mentions[$cleMention] = $mention;
            } else {
                // La ligne n'a parfois encore aucun ID. L'écriture transactionnelle lui en attribue un.
                $declarations[$groupe][$i][$attribut] = $mention;
            }
        }
        demandeAjusterHeuresCapture($form, [], $mentions);
        $values = demandeValider($form, $ancien['id'] ?? null, true, $declarations['participants'] ?? []);
    }
    if (!$manuel && array_intersect(['contact_nom','courriel','telephone','contact_id'], array_keys($patch))) {
        demandeResoudreIdentiteCapture($db, $values, $mentions);
    }
    return [$values, ['mentions' => $mentions, 'declarations' => $declarations, 'effectif_declare' => $effectif]];
}

/** Une heure sans date reste déclarée avec son rôle, indépendamment de l'agenda. */
function demandeAjusterHeuresCapture(array &$form, array $patch, array &$mentions): void
{
    foreach (['heure_arrivee','heure_souhaitee'] as $heure) {
        $attente = $heure . '_sans_date';
        if (array_key_exists($heure, $patch)) {
            unset($mentions[$attente]);
        }
        if (empty($form['date_souhaitee']) && isset($form[$heure])
            && is_string($form[$heure]) && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/D', $form[$heure])) {
            $mentions[$attente] = $form[$heure];
            $form[$heure] = null;
        } elseif (!empty($form['date_souhaitee']) && isset($mentions[$attente]) && empty($form[$heure])) {
            $form[$heure] = $mentions[$attente];
            unset($mentions[$attente]);
        }
    }
}

function demandeResultatCapture(PDO $db, int $id, string $etat, int $revision): array
{
    $fiche = demandeFiche($db, $id);
    if (!$fiche) {
        throw new RuntimeException('Le dossier enregistré ne peut pas être relu.');
    }
    $fiche['record_id'] = $id;
    $fiche['execution_status'] = $etat;
    $fiche['operation_revision'] = $revision;
    $fiche['saved_fields'] = array_filter(array_intersect_key($fiche, array_flip(['contact_nom','courriel','telephone',
        'activite','date_souhaitee','heure_arrivee','heure_souhaitee','effectif_declare','participants','adultes'])),
        static fn($valeur) => $valeur !== null && $valeur !== []);
    return $fiche;
}

/** Une commande émise sous un contexte authentifié, une transaction, un reçu et une relecture. */
function demandeCapturer(PDO $db, array $user, string $projet, string $cle, array $patch,
    ?int $id = null, ?int $revision = null, ?string $empreinteInstruction = null, ?bool &$rejeu = null): array
{
    if (!preg_match('/\A[a-f0-9]{32}\z/D', $cle)
        || ($empreinteInstruction !== null && !preg_match('/\A[a-f0-9]{64}\z/D', $empreinteInstruction))
        || (($id === null) !== ($revision === null))) {
        throw new DemandeInvalide(['formulaire' => 'La référence de cette commande est invalide.']);
    }
    $empreinte = coordinationFingerprint(['capture/1', $projet, $id, $revision, $patch]);
    return coordinationTransaction($db, function () use (
        $db, $user, $projet, $cle, $patch, $id, $revision, $empreinte, $empreinteInstruction, &$rejeu
    ): array {
        $recu = demandeLectureRecuCapture($db, $user, $projet, $cle);
        $rejeu = (bool)$recu;
        if ($recu) {
            $identique = $empreinteInstruction !== null && $recu['empreinte_instruction'] !== null
                ? hash_equals($recu['empreinte_instruction'], $empreinteInstruction)
                : hash_equals($recu['empreinte_requete'], $empreinte);
            if (!$identique || ($id === null) !== ($recu['execution_status'] === 'created')
                || ($id !== null && ($id !== (int) $recu['id'] || $revision + 1 !== (int) $recu['revision']))) {
                throw new CoordinationConflit('Cette commande a déjà enregistré un autre contenu. Relisez le dossier.');
            }
            return demandeResultatCapture($db, (int) $recu['id'], $recu['execution_status'], (int) $recu['revision']);
        }
        $dossier = null;
        if ($id !== null) {
            $dossier = demandeFiche($db, $id);
            if (!$dossier || !$dossier['capture_progressive'] || $dossier['statut'] !== 'demande') {
                throw new DemandeInvalide(['formulaire' => 'La complétion vise uniquement une demande en capture progressive.']);
            }
            if ((int) $dossier['revision'] !== $revision) {
                throw new CoordinationConflit('Le dossier a changé. Relisez sa version actuelle avant d’appliquer le complément.');
            }
            if (!$patch) {
                throw new DemandeInvalide(['formulaire' => 'Précisez le renseignement à compléter.']);
            }
        }
        [$values, $capture] = demandePreparerCapture($db, $dossier, $patch);
        $capture['empreinte_instruction'] = $empreinteInstruction;
        $recordId = demandeEcrireVersion($db, $id, $user['username'], $cle, $values, $empreinte, 'dictee_operateur', $capture);
        return demandeResultatCapture($db, $recordId, $id === null ? 'created' : 'updated', ($revision ?? 0) + 1);
    });
}
