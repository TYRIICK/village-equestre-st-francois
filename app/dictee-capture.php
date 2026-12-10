<?php
declare(strict_types=1);

function dicteeInstantCapture(): DateTimeImmutable
{
    $reference = getenv('KARUKERA_ENV') === 'local' && is_file(localDirectory() . '/dictee-demo')
        ? getenv('KARUKERA_DICTEE_REFERENCE') : false;
    return new DateTimeImmutable($reference ?: 'now', new DateTimeZone('America/Guadeloupe'));
}

function dicteeTexteAudio(array &$d, array $input): string
{
    $draft = $input['draft_text'] ?? '';
    if (preg_match('/\A.{0,2000}\z/us', $draft) !== 1) {
        throw new InvalidArgumentException('Fractionnez le texte déjà présent avant d’ajouter une transcription.');
    }
    try {
        $transcript = dicteeTranscrireEnvoi($_FILES['audio'] ?? []);
    } catch (RuntimeException $error) {
        throw new InvalidArgumentException($error->getMessage(), previous: $error);
    }
    $text = $draft === '' ? $transcript : rtrim($draft) . "\n" . $transcript;
    $d['audio_en_attente'] = ['revision' => $d['revision'],
        'empreinte' => hash('sha256', str_replace("\r\n", "\n", $text))];
    return $text;
}
