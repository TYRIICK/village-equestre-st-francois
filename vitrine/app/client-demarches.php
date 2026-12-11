<?php
declare(strict_types=1);

function clientDemarcheFields(string $code): array
{
    $count = static fn (string $label, int $min = 0, string $help = ''): array => [
        'type' => 'number', 'label' => $label, 'required' => true, 'min' => $min,
        'default' => $min === 0 ? '0' : '', 'help' => $help,
    ];
    $choice = static fn (string $label, array $choices): array => [
        'type' => 'select', 'label' => $label, 'choices' => $choices,
    ];

    return ['date' => ['type' => 'date', 'label' => 'Date souhaitée', 'required' => true]]
        + match ($code) {
            'chimen' => [
                'cavaliers' => array_replace($count('Cavaliers', 0, 'Comptez les personnes qui souhaitent monter.'), ['default' => '1']),
                'meneurs' => $count('Adultes meneurs', 0, 'Comptez les adultes qui mèneraient un poney à pied.'),
                'visiteurs' => $count('Autres visiteurs', 0, 'Comptez les personnes qui ne montent pas et ne mènent pas de poney.'),
            ],
            'balad' => [
                'cavaliers' => $count('Cavaliers', 1),
                'moment' => $choice('Moment souhaité', ['matin' => 'Matin', 'fin-journee' => 'Fin d’après-midi']),
                'aisance' => $choice('Aisance au pas', ['au-pas' => 'Les cavaliers sont à l’aise au pas', 'a-preciser' => 'Aisance à préciser']),
            ],
            'ti' => [
                'enfants' => $count('Enfants', 1, 'Incluez l’enfant fêté dans le nombre total.'),
                'tranche_age' => $choice('Tranche d’âge du groupe', ['4-12' => 'De 4 à 12 ans', 'a-preciser' => 'Âges variés ou à préciser']),
            ],
            'lekol' => [
                'type_groupe' => $choice('Type de groupe', [
                    'maternelle' => 'École maternelle', 'elementaire' => 'École élémentaire',
                    'centre-loisirs' => 'Centre de loisirs', 'autre' => 'Autre établissement ou groupe',
                ]),
                'enfants' => $count('Enfants', 1),
                'accompagnateurs' => $count('Accompagnateurs de l’établissement'),
                'moment' => $choice('Moment souhaité', ['matin' => 'Matin', 'apres-midi' => 'Après-midi']),
            ],
            'seminaire' => [
                'type_organisation' => $choice('Type d’organisation', [
                    'entreprise' => 'Entreprise', 'association' => 'Association',
                    'groupe' => 'Autre groupe constitué',
                ]),
                'participants' => $count('Participants', 1),
                'non_montants' => $count('Participants qui ne souhaitent pas monter', 0, 'Ce nombre fait partie du total des participants.'),
                'objectifs' => [
                    'type' => 'textarea', 'label' => 'Objectifs ou besoins du groupe',
                    'help' => 'Décrivez le projet sans noms ni coordonnées personnelles.',
                ],
            ],
        };
}

function clientDemarcheToday(): string
{
    return (new DateTimeImmutable('today', new DateTimeZone('America/Guadeloupe')))->format('Y-m-d');
}

/** Returns the values that can be shown again and the errors keyed by field. */
function validateClientDemarche(array $input, array $fields): array
{
    $values = $errors = [];
    foreach ($fields as $key => $field) {
        $raw = $input[$key] ?? '';
        if (!is_string($raw) || strlen($raw) > 2400 || !preg_match('//u', $raw)) {
            $values[$key] = '';
            $errors[$key] = 'Renseignez une valeur valide.';
            continue;
        }

        $value = trim(str_replace(["\r\n", "\r"], "\n", $raw));
        $values[$key] = $value;
        if ($value === '') {
            if ($field['required'] ?? false) {
                $errors[$key] = 'Ce champ est obligatoire.';
            }
            continue;
        }

        switch ($field['type']) {
            case 'number':
                if (!preg_match('/\A[0-9]{1,4}\z/', $value) || (int) $value < $field['min']) {
                    $errors[$key] = $field['min'] === 0
                        ? 'Saisissez un nombre entier de 0 à 9 999.'
                        : 'Saisissez un nombre entier de 1 à 9 999.';
                } else {
                    $values[$key] = (string) (int) $value;
                }
                break;
            case 'date':
                if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $date)
                    || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
                    $errors[$key] = 'Indiquez une date valide.';
                } elseif ($value < clientDemarcheToday()) {
                    $errors[$key] = 'Choisissez aujourd’hui ou une date à venir.';
                }
                break;
            case 'select':
                if (!isset($field['choices'][$value])) {
                    $values[$key] = '';
                    $errors[$key] = 'Choisissez une option dans la liste.';
                }
                break;
            case 'textarea':
                if (!preg_match('/\A(?:[^\p{Cc}]|[\n\t]){1,600}\z/u', $value)) {
                    $errors[$key] = 'Saisissez au plus 600 caractères de texte.';
                }
                break;
        }
    }

    if (isset($values['non_montants']) && !isset($errors['non_montants']) && !isset($errors['participants'])
        && (int) $values['non_montants'] > (int) $values['participants']) {
        $errors['non_montants'] = 'Cette valeur ne peut pas dépasser le nombre total de participants.';
    }
    if ($errors === [] && isset($values['meneurs'])
        && (int) $values['cavaliers'] + (int) $values['meneurs'] + (int) $values['visiteurs'] === 0) {
        $errors['cavaliers'] = 'Indiquez au moins une personne parmi les cavaliers, adultes meneurs ou autres visiteurs.';
    }
    return [$values, $errors];
}

function clientDraftReference(mixed $value): ?string
{
    return is_string($value) && preg_match('/\A[a-f0-9]{32}\z/', $value) ? $value : null;
}

function handleClientDemarche(string $path, string $method): void
{
    header('Cache-Control: no-store');

    $isGroup = $path === '/client-groupes.html';
    $useAgendaDemo = !$isGroup && ($_GET['simulation'] ?? null) === 'agenda';
    $useSimulation = !$useAgendaDemo && in_array($method, ['GET', 'HEAD'], true)
        && ($_GET['mode'] ?? null) !== 'classique' && !array_key_exists('brouillon', $_GET)
        && (!$isGroup || ($_GET['simulation'] ?? null) === '1');
    if (!$useSimulation) {
        startClientSession();
    }
    $codes = $isGroup ? ['ti', 'lekol', 'seminaire'] : ['chimen', 'balad'];
    $code = $method === 'POST' && !$useAgendaDemo ? ($_POST['produit'] ?? null) : ($_GET['produit'] ?? $codes[0]);
    $offers = clientOffers();
    if (!is_string($code) || !in_array($code, $codes, true) || !isset($offers[$code])) {
        if (in_array($method, ['GET', 'HEAD'], true) && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
            renderClientNotFound();
        }
        abortRequest(404, 'Cette expérience est introuvable.');
    }

    $fields = clientDemarcheFields($code);
    $candidate = $_GET['public'] ?? '';
    $filter = $candidate === $offers[$code]['public'] ? $candidate : '';
    $filterQuery = $filter === '' ? '' : '&public=' . rawurlencode($filter);
    $source = $_GET['depuis'] ?? null;
    [$originPage, $originQuery] = clientOfferOrigin($source, $code, $offers[$code]);
    $formUrl = $path . '?produit=' . rawurlencode($code) . $filterQuery . $originQuery;
    $agendaDemo = null;
    if ($useAgendaDemo) {
        require_once __DIR__ . '/client-agenda-essai.php';
        $agendaDb = clientAgendaDemoDatabase();
        if ($method === 'POST') {
            handleClientAgendaDemoPost($agendaDb, $code);
        }
        $agendaDemo = [
            'calendrier' => clientAgendaDemoCalendar($agendaDb, $code),
            'action' => $formUrl . '&simulation=agenda',
        ];
    }
    $drafts = $_SESSION['client_brouillons'] ?? [];
    $now = time();
    $drafts = array_filter($drafts, static fn (array $draft): bool => $draft['expire'] > $now);
    if (!$useSimulation) {
        $_SESSION['client_brouillons'] = $drafts;
    }
    $requested = clientDraftReference($_GET['brouillon'] ?? null);
    $draft = $requested === null ? null : ($drafts[$requested] ?? null);
    if ($draft !== null && $draft['produit'] !== $code) {
        $draft = null;
    }
    $values = $draft['valeurs'] ?? [];
    $errors = [];
    $formError = '';
    $notice = '';
    $reference = bin2hex(random_bytes(16));
    $review = $method !== 'POST' && $draft !== null && ($_GET['modifier'] ?? null) !== '1';
    $previousUrl = $draft === null ? '' : $formUrl . '&brouillon=' . $requested;

    if ($method === 'POST') {
        if (!validClientCsrf()) {
            abortRequest(403, 'Ce formulaire a expiré. Rouvrez la démarche pour réessayer.');
        }
        [$values, $errors] = validateClientDemarche($_POST, $fields);
        $reference = clientDraftReference($_POST['brouillon'] ?? null) ?? $reference;
        if ($errors === []) {
            $previous = $drafts[$reference] ?? null;
            if ($previous !== null && ($previous['produit'] !== $code || $previous['valeurs'] !== $values)) {
                if ($previous['produit'] === $code) {
                    $previousUrl = $formUrl . '&brouillon=' . $reference;
                }
                $reference = bin2hex(random_bytes(16));
                $formError = 'Ce formulaire a déjà produit un récapitulatif. Relisez vos informations et validez pour en créer un nouveau.';
            } else {
                $drafts[$reference] ??= ['produit' => $code, 'valeurs' => $values, 'expire' => $now + 1800];
                $_SESSION['client_brouillons'] = array_slice($drafts, -10, null, true);
                redirect($formUrl . '&brouillon=' . $reference);
            }
        }
        http_response_code($formError === '' ? 422 : 409);
    } elseif (array_key_exists('brouillon', $_GET) && $draft === null) {
        $notice = 'Ce récapitulatif est indisponible dans cette session. Vous pouvez préparer un nouveau projet.';
    }

    $title = $review ? 'Votre récapitulatif' : match ($code) {
        'chimen' => 'Préparer une visite en famille',
        'balad' => 'Préparer une balade à cheval',
        'ti' => 'Préparer un anniversaire',
        'lekol' => 'Préparer une sortie scolaire',
        'seminaire' => 'Préparer un séminaire',
    };
    renderClient($title, 'client-demarches.php', [
        'source' => $source, 'originPage' => $originPage, 'originQuery' => $originQuery,
        'navigationPath' => $originPage ?? '/client-vitrine.html',
        'title' => $title, 'isGroup' => $isGroup, 'code' => $code, 'codes' => $codes, 'offers' => $offers, 'filterQuery' => $filterQuery,
        'fields' => $fields, 'formUrl' => $formUrl, 'path' => $path, 'values' => $values, 'errors' => $errors, 'formError' => $formError,
        'reference' => $reference, 'review' => $review, 'previousUrl' => $previousUrl, 'notice' => $notice,
        'agendaDemo' => $agendaDemo, 'useSimulation' => $useSimulation,
    ]);
}
