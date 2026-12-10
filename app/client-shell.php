<?php
declare(strict_types=1);

function aurumStudyEnabled(): bool
{
    return getenv('KARUKERA_AURUM_LOCAL_DEMO') === '1';
}

const CLIENT_MENU_PAGES = [
    '/activites' => ['Activités', 'Découvrir les cinq expériences', 'compass'],
    '/la-rencontre' => ['La rencontre', 'Approcher les poneys en famille', 'horse'],
    '/plan-et-acces' => ['Plan et accès', 'Explorer le plan et préparer sa venue', 'pin'],
    '/client-vitrine.html' => ['Catalogue', 'Filtrer les offres par public', 'book'],
    '/groupes' => ['Groupes', 'Organiser une sortie à plusieurs', 'people'],
];

function publicAssetFile(string $path): string
{
    return match ($path) {
        '/js/front-titres.js' => localDirectory() . '/aurum/front-titres.js',
        '/assets/visite-relief.webp', '/assets/visite-relief-600.webp' =>
            aurumStudyEnabled() ? localDirectory() . '/aurum/' . basename($path) : '',
        default => dirname(__DIR__) . '/prototype' . $path,
    };
}

function clientAsset(string $path): string
{
    $file = publicAssetFile($path);
    return $path . '?v=' . filemtime($file);
}

function clientIcon(string $name): string
{
    static $sprite;
    $sprite ??= clientAsset('/assets/pictogrammes-haras.svg');
    return '<svg class="haras-picto" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="'
        . escape($sprite . '#i-' . $name) . '"></use></svg>';
}

function renderClientNotFound(): never
{
    http_response_code(404);
    renderClient('Page introuvable', 'client-introuvable', ['navigationPath' => '']);
    exit;
}

function renderClient(string $title, string $template, array $data = []): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $template = basename($template, '.php');
    $editorial = str_starts_with($template, 'page-');
    $carnet = $editorial || $template === 'client-catalogue';
    $mode = $data['mode'] ?? null;
    $isHome = $mode === 'accueil';
    $hasExplorer = in_array($mode, ['accueil', 'catalogue'], true);
    $hasClientControls = $template === 'client-demarches' || ($data['offerCode'] ?? null) === 'chimen';
    $navigationPath = $data['navigationPath'] ?? '/client-vitrine.html';
    $navigationLabel = CLIENT_MENU_PAGES[$navigationPath][0] ?? ($navigationPath === '/' ? 'Accueil' : '');
    $currentKind = $editorial || $mode === 'catalogue' ? 'page' : 'location';
    require __DIR__ . '/views/client-shell.php';
}

function startClientSession(): void
{
    $directory = localDirectory() . '/client-sessions';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Dossier des brouillons de visite indisponible.');
    }
    session_save_path($directory);
    session_name(localSessionName('KARUKERA_VISITE'));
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
