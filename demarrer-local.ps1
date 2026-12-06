[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8080,

    [string]$PhpExecutable = 'C:/wamp64/bin/php/php8.4.28/php.exe'
)

$ErrorActionPreference = 'Stop'
if (-not (Test-Path -LiteralPath $PhpExecutable -PathType Leaf)) {
    throw 'Indiquez le chemin de php.exe avec -PhpExecutable.'
}

$root = Join-Path $PSScriptRoot 'prototype'
& $PhpExecutable -n -S "127.0.0.1:$Port" -t $root
exit $LASTEXITCODE
