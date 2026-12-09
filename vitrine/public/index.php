<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/app/client-local.php';
require $root . '/app/client-shell.php';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function abortRequest(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

if (PHP_SAPI !== 'cli-server' || getenv('KARUKERA_ENV') !== 'local'
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || !preg_match('/\A127\.0\.0\.1(?::[0-9]+)?\z/', $_SERVER['HTTP_HOST'] ?? '')) {
    abortRequest(404, 'Page introuvable.');
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$method = $_SERVER['REQUEST_METHOD'];
$catalogueRoutes = ['/', '/index.html', ...array_keys(CLIENT_MENU_PAGES)];
$formRoutes = ['/client-reservation.html', '/client-groupes.html'];
$visitRoutes = ['/visite-village', '/visite-aurum'];
$canonical = rtrim($path, '/');
if ($canonical !== $path && in_array($method, ['GET', 'HEAD'], true)
    && in_array($canonical, [...$catalogueRoutes, ...$formRoutes, ...$visitRoutes], true)) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $canonical . ($query === '' ? '' : '?' . $query), true, 308);
    exit;
}

$form = in_array($path, $formRoutes, true);
$allowed = $form ? ['GET', 'HEAD', 'POST'] : ['GET', 'HEAD'];
if (!in_array($method, $allowed, true)) {
    header('Allow: ' . implode(', ', $allowed));
    abortRequest(405, 'Méthode interdite.');
}

try {
    if (in_array($path, $visitRoutes, true)) {
        [$visitReturn, $visitReturnLabel] = match ($_GET['depuis'] ?? '') {
            'pratique' => ['/plan-et-acces', 'Retour au plan et accès'],
            'accueil' => ['/#infos-pratiques', 'Retour à l’accueil'],
            default => ['/client-vitrine.html#parcours', 'Retour aux activités'],
        };
        header('Content-Type: text/html; charset=UTF-8');
        require $root . '/app/views/' . basename($path) . '.php';
        exit;
    }

    if ($form || in_array($path, $catalogueRoutes, true)) {
        require $root . '/app/client-catalogue.php';
        if ($form) {
            require $root . '/app/client-demarches.php';
            handleClientDemarche($path, $method);
        } else {
            renderClientCatalogue($path);
        }
        exit;
    }

    $asset = preg_match('~\A/(?:assets/(?:fonts/)?[a-z0-9.-]+\.(?:css|svg|webp|woff2?|txt)|assets/embleme-etrier-houle\.png|js/[a-z-]+\.js|styles\.css)\z~i', $path);
    $file = $path === '/js/front-titres.js'
        ? localDirectory() . '/aurum/front-titres.js'
        : $root . '/prototype' . $path;
    if (!$asset || !is_file($file)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
            && !preg_match('~\A/(?:assets/|js/)~', $path) && !preg_match('~\.(?!html\z)[^/]+\z~i', $path)) {
            renderClientNotFound();
        }
        abortRequest(404, 'Page introuvable.');
    }

    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'txt' => 'text/plain; charset=UTF-8',
    ];
    header('Content-Type: ' . $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))]);
    if (($_SERVER['QUERY_STRING'] ?? '') === 'v=' . filemtime($file)) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }
    if ($method === 'GET') {
        readfile($file);
    }
} catch (Throwable $exception) {
    error_log((string) $exception);
    abortRequest(500, 'Erreur de configuration locale. Consultez le journal PHP.');
}
