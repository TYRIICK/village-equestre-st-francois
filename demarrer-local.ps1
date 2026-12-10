[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8081,

    [string]$PhpExecutable = 'C:/wamp64/bin/php/php8.4.28/php.exe',

    [ValidateSet('Serve', 'CreateAdmin', 'ResetAdmin')]
    [string]$Action = 'Serve'
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath $PhpExecutable -PathType Leaf)) {
    throw 'Indiquez le chemin de php.exe avec -PhpExecutable.'
}

$phpDirectory = Split-Path -Parent (Resolve-Path -LiteralPath $PhpExecutable).Path
$phpOptions = @('-n', '-d', "extension_dir=$(Join-Path $phpDirectory 'ext')", '-d', 'extension=pdo_sqlite',
    '-d', 'display_errors=0', '-d', 'log_errors=1')
$previousEnvironment = $env:KARUKERA_ENV
try {
    $env:KARUKERA_ENV = 'local'
    if ($Action -eq 'Serve') {
        $root = Join-Path $PSScriptRoot 'public'
        & $PhpExecutable @phpOptions -d upload_max_filesize=16M -d post_max_size=18M -S "127.0.0.1:$Port" -t $root (Join-Path $root 'index.php')
    } else {
        $arguments = if ($Action -eq 'ResetAdmin') { @('--reset') } else { @() }
        & $PhpExecutable @phpOptions (Join-Path $PSScriptRoot 'scripts/provision-admin.php') @arguments
    }
    exit $LASTEXITCODE
} finally {
    $env:KARUKERA_ENV = $previousEnvironment
}
