<?php
declare(strict_types=1);

const CLIENT_NOEL_PATH = '/evenements/noel-2026';
const CLIENT_NOEL_REQUEST_PATH = CLIENT_NOEL_PATH . '/demande';

function clientNoelProgramme(): ?array
{
    if (getenv('HARAS_FRONT02_PREVIEW') !== '1') {
        return null;
    }
    $source = dirname(__DIR__) . '/.local/programme-noel.php';
    if (!is_file($source)) {
        return null;
    }
    static $programme;
    return $programme ??= require $source;
}

function clientNoelArchive(array $programme, ?DateTimeImmutable $day = null): bool
{
    $timezone = new DateTimeZone('America/Guadeloupe');
    return ($day ?? new DateTimeImmutable('now', $timezone))->setTimezone($timezone)->format('Y-m-d')
        > $programme['fin'];
}

function clientNoelDemandeOuverte(array $programme, ?DateTimeImmutable $day = null): bool
{
    return !clientNoelArchive($programme, $day);
}

function clientNoelDemandeUrl(?string $formule = null): string
{
    return CLIENT_NOEL_REQUEST_PATH . ($formule === null ? '' : '?formule=' . rawurlencode($formule));
}

function renderClientEvents(string $path): void
{
    $programme = clientNoelProgramme();
    $isDetail = $path === CLIENT_NOEL_PATH;
    $isRequest = $path === CLIENT_NOEL_REQUEST_PATH;
    if (($isDetail || $isRequest) && $programme === null) {
        renderClientNotFound();
    }
    if ($programme !== null) {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }
    if ($isRequest) {
        $ouvert = clientNoelDemandeOuverte($programme);
        if (!$ouvert) {
            http_response_code(410);
        }
        $formule = $_GET['formule'] ?? '';
        if (!is_string($formule) || !in_array($formule, array_column($programme['formules'], 'id'), true)) {
            $formule = '';
        }
        renderClient('Demande de Noël', 'page-noel-demande', [
            'navigationPath' => '/evenements',
            'programme' => $programme,
            'demandeOuverte' => $ouvert,
            'formuleChoisie' => $formule,
        ]);
        return;
    }

    renderClient(
        $isDetail ? $programme['titre'] : 'Événements',
        $isDetail ? 'page-noel' : 'page-evenements',
        ['navigationPath' => '/evenements', 'programme' => $programme],
    );
}
