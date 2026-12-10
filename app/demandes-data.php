<?php
declare(strict_types=1);

require_once __DIR__ . '/coordination-data.php';
require_once __DIR__ . '/client-catalogue.php';
require_once __DIR__ . '/demandes-meneurs.php';
require_once __DIR__ . '/demandes-departs.php';
require_once __DIR__ . '/demandes-capture.php';

function demandeActivites(): array
{
    $activites = array_map(static fn (array $offre): string => $offre['nom'], clientOffers());
    $activites['balad'] .= ' · balade en mer';
    $activites['balade_main'] = 'Balade en main';
    return $activites;
}

final class DemandeInvalide extends InvalidArgumentException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}

function demandeChamp(array $input, string $key, int $max, array &$errors, string $prefix = ''): ?string
{
    $raw = $input[$key] ?? '';
    if (!is_string($raw) && !is_int($raw)) {
        $errors[$prefix . $key] = 'Saisissez une valeur pour ce champ.';
        return null;
    }
    $value = trim((string) $raw);
    if (preg_match('/\A[^\p{Cc}]{0,' . $max . '}\z/u', $value) !== 1) {
        $errors[$prefix . $key] = "Saisissez au plus $max caractères sur une ligne.";
        return null;
    }
    return $value === '' ? null : $value;
}

function demandeIdentifiant(array $input, string $key, array &$errors, string $prefix = ''): ?int
{
    $value = demandeChamp($input, $key, 19, $errors, $prefix);
    if ($value === null) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !ctype_digit($value)) {
        $errors[$prefix . $key] = 'La référence est invalide.';
        return null;
    }
    return $id;
}

/** Unités affichées en kg ou cm ; stockage entier au millième de l’unité. */
function demandeMesure(array $row, string $key, array &$errors, string $prefix): ?int
{
    $value = demandeChamp($row, $key, 19, $errors, $prefix);
    if ($value === null) {
        return null;
    }
    if (preg_match('/\A(\d{1,12})(?:[,.](\d{1,3}))?\z/', $value, $parts)) {
        $milli = (int) $parts[1] * 1000 + (int) str_pad($parts[2] ?? '', 3, '0');
        if ($milli > 0) {
            return $milli;
        }
    }
    $errors[$prefix . $key] = 'Saisissez un nombre positif avec au plus trois décimales.';
    return null;
}

function demandeMesureAffichee(?int $milli): ?string
{
    if ($milli === null) {
        return null;
    }
    $fraction = rtrim(str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT), '0');
    return (string) intdiv($milli, 1000) . ($fraction === '' ? '' : '.' . $fraction);
}

function demandeValider(array $input, ?int $id, bool $captureExplicite = false, array $declarationsCavaliers = []): array
{
    $errors = [];
    if (($input['fin_formulaire'] ?? '') !== '1') {
        $errors['formulaire'] = 'Le formulaire est arrivé incomplet. Vérifiez la saisie avant de réessayer.';
    }
    $values = [
        'revision' => demandeIdentifiant($input, 'revision', $errors),
        'contact_id' => demandeIdentifiant($input, 'contact_id', $errors),
        'contact_version_id' => demandeIdentifiant($input, 'contact_version_id', $errors),
        'contact_nom' => demandeChamp($input, 'contact_nom', 160, $errors),
        'telephone' => demandeChamp($input, 'telephone', 60, $errors),
        'courriel' => demandeChamp($input, 'courriel', 254, $errors),
        'activite' => demandeChamp($input, 'activite', 64, $errors),
        'date_souhaitee' => demandeChamp($input, 'date_souhaitee', 10, $errors),
        'heure_souhaitee' => demandeChamp($input, 'heure_souhaitee', 5, $errors),
        'heure_arrivee' => demandeChamp($input, 'heure_arrivee', 5, $errors),
        'moniteur_id' => demandeIdentifiant($input, 'moniteur_id', $errors),
        'participants' => [],
    ];
    if ($id !== null && $values['revision'] === null) {
        $errors['revision'] = 'Rouvrez cette fiche pour vérifier sa version.';
    }
    if ($values['contact_nom'] === null && $values['telephone'] === null && $values['courriel'] === null
        && array_intersect(['contact_nom', 'telephone', 'courriel'], array_keys($input))) {
        // Effacer tous les renseignements du formulaire détache le contact de ce dossier.
        $values['contact_id'] = null;
        $values['contact_version_id'] = null;
    }
    if ($values['contact_id'] === null && $values['contact_version_id'] !== null) {
        $errors['contact_id'] = 'Sélectionnez le contact correspondant à ces coordonnées.';
    }
    if ($values['courriel'] !== null && !filter_var($values['courriel'], FILTER_VALIDATE_EMAIL)) {
        $errors['courriel'] = 'Vérifiez l’adresse de courriel.';
    }
    if ($values['activite'] !== null && !isset(demandeActivites()[$values['activite']])) {
        $errors['activite'] = 'Choisissez une activité du catalogue.';
    }
    $date = $values['date_souhaitee'];
    if ($date !== null && (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $p)
        || !checkdate((int) $p[2], (int) $p[3], (int) $p[1]))) {
        $errors['date_souhaitee'] = 'Indiquez une date valide.';
    }
    foreach (['heure_souhaitee', 'heure_arrivee'] as $key) {
        if ($values[$key] !== null && !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $values[$key])) {
            $errors[$key] = 'Saisissez une heure entre 00:00 et 23:59.';
        }
        if ($values[$key] !== null && $date === null) {
            $errors['date_souhaitee'] = 'Précisez la date correspondant à cet horaire.';
        }
    }
    $rows = $input['participants'] ?? [];
    if (!is_array($rows)) {
        $errors['participants'] = 'Les blocs des participants sont invalides.';
        $rows = [];
    }
    $existingIds = [];
    foreach ($rows as $index => $row) {
        if (!is_array($row) || !is_int($index) || $index < 0) {
            $errors['participants'] = 'Vérifiez les blocs des participants.';
            continue;
        }
        $prefix = "participants.$index.";
        $age = demandeChamp($row, 'age', 9, $errors, $prefix);
        if ($age !== null && !ctype_digit($age)) {
            $errors[$prefix . 'age'] = 'Indiquez l’âge déclaré en années entières.';
        }
        $participant = [
            'id' => demandeIdentifiant($row, 'id', $errors, $prefix),
            'nom' => demandeChamp($row, 'nom', 160, $errors, $prefix),
            'age_ans' => $age === null ? null : (int) $age,
            'poids_g' => demandeMesure($row, 'poids', $errors, $prefix),
            'taille_milli_cm' => demandeMesure($row, 'taille', $errors, $prefix),
            'niveau' => demandeChamp($row, 'niveau', 160, $errors, $prefix),
        ];
        $meneur = demandeChamp($row, 'meneur_ref', 16, $errors, $prefix);
        if ($meneur !== null) {
            $participant['meneur_ref'] = $meneur;
        }
        if ($participant['id'] !== null) {
            if ($id === null || isset($existingIds[$participant['id']])) {
                $errors[$prefix . 'id'] = 'Vérifiez la référence de ce participant.';
            }
            $existingIds[$participant['id']] = true;
        }
        if (isset($declarationsCavaliers[$index]) || array_filter($participant, static fn ($field) => $field !== null)) {
            $values['participants'][$index] = $participant;
        }
    }
    $hasContent = array_filter(array_diff_key($values, ['revision' => true, 'participants' => true]),
        static fn ($value) => $value !== null);
    $adultes = demandeAdultesValides($input['adultes'] ?? [], $id, $errors);
    if (!$captureExplicite && !$hasContent && !$values['participants'] && !$adultes) {
        $errors['formulaire'] ??= 'Renseignez au moins une information sur la demande.';
    }
    // Garder les empreintes des écritures v5 pour le réessai d'un ancien formulaire.
    if ($adultes) {
        $values['adultes'] = $adultes;
    }
    demandeVerifierMeneurs($values + ['adultes' => []], $errors);
    if ($errors) {
        throw new DemandeInvalide($errors);
    }
    return $values;
}

const DEMANDE_CONTACT_SELECT = 'SELECT c.id, v.id AS contact_version_id, v.nom AS contact_nom, v.telephone, v.courriel
    FROM contact c JOIN contact_version v ON c.archive_le IS NULL AND v.id =
        (SELECT MAX(dernier.id) FROM contact_version dernier WHERE dernier.contact_id = c.id)';

function demandeContact(PDO $db, int $id): ?array
{
    return coordinationQuery($db, DEMANDE_CONTACT_SELECT . ' WHERE c.id = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function demandeContacts(PDO $db, string $recherche, ?int $limite = null): array
{
    $recherche = trim($recherche);
    if ($recherche === '') {
        return [];
    }
    // Le LIKE de SQLite ne reconnaît pas la casse des lettres accentuées.
    $expression = '/' . preg_quote($recherche, '/') . '/iu';
    $db->sqliteCreateFunction('contact_correspond',
        static fn (?string $value): int => preg_match($expression, $value ?? '') === 1 ? 1 : 0, 1);
    return coordinationQuery($db, DEMANDE_CONTACT_SELECT . '
        WHERE contact_correspond(v.nom) OR contact_correspond(v.telephone) OR contact_correspond(v.courriel)
        ORDER BY v.nom COLLATE NOCASE, c.id' . ($limite === null ? '' : ' LIMIT ' . max(1, $limite)))->fetchAll(PDO::FETCH_ASSOC);
}

function demandeInscrireContact(PDO $db, array $values, ?int $versionDuDossier): ?int
{
    $id = $values['contact_id'];
    $coordonnees = [$values['contact_nom'], $values['telephone'], $values['courriel']];
    if ($id !== null) {
        $known = demandeContact($db, $id);
        if (!$known) {
            if ($versionDuDossier !== null && ($values['contact_version_id'] ?? $versionDuDossier) === $versionDuDossier) {
                $historique = coordinationQuery($db, 'SELECT nom, telephone, courriel FROM contact_version
                    WHERE id = ? AND contact_id = ?', [$versionDuDossier, $id])->fetch(PDO::FETCH_NUM);
                if ($historique && ($coordonnees === $historique || $coordonnees === [null, null, null])) {
                    return $versionDuDossier;
                }
            }
            throw new DemandeInvalide(['contact_id' => 'Le contact sélectionné est introuvable.']);
        }
        $versionLue = $values['contact_version_id'] ?? $versionDuDossier;
        $source = null;
        if ($versionLue !== null) {
            $source = coordinationQuery($db, 'SELECT nom, telephone, courriel FROM contact_version
                WHERE id = ? AND contact_id = ?', [$versionLue, $id])->fetch(PDO::FETCH_NUM);
            if (!$source && $values['contact_version_id'] !== null) {
                throw new DemandeInvalide(['contact_id' => 'Sélectionnez à nouveau le contact pour reprendre sa fiche.']);
            }
        }
        $latest = [$known['contact_nom'], $known['telephone'], $known['courriel']];
        if ($coordonnees === [null, null, null]) {
            $coordonnees = $source ?: $latest;
        }
        // Déposer un dossier avec les coordonnées lues lors de l'appel ne remet
        // jamais cette version au sommet du répertoire.
        if ($source === $coordonnees) {
            return (int) $versionLue;
        }
        if ($latest === $coordonnees) {
            return (int) $known['contact_version_id'];
        }
        if (!$source || (int) $versionLue !== (int) $known['contact_version_id']) {
            throw new DemandeInvalide(['contact_id' => 'Les coordonnées du répertoire ont changé. Recherchez et sélectionnez à nouveau ce contact avant de modifier ses coordonnées.']);
        }
    } elseif ($coordonnees === [null, null, null]) {
        return null;
    } else {
        $db->exec('INSERT INTO contact DEFAULT VALUES');
        $id = (int) $db->lastInsertId();
    }
    coordinationQuery($db, 'INSERT INTO contact_version (contact_id, nom, telephone, courriel) VALUES (?, ?, ?, ?)',
        [$id, ...$coordonnees]);
    return (int) $db->lastInsertId();
}

function demandeEnregistrer(PDO $db, array $input, string $auteur, string $cle, ?int $id = null,
    string $canal = 'telephone', ?Closure $verifierProposition = null): int
{
    if (!preg_match('/\A[a-f0-9]{32}\z/', $cle) || ($input['fin_formulaire'] ?? '') !== '1') {
        throw new DemandeInvalide(['formulaire' => 'Rouvrez le formulaire pour enregistrer la demande.']);
    }
    $errors = [];
    $revision = demandeIdentifiant($input, 'revision', $errors);
    if ($errors || ($id !== null && $revision === null)) {
        throw new DemandeInvalide(['revision' => 'Rouvrez cette fiche pour vérifier sa version.']);
    }
    // L’identité porte sur la saisie reçue, avant fusion avec une fiche qui peut ensuite changer.
    $patch = [];
    foreach (['contact_nom','telephone','courriel','activite','date_souhaitee','heure_souhaitee','heure_arrivee',
        'contact_id','contact_version_id','moniteur_id','participants','adultes'] as $champ) {
        if (array_key_exists($champ, $input)) $patch[$champ] = $input[$champ] === '' ? null : $input[$champ];
    }
    foreach (['participants', 'adultes'] as $groupe) {
        if (!array_key_exists($groupe, $patch)) continue;
        if (!is_array($patch[$groupe]) || array_filter(array_keys($patch[$groupe]), static fn($i) => !is_int($i) || $i < 0)) {
            throw new DemandeInvalide([$groupe => 'Vérifiez les lignes de personnes du dossier.']);
        }
        $patch[$groupe] = array_values($patch[$groupe]);
        foreach ($patch[$groupe] as &$ligne) {
            if (!is_array($ligne)) throw new DemandeInvalide([$groupe => 'La ligne reçue est illisible.']);
            if (isset($ligne['id']) && !is_string($ligne['id']) && !is_int($ligne['id'])) {
                throw new DemandeInvalide([$groupe => 'Vérifiez la référence de la personne.']);
            }
            if (($ligne['id'] ?? null) === '') unset($ligne['id']);
            ksort($ligne);
        }
        unset($ligne);
    }
    $retirer = $input['retirer_mentions'] ?? [];
    if (!is_array($retirer) || !array_is_list($retirer) || array_filter($retirer, static fn($key) => !is_string($key))) {
        throw new DemandeInvalide(['mentions' => 'Vérifiez les déclarations à retirer.']);
    }
    sort($retirer);
    $empreinte = coordinationFingerprint(['formulaire/adm-01', $id, $revision, $patch, $retirer]);
    return coordinationTransaction($db, function () use ($db, $id, $revision, $auteur, $cle, $input, $patch, $retirer, $empreinte, $canal, $verifierProposition): int {
        if ($verifierProposition !== null) {
            $verifierProposition($db);
        }
        $recu = coordinationQuery($db, 'SELECT reservation_id, empreinte_requete FROM reservation_ecriture
            WHERE auteur = ? AND cle_requete = ?', [$auteur, $cle])->fetch();
        if ($recu) {
            if (!hash_equals($recu['empreinte_requete'], $empreinte)) {
                // Les anciens formulaires S01 utilisent l’empreinte des valeurs validées.
                try {
                    $ancienne = coordinationFingerprint([$id, demandeValider($input, $id)]);
                } catch (DemandeInvalide) {
                    $ancienne = '';
                }
                if ($retirer || !hash_equals($recu['empreinte_requete'], $ancienne)) {
                    throw new CoordinationConflit('Un autre contenu a déjà été enregistré avec ce formulaire.');
                }
            }
            return (int) $recu['reservation_id'];
        }
        $dossier = $id === null ? null : demandeFiche($db, $id);
        if ($id !== null && (!$dossier || (int) $dossier['revision'] !== $revision)) {
            throw new CoordinationConflit('Ce dossier a changé depuis son ouverture. Relisez la version enregistrée avant de reprendre votre correction.');
        }
        $affiche = demandeValeursFormulaire($dossier ?? []);
        foreach ($patch as $champ => $raw) {
            if ($dossier && !in_array($champ, ['participants','adultes'], true) && (is_scalar($raw) || $raw === null)
                && (string) $raw === (string) ($affiche[$champ] ?? '')) {
                unset($patch[$champ]); // Un champ inchangé laisse sa déclaration en attente.
            }
        }
        foreach ($retirer as $champ) {
            if (!array_key_exists($champ, $dossier['mentions'] ?? [])) {
                throw new DemandeInvalide(['mentions' => 'Cette déclaration est introuvable sur la fiche.']);
            }
            $patch['mentions'][$champ] = null;
        }
        if (array_key_exists('date_souhaitee',$patch) && !empty($dossier['capture_progressive'])) {
            foreach (['jour_souhaite','mois_souhaite','annee_souhaitee'] as $composante) {
                $patch['mentions'][$composante] = null;
                $patch['mentions']['source_'.$composante] = null;
            }
        }
        [$values, $capture] = demandePreparerCapture($db, $dossier, $patch, true);
        $progressive = !empty($dossier['capture_progressive']) || $capture['mentions'] || $capture['declarations'] || !array_filter($values);
        // Une correction d’une dictée conserve son contact déclaré. Un appel manuel peut
        // créer ou versionner son contact dans le répertoire comme dans le parcours S01.
        $repertoire = empty($dossier['capture_progressive']) || ($dossier['canal'] ?? '') === 'telephone';
        return demandeEcrireVersion($db, $id, $auteur, $cle, $values, $empreinte, $canal,
            $progressive ? $capture : null, $repertoire);
    });
}

function demandeValeursFormulaire(array $dossier): array
{
    foreach (['heure_souhaitee', 'heure_arrivee'] as $champ) {
        $dossier[$champ] ??= $dossier['mentions'][$champ . '_sans_date'] ?? null;
    }
    return $dossier;
}

function demandeLibelleMention(string $champ, array $fiche): string
{
    if (preg_match('/\Aparticipation_(\d+)_(nom|age|poids|taille|niveau)\z/', $champ, $m)) {
        foreach (['participants' => 'Cavalier', 'adultes' => 'Adulte'] as $groupe => $label) {
            foreach ($fiche[$groupe] ?? [] as $i => $personne) {
                if ((int) $personne['id'] === (int) $m[1]) {
                    return $label . ' ' . ($i + 1) . ' · ' . ($m[2] === 'age' ? 'âge' : $m[2]);
                }
            }
        }
        return 'Participation n° ' . $m[1] . ' à vérifier · ' . $m[2];
    }
    if (preg_match('/\A(participants|adultes)_(\d+)_(nom|age|poids|taille|niveau)\z/', $champ, $m)) {
        $label = $m[1] === 'adultes' ? 'adulte' : 'cavalier';
        return 'Ancien bloc ' . $label . ' ' . ((int) $m[2] + 1) . ' · personne à vérifier · ' . $m[3];
    }
    return match ($champ) {
        'heure_arrivee_sans_date' => 'Arrivée déclarée', 'heure_souhaitee_sans_date' => 'Départ souhaité',
        'jour_souhaite'=>'Jour souhaité', 'mois_souhaite'=>'Mois souhaité', 'annee_souhaitee'=>'Année souhaitée',
        'source_jour_souhaite'=>'Origine du jour', 'source_mois_souhaite'=>'Origine du mois', 'source_annee_souhaitee'=>'Origine de l’année',
        'activite' => 'Activité déclarée', 'date_souhaitee' => 'Date souhaitée', 'heure_arrivee' => 'Heure d’arrivée',
        'heure_souhaitee' => 'Heure souhaitée', 'telephone' => 'Téléphone', 'courriel' => 'Courriel',
        'contact_nom' => 'Nom du contact', default => str_replace('_', ' ', $champ),
    };
}

/** Appelée sous BEGIN IMMEDIATE par les services de saisie et de capture. */
function demandeEcrireVersion(PDO $db, ?int $id, string $auteur, string $cle, array $values,
    string $empreinte, string $canal, ?array $capture = null, bool $repertoireManuel = false): int
{
    $previous = coordinationQuery($db, 'SELECT reservation_id, empreinte_requete FROM reservation_ecriture
        WHERE auteur = ? AND cle_requete = ?', [$auteur, $cle])->fetch(PDO::FETCH_ASSOC);
    if ($previous) {
        if ($previous['empreinte_requete'] !== $empreinte) {
            throw new CoordinationConflit('Un autre contenu a déjà été enregistré avec ce formulaire.');
        }
        return (int) $previous['reservation_id'];
    }
    $revision = 1;
    $operationCapture = $capture === null ? null : ($id === null ? 'created' : 'updated');
    $versionDuDossier = null;
    if ($id !== null) {
        $dossier = coordinationQuery($db, 'SELECT revision, contact_version_id, depart_id, activite, date_souhaitee, heure_souhaitee,
            capture_progressive, mentions_declarees, effectif_declare, moniteur_id, archivee_le
            FROM reservation WHERE id = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$dossier || (int) $dossier['revision'] !== $values['revision']) {
            throw new CoordinationConflit('Ce dossier a changé depuis son ouverture. Relisez la version enregistrée avant de reprendre votre correction.');
        }
        if ($dossier['archivee_le'] !== null) {
            throw new CoordinationConflit('La demande est archivée.');
        }
        if ($dossier['depart_id'] !== null) {
            foreach (['activite', 'date_souhaitee', 'heure_souhaitee'] as $champ) {
                if ($values[$champ] !== $dossier[$champ]) {
                    throw new DemandeInvalide([$champ => 'Retirez d’abord la demande du départ commun depuis sa fiche pour changer ce rendez-vous.']);
                }
            }
        }
        $revision = (int) $dossier['revision'] + 1;
        $versionDuDossier = $dossier['contact_version_id'];
    }
    if ($values['moniteur_id'] !== null && $values['moniteur_id'] !== ($dossier['moniteur_id'] ?? null) && !coordinationQuery($db,
        'SELECT 1 FROM collaborateur WHERE id = ? AND archive_le IS NULL', [$values['moniteur_id']])->fetchColumn()) {
        throw new DemandeInvalide(['moniteur_id' => 'Le collaborateur sélectionné est introuvable.']);
    }
    // Le formulaire manuel peut reprendre une capture sans créer une personne dans le répertoire.
    if ($capture === null && !empty($dossier['capture_progressive'])) {
        $mentions = json_decode($dossier['mentions_declarees'], true, flags: JSON_THROW_ON_ERROR);
        demandeAjusterHeuresCapture($values, [], $mentions);
        foreach (['activite','date_souhaitee','heure_souhaitee','heure_arrivee','courriel','telephone'] as $champ) {
            if ($values[$champ] !== null) {
                unset($mentions[$champ]);
            }
        }
        if ($values['heure_souhaitee'] !== null) {
            unset($mentions['horaire_approximatif'], $mentions['heure_souhaitee_sans_date']);
        }
        if ($values['contact_id'] !== null) {
            unset($mentions['contact_identite']);
        }
        $capture = ['mentions' => $mentions, 'effectif_declare' => $dossier['effectif_declare']];
    }
    $contactVersion = $capture === null || $repertoireManuel ? demandeInscrireContact($db, $values, $versionDuDossier)
        : demandeVersionContactCapture($db, $values);
    $now = coordinationTimestamp();
    $fields = [$contactVersion, $values['activite'], $values['date_souhaitee'], $values['heure_souhaitee'],
        $values['heure_arrivee'], $values['moniteur_id'], $auteur, $now];
    if ($id === null) {
        coordinationQuery($db, 'INSERT INTO reservation (canal, contact_version_id, activite, date_souhaitee,
            heure_souhaitee, heure_arrivee, moniteur_id, modifie_par, modifie_le, cree_par, cree_le)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$canal, ...$fields, $auteur, $now]);
        $id = (int) $db->lastInsertId();
    } else {
        coordinationQuery($db, 'UPDATE reservation SET contact_version_id = ?, activite = ?, date_souhaitee = ?,
            heure_souhaitee = ?, heure_arrivee = ?, moniteur_id = ?, modifie_par = ?, modifie_le = ?, revision = ? WHERE id = ?',
            [...$fields, $revision, $id]);
    }
    $adultes = demandeInscrireAdultes($db, $id, $values['adultes'] ?? []);
    // Libérer les liens pendant la transaction autorise l'échange de deux meneurs.
    coordinationQuery($db, 'UPDATE participation SET meneur_id = NULL WHERE reservation_id = ? AND meneur_id IS NOT NULL', [$id]);
    $existing = coordinationQuery($db, "SELECT id FROM participation WHERE reservation_id = ? AND role = 'cavalier'", [$id])->fetchAll(PDO::FETCH_COLUMN);
    $remaining = array_fill_keys($existing, true);
    foreach ($values['participants'] as $index => $row) {
        $meneurId = isset($row['meneur_ref']) ? $adultes[$row['meneur_ref']] : null;
        $fields = [$index, $row['nom'], $row['age_ans'], $row['poids_g'], $row['taille_milli_cm'], $row['niveau'], $meneurId];
        if ($row['id'] === null) {
            coordinationQuery($db, 'INSERT INTO participation
                (role, ordre_bloc, nom, age_ans, poids_g, taille_milli_cm, niveau, meneur_id, reservation_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                ['cavalier', ...$fields, $id]);
            $row['id'] = (int) $db->lastInsertId();
        } elseif (isset($remaining[$row['id']])) {
            coordinationQuery($db, 'UPDATE participation SET ordre_bloc = ?, nom = ?, age_ans = ?, poids_g = ?,
                taille_milli_cm = ?, niveau = ?, meneur_id = ? WHERE id = ? AND reservation_id = ?', [...$fields, $row['id'], $id]);
            unset($remaining[$row['id']]);
        } else {
            throw new DemandeInvalide(["participants.$index.id" => 'Ce participant ne figure pas sur ce dossier.']);
        }
        foreach ($capture['declarations']['participants'][$index] ?? [] as $champ => $mention) {
            $capture['mentions']['participation_' . $row['id'] . '_' . $champ] = $mention;
        }
    }
    if ($remaining) {
        throw new DemandeInvalide(['participants' => 'Un participant enregistré manque dans la saisie. Rouvrez le dossier pour conserver tous les participants.']);
    }
    if ($capture !== null) {
        foreach ($capture['declarations']['adultes'] ?? [] as $index => $declarations) {
            $adulteId = $adultes[$values['adultes'][$index]['ref']];
            foreach ($declarations as $champ => $mention) {
                $capture['mentions']["participation_{$adulteId}_$champ"] = $mention;
            }
        }
        coordinationQuery($db, 'UPDATE reservation SET capture_progressive = 1, contact_nom_declare = ?,
            telephone_declare = ?, courriel_declare = ?, effectif_declare = ?, mentions_declarees = ? WHERE id = ?',
            [$values['contact_nom'], $values['telephone'], $values['courriel'], $capture['effectif_declare'],
             json_encode((object) $capture['mentions'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $id]);
    }
    coordinationQuery($db, 'INSERT INTO reservation_ecriture
        (auteur, cle_requete, empreinte_requete, reservation_id, revision, cree_le, commande_capture, empreinte_instruction)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$auteur, $cle, $empreinte, $id, $revision, $now, $operationCapture, $capture['empreinte_instruction'] ?? null]);
    return $id;
}

function demandeFiche(PDO $db, int $id, ?int $moniteurId = null): ?array
{
    // Une lecture SQLite unique garantit que l'encadrant et toutes ses lignes
    // proviennent de la même version du dossier, même lors d'un changement d'encadrant.
    $contacts = $moniteurId === null
        ? ', v.contact_id, v.id AS contact_version_id, r.moniteur_id, r.mentions_declarees,
            CASE WHEN r.capture_progressive = 1 THEN r.contact_nom_declare ELSE v.nom END AS contact_nom,
            CASE WHEN r.capture_progressive = 1 THEN r.telephone_declare ELSE v.telephone END AS telephone,
            CASE WHEN r.capture_progressive = 1 THEN r.courriel_declare ELSE v.courriel END AS courriel'
        : '';
    $join = $moniteurId === null ? ' LEFT JOIN contact_version v ON v.id = r.contact_version_id' : '';
    $scope = $moniteurId === null ? '' : ' AND r.moniteur_id = ?';
    $params = $moniteurId === null ? [$id] : [$id, $moniteurId];
    $lignes = coordinationQuery($db, "SELECT r.id, r.revision, r.statut, r.canal, r.capture_progressive, r.effectif_declare,
        r.depart_id, r.activite, r.date_souhaitee, r.archivee_le,
        r.heure_souhaitee, r.heure_arrivee, COALESCE(c.nom,'Collaborateur n° '||c.id) AS moniteur_nom $contacts,
        p.id AS participation_id, p.role, p.adulte_ref, m.adulte_ref AS meneur_ref, p.nom, p.age_ans, p.poids_g, p.taille_milli_cm, p.niveau
        FROM reservation r LEFT JOIN collaborateur c ON c.id = r.moniteur_id $join
        LEFT JOIN participation p ON p.reservation_id = r.id LEFT JOIN participation m ON m.id = p.meneur_id WHERE r.id = ? $scope
        ORDER BY p.ordre_bloc, p.id", $params)->fetchAll(PDO::FETCH_ASSOC);
    if (!$lignes) {
        return null;
    }
    $fiche = array_diff_key($lignes[0], array_flip(['participation_id', 'role', 'adulte_ref', 'meneur_ref', 'nom', 'age_ans', 'poids_g', 'taille_milli_cm', 'niveau']));
    $fiche['participants'] = [];
    $fiche['adultes'] = [];
    foreach ($lignes as $ligne) {
        if ($ligne['role'] === 'adulte_accompagnateur') {
            $fiche['adultes'][] = ['id' => $ligne['participation_id'], 'ref' => $ligne['adulte_ref'], 'nom' => $ligne['nom']];
        } elseif ($ligne['participation_id'] !== null) {
            $fiche['participants'][] = [
                'id' => $ligne['participation_id'], 'nom' => $ligne['nom'], 'age' => $ligne['age_ans'],
                'poids' => demandeMesureAffichee($ligne['poids_g']), 'taille' => demandeMesureAffichee($ligne['taille_milli_cm']),
                'niveau' => $ligne['niveau'], 'meneur_ref' => $ligne['meneur_ref'],
            ];
        }
    }
    if ($moniteurId === null) {
        $fiche['mentions'] = json_decode($fiche['mentions_declarees'], true, flags: JSON_THROW_ON_ERROR);
        unset($fiche['mentions_declarees']);
        $fiche['missing_fields'] = demandeManquesCapture($fiche);
        $fiche['completion_status'] = $fiche['missing_fields'] || $fiche['mentions'] ? 'incomplete' : 'complete';
    }
    return $fiche;
}

/** Le périmètre du compte s'applique avant le décompte des cavaliers. */
function demandesParPeriode(PDO $db, string $condition, array $params, ?int $moniteurId): array
{
    $contact = $moniteurId === null ? ", CASE WHEN r.capture_progressive = 1 THEN r.contact_nom_declare ELSE v.nom END AS contact_nom,
        CASE WHEN r.capture_progressive = 1 THEN coalesce(r.telephone_declare,r.courriel_declare)
             ELSE coalesce(v.telephone,v.courriel) END IS NULL AS sans_coordonnees,
        EXISTS(SELECT 1 FROM json_each(r.mentions_declarees)) AS mentions_a_verifier" : '';
    $join = $moniteurId === null ? ' LEFT JOIN contact_version v ON v.id = r.contact_version_id' : '';
    if ($moniteurId !== null) {
        $condition .= ' AND r.moniteur_id = ?';
        $params[] = $moniteurId;
    }
    return coordinationQuery($db, "SELECT r.id, r.depart_id, r.activite, r.date_souhaitee, r.heure_souhaitee, r.heure_arrivee,
        r.statut, r.capture_progressive, r.effectif_declare, COALESCE(c.nom,'Collaborateur n° '||c.id) AS moniteur_nom $contact, COUNT(p.id) AS nb_participants,
        COUNT(p.id) - COUNT(p.poids_g) AS nb_sans_poids,
        SUM(CASE WHEN r.activite = 'balade_main' AND p.id IS NOT NULL AND p.meneur_id IS NULL THEN 1 ELSE 0 END) AS nb_sans_meneur,
        SUM(CASE WHEN p.id IS NOT NULL AND (p.nom IS NULL OR p.age_ans IS NULL OR p.poids_g IS NULL
            OR p.taille_milli_cm IS NULL OR p.niveau IS NULL) THEN 1 ELSE 0 END) AS nb_incomplets
        FROM reservation r LEFT JOIN collaborateur c ON c.id = r.moniteur_id $join
        LEFT JOIN participation p ON p.reservation_id = r.id AND p.role = 'cavalier' WHERE r.archivee_le IS NULL AND ($condition) GROUP BY r.id
        ORDER BY r.date_souhaitee, r.heure_souhaitee IS NULL, r.heure_souhaitee, r.id", $params)->fetchAll(PDO::FETCH_ASSOC);
}

function demandesSemaine(PDO $db, string $lundi, ?int $moniteurId = null): array
{
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $lundi, new DateTimeZone('America/Guadeloupe'));
    if (!$debut || $debut->format('Y-m-d') !== $lundi || $debut->format('N') !== '1') {
        throw new DemandeInvalide(['semaine' => 'Indiquez le lundi de la semaine à consulter.']);
    }
    return demandesParPeriode($db, 'r.heure_souhaitee IS NOT NULL AND r.date_souhaitee BETWEEN ? AND ?',
        [$lundi, $debut->modify('+6 days')->format('Y-m-d')], $moniteurId);
}

function demandesSansHoraire(PDO $db, ?int $moniteurId = null): array
{
    return demandesParPeriode($db, 'r.heure_souhaitee IS NULL', [], $moniteurId);
}

function demandesJour(PDO $db, string $jour, ?int $moniteurId): array
{
    return demandesParPeriode($db, 'r.date_souhaitee = ?', [$jour], $moniteurId);
}
