<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/demandes-data.php';

function verifierCapture(bool $etat, string $test): void
{
    if (!$etat) {
        throw new RuntimeException($test);
    }
}

function verifierRefusCapture(string $type, callable $essai): void
{
    try {
        $essai();
    } catch (Throwable $erreur) {
        if ($erreur instanceof $type) {
            return;
        }
        throw $erreur;
    }
    throw new RuntimeException("Refus attendu ($type)");
}

// Base isolée. Garder un dossier et son reçu v7 avant d'appliquer la migration active.
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
for ($version = 1; $version <= 7; $version++) {
    [$path] = glob(__DIR__ . '/../migrations/' . sprintf('%03d-', $version) . '*.sql');
    $db->exec(file_get_contents($path));
}
$db->exec("PRAGMA user_version=7;
    INSERT INTO reservation(id, canal, cree_par, cree_le, modifie_par, modifie_le)
    VALUES(27,'telephone','accueil.test','2026-12-09','accueil.test','2026-12-09');
    INSERT INTO reservation_ecriture VALUES('accueil.test','ancienne-cle','ancienne-empreinte',27,1,'2026-12-09');
    INSERT INTO collaborateur(id, nom, cree_le, cle_requete, empreinte_requete)
    VALUES(1,'Accueil de test','2026-12-09','essai','essai');
    INSERT INTO equipe_compte(collaborateur_id,username,password_hash,saisie_demandes)
    VALUES(1,'accueil.test','inutilisable',1)");
migrateLocalDatabase($db);
$user = ['role'=>TEAM_ROLE,'username'=>'accueil.test','collaborateur_id'=>1,'saisie_demandes'=>true];
$commande = static fn (string $cle, array $champs, ?int $id = null, ?int $revision = null): array =>
    demandeCapturer($db, $user, 'karukera', str_repeat($cle, 32), $champs, $id, $revision);
verifierCapture($db->query('PRAGMA user_version')->fetchColumn() >= 11
    && demandeFiche($db, 27)['capture_progressive'] === 0
    && $db->query("SELECT empreinte_requete FROM reservation_ecriture WHERE reservation_id=27")->fetchColumn() === 'ancienne-empreinte',
    'Conserver le dossier et le reçu v7');
verifierRefusCapture(DemandeInvalide::class, fn () => $commande('1', ['telephone'=>'0600000000'], 27, 1));

// Répertoire réel du parcours manuel, deux contacts fictifs homonymes.
foreach (['lina1@example.test','lina2@example.test'] as $mail) {
    $db->exec('INSERT INTO contact DEFAULT VALUES');
    coordinationQuery($db, 'INSERT INTO contact_version(contact_id,nom,courriel) VALUES(?,?,?)',
        [(int) $db->lastInsertId(), 'Lina Exemple', $mail]);
}
$initial = ['contact_nom'=>'Lina Exemple', 'courriel'=>'illisible', 'heure_souhaitee'=>'09:00',
    'participants'=>[['nom'=>'Lina Exemple', 'poids'=>'mal compris']], 'mentions'=>['activite'=>'sortie des étoiles']];
$dossier = $commande('a', $initial);
$id = $dossier['record_id'];
$cavalier = $dossier['participants'][0]['id'];
verifierCapture($dossier['execution_status'] === 'created' && $dossier['completion_status'] === 'incomplete'
    && $dossier['contact_id'] === null && isset($dossier['mentions']['contact_identite'])
    && $dossier['courriel'] === null && $dossier['mentions']['courriel'] === 'illisible'
    && $dossier['heure_souhaitee'] === null && $dossier['mentions']['heure_souhaitee_sans_date'] === '09:00'
    && $dossier['participants'][0]['poids'] === null && $dossier['mentions']["participation_{$cavalier}_poids"] === 'mal compris'
    && array_search($id, array_column(demandesSansHoraire($db),'id'), true) !== false, 'Déclarations et agenda');

$modifie = $commande('b', ['date_souhaitee'=>'2026-12-12', 'participants'=>[['id'=>$cavalier,'poids'=>'72']],
    'courriel'=>'lina1@example.test'], $id, 1);
verifierCapture($modifie['id'] === $id && $modifie['contact_id'] === 1 && $modifie['revision'] === 2
    && $modifie['participants'][0]['poids'] === '72' && $modifie['heure_souhaitee'] === '09:00'
    && $modifie['mentions'] === ['activite'=>'sortie des étoiles'], 'Complément partiel ciblé et mentions résolues');
verifierCapture($commande('a',$initial)['operation_revision'] === 1, 'Réconciliation de la création');
verifierRefusCapture(CoordinationConflit::class, fn () => $commande('a',['contact_nom'=>'Autre nom']));
verifierRefusCapture(CoordinationConflit::class, fn () => $commande('c',['telephone'=>'0600000000'], $id, 1));
verifierRefusCapture(DemandeInvalide::class, fn () => $commande('d',['participants'=>[['id'=>999,'poids'=>'73']]], $id, 2));
verifierCapture(demandeFiche($db,$id)['participants'][0]['poids'] === '72', 'Conflit préservant les champs');
$efface = $commande('e', ['courriel'=>null], $id, 2);
verifierCapture($efface['courriel'] === null && $efface['participants'][0]['poids'] === '72'
    && demandeContact($db, 1)['courriel'] === 'lina1@example.test', 'Effacement ciblé sur la demande');

// Ancienne mention par position : le bloc peut avoir disparu avant la mise à niveau.
$historique = $commande('2', ['participants' => [['nom' => 'Lina', 'poids' => '26']]]);
$ancienneMention = ['participants_0_poids' => 'à peser'];
coordinationQuery($db, 'UPDATE reservation SET mentions_declarees=? WHERE id=?',
    [json_encode($ancienneMention, JSON_THROW_ON_ERROR), $historique['id']]);
$relue = $commande('3', ['participants' => [['id' => $historique['participants'][0]['id'], 'poids' => '27']]], $historique['id'], 1);
verifierCapture($relue['mentions'] === $ancienneMention
    && str_contains(demandeLibelleMention('participants_0_poids', $relue), 'personne à vérifier'),
    'Mention historique conservée sans attribution automatique au cavalier visible');

// Panne après les écritures métier mais avant le reçu. Le même ordre peut être repris.
$nb = $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
$db->exec("CREATE TRIGGER panne_capture BEFORE INSERT ON reservation_ecriture BEGIN SELECT RAISE(ABORT,'fixture'); END");
verifierRefusCapture(PDOException::class, fn () => $commande('f',['participants'=>[['poids'=>'73']]]));
verifierCapture($nb === $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn()
    && !$db->query('SELECT COUNT(*) FROM participation WHERE poids_g=73000')->fetchColumn(), 'Transaction annulée');
$db->exec('DROP TRIGGER panne_capture');
$vide = $commande('f', []);
verifierCapture($vide['id'] !== $id && !$vide['saved_fields'] && $vide['statut'] === 'demande', 'Création sans champs');
$manual = ['fin_formulaire'=>'1', 'revision'=>'1', 'contact_nom'=>'Contact déclaré', 'date_souhaitee'=>'2026-12-13'];
demandeEnregistrer($db, $manual, $user['username'], str_repeat('4',32), $vide['id']);
verifierCapture(demandeFiche($db,$vide['id'])['contact_nom'] === 'Contact déclaré'
    && $db->query('SELECT COUNT(*) FROM contact')->fetchColumn() === 2, 'Reprise manuelle sans créer de faux contact');
verifierRefusCapture(DemandeCaptureInterdite::class, fn () => demandeCapturer($db,$user,'autre',str_repeat('5',32),[]));
$db->exec('UPDATE equipe_compte SET saisie_demandes=0');
verifierRefusCapture(DemandeCaptureInterdite::class, fn () => $commande('7',[]));
verifierRefusCapture(DemandeCaptureInterdite::class, fn () => demandeLectureRecuCapture($db,$user,'karukera',str_repeat('a',32)));
verifierCapture($db->query('PRAGMA foreign_key_check')->fetchAll() === []
    && $db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'Intégrité SQLite');
echo "Migration 7→8, capture, homonymes, déclarations, compléments, conflits, réessais, rollback, droits et intégrité vérifiés.\n";
