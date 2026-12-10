<?php
declare(strict_types=1);

/** Une tentative HTTP, plusieurs étapes. La clé de commande demeure exclusivement dans le parcours métier. */
function voixAuditOuvrir(string $cle, string $entree, string $source): array
{
    try {
        $tentative = bin2hex(random_bytes(8));
    } catch (Throwable) {
        $tentative = null;
    }
    $correlation = preg_match('/\A[a-f0-9]{32}\z/D',$cle) ? substr(hash('sha256','audit-voix/1:'.$cle),0,24) : null;
    if ($correlation !== null && !headers_sent()) header('X-Karukera-Audit: '.$correlation);
    return ['debut'=>hrtime(true), 'seq'=>0, 'etape'=>'envoi', 'tentative'=>$tentative, 'commande'=>$correlation,
        'entree'=>$entree, 'source'=>$source];
}

/**
 * Les appelants projettent les champs par listes fermées avant l'appel.
 * Ne jamais fournir un formulaire, un texte, une exception ou une réponse brute.
 */
function voixAuditEtape(array &$trace, string $etape, array $donnees = []): void
{
    $trace['etape'] = $etape;
    $trace['seq']++;
    try {
        if ($trace['tentative'] === null) throw new RuntimeException();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $event = ['schema'=>1, 'utc'=>$now->format('Y-m-d\TH:i:s.u\Z'), 'commande'=>$trace['commande'],
            'tentative'=>$trace['tentative'], 'seq'=>$trace['seq'], 'etape'=>$etape,
            'entree'=>$trace['entree'], 'source'=>$trace['source'],
            'ms'=>round((hrtime(true)-$trace['debut'])/1e6,3)] + $donnees;
        $line = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        voixAuditEcrire($line, $now);
    } catch (Throwable) {
        // Une perte de télémétrie ne change jamais le reçu, la transaction ou le statut HTTP.
        static $signale = false;
        if (!$signale) {
            $signale = true;
            error_log('dictee_audit_indisponible');
        }
    }
}

function voixAuditEcrire(string $line, DateTimeImmutable $now): void
{
    $dir = localDirectory().'/dictee-audit';
    if (!is_dir($dir) && !@mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException();
    $lock = @fopen($dir.'/.rotation.lock','c+b');
    if (!$lock) throw new RuntimeException();
    try {
        $deadline = hrtime(true) + 50_000_000;
        while (!flock($lock, LOCK_EX | LOCK_NB)) {
            if (hrtime(true) >= $deadline) throw new RuntimeException();
            usleep(1000);
        }
        $day = $now->format('Y-m-d');
        $file = $dir.'/'.$day.'.jsonl';
        clearstatcache(true,$file);
        if (!is_file($file)) {
            $firstDay = $now->modify('-29 days')->format('Y-m-d');
            foreach (glob($dir.'/*.jsonl') ?: [] as $old) {
                if (preg_match('/\A(\d{4}-\d{2}-\d{2})(?:\.1)?\.jsonl\z/D', basename($old), $match)
                    && $match[1] < $firstDay && !@unlink($old)) throw new RuntimeException();
            }
        } elseif (filesize($file) + strlen($line) > 4 * 1024 * 1024) {
            $previous = $dir.'/'.$day.'.1.jsonl';
            if (is_file($previous) && !@unlink($previous)) throw new RuntimeException();
            if (!@rename($file,$previous)) throw new RuntimeException();
        }
        if (@file_put_contents($file,$line,FILE_APPEND) !== strlen($line)) throw new RuntimeException();
        if (PHP_OS_FAMILY !== 'Windows') @chmod($file,0600);
    } finally {
        fclose($lock);
    }
}

function voixAuditCalendrier(array $champs): object
{
    $resultat = [];
    foreach (['day'=>31,'month'=>12,'year'=>9999] as $champ=>$max) {
        $v = $champs[$champ] ?? null;
        if (is_int($v) && $v >= 1 && $v <= $max) $resultat[$champ] = $v;
    }
    if (is_string($champs['time'] ?? null) && preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/D',$champs['time'])) {
        $resultat['time'] = $champs['time'];
    }
    return (object)$resultat;
}

function voixAuditInterpretation(array $r): array
{
    $actions = ['reservation.create','reservation.complete','reservation.cancel','staff.appointment','staff.absence',
        'mount.unavailability','task.remind'];
    $regles = ['new_booking','linked_booking_patch','utterance_correction','partial_transcript','untrusted_context',
        'reported_speech','conditional','simulation','consultation','withdrawn','staff_absence_or_schedule',
        'negated_or_unresolved_scope','multiple_requests','adapter_inactive','multiple_domains','outside_booking_context',
        'no_target','operation_outside_capture','alternative','participant_unspecified','participant_patch_outside_adapter',
        'participant_role','relative_date_unspecified','conflicting_values','invalid_time','contact_uncertain','invalid_date',
        'unlabelled_fragment','no_supported_request','unparsed_clause','appointment_domain'];
    $champs = ['day','month','year','time','contact_name','activity'];
    $liste = static fn(mixed $values,array $allow):array =>
        is_array($values) ? array_values(array_filter($values,static fn($v)=>in_array($v,$allow,true))) : [];
    $provenance = [];
    foreach ($champs as $champ) {
        $src = $r['provenance'][$champ]['source'] ?? null;
        if (in_array($src,['utterance','reference_at','context'],true)) $provenance[$champ] = $src;
    }
    return ['fonction'=>'moteur.interpret', 'intent_status'=>$r['intent_status'],
        'etapes_moteur'=>$liste($r['stages'] ?? [],['normalized','speech_act_check','domain_aliases','request_shape',
            'field_extraction','create_candidate','completion_candidate','clause_check','domain_check','action_enabled']),
        'action'=>in_array($r['action'] ?? null,$actions,true) ? $r['action'] : null,
        'candidats'=>$liste($r['candidates'] ?? [],$actions), 'regles'=>$liste($r['rules'] ?? [],$regles),
        'raison'=>in_array($r['reason'] ?? null,$regles,true) ? $r['reason'] : null,
        'revision_regles'=>is_string($r['rules_revision'] ?? null) && preg_match('/\A\d{1,4}\.\d{1,4}\.\d{1,4}\z/D',$r['rules_revision']) ? $r['rules_revision'] : null,
        'champs_extraits'=>$liste(array_keys($r['fields']),$champs), 'champs_effaces'=>$liste($r['clear_fields'],$champs),
        'calendrier_extrait'=>voixAuditCalendrier($r['fields']), 'provenance'=>(object)$provenance,
        'references_a_resoudre'=>count($r['references']), 'execution_status'=>'not_requested',
        'moteur_ms'=>is_numeric($r['timing_ms'] ?? null) ? round((float)$r['timing_ms'],3) : null];
}

function voixAuditResultat(array $r): array
{
    $result = ['execution_status'=>$r['execution_status']];
    if (isset($r['canonical_id'])) {
        $champs = (array)$r['saved_fields'];
        $result += ['dossier'=>(int)$r['canonical_id'], 'revision'=>(int)$r['revision'],
            'revision_operation'=>(int)$r['operation_revision'], 'completion_status'=>$r['completion_status'],
            'champs_relus'=>array_values(array_intersect(array_keys($champs),['day','month','year','time','contact_name','activity'])),
            'calendrier_relu'=>voixAuditCalendrier($champs)];
    }
    return $result;
}
