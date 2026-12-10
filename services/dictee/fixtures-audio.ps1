$ErrorActionPreference = 'Stop'
$directory = Join-Path $PSScriptRoot '../../.local/dictee-dev'
New-Item -Path $directory -ItemType Directory -Force | Out-Null
$voice = New-Object -ComObject SAPI.SpVoice
$token = New-Object -ComObject SAPI.SpObjectToken
$token.SetId('HKEY_LOCAL_MACHINE\SOFTWARE\Microsoft\Speech_OneCore\Voices\Tokens\MSTTS_V110_frFR_HortenseM')
$voice.Voice = $token
$sentences = @(
    'Prépare une balade en mer demain pour Lina Exemple. Arrivée huit heures trente. Départ neuf heures.',
    'Prépare une demande pour demain. Arrivée à dix heures. Départ à onze heures.',
    'Prépare une balade pour samedi. Un cavalier et un accompagnateur.',
    'Prépare une balade en main demain à onze heures pour Axel Exemple.',
    "Crée une réservation pour Lina Exemple samedi. C’est elle qui monte.",
    'Elle pèse soixante-douze kilos.'
)
for ($i = 0; $i -lt $sentences.Length; $i++) {
    $stream = New-Object -ComObject SAPI.SpFileStream
    try {
        $file = 'syn-{0:d2}.wav' -f ($i + 1)
        $stream.Open((Join-Path $directory $file), 3, $false)
        $voice.AudioOutputStream = $stream
        $null = $voice.Speak($sentences[$i])
    } finally {
        $stream.Close()
    }
}
