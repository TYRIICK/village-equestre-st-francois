<?php
declare(strict_types=1);

function adminReturnUrl(mixed $raw, string $fallback, int $depth = 0): string
{
    if (!is_string($raw) || strlen($raw) > 1600 || preg_match('/[\x00-\x20\x7f\\\\]/', $raw)
        || !str_starts_with($raw, '/admin') || $depth > 2) {
        return $fallback;
    }

    $parts = parse_url($raw);
    $path = $parts['path'] ?? '';
    $team = ($_SESSION['role'] ?? null) === TEAM_ROLE;
    $allowed = $team
        ? '~\A/admin/coordination/(?:mon-travail|agenda|signalement|tache)\z~'
        : '~\A/admin(?:/vue-haras|/montures(?:/nouvelle|/[1-9][0-9]*(?:/modifier)?)?|/coordination/(?:aujourd-hui|mon-travail|agenda|equipe|equipements|collaborateur|equipement|signalement|tache|historique))?\z~';
    if (!preg_match($allowed, $path) || isset($parts['host']) || isset($parts['scheme'])) {
        return $fallback;
    }
    parse_str($parts['query'] ?? '', $input);
    $query = [];
    foreach (['id', 'suivi', 'zone', 'collaborateur_id', 'date_debut', 'date_fin', 'ressource', 'statut', 'decision',
        'periode', 'detail', 'page', 'liste', 'entretien'] as $name) {
        $value = $input[$name] ?? null;
        if (is_string($value) && preg_match('/\A[a-zA-Z0-9_:\-]{1,60}\z/', $value)) {
            $query[$name] = $value;
        }
    }
    $return = adminReturnUrl($input['retour'] ?? null, '', $depth + 1);
    if ($return !== '') {
        $query['retour'] = $return;
    }
    $fragment = $parts['fragment'] ?? '';
    return $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986))
        . (preg_match('/\A[a-z][a-z0-9-]{0,50}\z/', $fragment) ? '#' . $fragment : '');
}

function adminContextUrl(string $target, string $return): string
{
    $return = adminReturnUrl($return, '');
    if ($return === '') {
        return $target;
    }
    [$path, $fragment] = array_pad(explode('#', $target, 2), 2, null);
    return $path . (str_contains($path, '?') ? '&' : '?') . 'retour=' . rawurlencode($return)
        . ($fragment === null ? '' : '#' . $fragment);
}

function adminResourceUrl(string $kind, int $id): string
{
    return match ($kind) {
        'equide' => '/admin/montures/' . $id,
        'equipement' => '/admin/coordination/equipement?id=' . $id,
        'zone' => '/admin/vue-haras?zone=' . $id,
        default => '/admin/coordination/aujourd-hui',
    };
}
