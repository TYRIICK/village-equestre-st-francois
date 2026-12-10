# ADM-01 · Revue de l’administration locale

Le 9 décembre 2026, Nikita a demandé de placer la vue d’ensemble en tête du tableau de bord, de capturer les fiches partielles et de montrer chaque mutation proposée par dictée avant sa confirmation. Ces décisions proviennent de `PROMPT-CODEX-KARUKERA-REFONTE-ADMIN-LOT-01.md`, §1 et §10. Elles s’inscrivent dans le sprint S01 et remplacent la création directe de KH-005. La revue utilise des données fictives et des serveurs liés à `127.0.0.1`. [Livraison du lot](25-lot-adm01.md) · [Sprint actif](20-sprint-s01.md) · [Arbitrages](07-incoherences-et-arbitrages.md)

## Parcours à examiner

| Besoin | Source de l’application | Résultat observable |
| --- | --- | --- |
| Analyser la période et organiser le travail | PDO SQLite, tables `equide`, `collaborateur`, `tache`, `signalement`, `reservation` | Le tableau de bord présente d’abord les indicateurs. Chaque détail conserve le filtre. Un changement de tâche se retrouve dans Aujourd’hui. [Définitions et limites des indicateurs](16-consolidation-admin.md) |
| Créer une monture, un membre de l’équipe ou une tâche | Registres existants, pièces stockées en base, lecture par identifiant | Le formulaire et la dictée appellent les services des registres. Les mesures déclarées gardent leur unité et leur référence. Les documents s’ouvrent depuis la fiche autorisée. [Schéma et contrôles](14-coordination.md) |
| Conserver le contact d’un appel | Répertoire `contact` et versions `contact_version` | Un contact sans nom a une fiche numérotée. Une correction conserve les coordonnées précédemment lues sur les dossiers historiques. Un contact archivé reste consultable dans les archives. |
| Conserver un souhait de rendez-vous | Dossier `reservation`, participations et déclarations | Une heure seule reste associée à la demande sans date. Après renseignement de la date, la même fiche rejoint le jour correspondant. [Parcours des demandes](04-parcours-client-et-reservations.md) |
| Préparer une séance en interne | Fiche `seance` et écran Séances en préparation | Une demande explicite de création de séance prépare un brouillon interne. Après confirmation, sa fiche s’ouvre sur le même identifiant. La publication et l’attribution de places dépendent des arbitrages du planning. [Recette des séances](../scripts/recette-seances.py) |
| Dicter depuis le travail en cours | En-tête commun, ASR Ubuntu par le transport déjà configuré, profil serveur, proposition SQLite | Une dictée ou une saisie texte ouvre l’aperçu. On peut corriger un champ, choisir un homonyme ou décocher une action. Seule la confirmation de cette révision écrit les fiches. [Services et droits](22-dictee-operateur.md) |

### Démonstration depuis le tableau de bord

1. Ouvrir [la démonstration fictive](http://127.0.0.1:8094/admin), sélectionner **Mois**, puis **Dicter**. Les accès de revue sont dans `.local/preuve-adm-fiches-20261209/.local/acces-revue.txt`.
2. Saisir ou prononcer « Ajoute une monture nommée Tango et ajoute Paul dans l’équipe, fonction entretien ». Relire les deux opérations et décocher la fiche de personnel.
3. Corriger le nom de la monture, choisir **Vérifier la correction**, puis **Confirmer et enregistrer (1)**. Ouvrir la fiche depuis son numéro ou choisir **Compléter maintenant**.
4. Renseigner un âge de 8 ans. Après vérification et enregistrement, la fiche conserve son numéro. Le filtre du tableau de bord conserve **Mois**. Les actions encore en attente après un enregistrement partiel se reprennent dans le panneau pendant la validité de la proposition.

La copie de revue conserve **Tango de démonstration** et ses pièces fictives (monture n° 1), **Paul** (personnel n° 1) et la **demande n° 1 de Lina**, prévue le 12 décembre 2026. Pour cette demande, Chrome a capturé six secondes de voix synthétique. L’aperçu est arrivé **2,34 s** après l’arrêt du micro. Le nom a été corrigé dans l’aperçu, confirmé puis relu dans la fiche. Le renvoi du même audio dans le cycle a restitué la même transcription. L’envoi d’un audio différent a renvoyé un conflit HTTP 409. Six pages de cette copie ont répondu HTTP 200 après authentification. Les recettes automatisées utilisent des bases jetables distinctes. [Demande de Lina](http://127.0.0.1:8094/admin/demandes/fiche?id=1)

## Résultats du 9 décembre

| Cas du prompt | Contrôle exécuté | Résultat |
| --- | --- | --- |
| ADM-T01 à T07 | Tableau de bord, filtre personnalisé, changements depuis Aujourd’hui, source absente, état déclaré ancien et motifs cumulés | Une seule monture comptée pour deux motifs. L’état inconnu, la capacité à renseigner et les encaissements sans source sont explicites. Le détail suit la période en Guadeloupe. [Recette de pilotage](../scripts/recette-pilotage.py) |
| ADM-T08 à T12, T29 à T31 | Formulaires, pièces, reprises et archivage | Âge estimé et date de référence conservés. Photo et PDF relus octet par octet. Une pièce refusée laisse la fiche accessible. Les champs valides et les liens historiques survivent aux corrections et à l’archivage. [Recette des registres](../scripts/recette-adm-registres.py) |
| ADM-T13 à T21 | Annulation, micro refusé, audio vide, proposition corrigée, homonymes, rendez-vous à 18 h, « demain » avec horloge fixée | Zéro écriture métier après annulation. Tango apparaît sur un seul ID après confirmation et complément. Paul est une fiche de personnel. Une heure sans date reste déclarée. [Recette du moteur](../scripts/recette-dictee-adm01.php) |
| ADM-T22 à T28 | Négation, sélection, échec d’un groupe dépendant, double clic, perte de réponse, droits et changement entre aperçu et écriture | Les créations dépendantes reviennent ensemble en arrière en cas d’échec. Après perte de réponse dans Chrome, une lecture retrouve le reçu et la seule fiche créée. Un autre compte ne peut pas ouvrir la proposition. [Recette HTTP](../scripts/recette-dictee-progressive.py) |
| ADM-T32 | Clavier, retour du focus, fenêtres et petits écrans | Neuf contrôles Chromium sur le pilotage et dix-neuf sur les fiches. L’aperçu des deux actions et les vues de pilotage et de fiches évaluées ont passé les règles automatiques axe exécutées. Le bouton du micro et la sortie du panneau au clavier ont été exercés. [Recette du panneau et du répertoire](../scripts/recette-panneau-adm01.py) |

Sur une copie jetable, Chrome a envoyé le fichier de voix synthétique `syn-05.wav` au service Ubuntu configuré. Le premier essai depuis le bac à sable a présenté le repli texte. Avec le transport installé sur le poste, l’aperçu est arrivé en **2,33 s**, puis en **2,43 s** sur la version finale. La base comptait zéro demande avant confirmation. La relecture après confirmation a retrouvé le dossier n° 1 en état `demande`. La recette finale vérifie aussi le maintien du mois appliqué et des dates du prochain filtre en cours de saisie. Le micro physique et la reconnaissance d’une voix de l’équipe restent à évaluer avec l’opérateur. Les noms propres peuvent nécessiter une correction.

Sur HTTP local, une série de onze préparations texte a donné une médiane de **43,8 ms**. Dix confirmations ont donné **40,3 ms** de médiane. Deux révisions ont pris au plus **46,3 ms**. Lors d’un essai du pilotage, l’accueil a répondu en **103,9 ms**, le filtre avec détail en **35,2 ms** et l’ouverture de la fiche en **127,9 ms**. Ces mesures décrivent les copies fictives utilisées ce jour-là.

## Rejouer les contrôles

Depuis la racine du dépôt sous Windows avec le Python de recette, les dépendances Chromium locales et PHP WampServer disponibles sur le poste :

```powershell
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:PYTHONUTF8 = '1'
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
python scripts/recette-panneau-adm01.py --axe .local/axe-client/package/axe.min.js --captures .local/recette-panneau-adm01
python scripts/recette-panneau-adm01.py --audio .local/dictee-dev/syn-05.wav
python scripts/recette-dictee-progressive.py
python scripts/recette-adm-registres.py
python scripts/recette-demandes.py
python scripts/recette-seances.py
python scripts/recette-dictee-contextes.py
```

Le scénario audio nécessite le fichier de voix synthétique et la configuration locale du service installés sur le poste. Les tests de données, droits et confirmations s’exécutent indépendamment de l’ASR. Les captures de l’aperçu et du résultat sont dans `.local/recette-panneau-adm01/`. Les captures du tableau de bord et d’Aujourd’hui sont dans `.local/recette-adm-pilotage/`.

## Migrations et récupération

Les migrations 009 à 011 rendent les registres progressifs et ajoutent la préparation et l’archivage. La 020 conserve les identifiants des versions de contact et ajoute l’archivage du répertoire. La 021 stocke les propositions, leur périmètre, leur révision et les reçus correspondants. La 022 conserve les précisions d’âge, les observations datées et le palmarès structuré. La 023 ajoute les séances en préparation. La base principale a été sauvegardée en v22 puis relue en v23. Les 24 tables antérieures ont été conservées. `PRAGMA quick_check` renvoie `ok` et `PRAGMA foreign_key_check` renvoie zéro ligne. [Chargeur des migrations](../app/database.php)

Avant une reprise, conserver une sauvegarde cohérente de la base courante par l’API de sauvegarde SQLite. Restaurer la sauvegarde et le code correspondant dans une copie locale distincte. Contrôler `PRAGMA user_version`, `PRAGMA quick_check` et `PRAGMA foreign_key_check`, puis ouvrir une fiche historique, une pièce et un reçu avant d’utiliser la copie. Le schéma, les instantanés locaux et la procédure de reprise de la livraison figurent dans le [journal d’intégration](25-lot-adm01.md).
