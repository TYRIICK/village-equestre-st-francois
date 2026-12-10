# ADM-01 · Administration du Haras de Saint-François

**Livraison locale du 9 décembre 2026.** Le tableau de bord, Aujourd’hui et la dictée ouvrent les mêmes fiches persistantes. Le profil de dictée est en **0.3.0** et le schéma SQLite en **23**. Le fichier source est `KARUKERA-REFONTE-ADMIN-LOT-01-2026-12-09.md`, notamment ses décisions ADM-D01 à ADM-D08 et ses critères d’acceptation.

## Parcours livrés

| Depuis | Ce que l’on peut faire | Source dans le dépôt |
|---|---|---|
| Tableau de bord | Lire l’activité sur une période, distinguer les observations du cheptel à la date locale, ouvrir les enregistrements comptés et retrouver la période depuis le détail. Les actions à traiter suivent l’analyse. | [Agrégats et détail](../app/dashboard.php) · [Vue](../app/views/dashboard.php) |
| Aujourd’hui | Retrouver les demandes de la journée, échéances, urgences déclarées, blocages et dossiers à compléter. L’affectation ou la réalisation d’une tâche modifie la file commune selon les droits de chacun. | [File de travail](../app/admin-travail.php) · [Coordination](../app/coordination-controller.php) |
| Montures et équipe | Créer une fiche avec les seules informations connues, reprendre le même identifiant et archiver. Une monture accepte photo, âge déclaré ou estimé et date de référence, poids, disponibilité datée, passeport PDF et résultats. Le personnel dispose d’une fonction et de responsabilités. Son compte de connexion a son propre parcours. | [Écriture des fiches](../app/fiches-progressives.php) · [Pièces du cheval](../app/equides.php) · [Palmarès](../app/equide-palmares.php) |
| Contacts et demandes | Conserver une fiche partielle, préserver les versions de coordonnées utilisées par les dossiers, corriger ou archiver. Une heure déclarée sans date reste consultable. L’archivage conserve les liens historiques du départ. | [Contacts](../app/contacts.php) · [Dossiers](../app/demandes-data.php) · [Départs](../app/demandes-departs.php) |
| Préparation du travail | Capturer une tâche incomplète. La planifier après avoir donné un titre, des consignes et une échéance. Préparer séparément une séance interne, y compris avec une heure seule, puis compléter ou archiver le brouillon. | [Tâches](../app/taches-capture.php) · [Séances](../app/seances-data.php) |
| Dicter | Activer le micro, arrêter ou annuler, importer un fichier ou utiliser le texte. Relire les actions, choisir les cibles et les opérations, vérifier une correction et confirmer la version affichée. Après l’écriture, ouvrir ou compléter la même fiche. Les anciennes entrées de l’agenda conservent le contexte du dossier. | [Panneau et API](../app/dictee-admin-http.php) · [Confirmation](../app/dictee-admin.php) · [Registre des six outils](../app/dictee-admin-outils.php) · [Profil](../config/dictee/profil-0.3.0.json) |

ADM-D01 et D02 remplacent l’accueil centré sur l’agenda. ADM-D03 remplace l’écriture immédiate de KH-005 après un ordre vocal. D04 et D05 conservent les valeurs partielles après confirmation et prévoient un audio par cycle avec complément manuel. D06 et D07 portent sur les repères visuels et la présentation progressive. D08 rend le registre des capacités réutilisable par outil. Les droits, les fonctions et la date de référence sont fixés côté serveur. Les six domaines raccordés sont monture, personnel, contact, demande de rendez-vous, tâche et séance préparatoire. [Arbitrages datés](07-incoherences-et-arbitrages.md) · [Historique de KH-005](22-dictee-operateur.md)

## Données, migrations et reprise

| Migration | Effet |
|---|---|
| [009](../migrations/009-fiches-progressives.sql) | Rend les identités partielles possibles dans `equide` et `collaborateur`. Conserve les clés et ajoute révisions, état de suivi, archives, reçus et pièces protégées. |
| [010](../migrations/010-dictee-confirmations.sql) | Conserve le schéma de reçus de la première intégration. Le parcours final utilise les propositions de la migration 021. |
| [011](../migrations/011-preparation-et-archives.sql) | Étend les tâches et leur historique aux préparations et aux archives. Ajoute l’archivage des demandes. |
| [020](../migrations/020-contacts-progressifs.sql) et [021](../migrations/021-propositions-admin.sql) | Conservent les identifiants des versions de contact et enregistrent les propositions techniques avec leur portée, leur révision et le résultat des actions confirmées. |
| [022](../migrations/022-precisions-registres.sql) et [023](../migrations/023-seances-preparation.sql) | Détails et déclarations datées des chevaux, palmarès structuré, domaine d’entretien et registre des séances préparatoires. |

Sur le poste de développement, une sauvegarde SQLite en ligne a précédé la migration finale. La copie de contrôle, puis la base principale, sont passées de la version 22 observée à la version 23. Le nombre de lignes a été conservé dans chacune des 24 tables antérieures. Les deux contrôles d’intégrité ont répondu `ok` et `foreign_key_check` a rendu zéro ligne. La sauvegarde antérieure au passage à 23 se trouve dans `.local/backups/adm01-v23-20261209-195924/admin-auth.sqlite`. Les essais de migration depuis les anciennes versions et les fiches fictives utilisent des bases séparées. [Gestionnaire de migrations](../app/database.php)

## Sept passes exécutées

| Passe et risque | Scénario, résultat observé et vérification après correction |
|---|---|
| **1. Direction et métier** · Un chiffre ou un badge pourrait entraîner une décision erronée. | Partir de l’accueil, ouvrir l’indicateur de cheptel, modifier une observation et recalculer la population. Sur deux montures actives, les exemptions passent de 1 à 2 et les états inconnus de 1 à 0. Le détail contient les deux mêmes identifiants que SQLite. Une date proposée sur une tâche en préparation reste hors du filtre des travaux planifiés du jour. [Indicateurs](../scripts/recette-dashboard.py) · [Test transversal](../scripts/recette-adm01-integration.py) |
| **2. Architecture et persistance** · Migration, perte de lien ou confusion entre identifiant et clé de requête. | Repartir de données antérieures, migrer, créer et compléter, redémarrer puis relire fiches et pièces. Un réessai de création d’un collaborateur v8 retrouve la fiche n° 27. Un autre contenu avec la même clé reçoit 409. Après archivage, un nouveau regroupement de départ conserve la révision du dossier archivé et exige la relecture des options devenues périmées. [Fiches et migration](../scripts/recette-fiches-progressives.py) · [Archives](../scripts/recette-adm01-integration.py) |
| **3. Parcours de bout en bout** · Les vues pourraient diverger d’une action à l’autre. | Tableau de bord → détail → fiche. Aujourd’hui → tâche → affectation puis compte rendu. Création d’une monture → photo et passeport → téléchargement et comparaison octet par octet. Création d’un collaborateur → complément et archive. Création d’une séance avec heure seule → complément et archive. Les modifications portent sur l’identifiant d’origine et réapparaissent dans les vues concernées après rechargement. [Registres](../scripts/recette-adm-registres.py) · [Séances](../scripts/recette-seances.py) · [Intégration](../scripts/recette-adm01-integration.py) |
| **4. Voix et ambiguïtés** · Mauvaise cible, mauvaise heure ou écriture prématurée. | Deux Tango homonymes, négation, hypothèse, correction d’identité, plusieurs actions, heure sans date et heures alternatives. Un rendez-vous crée une demande provisoire. Une séance désigne un brouillon interne. Sur un micro synthétique Chrome de 6 s, Ubuntu a mal reconnu le nom propre. L’opérateur a corrigé le contact dans l’aperçu. SQLite comptait zéro demande avant confirmation. Après confirmation, un seul dossier porte le nom corrigé. Même fichier rejoué dans le cycle, même transcription. Un second fichier distinct reçoit 409. [Contextes](../scripts/recette-dictee-contextes.py) · [Micro et service ASR réels sur voix fictive](../services/dictee/recette-adm01-navigateur.py) |
| **5. Exploitation et reprise** · Double clic, réponse perdue, écriture concurrente ou panne partielle. | Deux confirmations concurrentes produisent une seule création par action. Une panne sur une action liée annule son groupe et conserve l’opération indépendante. Dans Chromium, la réponse a été retenue 16,5 s après écriture. Le délai client de 15 s a expiré, puis le rejeu a retrouvé le même identifiant. Le service audio indisponible renvoie 503 et conserve le texte saisi. Une pièce refusée laisse la fiche accessible. Deux sessions ont aussi corrigé une tâche, comparé les valeurs après 409 et confirmé la reprise sans rechargement complet. [Confirmation](../scripts/recette-dictee-adm01.php) · [Reprise vocale](../scripts/recette-dictee-progressive.py) · [Conflit de tâche](../scripts/recette-adm01-integration.py) |
| **6. Permissions** · Confusion entre fonction, compte de connexion et accès aux objets. | Accès anonyme, lecteur, accueil habilité et administration. Le serveur refuse le mauvais jeton CSRF, la confirmation d’une proposition d’un autre périmètre, la lecture d’une pièce du cheval par un compte équipe et la création de personnel ou de séance par l’accueil. La nouvelle fiche de Paul garde zéro compte associé. Les contrôles portent sur les routes HTTP, les lignes SQLite et les liaisons validées côté serveur. [Contextes et droits](../scripts/recette-dictee-contextes.py) · [Pièces protégées](../scripts/recette-fiches-progressives.py) |
| **7. Ergonomie, accessibilité et temps de réponse** · Perte du focus ou de la saisie lors d’une correction. | Chrome 159, navigation clavier, retour du focus, petits écrans dès 320 px. Axe a relevé zéro violation automatique dans les états examinés. La recette de saisie confirme la stabilité du document lors des corrections. Le champ texte contrôlé présente un contraste de 13,1:1. Sur sept répétitions en Chromium, les médianes de la série finale du tableau de bord étaient de 123 ms pour l’accueil, 38 ms pour un filtre et 104 ms pour une fiche. L’essai micro conservé a mis 2,34 s de l’arrêt à l’aperçu. Ces durées sont des observations locales sur jeux fictifs. [Tableau de bord](../scripts/recette-dashboard.py) · [Fiches](../scripts/recette-fiches-navigateur.py) · [Panneau](../scripts/recette-panneau-adm01.py) |

Les contrôles HTTP des demandes, montures, coordination, plan du haras, consolidation et expérience client ont également réussi. La revue croisée des archives a reproduit la perte d’un responsable devenu archivé sur une correction indépendante. Le formulaire le conserve sur la fiche et demande un choix admissible avant planification. La recette navigateur a aussi révélé qu’un champ nommé `action` masquait l’URL native du formulaire pendant un envoi AJAX. Les tests de complément et de conflit rejouent les deux défauts. [Recette complémentaire](26-recette-adm01.md)

La revue finale a retrouvé deux filtres dont les périmètres différaient. Le compteur d’encadrement ouvre désormais ses tâches sans responsable sur la période sélectionnée. Trois périodes ont donné respectivement 2, 0 et 1 tâches. Sur les deux vues de travail, la répartition des travaux d’entretien a été relue pour trois cas : pansage et matériel prévus le jour même, puis terrain en retard. Chaque lien a ouvert la tâche correspondante et conservé le domaine et l’échéance au retour. La recette historique des formats audio a été adaptée à l’aperçu et à la confirmation : le WAV stéréo 96 kHz et le M4A ont été transcrits par le service Ubuntu en 2,72 s et 1,97 s. Le prototype public et les démonstrations ont passé 399 contrôles Chromium sur trois formats, avec les dix sources documentaires concordantes, les dix-sept entrées d’audit et zéro erreur JavaScript. [Pilotage et entretien](../scripts/recette-pilotage.py) · [Formats audio](23-dictee-ubuntu.md) · [Contrôles du prototype](../prototype/controle_qualite.py)

Chaque barre de l’activité donne aussi accès aux dossiers de son intervalle. Sur une période de 24 jours, deux barres ont ouvert 1 et 3 dossiers, et la série complète en a retrouvé 4. Le retour depuis la fiche ou son formulaire de correction a restauré la période et le détail. Cette dernière recette du tableau de bord a passé 28 contrôles Chromium. [Détail des intervalles et retour depuis le dossier](../scripts/recette-dashboard.py)

## Skills de projet exercés

Les deux skills résident sous `.agents/skills/` et disposent de leurs métadonnées d’interface. Ils ont été chargés par les agents sur le dépôt, exercés sur leurs parcours, corrigés d’après les observations et vérifiés avec `skill-creator/scripts/quick_validate.py`.

- **karukera-saisie-progressive** a servi à suivre monture, personnel et demande depuis la route jusqu’au reçu, à comparer les pièces après redémarrage et à relire les liens archivés. La consigne précise quand conserver un identifiant métier et quand réutiliser une clé d’opération. La recette des séances a ensuite vérifié la distinction entre brouillon interne et demande de rendez-vous. [Skill](../.agents/skills/karukera-saisie-progressive/SKILL.md)
- **karukera-indicateurs-admin** a servi à recalculer les exemptions après la mise à jour de la monture n° 2. Il précise désormais comment classer une observation dont la date diffère de la date examinée et renvoie à la recette SQL et navigateur. [Skill](../.agents/skills/karukera-indicateurs-admin/SKILL.md)

## Ouvrir et rejouer la livraison

**Copie fictive consultable sur ce poste.** Ouvrir la [connexion de revue](http://127.0.0.1:8094/admin/connexion). L’identifiant et le mot de passe de cette copie sont dans `.local/preuve-adm-fiches-20261209/.local/acces-revue.txt`. Après connexion, ouvrir les fiches suivantes.

| Fiche | Données persistées et relues |
|---|---|
| [Tango de démonstration n° 1](http://127.0.0.1:8094/admin/montures/1) | 8 ans déclarés au 9 décembre 2026, 450,5 kg, photo WebP, passeport PDF fictif et résultat de présentation. |
| [Paul de démonstration n° 1](http://127.0.0.1:8094/admin/coordination/collaborateur?id=1) | Fonction Entretien fictif, responsabilités et absence de compte de connexion. |
| [Demande vocale n° 1](http://127.0.0.1:8094/admin/demandes/fiche?id=1) | Lina de la recette audio, samedi 12 décembre 2026, statut demande. Le nom a été corrigé dans l’aperçu. |

Pour redémarrer cette copie en PowerShell depuis la racine du dépôt, après arrêt du serveur de revue, utiliser le connecteur audio du poste et le lanceur de la copie.

```powershell
$env:KARUKERA_DICTEE_SERVICE_DIR = (Resolve-Path .local/dictee-dev).Path
& .\.local\preuve-adm-fiches-20261209\demarrer-local.ps1 -Port 8094
```

Le lanceur `ouvrir-admin.cmd` ouvre l’application du dépôt courant sur `127.0.0.1:8081`. La branche locale `livraison-adm01-20261209` contient ensemble le lot et le socle S01 dont il dépend. Les accès, les bases et les pièces de démonstration sont conservés sous `.local/` sur le poste. Les scripts suivants recréent leurs propres jeux de données. Le test micro emploie les fichiers synthétiques produits par `services/dictee/fixtures-audio.ps1` et le service Ubuntu configuré sur le poste. Le chemin Python indiqué est celui utilisé pour la recette du 9 décembre. Sur un autre poste, choisir un interpréteur avec `websockets` et adapter les chemins de Chrome et d’axe.

```powershell
$python = 'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/python/python.exe'
$env:PYTHONUTF8 = '1'
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
& $python scripts/recette-fiches-progressives.py
& $python scripts/recette-adm01-integration.py --navigateur
& $python scripts/recette-dashboard.py --axe .local/axe-client/package/axe.min.js
& $python scripts/recette-seances.py --axe .local/axe-client/package/axe.min.js
& $python scripts/recette-dictee-contextes.py
& $python services/dictee/recette-adm01-navigateur.py
```

**Limites de la livraison.** Le remplissage commercial, la disponibilité opérationnelle sur un créneau, la publication des séances et la confirmation commerciale attendent les règles du haras. La caisse et les devis de démonstration ne fournissent aucune écriture financière persistante aux indicateurs. L’essai avec le microphone physique et la revue d’usage en conditions de travail par l’accueil et la direction restent à effectuer. Le lot livre les fonctions réutilisables par outil. Le déploiement d’agents autonomes relève d’une étape ultérieure.
