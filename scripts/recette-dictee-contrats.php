<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/dictee-comprehension.php';

$total = 0;
function verifier(bool $condition, string $test): void
{
    global $total;
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    $total++;
}
function refuse(callable $essai, string $test): void
{
    try {
        $essai();
    } catch (InvalidArgumentException|LengthException|JsonException $exception) {
        verifier(true, $test);
        return;
    }
    verifier(false, $test);
}
function fil(array $sortie): string
{
    $sortie['declared_values'] = (object) $sortie['declared_values'];
    return json_encode($sortie, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}
$horloge = new DateTimeImmutable('2026-12-09T17:00:00-04:00');
$lire = static fn(string $text, array $context = []) => dicteeInterpreter($text, $horloge, $context);
$texte = 'Contact Lina Exemple. Cavalier Hugo Exemple, 12 ans, 42 kg, 1 m 50.';
$analyse = dicteeComprendre($texte, $horloge);
verifier(dicteeValiderSortie(fil($analyse), $texte) === $analyse, 'Sortie stricte avec preuves');
foreach ([
    static function (&$v) { $v['sql'] = 'inutile'; },
    static function (&$v) { $v['declared_values']['participants'][0]['weight_kg'] = '68'; },
    static function (&$v) { $v['declared_values']['participants'][0]['label'] = 'Lina Exemple'; },
    static function (&$v) { $v['references_to_resolve'][0]['id'] = 1; },
    static function (&$v) { $v['evidence'][] = 'hier soir'; },
    static function (&$v) { $v['declared_values']['arrival_time'] = '08:00'; },
    static function (&$v) { $v['speech_act'] = 'conditional'; },
    static function (&$v) { $v['declared_values']['participants'][0]['age_years'] = 12; },
] as $index => $modifier) {
    $mutant = $analyse;
    $modifier($mutant);
    refuse(static fn() => dicteeValiderSortie(fil($mutant), $texte), "Sortie atypique $index");
}
refuse(static fn() => dicteeValiderSortie('{}', $texte), 'Propriétés requises');
refuse(static fn() => dicteeValiderSortie(str_repeat('x', 25000), $texte), 'Taille de sortie');
refuse(static fn() => $lire(str_repeat('é', 2001)), 'Entrée Unicode trop longue');
refuse(static fn() => $lire("Demain\0matin"), 'Caractère de contrôle');
verifier($lire('Vendredi… non samedi, départ 9 h')['questions'] === [], 'Rectification immédiate');
verifier($lire('Vendredi prochain')['questions_par_champ']['date'] !== '', 'Date ambiguë');
verifier($lire('Jeudi 2026-12-25')['questions_par_champ']['date'] !== '', 'Jour et date à vérifier');
verifier($lire('Aujourd’hui à 13 h')['questions_par_champ']['horaire'] !== '', 'Heure déjà passée');
verifier(dicteeDate('demain', new DateTimeImmutable('2026-12-10T03:30:00Z')) === '2026-12-10', 'Minuit en Guadeloupe');
verifier(dicteeDate('31/02/2026', $horloge) === null, 'Date impossible');
verifier($lire('Hugo Exemple, 68 kg et 42 kg')['questions_par_champ']['mesure'] !== '', 'Mesures concurrentes');
verifier(!isset($lire('Hugo Exemple pèse -42 kg')['valeurs']['participants'][0]['poids']), 'Mesure négative');
verifier($lire('Hugo Exemple pèse 89,9 kg')['valeurs']['participants'][0]['poids'] === '89.9', 'Décimales de mesure');
verifier(!isset($lire('Le même horaire')['valeurs']['heure_souhaitee']), 'Horaire sans référence');
verifier($lire('Le même horaire', ['horaire_reference' => '09:15'])['valeurs']['heure_souhaitee'] === '09:15', 'Horaire en contexte');
verifier($lire('Contact Lina Exemple. Hugo Exemple pèse 42 kg et supprime le planning.')['bloque'], 'Commande supplémentaire non reconnue');
verifier($lire('Prépare une balade en main et prends le cheval Saphir')['bloque'], 'Affectation incluse');
verifier($lire('Prépare pour Alice Exemple et pour Hugo Exemple')['bloque'], 'Deux contacts séparés');
verifier($lire('Balade forêt')['questions_par_champ']['activite'] !== '', 'Aucune équivalence d’offre');
$context = ['valeurs' => ['participants' => [['nom' => 'Alice Exemple','poids' => '70'], ['nom' => 'Hugo Exemple','poids' => '42']]]];
$result = $lire('Hugo Exemple pèse 43 kg', $context);
verifier($result['valeurs']['participants'] === [['nom' => 'Alice Exemple', 'poids' => '70'], ['nom' => 'Hugo Exemple', 'poids' => '43']], 'Correction de la seule personne nommée');
verifier($lire('43 kg', $context)['questions_par_champ']['participant'] !== '', 'Attribution inconnue');
verifier($lire('Lina Exemple', ['question'=>'contact'])['valeurs']['contact_nom'] === 'Lina Exemple', 'Réponse au contact');
verifier($lire('Retrouve +1 202 555 0147')['valeurs']['telephone'] === '+1 202 555 0147', 'Recherche par numéro explicitement dicté');
verifier($lire('Retrouve +1 202 555')['questions_par_champ']['coordonnees'] !== '', 'Numéro incomplet');
$nonMontee = $lire('Nora Exemple pèse 60 kg et ne monte pas');
verifier(!isset($nonMontee['valeurs']['participants']) && isset($nonMontee['questions_par_champ']['role']), 'Personne explicitement non montée');
$contactSeul = $lire('Nora Exemple pèse 60 kg', ['valeurs'=>['contact_nom'=>'Nora Exemple']]);
verifier(!isset($contactSeul['valeurs']['participants']) && isset($contactSeul['questions_par_champ']['role']), 'Contact sans rôle monté confirmé');
foreach (['Ne réserve rien pour samedi', 'Pas de réservation demain', 'Ne pas enregistrer pour Hugo Exemple', 'Je ne veux pas réserver vendredi'] as $s) {
    $r = $lire($s);
    verifier($r['bloque'] && !$r['valeurs'] && $r['analyse']['speech_act'] === 'negation', 'Négation sans modification de proposition');
}
verifier(dicteeDate('demain', new DateTimeImmutable('2026-12-31T23:59:00-04:00')) === '2027-01-01', 'Changement de mois et d’année');
$inconnu = $lire('Je n’ai pas encore son poids', ['valeurs' => ['participants' => [['nom' => 'Hugo Exemple', 'poids' => '42']]]]);
verifier($inconnu['valeurs']['participants'] === [['nom' => 'Hugo Exemple']], 'Poids devenu inconnu');
$inconnu = $lire('Hugo Exemple, poids inconnu', $context);
verifier($inconnu['valeurs']['participants'] === [['nom'=>'Alice Exemple','poids'=>'70'],['nom'=>'Hugo Exemple']], 'Poids devenu inconnu pour un cavalier nommé');
$groupe = $lire('Alice Exemple et Hugo Exemple, 70 kg et 42 kg');
verifier(isset($groupe['questions_par_champ']['participant']) && !isset($groupe['valeurs']['participants']), 'Deux mesures sans rattachement');
$adult = $lire('Adulte accompagnatrice Nora Exemple');
verifier($adult['valeurs']['adultes'][0]['nom'] === 'Nora Exemple'
    && preg_match('/^[a-f0-9]{16}$/D', $adult['valeurs']['adultes'][0]['ref']) && !$adult['questions'], 'Adulte accompagnant transférable');
$copie = $lire('Adulte accompagnatrice Nora Exemple', ['valeurs' => $adult['valeurs']]);
verifier(!isset($copie['valeurs']['adultes']), 'Même accompagnante sans doublon');
$meneur = $lire('Adulte meneur Marc Exemple. Cavalier Hugo Exemple');
verifier($meneur['valeurs']['adultes'][0]['nom'] === 'Marc Exemple' && isset($meneur['questions_par_champ']['role'])
    && !isset($meneur['valeurs']['participants'][0]['meneur_ref']), 'Meneur reconnu, enfant à relier dans le formulaire');

$exemples = [
    'Crée une réservation.' => [],
    'Prends rendez-vous pour Lina Exemple samedi.' => ['contact_nom'=>'Lina Exemple','date_souhaitee'=>'2026-12-12'],
    'Ajoute une demande pour lina exemple samedi.' => ['contact_nom'=>'lina exemple','date_souhaitee'=>'2026-12-12'],
    'Crée une réservation pour Lina Exemple samedi, c’est elle qui monte.' =>
        ['contact_nom'=>'Lina Exemple','date_souhaitee'=>'2026-12-12','participants'=>[['nom'=>'Lina Exemple']]],
    'Inscris Hugo Exemple à cette balade.' => ['participants'=>[['nom'=>'Hugo Exemple']],'mentions'=>['activite'=>'cette balade']],
    'Crée une réservation pour une randonnée nocturne.' => ['mentions'=>['activite'=>'randonnée nocturne']],
    'Crée une réservation pour Lina, activité Ti Cavalier.' => ['contact_nom'=>'Lina','activite'=>'ti'],
    'Crée une réservation pour Lina, courriel lina@.' => ['contact_nom'=>'Lina','mentions'=>['coordonnees'=>'courriel lina@']],
];
foreach ($exemples as $phrase => $valeurs) {
    $r = $lire($phrase);
    verifier(($r['commande']['intent'] ?? null) === 'reservation.create'
        && $r['commande']['valeurs'] == $valeurs, 'Capture progressive : ' . $phrase);
}
$fiche = ['dossier'=>9,'question'=>'activite','valeurs'=>['contact_nom'=>'Lina Exemple',
    'participants'=>[['id'=>12,'nom'=>'Lina Exemple','taille'=>'160']]]];
$poids = $lire('Elle pèse 72 kilos.', $fiche)['commande'];
verifier($poids['intent'] === 'reservation.complete' && $poids['valeurs'] == ['participants'=>[['id'=>12,'poids'=>'72']]],
    'Patch de la cavalière unique avec son identifiant et la seule valeur déclarée');
verifier($lire('Son email est lina@example.test.', $fiche)['commande']['valeurs'] === ['courriel'=>'lina@example.test'],
    'Complément du courriel sur la fiche liée');
verifier($lire('Efface son email.', $fiche)['commande']['valeurs'] === ['courriel'=>null], 'Effacement explicite du courriel');
verifier($lire('Efface son poids.', $fiche)['commande']['valeurs'] == ['participants'=>[['id'=>12,'poids'=>null]]],
    'L’effacement explicite cible le cavalier lié');
verifier($lire('Elle est débutante.', $fiche)['commande']['valeurs'] == ['participants'=>[['id'=>12,'niveau'=>'débutante']]],
    'Niveau déclaré sur le cavalier identifié');
verifier($lire('Crée une réservation.', $fiche)['commande']['valeurs'] === [], 'Nouvel ordre indépendant');
$fiche['fiche_reference'] = ['activite'=>'balade_main','contact_nom'=>'Autre Exemple','heure_souhaitee'=>'09:00',
    'participants'=>[['id'=>12,'nom'=>'Lina Exemple','poids'=>'70','taille'=>'160']]];
verifier($lire('Inscris cette personne à cette balade.', $fiche)['commande']['valeurs']
    == ['participants'=>[['nom'=>'Lina Exemple']], 'activite'=>'balade_main'], 'Seuls les deux référents expressément désignés sont repris');
verifier($lire('Crée une réservation.', $fiche)['commande']['valeurs'] === [], 'Aucune reprise implicite de la fiche source');
$fiche['fiche_reference']['participants'][] = ['id'=>24,'nom'=>'Léa Exemple'];
$inscription = $lire('Inscris cette personne à cette balade.', $fiche)['commande'];
verifier($inscription['valeurs'] == ['mentions'=>['participant'=>'cette personne'],'activite'=>'balade_main']
    && isset($inscription['questions']['participant']), 'Activité désignée avec personne restant à identifier');
unset($fiche['fiche_reference']);
$fiche['valeurs']['participants'][] = ['id'=>24,'nom'=>'Léa Exemple'];
$r = $lire('Elle pèse 72 kilos.', $fiche);
verifier($r['commande'] === null && isset($r['questions_par_champ']['participant']), 'Pronom ambigu sans écriture sur un cavalier');
$fiche['question'] = 'participant';
$fiche['precision_en_attente'] = 'Elle pèse 72 kilos.';
verifier($lire('Léa', $fiche)['commande']['valeurs'] == ['participants'=>[['id'=>24,'poids'=>'72']]],
    'Reprise de la mesure après désignation de la cavalière');
foreach (['Ne crée pas de réservation demain.', 'Recherche Lina Exemple.', 'Si possible, crée une réservation samedi.',
    'Comment créer une réservation pour Lina samedi ?', 'Elle a dit : crée une réservation pour Lina samedi.',
    'Crée une réservation en simulation pour Lina.', 'Crée une réservation puis envoie un SMS.',
    'Crée une réservation ou cherche Lina.', 'Crée un départ samedi.', 'Ajoute une tâche pour Lina.',
    'Ne réserve pas, prépare seulement une simulation.', 'Modifie la réservation confirmée pour samedi.'] as $phrase) {
    verifier($lire($phrase, $fiche)['commande'] === null, 'Aucune mutation depuis la fiche : ' . $phrase);
}

// Le fichier d'activation de l'application et ses sessions restent hors de cette recette.
$dir = sys_get_temp_dir() . '/karukera-profil-' . bin2hex(random_bytes(8));
$path = $dir . '/activation.json';
try {
    $initial = dicteeProfil($path);
    $json = json_decode(file_get_contents(DICTEE_CONFIG . '/profil-0.2.0.json'), true, 64, JSON_THROW_ON_ERROR);
    $json['version'] = '0.2.1';
    $json['bindings']['activity.resolve']['decisions'] = [];
    $active = dicteeActiverProfil(json_encode($json), $path);
    verifier(!$active['capacites']['activity.resolve'] && $active['capacites']['reservation.prepare'], 'Dépendance manquante pour une seule intention');
    $json['version'] = '0.2.2';
    $json['bindings']['contact.search']['binding'] = 'service_arbitraire';
    refuse(static fn() => dicteeActiverProfil(json_encode($json), $path), 'Binding non autorisé');
    verifier(dicteeProfil($path)['empreinte'] === $active['empreinte'], 'Échec sans perte de la version valide');
    $rollback = dicteeActiverProfil(null, $path);
    verifier($rollback['version'] === $initial['version'] && $rollback['sha256'] === $initial['sha256']
        && $rollback['empreinte'] !== $initial['empreinte'], 'Retour précédent et invalidation des anciennes propositions');
} finally {
    foreach ([$path, $path . '.lock'] as $fixture) {
        if (is_file($fixture)) {
            unlink($fixture);
        }
    }
    if (is_dir($dir)) {
        rmdir($dir);
    }
}
echo "$total contrôles des contrats, du langage et du profil réussis.", PHP_EOL;
