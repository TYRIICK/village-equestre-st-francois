<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/client-local.php';
require dirname(__DIR__) . '/app/client-catalogue.php';
require dirname(__DIR__) . '/app/client-agenda-essai.php';

if (!is_dir(localDirectory()) && !mkdir(localDirectory(), 0700, true) && !is_dir(localDirectory())) {
    throw new RuntimeException('Dossier de démonstration indisponible.');
}
$db = clientAgendaDemoDatabase(true);
$db->exec('BEGIN IMMEDIATE');
try {
    $db->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS creneau (
        identifiant TEXT PRIMARY KEY, offre TEXT NOT NULL, jour TEXT NOT NULL,
        debut TEXT NOT NULL, fin TEXT, places INTEGER NOT NULL CHECK (places >= 0)
    );
    CREATE TABLE IF NOT EXISTS demande (
        reference TEXT PRIMARY KEY, visiteur TEXT NOT NULL, cle TEXT NOT NULL, empreinte TEXT NOT NULL,
        creneau TEXT NOT NULL REFERENCES creneau(identifiant), cavaliers INTEGER NOT NULL CHECK (cavaliers > 0),
        meneurs INTEGER NOT NULL, accompagnateurs INTEGER NOT NULL, adultes_a_cheval INTEGER,
        profil_fictif TEXT NOT NULL, participation TEXT NOT NULL, statut TEXT NOT NULL DEFAULT 'a_valider',
        avis_depose INTEGER NOT NULL DEFAULT 0 CHECK (avis_depose IN (0, 1)),
        enregistree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (visiteur, cle)
    );
    SQL);
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 2) {
        $migration = file_get_contents(dirname(__DIR__) . '/migrations/agenda-essai-002-niveaux.sql');
        if ($migration === false) {
            throw new RuntimeException('Migration locale des niveaux indisponible.');
        }
        $db->exec($migration);
        $db->exec('PRAGMA user_version = 2');
    }
    $insert = $db->prepare('INSERT OR IGNORE INTO creneau (identifiant, offre, jour, debut, fin, places) VALUES (?, ?, ?, ?, ?, ?)');
    $admit = $db->prepare('INSERT OR IGNORE INTO creneau_niveau (creneau, niveau) VALUES (?, ?)');
    foreach (['balad', 'chimen'] as $offer) {
        foreach (clientDemoCalendar($offer)['creneaux'] as $key => $slot) {
            $insert->execute([
                $slot['identifiant'], $offer, $slot['date']->format('Y-m-d'), $slot['debut'], $slot['fin'], $key === 'matin' ? 5 : 6,
            ]);
            $levels = match (true) {
                $offer === 'chimen' => ['decouverte', 'au-pas'],
                $key === 'matin' => ['au-pas', 'autonome'],
                default => ['autonome'],
            };
            foreach ($levels as $level) {
                $admit->execute([$slot['identifiant'], $level]);
            }
        }
    }
    $db->exec('COMMIT');
} catch (Throwable $exception) {
    $db->exec('ROLLBACK');
    throw $exception;
}
echo "Créneaux fictifs prêts dans l’agenda d’essai local.\n";
