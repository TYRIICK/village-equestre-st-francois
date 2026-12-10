$ErrorActionPreference = 'Stop'
$root = (Resolve-Path "$PSScriptRoot/../..").Path
$evalSchema64 = [Convert]::ToBase64String([IO.File]::ReadAllBytes("$root/config/dictee/comprehension.schema.json"))
$source = Get-Content -Raw -Encoding utf8 -LiteralPath "$PSScriptRoot/evaluer-comprehension.py"
$remote = 'sudo -n systemd-run --quiet --collect --wait --pipe -p User=karukera-dictee -p NoNewPrivileges=yes -p ProtectSystem=strict -p ProtectHome=tmpfs -p PrivateTmp=yes -p RestrictAddressFamilies=AF_UNIX -p IPAddressDeny=any -p MemoryMax=3G -p BindReadOnlyPaths=/home/smoon/.cache/llama.cpp/eval-b13129:/run/kh-llama -p BindReadOnlyPaths=/home/smoon/.cache/llama.cpp/models:/run/kh-llama-modele /usr/bin/python3 -I -B -'
$OutputEncoding = [Text.UTF8Encoding]::new($false)
$lines = ($source + "`nimport base64`nrun(json.loads(base64.b64decode('$evalSchema64')))`n") | ssh -o BatchMode=yes -o ConnectTimeout=5 ubuntu-serveur $remote
if ($LASTEXITCODE -ne 0) { throw 'Échec du processus local de compréhension sur Ubuntu.' }
$validator = @'
require $argv[1] . '/app/dictee-comprehension.php';
while (($line = fgets(STDIN)) !== false) {
    $item = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    try {
        dicteeValiderSortie(json_encode(json_decode($line)->output, JSON_THROW_ON_ERROR), $item['text']);
        $validation = 'accepte';
    } catch (InvalidArgumentException|LengthException|JsonException $error) {
        $validation = 'rejete';
    }
    unset($item['text'], $item['output']);
    $item['validation_php'] = $validation;
    echo json_encode($item, JSON_THROW_ON_ERROR) . PHP_EOL;
}
'@
$lines | & 'C:/wamp64/bin/php/php8.4.28/php.exe' -n -r $validator $root
if ($LASTEXITCODE -ne 0) { throw 'Échec de la validation des sorties.' }
