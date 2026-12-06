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
    ];
    $latest = array_key_last($migrations);
    $installed = (int) $db->query('PRAGMA user_version')->fetchColumn();
    if ($installed > $latest) {
        throw new RuntimeException('Le schéma SQLite local nécessite une version plus récente du projet.');
    }
    if ($installed === $latest) {
        return;
    }

    $db->exec('BEGIN IMMEDIATE');
    try {
        // Une autre requête a pu appliquer la migration avant l'obtention du verrou.
        $installed = (int) $db->query('PRAGMA user_version')->fetchColumn();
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
        $db->exec('COMMIT');
    } catch (Throwable $exception) {
        $db->exec('ROLLBACK');
        throw $exception;
    }
}
