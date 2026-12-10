<?php
declare(strict_types=1);

const DICTEE_AUDIO_MAX_OCTETS = 16 * 1024 * 1024;

function dicteeServiceDirectory(): string
{
    $configured = getenv('KARUKERA_DICTEE_SERVICE_DIR');
    return ($configured !== false && $configured !== '' ? rtrim($configured, '/\\')
        : dirname(__DIR__) . '/.local/dictee-dev') . '/';
}

function dicteeAudioDisponible(): bool
{
    require_once __DIR__ . '/dictee-profil.php';
    if (array_diff(['asr.project_token', 'asr.ssh_identity'], dicteeProfil()['secret_refs'])) {
        return false;
    }
    $dir = dicteeServiceDirectory();
    foreach (['identity', 'project-token', 'ssh_config'] as $name) {
        if (!is_readable($dir . $name)) {
            return false;
        }
    }
    return function_exists('proc_open') && PHP_OS_FAMILY === 'Windows';
}

/** Reçoit exclusivement un fichier issu du POST multipart après autorisation et contrôle CSRF. */
function dicteeTranscrireEnvoi(array $file): string
{
    if (!dicteeAudioDisponible()) {
        throw new RuntimeException('La transcription est indisponible. Vous pouvez saisir le texte.');
    }
    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('Le fichier dépasse la limite d’envoi. Joignez un extrait de 16 Mio maximum.');
    }
    $path = $file['tmp_name'] ?? null;
    if ($uploadError !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
        throw new RuntimeException('L’envoi est incomplet. Sélectionnez de nouveau le fichier audio.');
    }
    $size = filesize($path);
    if ($size === false || $size === 0) {
        throw new RuntimeException('Le fichier audio est vide ou illisible. Choisissez un autre enregistrement.');
    }
    if ($size > DICTEE_AUDIO_MAX_OCTETS) {
        throw new RuntimeException('Le fichier dépasse 16 Mio. Joignez un extrait plus court.');
    }
    $result = dicteeTranscriptionService($path, $size);
    if (!isset($result['text']) || !is_string($result['text'])
        || !preg_match('/\A.{1,2000}\z/us', $result['text']) || !trim($result['text'])) {
        throw new RuntimeException(match ($result['error'] ?? '') {
            'audio_invalid', 'audio_unsupported' => 'Le format audio est inconnu ou le fichier est illisible. Essayez un autre enregistrement.',
            'audio_no_track' => 'Ce fichier ne contient aucune piste audio. Choisissez un enregistrement avec du son.',
            'audio_too_long' => 'Cet enregistrement dépasse 30 secondes. Joignez un extrait de 30 secondes maximum.',
            'audio_too_large' => 'Le fichier dépasse 16 Mio. Joignez un extrait plus court.',
            'decode_timeout', 'inference_timeout' => 'La transcription a pris trop de temps. Réessayez avec un extrait plus court.',
            'queue_full', 'queue_timeout' => 'Le moteur est occupé. Réessayez ou saisissez le texte.',
            'empty_or_too_long' => 'Aucun texte utilisable. Fractionnez la dictée ou saisissez le texte.',
            default => 'La transcription est indisponible. Réessayez ou saisissez le texte.',
        });
    }
    return trim($result['text']);
}

/** Transport fixe, indépendant des valeurs navigateur. Les fichiers temporaires sont fermés dans finally. */
function dicteeTranscriptionService(string $path, int $size): array
{
    $dir = dicteeServiceDirectory();
    $token = trim((string)file_get_contents($dir . 'project-token'));
    if (!preg_match('/\A[0-9a-f]{64}\z/D', $token)) {
        return ['error' => 'unavailable'];
    }
    $stdin = tmpfile();
    $stdout = tmpfile();
    if (!$stdin || !$stdout) {
        throw new RuntimeException('Le transport audio est indisponible.');
    }
    $process = null;
    $source = fopen($path, 'rb');
    try {
        // Le préfixe est fixe et le jeton hexadécimal validé. Encoder le fichier par blocs.
        $prefix = '{"version":"1.0","project":"karukera.operator_booking","token":"' . $token . '","audio":"';
        if (!$source || fwrite($stdin, $prefix) !== strlen($prefix)
            || !stream_filter_append($source, 'convert.base64-encode', STREAM_FILTER_READ)
            || stream_copy_to_stream($source, $stdin) !== 4 * intdiv($size + 2, 3)
            || fwrite($stdin, "\"}\n") !== 3 || !rewind($stdin)) {
            return ['error' => 'unavailable'];
        }
        $ssh = (getenv('SystemRoot') ?: 'C:/Windows') . '/System32/OpenSSH/ssh.exe';
        $args = [$ssh, '-F', $dir . 'ssh_config', '-i', $dir . 'identity', '-T', 'ubuntu-serveur'];
        set_time_limit(95);
        $process = proc_open($args, [0 => $stdin, 1 => $stdout, 2 => ['file', 'NUL', 'w']], $pipes,
            null, null, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) {
            return ['error' => 'unavailable'];
        }
        $deadline = hrtime(true) + 90_000_000_000;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            if (hrtime(true) >= $deadline) {
                proc_terminate($process);
                return ['error' => 'unavailable'];
            }
            usleep(20000);
        } while (true);
        rewind($stdout);
        $line = stream_get_contents($stdout, 12001);
        if ($status['exitcode'] !== 0 || $line === false || strlen($line) > 12000) {
            return ['error' => 'unavailable'];
        }
        $result = json_decode($line, true, 4);
        return is_array($result) ? $result : ['error' => 'unavailable'];
    } finally {
        if (is_resource($source)) {
            fclose($source);
        }
        if (is_resource($process)) {
            proc_close($process);
        }
        fclose($stdin);
        fclose($stdout);
    }
}
