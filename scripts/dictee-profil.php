<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/dictee-profil.php';

try {
    if (($argv[1] ?? '') === 'outils') {
        require_once __DIR__ . '/../app/dictee-admin.php';
        $profil = dicteeProfil();
        $outils = array_intersect_key(dicteeAdminOutils(),array_flip($profil['domaines'] ?? []));
        echo json_encode(['version'=>$profil['version'],'confirmation'=>$profil['confirmation'] ?? null,'domaines'=>$outils],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), PHP_EOL;
        exit(0);
    }
    $profil = match ($argv[1] ?? 'etat') {
        'etat' => dicteeProfil(),
        'activer' => isset($argv[2]) && is_file($argv[2])
            ? dicteeActiverProfil(file_get_contents($argv[2]))
            : throw new InvalidArgumentException('Fichier JSON lisible requis.'),
        'precedent' => dicteeActiverProfil(null),
        default => throw new InvalidArgumentException('Commandes disponibles : etat, outils, activer FICHIER, precedent.'),
    };
    echo $profil['id'], ' ', $profil['version'], PHP_EOL, $profil['empreinte'], PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
