<?php
declare(strict_types=1);

$embedded = $visitEmbedded ?? false;
$artifact = localDirectory() . '/aurum/visite-public.html';
$available = is_file($artifact);
$document = $available ? file_get_contents($artifact) : false;
$demoUrl = match ($visitReturn) {
    '/plan-et-acces' => '/visite-village?depuis=pratique',
    '/#infos-pratiques' => '/visite-village?depuis=accueil',
    default => '/visite-village',
};
if ($document === false
    || !str_ends_with(rtrim(substr($document, -64)), '</html>')
    || !str_contains($document, '{{KARUKERA_NONCE}}')
    || !str_contains($document, '{{KARUKERA_RETURN}}')
    || !str_contains($document, '{{KARUKERA_RETURN_LABEL}}')
    || ($embedded && !str_contains($document, '{{KARUKERA_EMBEDDED}}'))) {
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    ?>
    <!doctype html>
    <html lang="fr"><head>
      <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Maquette indisponible · Le Haras</title>
      <link rel="stylesheet" href="/assets/visite-village.css">
      <link rel="stylesheet" href="/assets/titres-publics.css">
    </head><body class="visite-publique">
    <header class="visit-header">
      <a class="visit-brand" href="/" aria-label="Le Haras, accueil">
        <img class="logo-haras-menu" src="<?= escape(clientAsset('/assets/logo-haras-h.webp')) ?>" width="44" height="44" alt="">
        <span>Le Haras</span>
      </a>
      <a href="<?= escape($visitReturn) ?>"><?= escape($visitReturnLabel ?? 'Retour à la vue du haras') ?></a>
    </header>
    <main>
      <h1>La maquette est indisponible.</h1>
      <p><?= $available ? 'Le rendu de la visite AURUM est incomplet.' : 'Le rendu de la visite AURUM doit être reconstruit localement.' ?></p>
      <p><a href="<?= escape($demoUrl) ?>">Explorer la maquette de démonstration</a></p>
      <p><a href="/client-reservation.html?produit=balad&amp;simulation=1">Tester une demande de balade</a></p>
    </main></body></html>
    <?php
    return;
}

$nonce = base64_encode(random_bytes(24));
$ancestors = $embedded ? "'self'" : "'none'";
$formDestination = $embedded ? "'none'" : "'self'";
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-$nonce'; "
    . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; "
    . "connect-src 'self' data: blob:; worker-src 'self' blob:; object-src 'none'; "
    . "base-uri 'none'; frame-ancestors $ancestors; form-action $formDestination");

echo strtr($document, [
    '{{KARUKERA_NONCE}}' => $nonce,
    '{{KARUKERA_EMBEDDED}}' => $embedded ? ' public-visit-embedded' : '',
    '{{KARUKERA_RETURN}}' => escape($visitReturn),
    '{{KARUKERA_RETURN_LABEL}}' => escape($visitReturnLabel ?? ''),
    '{{KARUKERA_DEMO}}' => escape($demoUrl),
]);
