<?php
declare(strict_types=1);

function demandeAdultesValides(mixed $rows, ?int $dossierId, array &$errors): array
{
    if (!is_array($rows)) {
        $errors['adultes'] = 'Vérifiez les lignes des adultes présents.';
        return [];
    }
    $adultes = $refs = $ids = [];
    foreach ($rows as $index => $row) {
        if (!is_int($index) || $index < 0 || !is_array($row)) {
            $errors['adultes'] = 'Vérifiez les lignes des adultes présents.';
            continue;
        }
        $prefix = "adultes.$index.";
        $id = demandeIdentifiant($row, 'id', $errors, $prefix);
        $ref = demandeChamp($row, 'ref', 16, $errors, $prefix);
        $nom = demandeChamp($row, 'nom', 160, $errors, $prefix);
        if ($ref === null || !preg_match('/\A[a-f0-9]{16}\z/', $ref) || isset($refs[$ref])) {
            $errors[$prefix . 'ref'] = 'Chaque adulte doit avoir sa propre référence dans le dossier.';
            continue;
        }
        if ($id !== null) {
            if ($dossierId === null || isset($ids[$id])) {
                $errors[$prefix . 'id'] = 'Vérifiez la référence de cet adulte.';
            }
            $ids[$id] = true;
        }
        $refs[$ref] = true;
        $adultes[$index] = ['id' => $id, 'ref' => $ref, 'nom' => $nom];
    }
    return $adultes;
}

function demandeVerifierMeneurs(array $values, array &$errors): void
{
    $refs = array_column($values['adultes'], 'ref');
    $choisis = [];
    foreach ($values['participants'] as $index => $row) {
        $ref = $row['meneur_ref'] ?? null;
        if ($ref === null) {
            continue;
        }
        $key = "participants.$index.meneur_ref";
        if ($values['activite'] !== 'balade_main') {
            $errors[$key] = 'Le lien enfant–meneur concerne la balade en main. Retirez ce lien pour changer d’activité.';
        } elseif (!in_array($ref, $refs, true)) {
            $errors[$key] = 'Choisissez un adulte présent dans cette demande.';
        } elseif (isset($choisis[$ref])) {
            $errors[$key] = 'Cet adulte tient déjà le poney d’un autre enfant. Choisissez un autre adulte ou laissez le meneur à désigner.';
        }
        $choisis[$ref] = true;
    }
}

/** Écriture incluse dans la transaction de la demande. Renvoie ref du formulaire => id persistant. */
function demandeInscrireAdultes(PDO $db, int $dossierId, array $adultes): array
{
    $inscrits = coordinationQuery($db, "SELECT id, adulte_ref FROM participation
        WHERE reservation_id = ? AND role = 'adulte_accompagnateur'", [$dossierId])->fetchAll(PDO::FETCH_KEY_PAIR);
    $restants = $inscrits;
    $ids = [];
    foreach ($adultes as $index => $adulte) {
        $id = $adulte['id'];
        $ref = $adulte['ref'];
        if ($id === null) {
            if (in_array($ref, $inscrits, true)) {
                throw new DemandeInvalide(["adultes.$index.ref" => 'Cette référence appartient déjà à un adulte enregistré.']);
            }
            coordinationQuery($db, "INSERT INTO participation (reservation_id, role, ordre_bloc, adulte_ref, nom)
                VALUES (?, 'adulte_accompagnateur', ?, ?, ?)", [$dossierId, $index, $ref, $adulte['nom']]);
            $id = (int) $db->lastInsertId();
        } elseif (($restants[$id] ?? null) === $ref) {
            coordinationQuery($db, 'UPDATE participation SET ordre_bloc = ?, nom = ? WHERE id = ? AND reservation_id = ?',
                [$index, $adulte['nom'], $id, $dossierId]);
            unset($restants[$id]);
        } else {
            throw new DemandeInvalide(["adultes.$index.id" => 'Cet adulte ne correspond pas à la référence du dossier.']);
        }
        $ids[$ref] = $id;
    }
    if ($restants) {
        throw new DemandeInvalide(['adultes' => 'Un adulte enregistré manque dans la saisie. Rouvrez ce dossier avant de le corriger.']);
    }
    return $ids;
}
