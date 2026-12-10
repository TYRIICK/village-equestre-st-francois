<?php
declare(strict_types=1);

require_once __DIR__ . '/dictee-audit.php';

/** Une action du catalogue, expurgée des valeurs et des désignations de personnes. */
function dicteeAuditAction(array $action): array
{
    $registre = dicteeAdminOutils();
    $domaine = $action['domaine'];
    $outil = $registre[$domaine] ?? null;
    $champs = $outil ? array_keys(array_intersect_key($action['champs'], $outil['libelles'])) : [];
    if ($domaine === 'reservation') {
        $champs = array_unique(array_merge($champs, array_keys(array_intersect_key(
            $action['champs'], array_flip(['participants','adultes','mentions','effectif_declare'])
        ))));
    }
    return ['numero'=>(int)$action['id'], 'domaine'=>$outil ? $domaine : null,
        'operation'=>in_array($action['operation'], ['creer','modifier'], true) ? $action['operation'] : 'aucune',
        'etat'=>in_array($action['etat'], ['prete','executee','erreur','conflit','a_preciser','indisponible'], true)
            ? $action['etat'] : 'inconnu',
        'champs'=>array_values($champs)];
}

function dicteeAuditErreur(Throwable $e): string
{
    return match (true) {
        $e instanceof DemandeCaptureInterdite => 'droit_refuse',
        $e instanceof OutOfBoundsException => 'proposition_inaccessible',
        $e instanceof CoordinationConflit => 'conflit',
        $e instanceof InvalidArgumentException, $e instanceof DemandeInvalide => 'donnees_invalides',
        $e instanceof PDOException => 'base_indisponible',
        default => 'erreur_interne',
    };
}

function dicteeAuditConfirmationEnSession(string $proposition,int $revision): void
{
    $trace = voixAuditOuvrir($proposition, 'confirmation', 'selection_operateur');
    voixAuditEtape($trace, 'apercu_relu', ['origine'=>'session','revision'=>$revision,'ecriture_metier'=>false]);
}
