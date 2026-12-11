$ErrorActionPreference = 'Stop'
$siteId = '2dec547c-f23a-4702-bacf-34cd884bcecf'
$siteUrl = 'https://leharasadventures.com'

Push-Location (Split-Path -Parent $PSScriptRoot)
try {
    $netlifyToken = $env:NETLIFY_AUTH_TOKEN
    if (-not $netlifyToken) {
        $netlifyConfigPath = Join-Path $env:APPDATA 'netlify/Config/config.json'
        if (Test-Path -LiteralPath $netlifyConfigPath) {
            $netlifyConfig = Get-Content -LiteralPath $netlifyConfigPath -Raw | ConvertFrom-Json
            $netlifyToken = $netlifyConfig.users.PSObject.Properties[$netlifyConfig.userId].Value.auth.token
        }
    }
    if (-not $netlifyToken) { throw 'Connectez la CLI Netlify au projet du Haras.' }

    $headers = @{ Authorization = 'Bearer ' + $netlifyToken }
    $project = Invoke-RestMethod "https://api.netlify.com/api/v1/sites/$siteId" -Headers $headers -TimeoutSec 15
    if ($project.custom_domain -ne ([uri]$siteUrl).Host -or $project.build_settings.repo_url) {
        throw 'Ce script cible le projet Netlify du Haras en déploiement manuel.'
    }
    $variables = Invoke-RestMethod "https://api.netlify.com/api/v1/accounts/$($project.account_id)/env?site_id=$siteId" -Headers $headers -TimeoutSec 15
    foreach ($name in @('HARAS_GOOGLE_CALENDAR_ID', 'HARAS_GOOGLE_SERVICE_ACCOUNT', 'HARAS_APPROVAL_SECRET', 'HARAS_RESEND_API_KEY')) {
        $secret = $variables | Where-Object { $_.key -eq $name }
        if (-not $secret.is_secret -or -not ($secret.values.context -contains 'production')) {
            throw "Publication suspendue. Le secret permanent de production $name manque."
        }
    }
    $sender = $variables | Where-Object { $_.key -eq 'HARAS_RESERVATION_FROM' }
    if (-not ($sender.values.context -contains 'production')) {
        throw 'Publication suspendue. L’expéditeur Resend de production manque.'
    }

    $localForm = Invoke-WebRequest 'http://127.0.0.1:8099/demande-reservation' -TimeoutSec 5
    if ($localForm.Content -notmatch 'Envoyer la demande') {
        throw 'Activez le formulaire Google Agenda sur la vitrine locale avant de lancer la publication.'
    }
    $output = Join-Path '.local' ('netlify-public-' + [guid]::NewGuid().ToString('N'))
    node scripts/export-netlify.mjs $output --production --reservation-google
    if ($LASTEXITCODE) { throw 'Échec de la génération du site public.' }
    npx --yes netlify-cli@27.29.0 deploy --no-build --prod --site $siteId --dir $output --functions netlify/functions
    if ($LASTEXITCODE) { throw 'Échec du déploiement Netlify.' }

    $form = Invoke-WebRequest "$siteUrl/demande-reservation" -TimeoutSec 15
    if ($form.Content -notmatch 'Envoyer la demande') { throw 'Le formulaire est absent de la production.' }
    $probe = Invoke-WebRequest "$siteUrl/api/reservations/verifier" -Method Post -ContentType 'application/json' -Body '{}' `
        -Headers @{ Origin = $siteUrl; 'Idempotency-Key' = [guid]::NewGuid().ToString() } -SkipHttpErrorCheck -TimeoutSec 15
    if ($probe.StatusCode -ne 404 -or ($probe.Content | ConvertFrom-Json).error -ne 'NOT_FOUND') {
        throw 'La vérification Google Agenda en production a échoué.'
    }
    Write-Output 'Formulaire public et accès Google Agenda vérifiés.'
} finally {
    Pop-Location
}
