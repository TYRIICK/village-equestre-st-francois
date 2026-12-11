<?php
declare(strict_types=1);

function clientAgendaDemoDatabase(bool $initialiser = false): ?PDO
{
    $file = localDirectory() . '/agenda-essai.sqlite';
    if (!$initialiser && !is_file($file)) {
        return null;
    }

    $db = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    if (!$initialiser && (int) $db->query('PRAGMA user_version')->fetchColumn() !== 2) {
        return null;
    }
    return $db;
}

function clientAgendaDemoLevels(): array
{
    return ['decouverte' => 'Découverte', 'au-pas' => 'À l’aise au pas', 'autonome' => 'Autonome'];
}

function clientAgendaDemoNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('America/Guadeloupe'));
}

function clientAgendaDemoCalendar(?PDO $db, string $offer): array
{
    $now = clientAgendaDemoNow();
    $slots = [];
    $levels = [];
    if ($db !== null) {
        $query = $db->prepare('SELECT creneau.*, GROUP_CONCAT(creneau_niveau.niveau) AS niveaux
            FROM creneau JOIN creneau_niveau ON creneau_niveau.creneau = creneau.identifiant
            WHERE offre = ? AND jour || \'T\' || debut > ? GROUP BY creneau.identifiant ORDER BY jour, debut');
        $query->execute([$offer, $now->format('Y-m-d\TH:i')]);
        foreach ($query as $row) {
            $eligible = explode(',', $row['niveaux']);
            $levels = array_merge($levels, $eligible);
            $slots[$row['identifiant']] = [
                'identifiant' => $row['identifiant'],
                'date' => new DateTimeImmutable($row['jour'], $now->getTimezone()),
                'debut' => $row['debut'],
                'fin' => $row['fin'],
                'decalage' => 0,
                'places' => (int) $row['places'],
                'niveaux' => $eligible,
            ];
        }
    }
    $first = reset($slots);
    return ['jour' => $first === false ? $now : $first['date'], 'creneaux' => $slots,
        'niveaux' => array_intersect_key(clientAgendaDemoLevels(), array_flip($levels))];
}

function clientAgendaDemoSendNotice(PDO $db, array $receipt): bool
{
    if ($receipt['avis_depose']) {
        return true;
    }
    $directory = localDirectory() . '/notifications-essai';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        return false;
    }

    $reference = $receipt['reference'];
    $level = clientAgendaDemoLevels()[$receipt['niveau'] ?? ''] ?? 'À préciser';
    $message = "Subject: Demande d'essai $reference\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
        . "Demande fictive enregistrée · À valider\r\n"
        . "Offre : {$receipt['offre']}\r\n"
        . "Créneau : {$receipt['jour']} {$receipt['debut']} (Guadeloupe)\r\n"
        . "Niveau déclaré : $level\r\n"
        . "Cavaliers : {$receipt['cavaliers']}\r\n"
        . "Meneurs : {$receipt['meneurs']} · Accompagnateurs : {$receipt['accompagnateurs']}\r\n"
        . "Paiement sur place après confirmation.\r\n";
    if (@file_put_contents($directory . '/' . $reference . '.eml', $message, LOCK_EX) !== strlen($message)) {
        return false;
    }
    $db->prepare('UPDATE demande SET avis_depose = 1 WHERE reference = ?')->execute([$reference]);
    return true;
}

function clientAgendaDemoValidKey(mixed $key): bool
{
    return is_string($key) && preg_match('/^DEMO-[0-9a-f]{24}$/D', $key) === 1;
}

function clientAgendaDemoFindReceipt(PDO $db, string $visitor, string $key): array|false
{
    $query = $db->prepare('SELECT demande.*, creneau.offre, creneau.jour, creneau.debut, creneau.fin
        FROM demande JOIN creneau ON creneau.identifiant = demande.creneau
        WHERE visiteur = ? AND cle = ?');
    $query->execute([$visitor, $key]);
    return $query->fetch();
}

function clientAgendaDemoFormatReceipt(array $receipt): array
{
    return [
        'reference' => $receipt['reference'],
        'statut' => 'À valider',
        'avis_depose' => (bool) $receipt['avis_depose'],
        'creneau' => ['date' => $receipt['jour'], 'debut' => $receipt['debut'], 'fin' => $receipt['fin']],
    ];
}

function clientAgendaDemoVerify(PDO $db, string $offer, string $visitor, mixed $key): array
{
    if (!clientAgendaDemoValidKey($key)) {
        return [422, ['message' => 'Vérifiez la référence de la demande d’essai.']];
    }
    $receipt = clientAgendaDemoFindReceipt($db, $visitor, $key);
    if ($receipt === false || $receipt['offre'] !== $offer) {
        return [404, ['erreur' => 'demande_introuvable']];
    }
    return [200, clientAgendaDemoFormatReceipt($receipt)];
}

function clientAgendaDemoRegister(PDO $db, string $offer, string $visitor, mixed $request): array
{
    $key = is_array($request) ? ($request['identifiant'] ?? null) : null;
    $slot = $request['creneau']['identifiant'] ?? null;
    $party = $request['participants'] ?? null;
    $booker = $request['reservant'] ?? null;
    if (!clientAgendaDemoValidKey($key)
        || !is_string($slot) || strlen($slot) > 40 || !is_array($party) || !is_array($booker)
        || ($request['simulation'] ?? null) !== true || ($request['offre'] ?? null) !== $offer
        || !in_array($booker['profil'] ?? null, ['camille', 'alex'], true)
        || !in_array($booker['participation'] ?? null, ['cavalier', 'pied', 'absent'], true)) {
        return [422, ['message' => 'Vérifiez les données de l’essai.']];
    }

    $counts = [];
    foreach (['cavaliers', 'meneurs', 'accompagnateurs'] as $name) {
        $value = $party[$name] ?? null;
        if (!is_int($value) || $value < 0 || $value > 9999) {
            return [422, ['message' => 'Vérifiez les effectifs du groupe.']];
        }
        $counts[$name] = $value;
    }
    $riders = $counts['cavaliers'];
    $adults = $party['adultes_a_cheval'] ?? null;
    if ($riders < 1 || $counts['meneurs'] !== ($offer === 'chimen' ? $riders : 0)
        || ($booker['participation'] === 'pied' && $counts['meneurs'] + $counts['accompagnateurs'] === 0)
        || ($offer === 'balad' && (!is_int($adults) || $adults < 0 || $adults > $riders))) {
        return [422, ['message' => 'Vérifiez les cavaliers, les meneurs et les participants à pied.']];
    }

    $level = $request['niveau'] ?? null;
    if ($level !== null && (!is_string($level) || !isset(clientAgendaDemoLevels()[$level]))) {
        return [422, ['message' => 'Choisissez un niveau proposé dans l’agenda d’essai.']];
    }
    $values = [$offer, $slot, $counts, $offer === 'balad' ? $adults : null, $booker['profil'], $booker['participation']];
    $legacySignature = hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    $signature = hash('sha256', json_encode([...$values, $level], JSON_THROW_ON_ERROR));
    $created = false;
    $db->exec('BEGIN IMMEDIATE');
    try {
        $receipt = clientAgendaDemoFindReceipt($db, $visitor, $key);
        if ($receipt !== false && !hash_equals($receipt['empreinte'], $receipt['niveau'] === null ? $legacySignature : $signature)) {
            $db->exec('COMMIT');
            return [409, ['erreur' => 'demande_existante', 'message' => 'Cette demande a déjà été enregistrée. Vérifiez son reçu.']];
        }
        if ($receipt === false) {
            $eligibility = $db->prepare('SELECT 1 FROM creneau_niveau WHERE creneau = ? AND niveau = ?');
            $eligibility->execute([$slot, $level]);
            $matches = $eligibility->fetchColumn() !== false;
            $eligibility->closeCursor();
            if (!$matches) {
                $db->exec('COMMIT');
                return [422, ['erreur' => 'niveau', 'message' => 'Choisissez un créneau qui accepte le niveau de votre groupe.']];
            }
            $reserve = $db->prepare('UPDATE creneau SET places = places - ?
                WHERE identifiant = ? AND offre = ? AND places >= ? AND jour || \'T\' || debut > ?');
            $reserve->execute([$riders, $slot, $offer, $riders, clientAgendaDemoNow()->format('Y-m-d\TH:i')]);
            if ($reserve->rowCount() !== 1) {
                $remaining = $db->prepare('SELECT places FROM creneau
                    WHERE identifiant = ? AND offre = ? AND jour || \'T\' || debut > ?');
                $remaining->execute([$slot, $offer, clientAgendaDemoNow()->format('Y-m-d\TH:i')]);
                $places = (int) $remaining->fetchColumn();
                $remaining->closeCursor();
                $db->exec('COMMIT');
                return [409, ['erreur' => 'indisponible', 'places' => $places,
                    'message' => $places > 0
                        ? 'Il reste moins de places que demandé. Choisissez un autre créneau ou ajustez votre groupe.'
                        : 'Ce créneau d’essai n’est plus disponible. Choisissez un autre horaire.']];
            }
            $reference = 'ESSAI-' . bin2hex(random_bytes(6));
            $insert = $db->prepare('INSERT INTO demande
                (reference, visiteur, cle, empreinte, creneau, cavaliers, meneurs, accompagnateurs, adultes_a_cheval, profil_fictif, participation, niveau)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$reference, $visitor, $key, $signature, $slot, $riders, $counts['meneurs'], $counts['accompagnateurs'],
                $offer === 'balad' ? $adults : null, $booker['profil'], $booker['participation'], $level]);
            $receipt = clientAgendaDemoFindReceipt($db, $visitor, $key);
            $created = true;
        }
        $db->exec('COMMIT');
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }

    $receipt['avis_depose'] = clientAgendaDemoSendNotice($db, $receipt);
    return [$created ? 201 : 200, clientAgendaDemoFormatReceipt($receipt)];
}

function handleClientAgendaDemoPost(?PDO $db, string $offer): never
{
    header('Content-Type: application/json; charset=UTF-8');
    if (!validClientCsrf()) {
        http_response_code(403);
        exit(json_encode(['message' => 'Le formulaire a expiré. Rechargez la page pour réessayer.'], JSON_UNESCAPED_UNICODE));
    }
    $visitor = hash('sha256', session_id());
    session_write_close();
    $body = $_POST['demande'] ?? null;
    $request = is_string($body) && strlen($body) <= 8192 ? json_decode($body, true, 16) : null;
    try {
        [$status, $response] = match (true) {
            $db === null => [503, ['message' => 'L’agenda d’essai est momentanément indisponible.']],
            array_key_exists('verifier', $_POST) => clientAgendaDemoVerify($db, $offer, $visitor, $_POST['verifier']),
            default => clientAgendaDemoRegister($db, $offer, $visitor, $request),
        };
    } catch (PDOException) {
        [$status, $response] = [503, ['message' => 'L’enregistrement est momentanément indisponible. Réessayez avec la même demande.']];
    }
    http_response_code($status);
    exit(json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}
