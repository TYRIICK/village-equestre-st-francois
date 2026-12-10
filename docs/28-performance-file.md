# Tableau de bord et file de travail · sprint du 9 décembre 2026

Sur 50 000 demandes fictives, le temps médian du GET authentifié du tableau de bord est passé de 2 300 à 396 ms. Le pic d’allocation PHP est passé de 130 à 2 Mio. La mesure couvre l’application et le rendu HTML sur la machine Windows de développement.

## Comparaison HTTP

Chaque cellule de temps indique la médiane en millisecondes, puis le minimum et le maximum de cinq lectures après échauffement. La dernière colonne donne le pic PHP de la référence et celui du candidat, en Mio.

| Demandes | Écran | Référence `9578c01` | Sprint | Pic PHP |
|---:|---|---:|---:|---:|
| 100 | Tableau de bord | 39,59 [25,85–59,39] | 45,74 [32,66–53,10] | 2 → 2 |
| 100 | Aujourd’hui | 36,50 [28,68–54,91] | 36,67 [25,11–43,45] | 4 → 2 |
| 1 000 | Tableau de bord | 84,07 [63,35–101,61] | 38,94 [30,01–44,25] | 6 → 2 |
| 1 000 | Aujourd’hui | 71,75 [68,15–81,75] | 41,28 [30,70–50,39] | 6 → 2 |
| 5 000 | Tableau de bord | 259,76 [229,77–281,47] | 52,17 [40,43–74,31] | 16 → 2 |
| 5 000 | Aujourd’hui | 265,86 [242,10–321,52] | 59,81 [41,02–70,09] | 16 → 2 |
| 10 000 | Tableau de bord | 480,99 [463,29–536,00] | 76,88 [64,23–89,50] | 28 → 2 |
| 10 000 | Aujourd’hui | 431,07 [416,60–548,95] | 64,48 [55,72–68,16] | 28 → 2 |
| 50 000 | Tableau de bord | 2 300,08 [2 089,01–2 764,36] | 396,09 [307,87–449,69] | 130 → 2 |
| 50 000 | Aujourd’hui | 2 126,18 [1 959,46–2 300,71] | 301,95 [269,20–335,20] | 132 → 2 |

Deux serveurs PHP indépendants sur boucle locale servent chacun une copie jetable. Les requêtes alternent entre référence et candidat. Le jeu déterministe comporte environ un tiers de dossiers avec cavalier renseigné, un tiers avec poids à préciser, un tiers sans date ni cavalier. Les dates souhaitées se répartissent sur 28 jours. La référence et le candidat reçoivent les mêmes enregistrements.

Le tableau de bord rend les huit premières lignes. Aujourd’hui affiche la deuxième page de 25 lignes du filtre « À compléter ». La comparaison couvre le HTML des compteurs, des lignes, des liens et du paginateur. L’ouverture froide, le navigateur, la mémoire native de SQLite et la concurrence de plusieurs agents d’accueil sortent du chronométrage. La différence de latence à 100 dossiers se situe dans la dispersion de cette série. La machine de développement accueillait aussi les recettes du sprint.

Environnement de mesure Windows 11 build 26300, Intel Core i5-13400T, PHP 8.4.28 et SQLite 3.54.1. Le serveur PHP CLI démarre sans fichier ini et avec une limite commune de 512 Mio afin de mesurer également l’ancienne implémentation à 50 000 dossiers. La mesure de mémoire utilise `memory_get_peak_usage(true)`.

## Plan, règles métier et limites

La référence chargeait les participations agrégées de tous les dossiers actifs dans PHP. Elle triait l’ensemble des objets, réappliquait les filtres pour chaque compteur, puis découpait la page dans la vue. Le plan SQLite de la liste commençait par `SCAN r` et se terminait par `USE TEMP B-TREE FOR ORDER BY`. Le serveur retriait ensuite selon les priorités métier.

La migration 024 indexe l’ordre effectivement affiché, date souhaitée puis identifiant de lien sous sa forme textuelle, et les dates de création des dossiers actifs pour le graphique. Dans le candidat, la lecture de page commence par `SCAN r USING INDEX reservation_file_ordre`. SQLite utilise `participation_dossier` pour retrouver les cavaliers et applique `LIMIT` et `OFFSET`. Un agrégat commun compte toutes les demandes et celles à compléter. Le filtre, les badges et le compteur utilisent le même critère de complétude. Une transaction de lecture garantit que les compteurs et les lignes correspondent au même état. [Migration](../migrations/024-file-demandes.sql) · [Calcul de la file](../app/admin-travail.php)

Les demandes forment un groupe contigu dans l’ordre des priorités. La pagination fait la jonction avec les tâches, les signalements et les fiches de part et d’autre de ce groupe. Aujourd’hui évite de relire les rendez-vous du jour, les archives et l’équipe lorsque le filtre masque ces sections.

Les compteurs exacts parcourent encore les demandes actives. Une page profonde du filtre « À compléter » doit aussi trouver les lignes précédant sa position. Les autres registres sont toujours classés en mémoire. La mesure cible la croissance des demandes. Un grand nombre de tâches ou de rendez-vous le même jour mérite une série terrain distincte. Le délai acceptable au guichet et le volume de pilote attendent l’équipe.

## Rejouer

Depuis la branche de correction, fournir le chemin d’un checkout du commit audité. Les chemins JSON peuvent pointer vers le dossier privé `.local/`.

```powershell
python scripts/benchmark-file-travail.py --reference "chemin/vers/9578c01" --json .local/benchmark-file-final.json
python scripts/benchmark-file-travail.py --reference "chemin/vers/9578c01" --equivalence --json .local/benchmark-equivalence-file.json
python scripts/recette-pilotage.py
```

Le premier JSON contient les cinq temps bruts par variante, par volume et par route, les pics d’allocation et les plans de sélection réellement préparés par PHP. La deuxième commande exerce les dossiers historiques avec version de contact, les archives, le meneur manquant, la mention à revoir, les tâches à plusieurs critères, un résultat du jour, une séance, une monture, un collaborateur et un signalement. Les 129 panneaux comparés couvrent les filtres de décision, les domaines d’entretien, toutes les pages du jeu, le filtre inconnu et une page hors limites. Douze lectures contrôlent les accès des visiteurs et des collaborateurs avec et sans droit de saisie sur les deux versions. La recette de pilotage valide indépendamment les bornes UTC, les liens de détail et le retour depuis les tâches d’entretien.
