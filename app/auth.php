<?php
declare(strict_types=1);

const LOCAL_ROLE = 'super_admin_dev';
const LOCAL_USERNAME = 'admin.local';

function localDirectory(): string
{
    return dirname(__DIR__) . '/.local';
}

function authDatabase(): PDO
{
    return new PDO('sqlite:' . localDirectory() . '/admin-auth.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

function localAccount(PDO $db): array
{
    $account = $db->query('SELECT * FROM local_admin WHERE id = 1')->fetch();
    if (!$account) {
        throw new RuntimeException('Compte administrateur local absent.');
    }
    return $account;
}

function checkCredentials(PDO $db, string $username, string $password): ?array
{
    // Serialize attempts across browser sessions.
    $db->exec('BEGIN IMMEDIATE');
    try {
        $account = localAccount($db);
        $now = time();
        $withinWindow = $now - (int) $account['last_failure'] < 60;
        $failures = $withinWindow ? (int) $account['failures'] : 0;
        if ($failures >= 5) {
            $db->exec('COMMIT');
            return null;
        }

        $validPassword = strlen($password) <= 256 && password_verify($password, $account['password_hash']);
        $valid = $validPassword && $username === $account['username'] && $account['role'] === LOCAL_ROLE;
        $update = $db->prepare('UPDATE local_admin SET failures = ?, last_failure = ? WHERE id = 1');
        $update->execute([$valid ? 0 : $failures + 1, $valid ? 0 : $now]);
        $db->exec('COMMIT');
        return $valid ? $account : null;
    } catch (Throwable $exception) {
        $db->exec('ROLLBACK');
        throw $exception;
    }
}

function startAdminSession(): void
{
    $directory = localDirectory() . '/admin-sessions';
    session_save_path($directory);
    session_name('KARUKERA_DEV_ADMIN');
    $started = session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Strict',
        'cookie_secure' => 0, // HTTP sur 127.0.0.1 uniquement.
        'cookie_path' => '/',
        'gc_maxlifetime' => 1800,
    ]);
    if (!$started) {
        throw new RuntimeException('Démarrage de la session administrateur impossible.');
    }
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(): bool
{
    return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null)
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function currentAdmin(): bool
{
    if (($_SESSION['role'] ?? null) !== LOCAL_ROLE) {
        return false;
    }
    if (time() - $_SESSION['last_seen'] >= 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
        return false;
    }
    $account = localAccount(authDatabase());
    if ($account['role'] !== LOCAL_ROLE || !hash_equals($account['password_hash'], $_SESSION['credential_version'])) {
        $_SESSION = [];
        session_regenerate_id(true);
        return false;
    }
    $_SESSION['last_seen'] = time();
    return true;
}

function loginAdmin(array $account): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Renouvellement de la session administrateur impossible.');
    }
    $_SESSION = [
        'role' => LOCAL_ROLE,
        'credential_version' => $account['password_hash'],
        'last_seen' => time(),
        'demo_scope' => bin2hex(random_bytes(16)),
    ];
}

function logoutAdmin(): void
{
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}
