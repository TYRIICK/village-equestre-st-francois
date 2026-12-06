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
