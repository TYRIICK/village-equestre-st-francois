# Recette locale

Le 6 décembre 2026, Chrome a exécuté la recette V1 sur les formats 1440 × 960, 834 × 1112 et 390 × 844. Résultat obtenu sur ce poste avec Python 3.12.16, tinycss2 1.5.1 et websockets 16.1.1.

| Contrôle | Résultat |
| --- | --- |
| HTML, CSS et JavaScript | 6 pages, 3 feuilles, 8 scripts |
| Navigation | 69 liens et 19 destinations |
| Concordance documentaire | 10 empreintes et 17 entrées d’audit |
| Interactions Chromium | 399 contrôles, 34 variantes simulées, 0 erreur JavaScript |
| HTTP via PHP | HTTP 200 pour le hub, les six pages et les ressources échantillonnées |

La suite couvre les filtres, formulaires, validations, affectations, panier, versements, comptage et signatures de démonstration. La suite utilise son propre serveur HTTP temporaire et exerce aussi les chemins hors connexion. Le serveur PHP a été contrôlé séparément. La sortie complète de cette exécution se trouve dans `.local/recette.json`.

Pour rejouer la suite avec Python 3.10+ et Node.js, depuis le dépôt et avec Chrome installé au chemin indiqué ou équivalent.

```powershell
python -m pip install --target .local/qa 'tinycss2>=1.4,<2' 'websockets>=14,<17'
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:PYTHONUTF8 = '1'
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
python prototype/controle_qualite.py --memoire docs --rapport .local/recette.json
```

Sous Windows, Chrome peut garder un fichier du profil temporaire ouvert à la fin de la suite. La relance validée a utilisé un profil de recette isolé sous `.local/`, un port CDP dynamique et l’option `--cdp` de la suite. Pour les options de recette, voir [le guide du prototype](../prototype/LIRE-MOI.md).

## Registre Montures

La recette d’intégration se rejoue avec Python 3 et PHP avec PDO SQLite. Elle crée une copie temporaire du projet, provisionne un compte de recette sans afficher son mot de passe, et ne lit ni n’écrit la base du poste.

```powershell
python scripts/recette-montures.py --php C:/wamp64/bin/php/php8.4.28/php.exe
```

Le 6 décembre 2026, la commande a vérifié l’état vide, les accès anonymes et après déconnexion, le refus CSRF, la validation serveur, la création avec contrôle direct en base, la liste, la fiche échappée, le refus d’une fiche inconnue et la modification. Après arrêt et relance du serveur PHP de recette, le compte et la monture étaient toujours présents.

Chromium a effectué 14 contrôles sur le serveur du poste à 1440 × 960 et 390 × 844. Ils couvrent les liens du tableau de bord et de l’exploitation, la navigation et la déconnexion, les styles, le visuel, la police et la largeur du formulaire mobile. La base du poste est passée de la version 0 à 1 en conservant le compte existant et un registre vide.

Une seconde session Chromium en 390 × 844 a effectué 9 contrôles sur une copie jetable. Les formulaires de création et de modification ont été soumis depuis le navigateur, puis la ligne SQLite a été vérifiée. Ces deux sessions n’ont relevé aucune erreur JavaScript ou réseau.

La recette historique du prototype a aussi été rejouée avec `--memoire docs` et un profil Chromium isolé. Les 399 contrôles et les 10 empreintes documentaires sont valides. Le serveur HTTP temporaire Python a journalisé une connexion interrompue en fin de parcours, sans erreur JavaScript signalée par la suite.

## Coordination

Depuis la racine du dépôt, la recette lance PHP sur la boucle locale avec une base jetable et des mots de passe générés pour trois comptes fictifs.

```powershell
python scripts/recette-coordination.py --php C:/wamp64/bin/php/php8.4.28/php.exe
```

Le parcours a couvert le signalement sur les deux types de ressources, la création d’une tâche, l’affectation puis la réaffectation, Mon travail et l’agenda par utilisateur, le blocage, le commentaire, le compte rendu, l’historique attribué et la relecture après arrêt et relance du serveur. L’accès hors périmètre, le jeton absent, la date invalide, les champs obligatoires, la soumission répétée et la révision périmée ont été vérifiés. La recette a aussi contrôlé l’intégrité des clés étrangères.

Sur l’instance du poste, Chromium a effectué 20 contrôles à 1440 × 960, 834 × 1112 et 390 × 844, dont la largeur des pages, la hauteur minimale des actions de coordination, le chargement des styles et de la police, et la déconnexion. Aucune erreur JavaScript ou réseau relevée. La base du poste est passée de la version 1 à 3, avec compte et montures conservés, intégrité SQLite vérifiée et zéro donnée fictive chargée.

La recette Montures a de nouveau réussi après l’ajout de la coordination. La suite historique a repassé ses 399 contrôles Chromium et les 10 vérifications d’empreintes des sources. Le serveur Python de recette a de nouveau journalisé une connexion interrompue en fin de parcours, sans erreur JavaScript relevée.

## Vue du haras

```powershell
python scripts/recette-plan-haras.py --php C:/wamp64/bin/php/php8.4.28/php.exe
```

Le 6 décembre 2026, la recette a vérifié sur une copie SQLite jetable les accès anonymes et collaborateurs, la protection du fond, le refus CSRF, la liste sans fond, la création de lieu, les contours invalides et valides, le refus d’une révision périmée, les liens vers les deux types de ressources et l’affichage des signalements. Elle a ensuite créé une tâche depuis une zone, vérifié l’accès du responsable, soumis son compte rendu, puis retrouvé la tâche et le contour après redémarrage. Les recettes Montures et Coordination ont également réussi.

Sur l’instance Windows, 19 contrôles Chromium ont couvert les liens depuis le tableau de bord et Aujourd’hui, le JPEG protégé, le zoom, le déplacement à la souris, le recentrage, la sélection dans la liste des lieux, l’affichage à 390 px, les actions tactiles, le pincement et le tracé de sommets. La version SQLite est passée de 3 à 4 avec les comptes, montures, tâches et événements conservés. Les 13 lieux de l’instance restent à positionner. Les contours de recette n’ont été enregistrés que dans les copies jetables.

Sur une copie jetable avec fond local, un clic réel dans Chromium sur un polygone agrandi a aussi ouvert le lieu attendu et mis son contour en évidence.

## Administration consolidée

```powershell
python scripts/recette-consolidation.py --php C:/wamp64/bin/php/php8.4.28/php.exe
```

La recette suit les liens et soumet les formulaires avec un administrateur et deux collaborateurs sur une base jetable. Elle couvre le cheval et son observation, l’équipement et l’agenda filtré du collaborateur, puis le lieu et son compte rendu. Elle vérifie aussi les retours après écriture, les redirections externes refusées, le cloisonnement des menus et des nouvelles fiches, et l’absence de comptes rendus dans les pages publiques.

Sur l’instance du poste, 47 contrôles Chromium ont couvert la navigation commune, l’absence de débordement à 1440, 834 et 390 px, les cibles de navigation d’au moins 48 px, l’identification des démonstrations, le filtre d’Aujourd’hui et le retour depuis un lieu avec mémorisation du zoom. Le contrôle SQLite a confirmé le schéma 4 et les 13 lieux sans contour. Les recettes Montures, Coordination et Vue du haras ont aussi réussi.

Vingt-neuf contrôles Chromium sur une copie de recette ont vérifié l’affichage des fiches de cheval, d’équipement, de collaborateur et de lieu renseignées aux mêmes dimensions, ainsi que l’accès à une affectation depuis le menu collaborateur.

## Expérience client

La recette HTTP utilise un serveur PHP et une base jetables. Elle vérifie les parcours Chimen et Lékòl sans JavaScript, l’accès direct aux fiches, le filtre du catalogue, les erreurs, le récapitulatif, la modification, l’actualisation, la répétition de soumission et l’isolation des sessions. Elle contrôle également les types de ressources et l’absence d’écriture SQLite par les visiteurs. La recette de consolidation administrateur a de nouveau réussi.

```powershell
python scripts/recette-experience-client.py
python scripts/recette-consolidation.py
```

Les scripts Chromium réutilisent les dépendances de recette Chrome, tinycss2 et websockets. Définir `CHROME_EXECUTABLE` et fournir un fichier `axe.min.js` d’axe-core 4.10.3 dans le dossier de recette local.

```powershell
python scripts/recette-client-chromium.py --axe .local/axe-client/package/axe.min.js --captures .local/captures-experience-client
python scripts/mesures-experience-client.py --revision 1a633c8 --rapport .local/donnees-mesure-client-avant.json
python scripts/mesures-experience-client.py --rapport .local/donnees-mesure-client-apres.json
```

Les 32 contrôles Chromium ont couvert notamment Échap et retour du focus, le filtre retrouvé, l’état d’attente sur serveur de recette ralenti, la coupure simulée et la récupération des choix, le récapitulatif éditable et les erreurs reliées aux champs. Les pages sont passées à 1440, 834 et 320 px, en mode mouvement réduit et avec texte agrandi sur 320 px. Un second parcours groupe a abouti dans Chromium avec le script public bloqué.

Axe-core a parcouru huit états sans signaler de violation sur les règles sélectionnées. Un point de contraste est resté à examiner automatiquement dans la zone de texte des objectifs sur l’état d’erreur. Le contraste calculé depuis les couleurs réellement appliquées dans Chromium était de 13,1:1 pour son texte. Cette recette ne couvre pas un lecteur d’écran ni le clavier virtuel sur un appareil iOS ou Android. Les captures et le rapport axe de cette exécution sont conservés dans `.local/captures-experience-client/`.

Les mesures de performance, leur profil et les limites sont décrits dans [l’expérience client](17-experience-client.md#mesures-de-laboratoire-avant-et-après).

## Carnet du haras

La recette publique couvre aussi les dix liens d’aperçu natifs, le choix hors filtre, la cohérence du titre, de l’image et du lien, et le type des nouvelles ressources. La recette de consolidation vérifie les accès administrateur et collaborateur sur une SQLite de test.

```powershell
python scripts/recette-experience-client.py
python scripts/recette-consolidation.py
python scripts/recette-client-chromium.py --axe .local/axe-client/package/axe.min.js --captures .local/carnet-haras/recette-navigateur
```

Les 66 contrôles Chromium couvrent le clavier, le toucher, la navigation et les deux formulaires jusqu’au récapitulatif temporaire. Ils vérifient également les choix successifs avec un chargement ralenti, la reprise après une image indisponible, le retour filtré avec ou sans script, la transition et son repli en mouvement réduit. Les pages ont été vérifiées à 320, 390, 834 et 1440 px. La recette a confirmé que les liens restent utilisables pendant la transition native.

Axe n’a signalé aucune violation sur les neuf états explorés. Parmi ses contrôles à revoir figurent le fond dégradé et des glyphes décoratifs. Des mesures additionnelles du contraste donnent au moins 5,89:1 pour les textes sur le dégradé, 13,01:1 pour la flèche d’accueil et 13,10:1 pour le champ des objectifs. La recette navigateur s’est déroulée sous Chromium en émulation. Safari, Firefox, les appareils physiques et la lecture d’écran restent à vérifier.

Les réglages des captures et les mesures comparables sont dans [le carnet du haras](18-carnet-du-haras.md#reproduire-les-captures-et-mesures).

## Demandes et agenda S01

Sur des copies jetables en boucle locale, le premier contrôle exerce l’écriture et la relecture depuis plusieurs comptes. Le second utilise Chromium et axe avec les dépendances de recette navigateur du projet.

```powershell
python scripts/recette-demandes.py
python scripts/recette-demandes-navigateur.py --axe .local/axe-client/package/axe.min.js
```

Le [bilan détaillé](21-recette-s01.md) indique pour chaque scénario R01 à R22 les résultats obtenus et les décisions qui conditionnent le pilote.
