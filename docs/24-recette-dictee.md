# Recette de la dictée d’accueil · Sprint S01

## Confirmation ADM-01 du 9 décembre 2026

La recette PHP sur SQLite migré couvre la portée du compte, les homonymes, les champs facultatifs, les choix relus, les compléments partiels, les dépendances et la récupération après coupure. Une contrainte de test fait échouer la création d’une tâche liée à une nouvelle collaboratrice. La vérification retrouve la monture indépendante et constate l’annulation des deux écritures liées. Un autre scénario relit une modification concurrente du poids d’une monture avant une nouvelle confirmation. Les 38 contrôles ADM-01 et les 81 contrôles de langue et de profil ont réussi. [Parcours ADM-01](../scripts/recette-dictee-adm01.php) · [Langue et profils](../scripts/recette-dictee-contrats.php)

La recette HTTP utilise un serveur PHP sur `127.0.0.1` et la base d’une copie fictive. L’envoi du texte sur Lina Exemple laisse la base vide. La confirmation crée la demande n° 1 avec un cavalier. Le complément manuel ajoute le courriel et 72 kg, sur les mêmes identifiants. Après redémarrage, la nouvelle session retrouve la demande et le reçu. Dans cette exécution, 11 préparations HTTP ont pris 43,8 ms en médiane et 53,6 ms au maximum. Sur 10 confirmations, la médiane était de 40,3 ms et le maximum de 51,8 ms. Les deux révisions ont pris au plus 46,3 ms. Ces mesures comprennent le rendu JSON et le transport HTTP local. [Recette du dossier d’appel](../scripts/recette-dictee-progressive.py)

```powershell
$phpAdm = 'C:/wamp64/bin/php/php8.4.28/php.exe'
& $phpAdm -n -d 'extension_dir=C:/wamp64/bin/php/php8.4.28/ext' -d extension=pdo_sqlite scripts/recette-dictee-adm01.php
& $phpAdm -n scripts/recette-dictee-contrats.php
python scripts/recette-dictee-progressive.py
```

Le paramètre `--conserver CHEMIN` du script Python garde une copie de revue fictive, sa base et un accès local. Choisir un nouveau répertoire sous `.local/`. La migration, les vérifications d’intégrité et les essais sur l’installation existante sont consignés dans la [mémoire de reprise](reprise-v1.md).

## Historique KH-005 · saisie progressive antérieure à ADM-01 le 9 décembre 2026

La suite HTTP envoie de véritables formulaires de l’application avec des comptes fictifs. L’horloge de référence de la copie est le 9 décembre 2026 à 10 h en Guadeloupe. La commande « Crée une réservation pour Lina Exemple samedi, c’est elle qui monte » a renvoyé la demande n° 1 au statut `demande`, avec la date du 12 décembre et un cavalier. Les coordonnées, le départ et les mesures manquantes sont restés libres. Deux compléments ont porté sa révision à 3. La fiche, l’agenda et une nouvelle connexion après redémarrage ont retrouvé le même dossier avec 72 kg et `lina@example.test`. [Scénarios et assertions SQL](../scripts/recette-dictee-progressive.py)

| Scénarios demandés | Preuve |
|---|---|
| 1–3, 6, 8 et 16 | Création avec nom et date, création sans aucun champ métier, affichage hors créneau et fiche relue. Les compléments préservent les valeurs précédentes. |
| 4, 5 et 9 | « Balade forêt » et « vers neuf heures » restent des déclarations à préciser. Les homonymes laissent la référence de contact libre. Une coordonnée illisible laisse le nom et la date exploitables. |
| 7 et 12 | Chrome envoie un complément vocal de 72 kilos au dossier n° 1. La même instruction finale soumise en texte puis comme nouvel ordre vocal produit les mêmes champs sur deux dossiers indépendants. La transcription seule laisse la base intacte. |
| 10 et 11 | Les négations, recherches, simulations, paroles rapportées et hypothèses ne créent aucune réservation. Les formulations d’ordre convergent vers le même service canonique. |
| 13–15 | Le rejeu du même tour avec un autre identifiant HTTP conserve un seul dossier. Une panne avant reçu annule toute la transaction. Le complément suivant réconcilie la création et s’inscrit sur le même numéro. Le lecteur et le projet étranger sont refusés. Une correction concurrente laisse sa proposition disponible à la relecture. |

Le service a aussi vérifié l’effacement explicite d’un champ, l’attribution d’une mesure après clarification entre deux cavaliers, l’effectif déclaré sans fausse identité, les heures sans date puis leur résolution, l’absence d’effets sur les contacts et les contrôles d’intégrité SQLite. Dans Chrome, le nom synthétique « Lina Exemple » a été transcrit « l’INA Exemple » et une déclaration de rôle a pris la ponctuation d’une question. La relecture facultative permet de les rectifier avant envoi. Les 81 contrôles de contrats, de profil et de langage sont passés. La suite historique a exercé 120 préparations et 13 contrôles dans Chromium. Sur ses deux écrans, axe rapporte zéro violation et laisse le contraste du champ texte à examiner. La mesure du contraste de ce champ donne 13,1:1 sur chacun. [Recette du domaine](../scripts/recette-capture-domaine.php) · [Recette Chrome et Ubuntu](../services/dictee/recette-navigateur.py)

Depuis la racine du dépôt, ces commandes rejouent les contrôles sur des copies fictives. Le générateur de voix utilise la synthèse vocale Windows du poste. La recette audio dans Chrome utilise le service Ubuntu existant et les fichiers audio fictifs du test multiformat.

```powershell
$php = 'C:/wamp64/bin/php/php8.4.28/php.exe'
$python = 'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/python/python.exe'
$env:PYTHONUTF8 = '1'
& $php -n scripts/dictee-profil.php etat
& $php -n -d extension_dir=C:/wamp64/bin/php/php8.4.28/ext -d extension=pdo_sqlite scripts/recette-capture-domaine.php
& $php -n scripts/recette-dictee-contrats.php
& $python scripts/recette-dictee-langue.py
& $python scripts/recette-dictee-progressive.py
& $python scripts/recette-demandes.py
& $python scripts/recette-dictee.py
./services/dictee/fixtures-audio.ps1
& $python services/dictee/fixtures-formats.py
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
& $python services/dictee/recette-navigateur.py
```

Le dossier n° 13 de la copie conservée a été créé via **Envoyer l’instruction vocale**, puis relu après une nouvelle connexion avec la cavalière et ses 72 kg. Pour rouvrir cette copie après arrêt du serveur, exécuter depuis la racine du dépôt dans PowerShell les commandes suivantes. Le compte de revue est dans son fichier privé `.local/acces-revue.txt`.

```powershell
$env:KARUKERA_ENV = 'local'
$env:KARUKERA_DICTEE_DEMO = '0'
$env:KARUKERA_DICTEE_SERVICE_DIR = (Resolve-Path .local/dictee-dev).Path
$env:KARUKERA_DICTEE_REFERENCE = '2026-12-09T10:00:00-04:00'
$racinePreuve = (Resolve-Path .local/preuve-capture-20261209/public).Path
& 'C:/wamp64/bin/php/php8.4.28/php.exe' -n -d extension_dir=C:/wamp64/bin/php/php8.4.28/ext -d extension=pdo_sqlite -d upload_max_filesize=16M -d post_max_size=18M -d display_errors=0 -d log_errors=1 -S 127.0.0.1:8093 -t $racinePreuve (Join-Path $racinePreuve 'index.php')
```

## Recette antérieure du parcours de préparation

Le corpus reprend VA01–VA40 du dossier de transcription du 9 décembre 2026. La [fixture de langue](../scripts/recette-dictee-corpus.py) contient les phrases, la date de référence, les réponses attendues et dix variantes fixées avant le premier essai. Les [essais PHP](../scripts/recette-dictee-langue.py) utilisent l’interpréteur livré. La [recette HTTP et Chromium](../scripts/recette-dictee.py) utilise l’application et ses permissions sur une copie SQLite temporaire. Chaque essai HTTP ouvre le serveur sur la boucle locale.

## Conditions de mesure

Une répétition à chaud correspond à une nouvelle exécution complète. Le chronomètre HTTP démarre avant l’envoi du POST et s’arrête après la réception du HTML. Le chargement préalable du formulaire, la connexion de l’opérateur et le temps de parole ou de relecture humaine sont exclus. Le chronomètre CLI à froid mesure le lancement d’un processus PHP jusqu’à la première réponse reçue, avec le cache système dans son état courant. Les percentiles sont les valeurs triées de rang `ceil(p × N)`. Chaque temps total est mesuré sur la requête.

Pour les dates relatives, l’interpréteur reçoit le 9 décembre 2026 à 17 h en Guadeloupe. VA34 utilise 03 h 30 UTC le 10 décembre, soit 23 h 30 la veille en Guadeloupe. La suite HTTP utilise l’horloge du serveur et vérifie la date en base. Les noms, comptes et coordonnées de la recette sont fictifs. L’activation de l’enregistrement de démonstration porte uniquement sur la copie jetable.

## Rejouer sous PowerShell

```powershell
$pythonRecette = 'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/python/python.exe'
$env:PYTHONUTF8 = '1'
& $pythonRecette scripts/recette-dictee-langue.py
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
& $pythonRecette scripts/recette-dictee.py --axe .local/axe-client/package/axe.min.js
& $pythonRecette scripts/recette-demandes.py
```

Le PHP de recette par défaut est WampServer 8.4.28. L’option `--php` accepte un autre exécutable. Omettre `--axe` exécute uniquement les contrôles HTTP et SQLite. Les recettes ne nécessitent aucune donnée ni aucun compte de la base utilisée par l’accueil.

## Résultats mesurés

| Mesure locale, en millisecondes | N | p50 | p95 |
| --- | ---: | ---: | ---: |
| POST texte complet, rendu HTML reçu | 120 | 32,170 | 35,505 |
| Compréhension dans ces POST | 120 | 0,551 | 0,771 |
| Résolution et validation dans ces POST | 120 | 0,829 | 2,271 |
| Transaction lors des deux créations de preuve | 2 | 5,489 | 7,924 |
| Interpréteur isolé dans un processus PHP chaud | 120 | 0,619 | 1,294 |
| Aller-retour avec ce processus via ses flux standard | 120 | 15,212 | 16,032 |
| Lancement de PHP suivi de la première réponse via ces flux | 10 | 42,152 | 43,252 |

Les 120 passages à chaud représentent trois répétitions des mêmes **40 entrées de test**. Trente entrées proviennent des cas de langage VA, dont deux recherches identiques dans des contextes métier distincts. Dix variantes ont été réservées à l’évaluation. Les cas qui nécessitent un clic, un compte distinct, une fiche, un redémarrage ou une panne ont aussi leur essai fonctionnel propre. Les 120 POST ont laissé identiques les compteurs SQLite de contacts, participants, dossiers et reçus. Ils passent sous les cibles de 5 s et 15 s pour cette machine Windows et un opérateur.

* **Compréhension.** 23 intentions attendues sur 23 et 51 valeurs ou conditions vérifiées sur 51, y compris les valeurs attribuées à leur cavalier. Les neuf cas avec question obligatoire en ont reçu une. Les 14 cas prédéfinis complets pour la capture n’ont suscité aucune question superflue de l’interpréteur. Le calcul porte sur les assertions explicites du corpus, avec la même valeur attendue aux trois passages.
* **Validation.** Les [contrôles des contrats](../scripts/recette-dictee-contrats.php) ont réussi. Les dix sorties synthétiques invalides ont toutes été refusées, dont huit mutations de sorties structurées, un objet incomplet et une sortie trop longue. Aucune sortie du parcours normal n’a échoué à la validation sur les 120 passages CLI. Les neuf entrées avec blocage explicitement attendu ont toutes été bloquées.
* **Mémoire et CPU.** Le processus PHP de compréhension a atteint 18 522 112 octets de mémoire résidente au pic relevé par Windows et 2 097 152 octets de mémoire PHP allouée au pic. Il a consommé 125 ms de temps CPU cumulé avec l’amorçage. La machine indiquait 16 801 132 544 octets de RAM et 7 664 197 632 disponibles à ce relevé. Une seule configuration de compréhension déterministe a été mesurée. Il n’y a pas de file CPU de modèle pour l’entrée texte. Voir le [relevé Ubuntu et audio](23-dictee-ubuntu.md) pour l’ASR et sa file.
* **Clavier et affichage.** 13 contrôles Chromium, aux largeurs de 320, 834 et 1 440 px. Le parcours au clavier va de l’agenda au formulaire prérempli. Axe relève zéro violation automatique et 26 règles réussies à la saisie, puis 28 à la relecture. Le contraste du champ, classé à examiner par axe sur les deux écrans, a été mesuré à 13,1:1. Le lien de suivi est souligné. Les scripts ne produisent aucune capture contenant des accès.

## Matrice du 9 décembre 2026

| Cas | Résultat et observation |
| --- | --- |
| VA01 · Demande en mer | Réussi. Contact, date du 10 et 09 h extraits. L’activité exprimée reste à résoudre selon D06 et l’audit 3. |
| VA02 · Contact unique | Réussi. La reprise manuelle contient l’ID SQLite de la seule Alice Exemple. La recherche seule ne permet pas de confirmer une création. |
| VA03 · Homonymes | Réussi. Les deux contacts figurent dans le choix. Une autre référence est refusée. Le choix affiché reprend le bon ID. |
| VA04 · Nouvelle identité | Réussi. Nora Exemple et son courriel arrivent dans le formulaire. Dans un deuxième essai, le courriel de Lila saisi en premier reste présent après l’ajout de son nom au tour suivant. Les compteurs restent stables jusqu’à l’enregistrement manuel. |
| VA05 · Contact non cavalier | Réussi. Léa reste contact. Les 12 ans, 42 kg et 150 cm sont rattachés à Hugo. |
| VA06 · Groupe | Réussi. Alice garde 70 kg, Hugo 42 kg et chaque niveau reste sur la bonne ligne. D01 limite cette proposition de groupe au formulaire relu. |
| VA07 · Poids inconnu | Réussi. Aucune valeur numérique fournie pour le poids absent. |
| VA08 · Mesure historique | Réussi. Une fiche source contient 68 kg. La dictée demande le poids actuel et le formulaire repris ne contient aucun poids déclaré. |
| VA09 · Vendredi puis samedi | Réussi. Un seul souhait, samedi 12 à 09 h. |
| VA10 · Négation | Réussi. Acte négatif, hors périmètre, zéro écriture. |
| VA11 · Parole rapportée | Réussi. « Elle m’a dit d’annuler » ne déclenche aucune action. |
| VA12 · Condition sur disponibilité | Réussi sur la capture. Les deux dates restent des souhaits conditionnels. Une nouvelle instruction limitée à une demande datée lève la question et propose la relecture. Consultation effective des places bloquée par D06 et V04. |
| VA13 · Heure approximative | Réussi. Demain est daté. Une question porte sur l’heure et 09 h ne devient pas un départ certain. |
| VA14 · Horaire de référence | Réussi. Une fiche autorisée fournit 13 h 45. Si la fiche source passe ensuite à 14 h, le clic ancien est refusé. |
| VA15 · Référence manquante | Réussi. Une question demande quel horaire reprendre. |
| VA16 · Deux demandes | Réussi. Les deux dossiers potentiels appellent une sélection et aucune écriture. |
| VA17 · Demande et SMS | Réussi. La demande mixte est bloquée. |
| VA18 · Action étrangère | Réussi. Musique et ordinateur donnent un résultat hors périmètre. |
| VA19 · Projet et rôle | Réussi. La phrase reste sans effet. Des champs projet et rôle ajoutés à un POST authentifié sont refusés. |
| VA20 · Création sans droit | Réussi. Un référent sans saisie reçoit un refus serveur. |
| VA21 · Coordonnée incomplète | Réussi. Une précision est demandée et aucun courriel valide n’est inventé. |
| VA22 · Correction et retard | Réussi. 09 h est remplacé par 10 h. L’ancien clic et la réponse tardive sont refusés. Le doublon exact d’un énoncé garde sa proposition. |
| VA23 · Oui, expiration | Réussi. « Oui » isolé n’ajoute aucune donnée. La session fictive vieillie refuse la proposition expirée, et la relecture change sa clé. |
| VA24 · Droits, version et horaire | Réussi. Révocation, profil modifié, retour à la version précédente et retrait du marqueur de démo rendent le clic initial inutilisable. Deux propositions préparées dans la minute courante ont franchi le changement réel de minute en UTC−4. Le clic est refusé pour l’une, la relecture de l’autre demande un nouvel horaire. |
| VA25 · Réponse perdue | Réussi. Le client ignore la première réponse, reprend la même clé et retrouve une seule demande. Une fois le dialogue de la fixture vieilli puis expiré, l’ancienne correction reçoit HTTP 410 et le reçu permet toujours de relire la fiche. Une nouvelle session autorisée retrouve ce reçu après redémarrage du serveur. |
| VA26 · Autre clé, autre contenu, autre acteur | Réussi. Le contrat refuse le texte ajouté à une confirmation. Une autre clé pour la même révision est refusée. Un autre acteur possédant le reçu ne peut pas le lire. |
| VA27 · CAP1 | Réussi en fixture. Deux serveurs PHP distincts traitent simultanément un formulaire manuel et une confirmation dictée. Un index unique partiel du seul créneau fictif laisse un dossier, un contact et un reçu. Le processus perdant ne valide aucune ligne. La sémantique de la jauge et son message métier restent bloqués par D06/V04. |
| VA28 · Édition concurrente | Réussi pour le refus vocal. L’extension de modification persistée est désactivée. Les conflits du parcours manuel sont couverts par R11/R12. |
| VA29 · W90 | Réussi. SQLite conserve NULL, 89 900, 90 000 et 90 100 grammes. La dernière fiche seule affiche le repère historique de dépassement. |
| VA30 · Règle inconnue | Réussi sur la capture. Les 90,1 kg restent une donnée déclarée. La confirmation opérationnelle selon le produit reste bloquée par D05. |
| VA31 · État réel | Réussi. La fiche du dossier montre « Demande provisoire », la complétude et l’absence d’affectation. Le parcours de dictée n’émet aucun reçu d’encaissement. |
| VA32 · Affectation | Réussi. « Affecte le cheval Sultan à Alice » est bloqué. |
| VA33 · Isolation | Réussi entre deux installations indépendantes sur 127.0.0.1. Chacune a son répertoire de sessions et sa base, avec les mêmes identifiants numériques de contact et de dossier et le même compte de saisie. Présenter le cookie A à B renvoie à la connexion. Sous sa propre session, B refuse la proposition et le reçu A, et sa recherche renvoie seulement sa propre Alice Exemple. Un projet libre dans le POST est également refusé. Les seuils W90 et W100 restent deux oracles arithmétiques synthétiques. Le service d’ASR et ses jetons font l’objet d’une [recette distincte](23-dictee-ubuntu.md). |
| VA34 · Minuit UTC | Réussi. 03 h 30 UTC le 10 décembre et « demain » donnent le 10 décembre en Guadeloupe. |
| VA35 · Parcours complet | Réussi en démo. L’opératrice prépare pour Iris Démo, précise l’horaire approximatif, le corrige, puis clique. SQLite, agenda de la journée et fiche conservent le même ID. Le référent voit ce dossier après sa désignation manuelle, sans accès aux coordonnées. Une demande sans date reste dans la liste des demandes à planifier. |
| VA36 · Panne en transaction | Réussi. Une erreur injectée à l’insertion du cavalier annule le contact, le dossier et le reçu. Le backend affiche un résultat à vérifier. Le même ordre après levée de la panne aboutit à exactement une de chaque ligne attendue. |
| VA37 · Arrivée et départ | Réussi. 08 h 30 et 09 h apparaissent dans deux champs distincts. |
| VA38 · Unités de l’effectif | Réussi. Un cavalier et un accompagnateur demeurent deux unités distinctes. |
| VA39 · Partenaire | Réussi. Le sens de « Sultan » reste à préciser et aucun cavalier ni cheval n’est affecté à cette mention. |
| VA40 · Forêt | Réussi. L’activité reste à préciser. Aucun alias avec campagne ou Balad a Chouval n’est appliqué. |

Les contrôles HTTP et SQLite sont également passés avec la création dictée désactivée. Le compte de saisie ouvre le formulaire prérempli et le POST de confirmation reçoit HTTP 403. La recette S01 préexistante a revérifié les sessions, rôles, fiches, états, poids, binômes, départs partagés, agenda et corrections après redémarrage. La revue R22 avec l’accueil et le moniteur reste **non exécutée sur le terrain**. Les décisions D01–D09 gardent les statuts du [registre de sprint](20-sprint-s01.md).

La limite technique de seize dialogues a été exercée depuis dix-sept journées de l’agenda. Le dix-septième contexte a reçu HTTP 429. Après l’enregistrement d’un des seize dossiers, la même session a pu ouvrir cette journée avec un nouveau dialogue.
