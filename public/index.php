<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin-context.php';
require dirname(__DIR__) . '/app/montures-controller.php';
require dirname(__DIR__) . '/app/coordination-controller.php';
require dirname(__DIR__) . '/app/plan-controller.php';
require dirname(__DIR__) . '/app/client-shell.php';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function abortRequest(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function renderAdmin(string $title, string $view, array $modules, string $error = ''): void
{
    header('Content-Type: text/html; charset=UTF-8');
    require dirname(__DIR__) . '/app/views/admin.php';
}

if (PHP_SAPI !== 'cli-server' || getenv('KARUKERA_ENV') !== 'local'
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || !preg_match('/\A127\.0\.0\.1(?::[0-9]+)?\z/', $_SERVER['HTTP_HOST'] ?? '')) {
    abortRequest(404, 'Page introuvable.');
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

$prototype = dirname(__DIR__) . '/prototype';
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$method = $_SERVER['REQUEST_METHOD'];
$canonical = rtrim($path, '/');
if ($canonical !== $path && in_array($method, ['GET', 'HEAD'], true)
    && (isset(CLIENT_MENU_PAGES[$canonical]) || in_array($canonical, [
        '/index.html', '/client-reservation.html', '/client-groupes.html', '/visite-aurum', '/visite-village',
    ], true))) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $canonical . ($query === '' ? '' : '?' . $query), true, 308);
    exit;
}
$modules = [
    '/admin/coordination/aujourd-hui' => ['Aujourd’hui', 'Tâches, échéances, blocages et signalements.'],
    '/admin/coordination/agenda' => ['Agenda des tâches', 'Échéances enregistrées dans la coordination.'],
    '/admin/seances' => ['Séances en préparation', 'Préparer un brouillon de séance interne.'],
    '/admin/demandes' => ['Agenda des demandes', 'Appels, rendez-vous souhaités et fiches des cavaliers.'],
    '/admin/vue-haras' => ['Vue du haras', 'Plan aérien, lieux et tâches liées.'],
    '/admin/coordination/equipe' => ['Équipe', 'Collaborateurs, responsabilités et affectations.'],
    '/admin/coordination/equipements' => ['Équipements', 'Matériel identifié et historique.'],
    '/admin/montures' => ['Chevaux et poneys', 'Fiches, observations et suivi.'],
    '/admin-exploitation.html' => ['Exploitation', 'Planning, équipe, montures et paddocks.'],
    '/admin-guichet-groupes.html' => ['Guichet et groupes', 'Billetterie, panier et estimations de devis.'],
    '/admin-caisse.html' => ['Caisse', 'Versements, dépenses, comptage et aperçu de clôture.'],
];
$organizer = $path === '/admin-guichet-groupes.html'
    && preg_match('/\Aprofil=organisateur(?:&produit=(?:ti|lekol|seminaire))?\z/', $_SERVER['QUERY_STRING'] ?? '');
$internalModule = isset($modules[$path]) && !$organizer;
$monturesRoute = preg_match('~\A/admin/montures(?:/nouvelle|/(?<id>[1-9][0-9]*)(?<form>/modifier)?)?\z~', $path, $monturesMatch);
$monturesForm = $path === '/admin/montures/nouvelle' || isset($monturesMatch['form']);
$coordinationRoute = preg_match('~\A/admin/coordination/(aujourd-hui|mon-travail|agenda|equipe|equipements|collaborateur|equipement|signalement|tache|historique)\z~', $path, $coordinationMatch);
$planRoute = in_array($path, ['/admin/vue-haras', '/admin/vue-haras/fond'], true);
$demandeRoute = preg_match('~\A/admin/demandes(?:/(nouvelle|fiche|modifier|dictee))?\z~', $path, $demandeMatch);
$saisieRoute = in_array($path, ['/admin/contacts', '/admin/dictee'], true);
$visitModules = [
    '/admin/visite/suivi.js' => 'suivi.js',
    '/admin/visite/suiviDonnees.js' => 'suiviDonnees.js',
];
$adminAurum = $path === '/admin/visite-aurum';
$adminVisit = $adminAurum || $path === '/admin/visite-village' || isset($visitModules[$path]);

try {
    if ($path === '/visite-village' || $path === '/visite-aurum') {
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            abortRequest(405, 'Méthode interdite.');
        }
        [$visitReturn, $visitReturnLabel] = match ($_GET['depuis'] ?? '') {
            'pratique' => ['/plan-et-acces', 'Retour au plan et accès'],
            'accueil' => ['/#infos-pratiques', 'Retour à l’accueil'],
            default => ['/client-vitrine.html#parcours', 'Retour aux activités'],
        };
        $visitQuery = [];
        if (($_GET['depuis'] ?? '') === 'catalogue') {
            require_once dirname(__DIR__) . '/app/client-catalogue.php';
            $offers = clientOffers();
            $audience = $_GET['public'] ?? '';
            $preview = $_GET['apercu'] ?? null;
            if (in_array($audience, array_column($offers, 'public'), true)) {
                $visitQuery['public'] = $audience;
            }
            if (is_string($preview) && isset($offers[$preview])
                && (!isset($visitQuery['public']) || $offers[$preview]['public'] === $audience)) {
                $visitQuery['apercu'] = $preview;
            }
            $visitReturn = '/client-vitrine.html' . ($visitQuery ? '?' . http_build_query($visitQuery) : '') . '#parcours';
        }
        if ($path === '/visite-aurum' && aurumStudyEnabled()) {
            require dirname(__DIR__) . '/app/views/visite-aurum.php';
            exit;
        }
        header('Content-Type: text/html; charset=UTF-8');
        $visitAdmin = false;
        require dirname(__DIR__) . '/app/views/visite-village.php';
        exit;
    }
    $clientCatalogue = in_array($path, ['/', '/index.html'], true) || isset(CLIENT_MENU_PAGES[$path]);
    $clientDemarche = in_array($path, ['/client-reservation.html', '/client-groupes.html'], true);
    if ($clientCatalogue || $clientDemarche || $organizer) {
        $allowed = $clientDemarche ? ['GET', 'HEAD', 'POST'] : ['GET', 'HEAD'];
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            abortRequest(405, 'Méthode interdite.');
        }
        require dirname(__DIR__) . '/app/client-catalogue.php';
        if ($clientCatalogue) {
            renderClientCatalogue($path);
        } else {
            require dirname(__DIR__) . '/app/client-demarches.php';
            handleClientDemarche($organizer ? '/client-groupes.html' : $path, $method);
        }
        exit;
    }
    if ($adminVisit || $saisieRoute || $demandeRoute || $planRoute || $coordinationRoute || $monturesRoute || $internalModule || in_array($path, ['/admin', '/admin/connexion', '/admin/deconnexion'], true)) {
        $allowed = match (true) {
            $saisieRoute, $path === '/admin/connexion', $path === '/admin/seances', $monturesForm => ['GET', 'HEAD', 'POST'],
            $coordinationRoute && in_array($coordinationMatch[1], ['equipe', 'equipements', 'signalement', 'tache'], true) => ['GET', 'HEAD', 'POST'],
            $path === '/admin/deconnexion' => ['POST'],
            $demandeRoute && in_array($demandeMatch[1] ?? '', ['nouvelle', 'modifier', 'fiche', 'dictee'], true) => ['GET', 'HEAD', 'POST'],
            $path === '/admin/vue-haras' => ['GET', 'HEAD', 'POST'],
            default => ['GET', 'HEAD'],
        };
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            abortRequest(405, 'Méthode interdite.');
        }
        startAdminSession();
        header('Cache-Control: no-store');
        $user = currentUser();

        if ($path === '/admin/connexion') {
            header('X-Karukera-Local-Admin: 1');
            if ($user !== null) {
                redirect($user['role'] === LOCAL_ROLE ? '/admin' : '/admin/coordination/mon-travail');
            }
            $error = '';
            if ($method === 'POST') {
                if (!validCsrf()) {
                    http_response_code(403);
                    renderAdmin('Connexion à l’espace de travail', 'login', $modules,
                        'Le formulaire a expiré. Saisissez de nouveau vos identifiants.');
                    exit;
                }
                $ouvrirDictee = ($_POST['destination'] ?? null) === 'dictee'
                    || ($_SESSION['connexion_dictee'] ?? false);
                $_SESSION['connexion_dictee'] = $ouvrirDictee;
                $db = localDatabase();
                migrateLocalDatabase($db);
                $username = $_POST['username'] ?? null;
                $password = $_POST['password'] ?? null;
                if (is_string($username) && is_string($password)
                    && ($account = checkCredentials($db, $username, $password)) !== null) {
                    loginAdmin($account);
                    if ($ouvrirDictee) {
                        if ($account['role'] === LOCAL_ROLE || !empty($account['saisie_demandes'])) {
                            redirect('/admin/demandes/dictee');
                        }
                        $_SESSION['coordination_notice'] = 'La dictée vocale est réservée aux comptes habilités à saisir les demandes.';
                    }
                    redirect($account['role'] === LOCAL_ROLE ? '/admin' : '/admin/coordination/mon-travail');
                }
                http_response_code(401);
                $error = 'Connexion refusée. Vérifiez vos identifiants ou réessayez dans une minute.';
            }
            renderAdmin('Connexion à l’espace de travail', 'login', $modules, $error);
            exit;
        }

        if ($user === null) {
            if ($method === 'GET') {
                $_SESSION['connexion_dictee'] = in_array($path, ['/admin/dictee', '/admin/demandes/dictee'], true);
            }
            redirect('/admin/connexion');
        }
        if ($path === '/admin/deconnexion') {
            if (!validCsrf()) {
                abortRequest(403, 'Formulaire expiré. Rechargez la page.');
            }
            logoutAdmin();
            redirect('/admin/connexion');
        }
        if ($saisieRoute) {
            if ($path === '/admin/contacts') {
                require_once dirname(__DIR__) . '/app/contacts.php';
                traiterContacts($method, $user);
            } else {
                require_once dirname(__DIR__) . '/app/dictee-admin-http.php';
                traiterDicteeAdmin($method, $user);
            }
            exit;
        }
        if ($coordinationRoute) {
            handleCoordination($coordinationMatch[1], $method, $user);
            exit;
        }
        if ($demandeRoute) {
            require dirname(__DIR__) . '/app/demandes-controller.php';
            handleDemandes($demandeMatch[1] ?? 'agenda', $method, $user);
            exit;
        }
        if ($user['role'] !== LOCAL_ROLE) {
            abortRequest(403, 'Accès réservé à l’administration.');
        }
        if ($path === '/admin/seances') {
            require_once dirname(__DIR__) . '/app/seances.php';
            traiterSeances($method, $user);
            exit;
        }
        if ($adminAurum && aurumStudyEnabled()) {
            $visitReturn = adminReturnUrl($_GET['retour'] ?? null, '/admin/vue-haras');
            $visitScope = hash('sha256', realpath(localDirectory()) . "\0" . $user['username']);
            require dirname(__DIR__) . '/app/views/visite-aurum.php';
            exit;
        }
        if ($adminVisit) {
            if (isset($visitModules[$path])) {
                header('Content-Type: text/javascript; charset=UTF-8');
                if ($method === 'GET') {
                    readfile(dirname(__DIR__) . '/app/visite/' . $visitModules[$path]);
                }
                exit;
            }
            header('Content-Type: text/html; charset=UTF-8');
            $visitAdmin = true;
            $visitReturn = adminReturnUrl($_GET['retour'] ?? null, '/admin/vue-haras');
            $visitScope = hash('sha256', realpath(localDirectory()) . "\0" . $user['username']);
            require dirname(__DIR__) . '/app/views/visite-village.php';
            exit;
        }
        if ($planRoute) {
            if ($path === '/admin/vue-haras/fond') {
                servePlanBackground($method);
            } else {
                handlePlan($method, $user);
            }
            exit;
        }
        if ($monturesRoute) {
            handleMontures($path, $method, $monturesMatch);
            exit;
        }
        if ($path === '/admin') {
            require_once dirname(__DIR__) . '/app/dashboard.php';
            renderDashboard($modules);
            exit;
        }

        header('Content-Type: text/html; charset=UTF-8');
        $html = file_get_contents($prototype . $path);
        $html = str_replace('<body ', '<body data-demo-scope="' . escape($_SESSION['demo_scope']) . '" ', $html);
        ob_start();
        require dirname(__DIR__) . '/app/views/admin-header.php';
        $header = ob_get_clean();
        // Garder le lien du registre propre aux démonstrations du prototype.
        if (preg_match('~<button[^>]*data-registre[^>]*>.*?</button>~s', $html, $match)) {
            $header = str_replace('</header>', '<div class="wrap">' . $match[0] . '</div></header>', $header);
        }
        $html = preg_replace_callback('~<header class="mast">.*?</header>~s', static fn () => $header, $html, 1);
        ob_start();
        require dirname(__DIR__) . '/app/views/admin-navigation.php';
        $navigation = ob_get_clean();
        $demo = '<p class="wrap notice" role="note">Démonstration. Les données de cet écran sont simulées.</p>';
        echo str_replace('<main id="contenu"', $navigation . $demo . '<main id="contenu"', $html);
        exit;
    }

    $asset = preg_match('~\A/(?:assets/(?:fonts/)?[a-z0-9.-]+\.(?:css|svg|webp|woff2?|txt)|assets/embleme-etrier-houle\.png|js/[a-z-]+\.js|styles\.css|mock-data\.js)\z~i', $path);
    $file = $asset ? publicAssetFile($path) : '';
    if (!$asset || !is_file($file)) {
        if (in_array($method, ['GET', 'HEAD'], true) && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
            && !preg_match('~\A/(?:admin|assets/|js/)~', $path) && !preg_match('~\.(?!html\z)[^/]+\z~i', $path)) {
            renderClientNotFound();
        }
        abortRequest(404, 'Page introuvable.');
    }
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        abortRequest(405, 'Méthode interdite.');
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
    header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)]);
    if (in_array($path, ['/assets/visite-relief.webp', '/assets/visite-relief-600.webp'], true)) {
        header('Cache-Control: no-store');
    } elseif (($_SERVER['QUERY_STRING'] ?? '') === 'v=' . filemtime($file)) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }
    if ($method === 'GET') {
        readfile($file);
    }
} catch (Throwable $exception) {
    error_log((string) $exception);
    abortRequest(500, 'Erreur de configuration locale. Consultez le journal PHP.');
}
