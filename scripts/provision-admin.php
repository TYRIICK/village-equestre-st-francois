<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/auth.php';

if (PHP_SAPI !== 'cli' || getenv('KARUKERA_ENV') !== 'local') {
    exit(1);
}
if (!in_array($argv[1] ?? '', ['', '--reset'], true) || count($argv) > 2) {
    fwrite(STDERR, "Usage : provision-admin.php [--reset]\n");
    exit(1);
}

$directory = localDirectory() . '/admin-sessions';
if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
    throw new RuntimeException('Création du dossier de sessions impossible.');
}
$db = localDatabase();
$db->exec('CREATE TABLE IF NOT EXISTS local_admin (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    username TEXT NOT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL,
    failures INTEGER NOT NULL DEFAULT 0,
    last_failure INTEGER NOT NULL DEFAULT 0
)');
$password = bin2hex(random_bytes(16));
$conflict = ($argv[1] ?? '') === '--reset'
    ? 'DO UPDATE SET password_hash = excluded.password_hash, failures = 0, last_failure = 0'
    : 'DO NOTHING';
$insert = $db->prepare("INSERT INTO local_admin (id, username, password_hash, role) VALUES (1, ?, ?, ?)
    ON CONFLICT(id) $conflict");
$insert->execute([LOCAL_USERNAME, password_hash($password, PASSWORD_DEFAULT), LOCAL_ROLE]);
if ($insert->rowCount() === 0) {
    echo "Le compte local existe déjà. Utilisez --reset pour générer un nouveau mot de passe.\n";
    exit;
}
echo LOCAL_USERNAME . PHP_EOL . $password . PHP_EOL;
