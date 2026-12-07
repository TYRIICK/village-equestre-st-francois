<?php
declare(strict_types=1);

function clientOffers(): array
{
    return [
        'chimen' => [
            'nom' => 'Chimen a Chouval',
            'public' => 'famille',
            'repere' => 'En famille',
            'orientation' => 'Une découverte du haras en famille',
            'image' => '/assets/famille.webp',
            'hauteur' => 667,
            'alt' => 'Un enfant et un adulte brossent un poney.',
            'description' => 'Approcher les poneys, découvrir les gestes de pansage et comprendre le tour en main avec un adulte à côté du cavalier.',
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
            'nom' => 'Journée séminaire',
            'public' => 'groupe',
            'repere' => 'En équipe',
            'orientation' => 'Une journée de groupe sur mesure',
            'image' => '/assets/seminaire.webp',
            'hauteur' => 667,
            'alt' => 'Un groupe échange autour d’une table à l’ombre.',
            'description' => 'Une journée à construire pour votre entreprise ou association. Le programme peut inclure les personnes qui préfèrent rester à pied.',
            'preparation' => 'Décrivez les objectifs de votre journée, la composition de votre groupe et les besoins des personnes qui ne souhaitent pas monter.',
            'questions' => [
                'Le programme est-il défini à l’avance ?' => 'Le programme et les besoins du groupe se précisent lors de la préparation du devis.',
            ],
        ],
    ];
}

function renderClientCatalogue(string $route): void
{
    $offers = clientOffers();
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
    $title = $mode === 'accueil' ? 'Le Haras de Saint-François' : 'Activités du haras';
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

    renderClient($title, 'client-catalogue', [
        'mode' => $mode,
        'offers' => $offers,
        'audiences' => $audiences,
        'audience' => $audience,
        'offerCode' => $offerCode,
        'offer' => $offer,
        'visibleOffers' => $visibleOffers,
        'previewCode' => $previewCode,
    ]);
}
