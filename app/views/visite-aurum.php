<?php
declare(strict_types=1);

$internal = isset($visitScope);
header('Cache-Control: no-store');
$artifact = localDirectory() . '/aurum/' . ($internal ? 'visite.html' : 'visite-public.html');
$available = is_file($artifact);
$document = $available ? file_get_contents($artifact) : false;
$demoUrl = $internal ? adminContextUrl('/admin/visite-village', $visitReturn) : match ($visitReturn) {
    '/plan-et-acces' => '/visite-village?depuis=pratique',
    '/#infos-pratiques' => '/visite-village?depuis=accueil',
    default => '/visite-village' . (empty($visitQuery) ? '' : '?' . http_build_query(['depuis' => 'catalogue'] + $visitQuery)),
};
if ($document === false
    || !str_ends_with(rtrim(substr($document, -64)), '</html>')
    || !str_contains($document, '{{KARUKERA_NONCE}}')
    || !str_contains($document, '{{KARUKERA_RETURN}}')
    || !str_contains($document, $internal ? '{{KARUKERA_SCOPE}}' : '{{KARUKERA_RETURN_LABEL}}')) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!doctype html>
    <html lang="fr"><head>
      <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Maquette indisponible · Le Haras de Saint-François</title>
      <link rel="stylesheet" href="/assets/visite-village.css">
    </head><body>
    <header class="visit-header"><span>Le Haras</span><a href="<?= escape($visitReturn) ?>">← <?= escape($visitReturnLabel ?? 'Retour à la vue du haras') ?></a></header>
    <main>
      <h1>La maquette est indisponible.</h1>
      <p><?= $available ? 'Le rendu de la visite AURUM est incomplet.' : 'Le rendu de la visite AURUM doit être reconstruit localement.' ?></p>
      <p><a href="<?= escape($demoUrl) ?>">Explorer le village fictif</a></p>
    </main></body></html>
    <?php
    return;
}

$nonce = base64_encode(random_bytes(24));
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-$nonce'; "
    . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; "
    . "connect-src 'self' data: blob:; worker-src 'self' blob:; object-src 'none'; "
    . "base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

echo strtr($document, [
    '{{KARUKERA_NONCE}}' => $nonce,
    '{{KARUKERA_SCOPE}}' => escape($visitScope ?? ''),
    '{{KARUKERA_RETURN}}' => escape($visitReturn),
    '{{KARUKERA_RETURN_LABEL}}' => escape($visitReturnLabel ?? ''),
    '{{KARUKERA_DEMO}}' => escape($demoUrl),
]);
