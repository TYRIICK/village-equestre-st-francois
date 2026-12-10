<?php
declare(strict_types=1);

require_once __DIR__ . '/demandes-data.php';

const DICTEE_CONFIG = __DIR__ . '/../config/dictee';

/** Interprète le sous-ensemble explicite de JSON Schema utilisé dans les contrats livrés. */
function dicteeVerifierSchema(mixed $value, array $schema, string $path = '$'): void
{
    $valid = match ($schema['type']) {
        'object' => $value instanceof stdClass,
        'array' => is_array($value) && array_is_list($value),
        'string' => is_string($value),
        'integer' => is_int($value),
        'boolean' => is_bool($value),
        default => false,
    };
    if (!$valid || (isset($schema['enum']) && !in_array($value, $schema['enum'], true))) {
        throw new InvalidArgumentException("Type ou valeur invalide au champ $path.");
    }
    if (is_object($value)) {
        $fields = get_object_vars($value);
        if (array_diff($schema['required'], array_keys($fields)) || array_diff_key($fields, $schema['properties'])) {
            throw new InvalidArgumentException("Propriétés invalides au champ $path.");
        }
        foreach ($fields as $key => $field) {
            dicteeVerifierSchema($field, $schema['properties'][$key], "$path.$key");
        }
    } elseif (is_array($value)) {
        if (count($value) > $schema['maxItems']) {
            throw new LengthException("Liste trop longue au champ $path.");
        }
        foreach ($value as $item) {
            dicteeVerifierSchema($item, $schema['items'], $path . '[]');
        }
    } elseif (is_string($value)) {
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length < ($schema['minLength'] ?? 0) || $length > ($schema['maxLength'] ?? PHP_INT_MAX)
            || (isset($schema['pattern']) && preg_match('~' . $schema['pattern'] . '~uD', $value) !== 1)) {
            throw new InvalidArgumentException("Texte invalide au champ $path.");
        }
    } elseif (is_int($value) && ($value < $schema['minimum'] || $value > $schema['maximum'])) {
        throw new InvalidArgumentException("Entier hors limites au champ $path.");
    }
}

function dicteeContrat(string $nom, mixed $value): void
{
    static $schemas = [];
    if (!in_array($nom, ['comprehension', 'profil', 'entree', 'confirmation', 'proposition'], true)) {
        throw new LogicException('Contrat de compréhension inconnu.');
    }
    $schemas[$nom] ??= json_decode(file_get_contents(DICTEE_CONFIG . "/$nom.schema.json"), true, 64, JSON_THROW_ON_ERROR);
    dicteeVerifierSchema($value, $schemas[$nom]);
}

function dicteeBindings(): array
{
    return [
        'contact.search' => ['demandeContacts', 'lecture', ['D07']],
        'activity.resolve' => ['demandeActivites', 'lecture', ['D06', 'Audit #3']],
        'availability.check' => ['aucun', 'indisponible', ['D06', 'Audit #7', 'V04']],
        'reservation.prepare' => ['formulaire_demande', 'session', ['D01', 'D04', 'D07']],
        'participant.complete' => ['demandeCapturer', 'capture_progressive', ['D07', 'KH-005/2026-12-09']],
        'reservation.create' => ['demandeCapturer', 'capture_progressive', ['D07', 'KH-005/2026-12-09']],
        'reservation.complete' => ['demandeCapturer', 'capture_progressive', ['D07', 'KH-005/2026-12-09']],
        'reservation.update' => ['aucun', 'exclu', ['D03', 'D07']],
    ];
}

function dicteeVerifierProfil(string $json): array
{
    if (strlen($json) > 32768) {
        throw new LengthException('Profil trop volumineux.');
    }
    dicteeContrat('profil', json_decode($json, false, 32, JSON_THROW_ON_ERROR));
    $profil = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    $bindings = dicteeBindings();
    if (!isset($profil['bindings']['reservation.complete'], $profil['creation_verbs'])) {
        // Une activation historique reste lisible pour la reprise et peut être mise à niveau par la console.
        if (isset($profil['bindings']['reservation.complete']) || isset($profil['creation_verbs'])) {
            throw new InvalidArgumentException('Capacités de capture incomplètes.');
        }
        unset($bindings['reservation.complete']);
        $bindings['participant.complete'] = ['formulaire_demande', 'session', ['D01', 'D04', 'D05', 'V10']];
        $bindings['reservation.create'] = ['demandeEnregistrer', 'demo_conditionnelle', ['D03', 'D04', 'D07']];
    }
    foreach ($bindings as $intent => [$binding, $mode, $decisions]) {
        $definition = $profil['bindings'][$intent];
        if ([$definition['binding'], $definition['mode']] !== [$binding, $mode]) {
            throw new InvalidArgumentException("Association non autorisée pour $intent.");
        }
        $disponible = match ($binding) {
            'demandeContacts', 'demandeActivites', 'demandeEnregistrer', 'demandeCapturer' => function_exists($binding),
            'formulaire_demande' => function_exists('demandeValider'),
            default => false,
        };
        $profil['capacites'][$intent] = $disponible && !array_diff($decisions, $definition['decisions']);
    }
    $catalogue = demandeActivites();
    foreach ($profil['activities'] as $item) {
        if ($item != ['mention' => 'balade en main', 'key' => 'balade_main', 'source' => 'Nikita, 2026-12-08, Audit #3']
            || !isset($catalogue[$item['key']]) || strcasecmp($catalogue[$item['key']], $item['mention']) !== 0) {
            throw new InvalidArgumentException('Correspondance d’activité sans décision applicable.');
        }
    }
    $exclusions = ['annulation','paiement','message','affectation','import','synchronisation'];
    if ($profil['subprofile'] === 'administration') {
        if ($profil['permission'] !== 'selon_domaine' || $profil['connector'] !== 'administration'
            || ($profil['confirmation'] ?? null) !== 'selection_revision' || empty($profil['domaines'])
            || count(array_unique($profil['domaines'])) !== count($profil['domaines'])) {
            throw new InvalidArgumentException('Le profil d’administration doit préciser ses domaines et confirmer la sélection visible.');
        }
    } else {
        $exclusions[] = 'tache';
    }
    if (array_diff($exclusions, $profil['excluded']) || array_diff(['date_locale','heure_24h','kg_decimal','metres_en_cm'], $profil['normalisations'])) {
        throw new InvalidArgumentException('Exclusions ou normalisations du profil incomplètes.');
    }
    return $profil;
}

function dicteeFichierProfil(): string
{
    return __DIR__ . '/../.local/dictee-profil/activation.json';
}

function dicteeEtatProfil(string $path): array
{
    if (!is_file($path)) {
        return ['generation' => 0, 'active' => file_get_contents(DICTEE_CONFIG . '/profil-0.3.0.json'), 'precedente' => null];
    }
    return json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR);
}

function dicteeProfil(?string $path = null): array
{
    $etat = dicteeEtatProfil($path ?? dicteeFichierProfil());
    $profil = dicteeVerifierProfil($etat['active']);
    $profil['sha256'] = hash('sha256', $etat['active']);
    // Un aperçu antérieur à la résolution des identités par ID doit être préparé à nouveau.
    $profil['empreinte'] = hash('sha256', 'identites-v2/' . $etat['generation'] . '/' . $profil['sha256']);
    return $profil;
}

/** Outil CLI uniquement. L'activation et son retour précédent changent de génération. */
function dicteeActiverProfil(?string $json, ?string $path = null): array
{
    if (PHP_SAPI !== 'cli') {
        throw new LogicException('Activation réservée à la console.');
    }
    $path ??= dicteeFichierProfil();
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Répertoire des profils inaccessible.');
    }
    $lock = fopen($path . '.lock', 'c+b');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Verrou du profil inaccessible.');
    }
    $tmp = null;
    try {
        $etat = dicteeEtatProfil($path);
        $candidate = $json ?? $etat['precedente'];
        if (!is_string($candidate)) {
            throw new InvalidArgumentException('Aucune version précédente.');
        }
        $profil = dicteeVerifierProfil($candidate);
        if ($candidate === $etat['active']) {
            return dicteeProfil($path);
        }
        if ($json !== null && $profil['version'] === dicteeVerifierProfil($etat['active'])['version']) {
            throw new InvalidArgumentException('Une version modifiée exige un nouveau numéro.');
        }
        $next = ['generation' => $etat['generation'] + 1, 'active' => $candidate, 'precedente' => $etat['active']];
        $tmp = tempnam($dir, 'profil-');
        $payload = json_encode($next, JSON_THROW_ON_ERROR);
        if (!$tmp || file_put_contents($tmp, $payload) !== strlen($payload) || !rename($tmp, $path)) {
            throw new RuntimeException('Échec de l’activation atomique.');
        }
        $tmp = null;
        return dicteeProfil($path);
    } finally {
        if (is_string($tmp) && is_file($tmp)) {
            unlink($tmp);
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
