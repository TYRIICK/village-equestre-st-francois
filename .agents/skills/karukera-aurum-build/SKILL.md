---
name: karukera-aurum-build
description: Reconstruire et contrôler les animations et la visite AURUM de Karukera Horses, y compris les ressources IGN locales et les modèles incorporés.
---

# Reconstruire AURUM

Partir du module `app/aurum/VISITE_INTERACTIVE/` et de `scripts/reconstruire-aurum.py`. Le constructeur installe les versions du verrou npm dans un espace temporaire du projet avec les scripts de paquets désactivés. Il prépare les résultats avant de remplacer les fichiers dans `.local/aurum/`. Identifier Node, Python et npm, puis vérifier les objets Git des sources dans les dépôts locaux.

- L’accueil se reconstruit avec `python scripts/reconstruire-aurum.py`. Cette commande produit `front-titres.js` indépendamment du terrain.
- L’étude utilise `python scripts/reconstruire-aurum.py --etude --depot-sources <depot-IGN> --depot-sources <depot-navigation>`. Le commit `f57770ea14aaa5a7417432a0b9221e8654823ddd` fournit six fichiers IGN. Le commit `c7f7dd7df255c4d638f35acf51eff20f3fc7e24f` fournit notamment le modèle détaillé, les modules de géométrie et les aperçus. Les répertoires peuvent désigner le même dépôt. Une copie existante des six références s’indique par `VISITE_IGN_DIR` et doit correspondre aux blobs Git.
- Sur un poste avec Node intégré à Codex, `--npm <chemin-vers-npm-cli.js>` accepte une installation locale indépendante. Après une première installation, utiliser `NPM_CONFIG_CACHE` et `--hors-ligne` pour répéter la construction sur une copie fraîche.
- Vérifier les ressources avec `python scripts/recette-aurum-rendu.py .local/aurum`, puis charger la route locale et jouer `scripts/recette-visite-navigateur.py --rendu-aurum .local/aurum` avec le Chrome et les dépendances Python de la recette. Lancer aussi le cas du profil fictif.

Pour une évolution de terrain, examiner l’image dans le GLB, les sources et la licence de la scène, le CRS, l’origine, la longueur de grille et le SHA-256 du maillage. Dans la référence auditée le GLB contient intégralement l’orthophoto. Garder les modèles, les aperçus géographiques et leurs HTML dans les répertoires locaux prévus. La mention d’une licence IGN concerne les couches identifiées.

Une recette de reconstruction compare les cinq fichiers générés entre deux constructions. Sur une copie à part, fournir un répertoire IGN vide, puis une image volontairement altérée. La construction de l’étude doit signaler le fichier et conserver les résultats précédents. Les titres doivent encore se reconstruire. Pour récupérer, reprendre la référence épinglée et vérifier les empreintes avant un nouvel essai. Les seuils de fluidité doivent être évalués sur le matériel annoncé.
