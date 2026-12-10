<?php
declare(strict_types=1);

// Pilote CLI de recette. Chaque ligne représente un énoncé synthétique complet.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once __DIR__ . '/../app/dictee-comprehension.php';
$zone = new DateTimeZone('America/Guadeloupe');
while (($line = fgets(STDIN)) !== false) {
    $item = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    $at = (new DateTimeImmutable($item['instant']))->setTimezone($zone);
    $start = hrtime(true);
    $result = dicteeInterpreter($item['text'], $at, $item['context']);
    $ms = (hrtime(true) - $start) / 1e6;
    echo json_encode(['result' => $result, 'ms' => $ms, 'heap' => memory_get_peak_usage(true)],
        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
}
