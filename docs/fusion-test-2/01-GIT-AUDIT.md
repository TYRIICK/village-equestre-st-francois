# Cycle 1 · Audit de l’historique et conservation de DK

| État examiné | Référence vérifiée |
|---|---|
| HEAD initial dans le principal | `main` à `dea64cff07eccea9fd80c325b12353d210b77f31` |
| Ancêtre commun calculé avec Git | `1d7ba00de28e3291ddf55b4542a2fd818b6673d1` |
| Premier parent AURUM, précédente intégration | `0894688dd09f03e30d9e8f9b9d6ca1ad349dc5b4` |
| Commit de la navigation AURUM | `c7f7dd7df255c4d638f35acf51eff20f3fc7e24f` |
| Capture Git de la livraison DK | `2a4daeecdd121e905b081cfadde877f00bf9a447`, fils du HEAD initial |

Les quatre fichiers déjà commités au-delà de la référence DK distante sont les deux compétences métier du haras et leurs métadonnées. En plus, la copie principale comptait 33 fichiers suivis modifiés et 119 non suivis, avec un index sans changement de contenu. La comparaison de tous les blobs de `2a4daee` avec les 231 chemins de la sauvegarde, en tenant compte de la conversion de fins de ligne de Git, confirme la correspondance exacte du code DK.

Le calcul indépendant de `git diff --shortstat 0894688 c7f7dd7` donne 107 fichiers, 12 505 lignes ajoutées et 222 retirées en un commit. Il y a 81 fichiers ajoutés, 26 modifiés, aucun fichier supprimé et 50 chemins sous `app/aurum/VISITE_INTERACTIVE/`. Le delta complet depuis la base commune atteint 115 chemins AURUM. Avec les 156 chemins DK concernés, la réunion représente 260 chemins, dont 11 modifiés ou ajoutés des deux côtés.

## Conflits de contenu et écarts de responsabilité

La matrice par chemin donne les dépendances, les stratégies et les contrôles. Les 11 chevauchements depuis la base comprennent les attributs et exclusions Git, l’authentification, les vues administration/coordination/montures/plan, la navigation, la recette consolidée, le routeur et la mémoire de reprise. Les objets DK conservent notamment les nouvelles migrations, la dictée ADM-01, le tableau de bord et les nouvelles fiches. Le catalogue et les pages AURUM se raccordent au routeur existant. Les parcours commerciaux et leurs brouillons publics restent distincts des dossiers persistants DK.

La revue des chemins du candidat a recherché les omissions matérielles. Douze chemins AURUM sont intentionnellement absents du code intégrable. Onze entrées de l’étude sont extraites du SHA audité au moment de la reconstruction selon les listes de `scripts/reconstruire-aurum.py`. Le modèle d’archive `site.glb` est sans référence dans les deux compilations. Les dix sources de la mémoire métier conservent exactement leurs octets DK. Le lien Annuler du formulaire de monture a été corrigé pour son retour au plan. Le diagnostic réseau du contrôle qualité porte l’URL sans ses paramètres. Les contrôles fonctionnels des autres cycles complètent la comparaison des fichiers.

## Conservation et revue de l’index

Le point initial a été restauré dans un clone neuf, avec les fichiers de travail et les dix bases SQLite. Le second point privé garde les trois propositions de dictée apparues dans la base principale pendant la mission. Les contrôles de restauration, les limites et les commandes de comparaison figurent dans la procédure de retour arrière. Les preuves restent hors du dépôt sous `.local/fusion2-protection/`.

Le premier passage d’inventaire a trouvé un journal PHP non suivi à la racine du candidat. L’exclusion ciblée `/php.log` est maintenant active. Le second passage compte zéro chemin privé suspect. La revue des motifs courants dans les sources textuelles n’a détecté ni clé privée ni jeton connu. Les huit références d’exploitation Ubuntu du socle DK sont identifiées séparément. La vérification finale du Git à publier doit porter sur l’arbre sélectionné, le parent du commit et les chemins indexés après intégration des livrables.
