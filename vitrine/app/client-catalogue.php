<?php
declare(strict_types=1);

function clientOffers(): array
{
    $offers = [
        'chimen' => [
            'nom' => 'Chimen a Chouval',
            'public' => 'famille',
            'repere' => 'En famille',
            'duree' => 'À préciser avec le haras',
            'depart' => 'Tour en main au haras',
            'conditions' => 'Un adulte meneur dédié par enfant pour la simulation.',
            'orientation' => 'Une découverte du haras en famille',
            'image' => '/assets/famille.webp',
            'hauteur' => 667,
            'alt' => 'Un enfant et un adulte brossent un poney.',
            'description' => 'Approchez les poneys, découvrez le pansage et le tour en main avec un adulte à pied.',
            'preparation' => 'Indiquez le nombre de cavaliers, d’adultes meneurs et de visiteurs supplémentaires. L’adulte meneur accompagne le cavalier à pied et tient le poney pendant le tour.',
            'questions' => [
                'Que prévoit le parcours ?' => 'La présentation du projet réunit une visite guidée, une initiation aux gestes de pansage et un tour en main. Le déroulement de votre sortie est à confirmer.',
                'Puis-je accompagner sans monter ?' => 'La demande distingue les cavaliers, les adultes qui mènent les poneys et les autres visiteurs qui accompagnent à pied.',
            ],
        ],
        'balad' => [
            'nom' => 'Balad a Chouval',
            'public' => 'cavalier',
            'repere' => 'À cheval',
            'statut_public' => 'À venir',
            'duree' => '2 h pour la simulation',
            'depart' => '8 h au haras · créneau fictif',
            'conditions' => 'Balade accompagnée vers le bord de mer. Indiquer l’aisance au pas.',
            'orientation' => 'Une balade à cheval accompagnée',
            'image' => '/assets/balade.webp',
            'hauteur' => 563,
            'alt' => 'Des cavaliers avancent sur un chemin près de la mer.',
            'description' => 'Une promenade accompagnée dont l’itinéraire présenté rejoint le bord de mer.',
            'preparation' => 'Précisez le nombre de cavaliers et leur aisance au pas. La date, le parcours et les conditions de départ restent à confirmer.',
            'questions' => [
                'Que faut-il prévoir dans ma tenue ?' => 'La fiche de balade recommande un pantalon long, des chaussures fermées à petit talon, de l’eau et une protection solaire.',
                'Est-ce que la date choisie garantit un départ ?' => 'La date sert à préparer votre demande. Les horaires d’arrivée et de départ se précisent séparément quand la sortie est convenue.',
            ],
        ],
        'ti' => [
            'nom' => 'Ti Cavalier',
            'public' => 'groupe',
            'repere' => 'Pour un anniversaire',
            'statut_public' => 'Formule à définir',
            'duree' => 'Selon la formule à préciser',
            'depart' => 'Au haras, sur demande',
            'conditions' => 'Compter l’enfant fêté dans le groupe. Gâteau et bougies apportés par l’organisateur.',
            'orientation' => 'Un anniversaire au haras',
            'image' => '/assets/anniversaire.webp',
            'hauteur' => 667,
            'alt' => 'Un goûter d’anniversaire est installé à l’extérieur.',
            'description' => 'Un anniversaire autour des poneys, avec une visite, la découverte du pansage et un moment de goûter.',
            'preparation' => 'Indiquez la date souhaitée, la tranche d’âge du groupe et le nombre total d’enfants, en comptant l’enfant fêté.',
            'questions' => [
                'Que préciser pour le goûter ?' => 'La formule présentée prévoit un espace de goûter et indique que l’organisateur apporte le gâteau et les bougies. Précisez vos besoins pour confirmer l’organisation.',
            ],
        ],
        'lekol' => [
            'nom' => 'Lékòl a Chouval',
            'public' => 'groupe',
            'repere' => 'Avec une classe',
            'duree' => '2 h prévues dans la fiche pédagogique',
            'depart' => 'Au haras, le matin ou l’après-midi à convenir',
            'conditions' => 'Indiquer les effectifs des enfants et des accompagnateurs.',
            'orientation' => 'Une sortie scolaire ou de centre de loisirs',
            'image' => '/assets/ecole.webp',
            'hauteur' => 667,
            'alt' => 'Des enfants découvrent les animaux en groupe.',
            'description' => 'Une sortie pédagogique autour des poneys pour une classe de maternelle, d’élémentaire ou un centre de loisirs.',
            'preparation' => 'Précisez le type d’établissement, la date souhaitée et les effectifs des enfants et des adultes accompagnateurs.',
            'questions' => [
                'Quels documents prévoir ?' => 'Le parcours de préparation distingue la demande de devis et la convention destinée à l’établissement.',
            ],
        ],
        'seminaire' => [
            'nom' => 'Séminaire',
            'public' => 'groupe',
            'repere' => 'Professionnels, équipes et associations',
            'duree' => 'Format et durée à convenir',
            'depart' => 'Accueil au haras, horaire à convenir',
            'conditions' => 'Programme sur devis, adapté aussi aux participants qui restent à pied.',
            'orientation' => 'Un cadre pour vos rendez-vous professionnels',
            'image' => '/assets/seminaire.webp',
            'hauteur' => 667,
            'alt' => 'Un groupe échange autour d’une table à l’ombre.',
            'description' => 'Organisez un séminaire, une réunion de travail ou un temps d’équipe au Haras. Le programme se construit avec votre entreprise, votre équipe ou votre association, avec des options pour les participants qui restent à pied.',
            'preparation' => 'Indiquez les objectifs du séminaire, le format souhaité et les besoins des participants.',
            'questions' => [
                'Le programme est-il défini à l’avance ?' => 'Le programme et les besoins du groupe se précisent lors de la préparation du devis.',
            ],
        ],
    ];

    $published = clientPublicConfiguration()['offres'] ?? [];
    foreach ($offers as $code => &$offer) {
        $details = is_array($published) ? ($published[$code] ?? null) : null;
        if (!is_array($details)) {
            continue;
        }
        $status = match ($details['statut'] ?? null) {
            'ouverte' => 'Ouverte',
            'a_venir' => 'À venir',
            default => null,
        };
        if ($status !== null) {
            $offer['statut_public'] = $status;
        }
        $price = $details['tarif'] ?? null;
        if ($price === 'sur_devis') {
            $offer['tarif_public'] = 'Sur devis';
        } elseif (is_array($price) && is_int($price['centimes'] ?? null) && $price['centimes'] >= 0) {
            $unit = match ($price['unite'] ?? null) {
                'cavalier' => 'par cavalier',
                'enfant' => 'par enfant',
                'participant' => 'par participant',
                'groupe' => 'par groupe',
                default => null,
            };
            if ($unit !== null) {
                $tax = ($price['mention_fiscale'] ?? null) === 'TTC' ? ' TTC' : '';
                $offer['tarif_public'] = clientPublicPrice($price['centimes']) . $tax . ' ' . $unit;
            }
        }
    }
    unset($offer);

    return $offers;
}

function clientPublicConfiguration(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }

    $path = localDirectory() . '/catalogue-public.json';
    $text = is_file($path) ? @file_get_contents($path) : false;
    $data = $text === false ? null : json_decode($text, true);
    $defaults = json_decode(file_get_contents(__DIR__ . '/catalogue-annonce.json'), true, flags: JSON_THROW_ON_ERROR);
    return $config = (is_array($data) ? $data : []) + $defaults;
}

function clientPublicAddress(): ?string
{
    $address = clientPublicConfiguration()['adresse'] ?? 'Chemin de la Princesse, 97118 Saint-François';
    return is_string($address) ? $address : null;
}

function clientPublicPhone(): ?array
{
    $configured = getenv('KARUKERA_PUBLIC_PHONE') ?: (clientPublicConfiguration()['telephone'] ?? '');
    $number = is_string($configured) ? trim($configured) : '';
    $dial = preg_replace('/[\p{Z}\s().-]+/u', '', $number);
    if (is_string($dial) && preg_match('/^0(?:590|690|691)[0-9]{6}$/D', $dial) === 1) {
        $dial = '+590' . substr($dial, 1);
    }
    return is_string($dial) && preg_match('/^\+[1-9][0-9]{7,14}$/D', $dial) === 1
        ? ['number' => $number, 'dial' => $dial]
        : null;
}

function clientPublicPrice(int $cents): string
{
    return number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', ' ') . ' €';
}

function clientPublicContact(): array
{
    $config = clientPublicConfiguration();
    $email = $config['courriel'] ?? null;
    $siret = $config['siret'] ?? null;
    return [
        'courriel' => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            ? $email
            : 'contact.leharas@gmail.com',
        'siret' => is_string($siret) && preg_match('/^[0-9]{14}$/D', $siret) === 1
            ? substr($siret, 0, 3) . ' ' . substr($siret, 3, 3) . ' ' . substr($siret, 6, 3) . ' ' . substr($siret, 9)
            : null,
        'facebook' => 'https://www.facebook.com/leharas.saintfrancois/',
        'site' => 'https://leharasadventures.com/',
    ];
}

function clientPublicDirections(): array
{
    $destination = rawurlencode('16.2800625,-61.2756875');
    return [
        'map' => 'https://www.google.com/maps?q=' . $destination . '&hl=fr&output=embed',
        'google' => 'https://www.google.com/maps/dir/?api=1&destination=' . $destination . '&dir_action=navigate',
        'waze' => 'https://waze.com/ul?ll=' . $destination . '&navigate=yes',
    ];
}

function clientPublishedOffers(): array
{
    $advertised = clientPublicConfiguration()['prestations'] ?? [];
    if (!is_array($advertised)) {
        return [];
    }
    return array_filter($advertised, static fn(mixed $offer): bool =>
        is_array($offer) && is_string($offer['nom'] ?? null) && trim($offer['nom']) !== ''
        && is_int($offer['centimes'] ?? null) && $offer['centimes'] >= 0);
}

function clientPublishedDuration(array $offer): string
{
    $minutes = is_int($offer['minutes'] ?? null) ? $offer['minutes'] : 0;
    $hours = intdiv($minutes, 60);
    return match (true) {
        $minutes <= 0 => 'Durée à préciser',
        $hours === 0 => $minutes . ' min',
        $minutes % 60 === 0 => $hours . ' h',
        default => $hours . ' h ' . ($minutes % 60),
    };
}

function clientOfferPublicLabel(array $offer): string
{
    return isset($offer['statut_public']) ? $offer['repere'] . ' · ' . $offer['statut_public'] : $offer['repere'];
}

function clientDemoCalendar(string $code): array
{
    $day = new DateTimeImmutable('tomorrow', new DateTimeZone('America/Guadeloupe'));
    if ($code === 'lekol' && !in_array($day->format('N'), ['3', '4'], true)) {
        $day = $day->modify('next Wednesday');
    }
    $hours = match ($code) {
        'balad' => ['matin' => ['08:00', '10:00'], 'apres-midi' => ['16:00', '18:00']],
        'lekol' => ['matin' => ['09:00', '11:00'], 'apres-midi' => ['14:00', '16:00']],
        'seminaire' => ['journee' => ['09:00', '17:00'], 'lendemain' => ['09:00', '17:00']],
        default => ['matin' => ['09:00', null], 'apres-midi' => ['14:00', null]],
    };
    $slots = [];
    foreach ($hours as $key => [$start, $end]) {
        $offset = $key === 'lendemain' ? 1 : 0;
        $date = $offset ? $day->modify('+1 day') : $day;
        $slots[$key] = [
            'date' => $date,
            'debut' => $start,
            'fin' => $end,
            'decalage' => $offset,
            'identifiant' => $code . '/' . $date->format('Y-m-d') . '/' . $start,
        ];
    }
    return ['jour' => $day, 'creneaux' => $slots];
}

function clientOfferOrigin(mixed $source, string $code, array $offer): array
{
    $page = match ($source) {
        'accueil' => '/',
        'activites' => '/activites',
        'groupes' => $offer['public'] === 'groupe' ? '/groupes' : null,
        'rencontre' => in_array($code, ['chimen', 'balad'], true) ? '/la-rencontre' : null,
        default => null,
    };
    return [$page, $page === null ? '' : '&depuis=' . $source];
}

function clientOfferReturn(string $code, string $audience, ?string $originPage): array
{
    $item = rawurlencode($code);
    $filter = $audience === '' || $audience === 'toutes' ? '' : 'public=' . rawurlencode($audience) . '&';
    return match ($originPage) {
        '/' => ['/?apercu=' . $item . '#activite-' . $item, 'Revenir à la sélection de l’accueil'],
        '/activites' => ['/activites#offre-' . $item, 'Revenir aux activités'],
        '/groupes' => ['/groupes#offre-' . $item, 'Revenir aux sorties en groupe'],
        '/la-rencontre' => ['/la-rencontre#preparer-la-visite', 'Revenir à la rencontre'],
        default => ['/client-vitrine.html?' . $filter . 'apercu=' . $item . '#activite-' . $item, 'Revenir au catalogue'],
    };
}

function renderClientCatalogue(string $route): void
{
    $offers = clientOffers();
    $publishedOffers = clientPublishedOffers();
    $publicAddress = clientPublicAddress();
    $hasAurumVisit = is_file(localDirectory() . '/aurum/visite-public.html');
    if ($route !== '/client-vitrine.html' && isset(CLIENT_MENU_PAGES[$route])) {
        $contactOffer = null;
        $requestedName = $route === '/plan-et-acces' ? ($_GET['prestation'] ?? null) : null;
        foreach ($publishedOffers as $publishedOffer) {
            if ($publishedOffer['nom'] === $requestedName && ($publishedOffer['statut'] ?? null) !== 'a_venir') {
                $contactOffer = $publishedOffer;
                break;
            }
        }
        renderClient(CLIENT_MENU_PAGES[$route][0], 'page-' . substr($route, 1), [
            'offers' => $offers,
            'publishedOffers' => $publishedOffers,
            'publicAddress' => $publicAddress,
            'contactOffer' => $contactOffer,
            'navigationPath' => $route,
            'hasAurumVisit' => $hasAurumVisit,
        ]);
        return;
    }
    $audiences = [
        'toutes' => 'Toutes les activités',
        'famille' => 'Familles',
        'cavalier' => 'Cavaliers',
        'groupe' => 'Groupes',
    ];
    $requestedAudience = $_GET['public'] ?? null;
    $audience = is_string($requestedAudience) && isset($audiences[$requestedAudience]) ? $requestedAudience : 'toutes';

    $mode = $route === '/client-vitrine.html' ? 'catalogue' : 'accueil';
    $offerCode = null;
    $offer = null;
    $title = $mode === 'accueil' ? 'Le Haras' : 'Catalogue des activités';
    $originPage = null;
    $originQuery = '';
    if ($mode === 'catalogue' && array_key_exists('activite', $_GET)) {
        $requestedOffer = $_GET['activite'];
        if (!is_string($requestedOffer) || !isset($offers[$requestedOffer])) {
            http_response_code(404);
            $mode = 'introuvable';
            $title = 'Activité introuvable';
        } else {
            $mode = 'fiche';
            $offerCode = $requestedOffer;
            $offer = $offers[$offerCode];
            $title = $offer['nom'];
            [$originPage, $originQuery] = clientOfferOrigin($_GET['depuis'] ?? null, $offerCode, $offer);
            if ($audience !== $offer['public']) {
                $audience = 'toutes';
            }
        }
    }

    $visibleOffers = $audience === 'toutes' || $mode !== 'catalogue'
        ? $offers
        : array_filter($offers, static fn(array $item): bool => $item['public'] === $audience);
    $requestedPreview = $_GET['apercu'] ?? null;
    $previewCode = is_string($requestedPreview) && isset($visibleOffers[$requestedPreview])
        ? $requestedPreview
        : array_key_first($visibleOffers);

    $relatedCode = null;
    if ($mode === 'fiche' && $originPage !== '/la-rencontre') {
        $relatedAudience = $originPage === '/groupes' ? 'groupe' : $audience;
        $related = array_keys($relatedAudience === 'toutes' ? $offers
            : array_filter($offers, static fn(array $item): bool => $item['public'] === $relatedAudience));
        if (count($related) > 1) {
            $relatedCode = $related[(array_search($offerCode, $related, true) + 1) % count($related)];
        }
    }

    renderClient($title, 'client-catalogue', [
        'mode' => $mode,
        'offers' => $offers,
        'publishedOffers' => $publishedOffers,
        'publicAddress' => $publicAddress,
        'audiences' => $audiences,
        'audience' => $audience,
        'offerCode' => $offerCode,
        'offer' => $offer,
        'visibleOffers' => $visibleOffers,
        'previewCode' => $previewCode,
        'relatedCode' => $relatedCode,
        'navigationPath' => $originPage ?? ($mode === 'accueil' ? '/' : '/client-vitrine.html'),
        'originQuery' => $originQuery,
        'hasAurumVisit' => $hasAurumVisit,
    ]);
}
