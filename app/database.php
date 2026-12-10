<?php
declare(strict_types=1);

function localDirectory(): string
{
    return dirname(__DIR__) . '/.local';
}

function localDatabase(): PDO
{
    $db = new PDO('sqlite:' . localDirectory() . '/admin-auth.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function migrateLocalDatabase(PDO $db): void
{
    $migrations = [
        1 => '001-equide.sql',
        2 => '002-coordination.sql',
        3 => '003-equipe-comptes.sql',
        4 => '004-plan-haras.sql',
        5 => '005-demandes.sql',
        6 => '006-meneurs.sql',
        7 => '007-departs.sql',
        8 => '008-capture-progressive.sql',
        9 => '009-fiches-progressives.sql',
        10 => '010-dictee-confirmations.sql',
        11 => '011-preparation-et-archives.sql',
        20 => '020-contacts-progressifs.sql',
        21 => '021-propositions-admin.sql',
        22 => '022-precisions-registres.sql',
        23 => '023-seances-preparation.sql',
        24 => '024-file-demandes.sql',
    ];
    $latest = array_key_last($migrations);
    $installed = (int) $db->query('PRAGMA user_version')->fetchColumn();
    if ($installed > $latest) {
        throw new RuntimeException('Le schéma SQLite local nécessite une version plus récente du projet.');
    }
    if ($installed === $latest) {
        return;
    }

    // La migration 020 reconstruit le parent contact_version, cité par les dossiers v5.
    // SQLite impose de changer ce pragma avant la transaction qui remplace la table.
    $rebuildContacts = $installed < 20;
    if ($rebuildContacts) {
        $db->exec('PRAGMA foreign_keys = OFF');
    }
    try {
        $db->exec('BEGIN IMMEDIATE');
        $transactionStarted = true;
        // Une autre requête a pu appliquer la migration avant l'obtention du verrou.
        $installed = (int) $db->query('PRAGMA user_version')->fetchColumn();
        if ($installed > $latest) {
            throw new RuntimeException('Le schéma SQLite local nécessite une version plus récente du projet.');
        }
        foreach ($migrations as $version => $name) {
            if ($version <= $installed) {
                continue;
            }
            $sql = file_get_contents(dirname(__DIR__) . '/migrations/' . $name);
            if ($sql === false) {
                throw new RuntimeException('Fichier de migration introuvable.');
            }
            $db->exec($sql);
            $db->exec('PRAGMA user_version = ' . $version);
        }
        if ($db->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('Référence SQLite invalide après migration. La mise à jour est annulée.');
        }
        $db->exec('COMMIT');
    } catch (Throwable $exception) {
        if (!empty($transactionStarted)) {
            $db->exec('ROLLBACK');
        }
        throw $exception;
    } finally {
        if ($rebuildContacts) {
            $db->exec('PRAGMA foreign_keys = ON');
        }
    }
}
