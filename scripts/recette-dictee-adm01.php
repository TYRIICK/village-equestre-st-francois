<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/coordination-controller.php';
require_once __DIR__ . '/../app/dictee-admin.php';

// Objets synthétiques, migrations du serveur et services réels ; aucune base du poste n'est ouverte.
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec("CREATE TABLE local_admin(username TEXT, role TEXT);
    INSERT INTO local_admin VALUES ('direction.test','super_admin_dev')");
migrateLocalDatabase($db);
$user = ['username'=>'direction.test','role'=>LOCAL_ROLE,'collaborateur_id'=>null];
$clock = new DateTimeImmutable('2026-12-10T03:59:58Z');
$preparer = static fn(string $text): array=>dicteeAdminPreparer($db,$user,$text,$clock);
$confirmer = static fn(array $p,array $ids): array=>dicteeAdminConfirmer($db,$user,$p['id'],$p['revision'],$ids);
$reviser = static fn(array $p,int $id,array $v,?int $cible=null): array=>dicteeAdminReviser($db,$user,$p['id'],$p['revision'],$id,$v,$cible);
$total = 0;
function observer(bool $v,string $regle): void
{
    global $total;
    if (!$v) throw new RuntimeException($regle);
    $total++;
}
function attendreRefus(string $classe,callable $work): void
{
    try { $work(); } catch (Throwable $e) {
        if (!$e instanceof $classe) throw $e;
        observer(true,$classe);
        return;
    }
    throw new RuntimeException('Refus attendu · ' . $classe);
}
$p = $preparer('Ajoute une monture nommée Tango, environ 8 ans, type poney, identification DEMO-1.');
observer($p['actions'][0]['champs']['nom'] === 'Tango' && $p['actions'][0]['champs']['age_declare'] == 8
    && $p['actions'][0]['champs']['age_reference'] === '2026-12-09','ADM-T10/T12 — champs et date locale');
observer((int)$db->query('SELECT count(*) FROM equide')->fetchColumn() === 0,'ADM-T13 — aperçu sans fiche');
dicteeAdminAnnuler($db,$user,$p['id'],1);
attendreRefus(CoordinationConflit::class,fn()=>$confirmer($p,[1]));
$original = $preparer('Ajoute une monture nommée Tango.');
$p = $reviser($original,1,['nom'=>'Tango Exemple','age_declare'=>'8','age_precision'=>'estime','age_reference'=>'2026-12-09']);
attendreRefus(CoordinationConflit::class,fn()=>$confirmer($original,[1]));
$p = $confirmer($p,[1]);
$horse = $p['actions'][0]['resultat']['id'];
$row = coordinationQuery($db,'SELECT * FROM equide WHERE id=?',[$horse])->fetch();
observer($row['nom'] === 'Tango Exemple' && $row['date_naissance'] === null && $row['age_precision'] === 'estime','ADM-T15/T21 — valeurs relues');
observer($confirmer($p,[1])['actions'][0]['resultat']['id'] === $horse
    && dicteeAdminResultat($db,$user,$p['id'])['actions'][0]['resultat']['id'] === $horse
    && (int)$db->query('SELECT count(*) FROM equide')->fetchColumn() === 1,'ADM-T25/T26 — reçu durable et double clic');
$p = dicteeAdminComplement($db,$user,$p['id'],1);
observer($p['actions'][0]['avant']['nom'] === 'Tango Exemple' && $p['actions'][0]['etat'] === 'a_preciser','ADM-T16 — ouverture sans écriture');
$p = $reviser($p,1,['type_equide'=>'poney','poids_kg'=>'à revoir']);
$done = $confirmer($p,[1]);
observer($done['actions'][0]['resultat']['id'] === $horse && $done['actions'][0]['resultat']['champs']['nom'] === 'Tango Exemple'
    && $done['actions'][0]['resultat']['champs']['type_equide'] === 'poney' && !isset($done['actions'][0]['resultat']['champs']['poids_kg']),
    'ADM-T29/T30 — même ID, champ invalide isolé');
$p = $confirmer($preparer('Crée une monture.'),[1]);
observer(!isset($p['actions'][0]['resultat']['champs']['nom']),'ADM-T09 — identité inconnue');
$p = $confirmer($preparer('Crée un cheval de 8 ans, passeport à fournir.'),[1]);
observer(!isset($p['actions'][0]['resultat']['champs']['nom']) && $p['actions'][0]['resultat']['champs']['age_declare'] == 8
    && $p['actions'][0]['resultat']['champs']['passeport_note'] === 'passeport à fournir'
    && (int)$db->query('SELECT count(*) FROM equide_piece')->fetchColumn() === 0,'ADM-T09/T11 — âge sans identité et mention de document');
$confirmer($preparer('Crée un cheval nommé Tango Exemple.'),[1]);
foreach (['Modifie la monture Tango Exemple, pardon Tango, elle pèse 450 kilos.',
    'Modifie la monture n° 1 et la monture n° 2, elle pèse 450 kilos.',
    'Modifie la monture n° 1, non la n° 2, poids 450 kilos.',
    'Modifie la séance n° 1 ou la séance n° 2, demain à 12 h.'] as $texte) {
    $ambigu = $preparer($texte);
    observer($ambigu['actions'][0]['etat'] === 'indisponible', 'Identités concurrentes dans la dictée');
    attendreRefus(CoordinationConflit::class, fn() => $confirmer($ambigu,[1]));
}
$lot = $preparer('Crée une monture Tango Exemple puis modifie la monture Tango Exemple, poids 400 kg.');
observer($lot['actions'][1]['etat'] === 'a_preciser', 'Homonymie entre création et registre');
$ancien = $preparer('Crée une monture Version.');
coordinationQuery($db, "UPDATE dictee_proposition SET profil=? WHERE id=?", [str_repeat('0',64),$ancien['id']]);
attendreRefus(CoordinationConflit::class, fn() => $confirmer($ancien,[1]));
$unique = $confirmer($preparer('Crée une monture Lagune.'),[1])['actions'][0]['resultat']['id'];
$db->exec("INSERT INTO equide(nom) VALUES('St'),('St. Elmo')");
$ponctue = (int) $db->lastInsertId();
$p = $preparer('Modifie la monture St. Elmo, poids 450 kilos.');
observer($p['actions'][0]['cible'] === $ponctue && $confirmer($p,[1])['actions'][0]['resultat']['id'] === $ponctue,
    'Point dans le nom composé de la monture');
observer($db->query("SELECT poids_kg FROM equide WHERE nom='St'")->fetchColumn() === null
    && $db->query("SELECT poids_kg FROM equide WHERE nom='St. Elmo'")->fetchColumn() == 450, 'Poids relus sur les deux identités');
$db->exec("INSERT INTO equide(nom) VALUES('Echo'),('Echo, Junior'),('Or'),('Or de type Argent')");
foreach (['Echo, Junior', 'Or de type Argent'] as $nom) {
    $p = $preparer("Modifie la monture $nom, poids 450 kilos.");
    observer(!$p['actions'][0]['cible'], 'Aucune fiche sélectionnée sur désignation susceptible de tronquer un nom');
    attendreRefus(CoordinationConflit::class, fn() => $confirmer($p,[1]));
}
observer($db->query("SELECT COUNT(poids_kg)+COUNT(type_equide) FROM equide WHERE nom IN ('Echo','Echo, Junior','Or','Or de type Argent')")->fetchColumn() === 0,
    'Deux paires intactes après désignation ambiguë');
$type = $confirmer($preparer('Modifie la monture Or de type poney.'), [1]);
observer($type['actions'][0]['resultat']['champs']['type_equide'] === 'poney'
    && $db->query("SELECT type_equide FROM equide WHERE nom='Or de type Argent'")->fetchColumn() === null,
    'Attribut explicite accepté en l’absence de nom concurrent dans la désignation');
$avantAjout = $preparer('Modifie la monture Or de type Bai, poids 452 kilos.');
$db->exec("INSERT INTO equide(nom) VALUES('Or de type Bai')");
observer($confirmer($avantAjout,[1])['actions'][0]['etat'] === 'conflit'
    && $db->query("SELECT COUNT(poids_kg) FROM equide WHERE nom IN ('Or','Or de type Bai')")->fetchColumn() === 0,
    'Un nom complet apparu pendant la relecture protège les deux fiches');
foreach (["Modifie la monture n° $unique Tango, poids 450 kg.",
    'Modifie la monture Lagune, Tango Exemple, poids 450 kg.'] as $texte) {
    $ambigu = $preparer($texte);
    observer(!$ambigu['actions'][0]['cible'], 'Seconde désignation sans conjonction');
    attendreRefus(CoordinationConflit::class, fn() => $confirmer($ambigu,[1]));
}
$preview = $preparer('Modifie la monture Lagune, passeport à fournir lundi ou mardi.');
observer($preview['actions'][0]['cible'] === $unique && $preview['actions'][0]['etat'] === 'prete',
    'Alternative de date dans une note sur une monture identifiée');
$homonyme = $confirmer($preparer('Crée une monture Lagune.'),[1])['actions'][0]['resultat']['id'];
$conflit = $confirmer($preview,[1]);
observer($conflit['actions'][0]['etat'] === 'conflit' && $db->query("SELECT count(passeport_note) FROM equide WHERE nom='Lagune'")->fetchColumn() === 0,
    'Homonyme créé pendant la relecture, aucune écriture');
$choix = $reviser($conflit,1,[]);
observer($choix['actions'][0]['etat'] === 'a_preciser' && array_column($choix['actions'][0]['choix'],'id') === [$unique,$homonyme],
    'Actualisation des correspondances à choisir');
$cible = $reviser($choix,1,[],$homonyme);
observer($confirmer($cible,[1])['actions'][0]['resultat']['id'] === $homonyme
    && $db->query("SELECT passeport_note FROM equide WHERE id=$unique")->fetchColumn() === null, 'Choix explicite par identifiant');
$p = $preparer('Modifie la monture Tango Exemple, poids 420 kg puis ajoute Paul dans l’équipe, sa fonction c’est l’entretien.');
observer(count($p['actions'][0]['choix']) === 2 && $p['actions'][0]['etat'] === 'a_preciser'
    && $p['actions'][1]['champs'] === ['nom'=>'Paul','fonction'=>'entretien'],'ADM-T17/T20 — homonymes et autre domaine');
$p = $confirmer($p,[2]);
observer($p['actions'][0]['etat'] === 'a_preciser' && $p['actions'][1]['etat'] === 'executee'
    && $p['actions'][1]['resultat']['completude'] === 'À compléter'
    && (int)$db->query('SELECT count(*) FROM equipe_compte')->fetchColumn() === 0,'ADM-T23 — action indépendante et état manuel');
$p = $reviser($p,1,[],$horse);
observer($p['actions'][0]['avant']['type_equide'] === 'poney','ADM-T20 — lecture de la cible sélectionnée');
$db->exec("UPDATE equide SET revision=revision+1,poids_kg=410 WHERE id=$horse");
$p = $confirmer($p,[1]);
observer($p['actions'][0]['etat'] === 'conflit' && $p['actions'][0]['champs']['poids_kg'] === '420'
    && $db->query("SELECT poids_kg FROM equide WHERE id=$horse")->fetchColumn() == 410,'ADM-T27 — conflit sans écrasement');
$p = $reviser($p,1,[]);
observer($p['actions'][0]['avant']['poids_kg'] == 410 && $confirmer($p,[1])['actions'][0]['resultat']['champs']['poids_kg'] == 420,'Nouvelle révision sur l’ancienne valeur relue');
$p = $preparer('Ajoute Marie dans l’équipe puis crée une tâche de nettoyage pour cette collaboratrice puis ajoute une monture nommée Sapin.');
observer($p['actions'][1]['dependances'] === [1],'ADM-T24 — dépendance explicite');
attendreRefus(CoordinationConflit::class,fn()=>$confirmer($p,[2]));
$db->exec("CREATE TRIGGER recette_refus BEFORE INSERT ON tache BEGIN SELECT RAISE(ABORT,'erreur fictive'); END");
$failed = $confirmer($p,[2,1,3]);
observer((int)$db->query("SELECT count(*) FROM collaborateur WHERE nom='Marie'")->fetchColumn() === 0
    && $failed['actions'][0]['etat'] === 'erreur' && $failed['actions'][1]['etat'] === 'erreur'
    && $failed['actions'][2]['resultat']['champs']['nom'] === 'Sapin','ADM-T24 — retour de transaction du groupe et succès indépendant');
$db->exec('DROP TRIGGER recette_refus');
$p = $reviser($failed,1,[]);
$p = $reviser($p,2,[]);
$p = $confirmer($p,[1,2]);
observer($p['actions'][1]['resultat']['champs']['collaborateur_id'] == $p['actions'][0]['resultat']['id'],'ADM-T24 — tâche reliée à la bonne personne');
$p = $confirmer($preparer('Prends un rendez-vous à 18 h.'),[1]);
$reservation = $p['actions'][0]['resultat']['id'];
$record = demandeFiche($db,$reservation);
observer($record['date_souhaitee'] === null && $record['mentions']['heure_souhaitee_sans_date'] === '18:00' && $record['statut'] === 'demande','ADM-T18 — heure seule');
$p = dicteeAdminComplement($db,$user,$p['id'],1);
$p = $reviser($p,1,['date_souhaitee'=>'2026-12-12','contact_nom'=>'Lina Exemple']);
$p = $confirmer($p,[1]);
observer($p['actions'][0]['resultat']['id'] === $reservation && demandeFiche($db,$reservation)['heure_souhaitee'] === '18:00','ADM-T30 — complément de la même demande');
$fiche = demandeFiche($db,$reservation);
$context = ['dossier'=>$reservation,'valeurs'=>$fiche,'fiche_reference'=>$fiche];
$p = dicteeAdminPreparer($db,$user,'Son email est lina@example.test.',$clock,$context);
observer($p['actions'][0]['cible'] === $reservation && !$fiche['courriel'] &&
    $confirmer($p,[1])['actions'][0]['resultat']['champs']['courriel'] === 'lina@example.test','KH-005 — contexte de demande et confirmation imposée');
$p = dicteeAdminPreparer($db,$user,'Ajoute une monture nommée Fauve.',$clock,$context);
observer($p['actions'][0]['domaine'] === 'equide' && $p['actions'][0]['cible'] === null,'ADM-T15 — domaine explicite prioritaire');
$p = $preparer('Simule une réservation pour Lina Exemple samedi.');
observer(isset($p['actions'][0]['simulation']) && $p['actions'][0]['etat'] === 'indisponible','KH-005 — simulation de lecture');
$p = $preparer('Prends rendez-vous demain à 18 h.');
observer($p['actions'][0]['champs']['date_souhaitee'] === '2026-12-10'
    && $confirmer($p,[1])['actions'][0]['resultat']['champs']['date_souhaitee'] === '2026-12-10','ADM-T19 — demain ancré en Guadeloupe');
foreach (['Ne crée pas une monture.','Recherche un cheval nommé Tango.','Si possible, ajoute Paul dans l’équipe.',
    'Elle a dit : crée une monture et ajoute Paul dans l’équipe.','Comment créer une monture ?','Ajoute un compte pour Paul.'] as $texte) {
    $p = $preparer($texte);
    observer(array_unique(array_column($p['actions'],'etat')) === ['indisponible'],'ADM-T22 — ' . $texte);
}
$p = $confirmer($preparer('Ajoute un contact.'),[1]);
$id = $p['actions'][0]['resultat']['id'];
$versionContact = contactFiche($db,$id)['revision'];
observer(contactFiche($db,$id)['nom'] === null,'ADM-T09 — contact sans identité inventée');
$p = dicteeAdminComplement($db,$user,$p['id'],1);
$invalide = $reviser($p,1,['courriel'=>'illisible']);
observer($invalide['actions'][0]['etat'] === 'a_preciser' && contactFiche($db,$id)['revision'] === $versionContact,
    'ADM-T29 — correction du courriel seule, avant toute nouvelle version');
$p = $invalide;
$p = $reviser($p,1,['courriel'=>'contact@example.test']);
observer($confirmer($p,[1])['actions'][0]['resultat']['champs']['courriel'] === 'contact@example.test','ADM-T30 — même contact');
$db->exec("INSERT INTO equipe_compte(collaborateur_id,username,password_hash,saisie_demandes)
    VALUES(1,'accueil.test','inutilisable',1)");
$accueil = ['username'=>'accueil.test','role'=>TEAM_ROLE,'collaborateur_id'=>1,'saisie_demandes'=>true];
$p = dicteeAdminPreparer($db,$accueil,'Ajoute une monture puis prends rendez-vous à 18 h.',$clock);
observer($p['actions'][0]['etat'] === 'indisponible' && $p['actions'][1]['etat'] === 'prete','ADM-T28 — droits par domaine');
attendreRefus(OutOfBoundsException::class,fn()=>dicteeAdminResultat($db,$user,$p['id']));
$db->exec("UPDATE equipe_compte SET saisie_demandes=0 WHERE username='accueil.test'");
attendreRefus(DemandeCaptureInterdite::class,fn()=>dicteeAdminConfirmer($db,$accueil,$p['id'],1,[2]));
observer($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok' && !$db->query('PRAGMA foreign_key_check')->fetch(),'Intégrité SQLite');
echo "$total contrôles du parcours ADM-01 réussis.", PHP_EOL;
