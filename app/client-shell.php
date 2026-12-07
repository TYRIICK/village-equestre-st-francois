<?php
declare(strict_types=1);

function clientAsset(string $path): string
{
    $file = dirname(__DIR__) . '/prototype' . $path;
    return $path . '?v=' . filemtime($file);
}

function renderClient(string $title, string $template, array $data = []): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $template = basename($template, '.php');
    $carnet = $template === 'client-catalogue';
    $hasExplorer = $carnet && in_array($data['mode'], ['accueil', 'catalogue'], true);
    $hasClientControls = $template === 'client-demarches' || ($data['offerCode'] ?? null) === 'chimen';
    $section = match ($template) {
        'client-demarches' => !empty($data['isGroup']) ? 'groupe' : 'activites',
        default => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/client-vitrine.html' ? 'activites' : 'accueil',
    };
    require __DIR__ . '/views/client-shell.php';
}

function startClientSession(): void
{
    $directory = localDirectory() . '/client-sessions';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Dossier des brouillons de visite indisponible.');
    }
    session_save_path($directory);
    session_name('KARUKERA_VISITE');
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => 0, // Le serveur de développement écoute la boucle locale HTTP.
        'cookie_path' => '/',
        'gc_maxlifetime' => 3600,
    ])) {
        throw new RuntimeException('Le brouillon de visite ne peut pas être ouvert.');
    }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
}

function clientCsrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validClientCsrf(): bool
{
    return isset($_SESSION['csrf']) && is_string($_POST['csrf'] ?? null)
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
