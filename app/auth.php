<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

const LOCAL_ROLE = 'super_admin_dev';
const LOCAL_USERNAME = 'admin.local';
const TEAM_ROLE = 'collaborateur_dev';

// Hash factice de coût équivalent pour les comptes introuvables ou désactivés.
const UNKNOWN_ACCOUNT_HASH = '$2y$12$5ERY1Yc1RMioX3tlIxRnmOkbotcPyK2m82a2tjrLbAaloncM.zUOu';

function localAccount(PDO $db): array
{
    $account = $db->query('SELECT * FROM local_admin WHERE id = 1')->fetch();
    if (!$account) {
        throw new RuntimeException('Compte administrateur local absent.');
    }
    return $account;
}

function equipeAccount(PDO $db, string $username): ?array
{
    $select = $db->prepare('SELECT c.* FROM equipe_compte c
        JOIN collaborateur p ON p.id = c.collaborateur_id WHERE c.username = ? AND c.actif = 1');
    $select->execute([$username]);
    $account = $select->fetch();
    return $account ? $account + ['role' => TEAM_ROLE] : null;
}

function createEquipeAccount(PDO $db, int $collaborateurId, string $username, string $password): void
{
    $username = strtolower(trim($username));
    if (preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/', $username) !== 1) {
        throw new InvalidArgumentException('L’identifiant doit comporter 3 à 64 lettres ASCII, chiffres, points, tirets ou soulignés et commencer par une lettre ou un chiffre.');
    }
    if ($username === LOCAL_USERNAME || $username === strtolower(localAccount($db)['username'])) {
        throw new InvalidArgumentException('Cet identifiant est déjà pris.');
    }
    if (strlen($password) < 12 || strlen($password) > 72 || preg_match('/\A[^\p{Cc}]+\z/u', $password) !== 1) {
        throw new InvalidArgumentException('Saisissez un mot de passe de 12 à 72 octets, sans caractère de contrôle.');
    }
    $insert = $db->prepare('INSERT INTO equipe_compte (collaborateur_id, username, password_hash)
        SELECT id, ?, ? FROM collaborateur WHERE id = ? AND archive_le IS NULL ON CONFLICT DO NOTHING');
    $insert->execute([$username, password_hash($password, PASSWORD_DEFAULT), $collaborateurId]);
    if ($insert->rowCount() === 0) {
        throw new InvalidArgumentException('Le compte existe déjà, l’identifiant est pris ou le collaborateur est introuvable.');
    }
}

function checkCredentials(PDO $db, string $username, string $password): ?array
{
    $username = strtolower(trim($username));
    // Serialize attempts across browser sessions.
    $db->exec('BEGIN IMMEDIATE');
    try {
        $admin = localAccount($db);
        $account = $username === strtolower($admin['username'])
            ? $admin + ['collaborateur_id' => null]
            : equipeAccount($db, $username);
        if ($account === null) {
            $db->exec('COMMIT');
            password_verify(substr($password, 0, 72), UNKNOWN_ACCOUNT_HASH);
            return null;
        }

        $now = time();
        $withinWindow = $now - (int) $account['last_failure'] < 60;
        $failures = $withinWindow ? (int) $account['failures'] : 0;
        if ($failures >= 5) {
            $db->exec('COMMIT');
            return null;
        }

        $isAdmin = $account['collaborateur_id'] === null;
        $valid = $account['role'] === ($isAdmin ? LOCAL_ROLE : TEAM_ROLE)
            && strlen($password) <= 72 && !str_contains($password, "\0")
            && password_verify($password, $account['password_hash']);
        $failureValues = [$valid ? 0 : $failures + 1, $valid ? 0 : $now];
        if ($isAdmin) {
            $update = $db->prepare('UPDATE local_admin SET failures = ?, last_failure = ? WHERE id = 1');
        } else {
            $update = $db->prepare('UPDATE equipe_compte SET failures = ?, last_failure = ? WHERE collaborateur_id = ?');
            $failureValues[] = $account['collaborateur_id'];
        }
        $update->execute($failureValues);
        $db->exec('COMMIT');
        return $valid ? $account : null;
    } catch (Throwable $exception) {
        $db->exec('ROLLBACK');
        throw $exception;
    }
}

function localSessionName(string $name): string
{
    if (getenv('KARUKERA_AURUM_LOCAL_DEMO') !== '1') {
        return $name;
    }
    return $name . '_AURUM_' . substr(hash('sha256', localDirectory()), 0, 12);
}

function startAdminSession(): void
{
    $directory = localDirectory() . '/admin-sessions';
    session_save_path($directory);
    session_name(localSessionName('KARUKERA_DEV_ADMIN'));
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

function currentUser(): ?array
{
    $role = $_SESSION['role'] ?? null;
    if ($role !== LOCAL_ROLE && $role !== TEAM_ROLE) {
        return null;
    }

    $account = null;
    if (time() - ($_SESSION['last_seen'] ?? 0) < 1800) {
        $db = localDatabase();
        $account = $role === LOCAL_ROLE ? localAccount($db) : equipeAccount($db, $_SESSION['username'] ?? '');
    }

    $credentialVersion = $_SESSION['credential_version'] ?? '';
    if (!$account || $account['role'] !== $role
        || !hash_equals($account['password_hash'], $credentialVersion)) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['last_seen'] = time();
    return [
        'role' => $role,
        'username' => $account['username'],
        'collaborateur_id' => isset($account['collaborateur_id']) ? (int) $account['collaborateur_id'] : null,
        'saisie_demandes' => (bool) ($account['saisie_demandes'] ?? false),
    ];
}

function currentAdmin(): bool
{
    return (currentUser()['role'] ?? null) === LOCAL_ROLE;
}

function loginAdmin(array $account): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Renouvellement de la session administrateur impossible.');
    }
    $_SESSION = [
        'role' => $account['role'],
        'username' => $account['username'],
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
