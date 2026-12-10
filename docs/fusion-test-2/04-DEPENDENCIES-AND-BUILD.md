# Dépendances et reconstruction AURUM

## Utiliser le constructeur

La démo ordinaire présente la visite fictive. L’animation de l’accueil se reconstruit indépendamment du modèle géographique. Depuis la racine du projet, exécuter `python scripts/reconstruire-aurum.py`. Le résultat se trouve dans `.local/aurum/front-titres.js`.

Pour la copie d’étude locale, le constructeur lit deux références Git immuables. La référence IGN est `f57770ea14aaa5a7417432a0b9221e8654823ddd` et la référence navigation est `c7f7dd7df255c4d638f35acf51eff20f3fc7e24f`. Si ces objets se trouvent dans des dépôts différents, passer les deux chemins. Un répertoire IGN déjà préparé peut être indiqué avec `VISITE_IGN_DIR` ; ses six blobs seront vérifiés.

```powershell
python scripts/reconstruire-aurum.py --etude --depot-sources "<dépôt IGN>" --depot-sources "<dépôt navigation>"
python scripts/recette-aurum-rendu.py .local/aurum
```

Le script accepte aussi `--npm <npm-cli.js>`. Avec Python et npm disponibles dans le PATH, le point d’entrée historique `npm run build` dans le module reconstruit l’étude avec les mêmes contrôles. Les arguments suivent `--` dans npm. L’option `--hors-ligne` nécessite que les archives correspondant au verrou aient été téléchargées dans le cache npm. `NPM_CONFIG_CACHE` permet d’en choisir le répertoire. Les fichiers sont préparés dans un répertoire temporaire local avant leur installation. Le serveur lit les produits détaillés uniquement dans le profil d’étude local avec `KARUKERA_AURUM_LOCAL_DEMO=1`. [Constructeur](../../scripts/reconstruire-aurum.py) · [Contrôle des produits](../../scripts/recette-aurum-rendu.py)

## Configuration vérifiée le 9 décembre 2026

| Composant | Version et rôle |
|---|---|
| Node.js et npm | 24.22.3 et 11.6.2 sur Windows 11 |
| esbuild | 0.28.2, binaire natif win32-x64 de même version |
| Three.js | 0.187.0, moteur de la visite chargé sur sa route |
| GSAP | 3.15.1, y compris ScrollTrigger et SplitText |
| @fontsource/dm-sans et @fontsource/lora | 5.3.1 pour chaque famille |
| PHP | 8.4.28 CLI avec PDO SQLite pour les contrôles HTTP |

Le fichier `package-lock.json` v3 verrouille les dépendances directes, les binaires optionnels et leurs intégrités. SHA-256 du verrou vérifié : `3a5003225db0dc85ea72879c590958375d7714fb8a5f0638c1dd4a865ae95890`. Le constructeur lance `npm ci --ignore-scripts`. Six paquets sont installés sur Windows x64 ; le binaire esbuild fonctionne avec les scripts tiers désactivés. Le registre npm a retourné zéro avis de sécurité lors de l’audit de ce verrou. [Manifeste](../../app/aurum/VISITE_INTERACTIVE/package.json) · [Verrou npm](../../app/aurum/VISITE_INTERACTIVE/package-lock.json)

## Provenance et droits

Les six blobs IGN totalisent 2 157 822 octets. L’extraction vérifie les identifiants Git du JPEG, du calage, du tracé, des bâtiments, des couronnes et des hauteurs LiDAR. La grille, le terrain et les tracés partagent le repère EPSG:32620. Le GLB détaillé incorpore intégralement l’orthophoto, y compris quand le JPEG est retiré du dossier source. Le constructeur matérialise les ressources spécifiques au site, la géométrie des bâtiments, les modules de relevé, la façade et les aperçus dans les emplacements ignorés.

Les produits RGE et LiDAR HD de l’IGN sont documentés sous Licence Ouverte 2.0. Les pages de l’étude mentionnent IGN et Data ES. Le guide de la branche attribue les textures Dense Sand à Dimitrios Savva sous CC0. Les notices OFL des polices figurent dans les rendus. Le verrou indique la licence MIT pour Three.js et esbuild et la licence standard de GSAP. Aucune autorisation de diffusion de l’ensemble de la maquette et de la façade du haras n’a été identifiée dans les sources examinées. La publication commerciale reste soumise à la décision du haras. [RGE](https://www.data.gouv.fr/datasets/referentiel-a-grande-echelle-rge) · [LiDAR HD](https://www.data.gouv.fr/datasets/nuages-de-points-lidar-hd) · [Conditions Géoplateforme](https://cartes.gouv.fr/cgu/) · [Dense Sand](https://polyhaven.com/a/dense_sand) · [Licence GSAP](https://gsap.com/standard-license/)

## Résultats

Deux installations hors ligne dans des espaces neufs ont reproduit chacun des cinq fichiers octet pour octet. Le constructeur a aussi réussi via `npm run build`. En présence d’un JPEG absent ou altéré dans la copie fournie, l’étude échoue avant de remplacer les produits antérieurs. Les titres se reconstruisent dans les deux cas, indépendamment du terrain.

| Produit | Octets | SHA-256 |
|---|---:|---|
| front-titres.js | 120 161 | `b631f301e285a2c2351e752256721971c2a4dc2ff400c1c86a45b2630c9b0879` |
| visite-public.html | 14 526 045 | `4a1229631ef3f3f9c3463786ecb06f8b6f490cc39e4ce6b376c030f0346119d0` |
| visite.html | 14 689 015 | `70683fe46f26136a4952e50bce1e81bcc4865c91ad19a0751b6b8354077d9637` |
| visite-relief-600.webp | 23 960 | `d8495745f7b822e9eb6f7227bd78191daef1e64f43b66dcecab1ce4c1200b29c` |
| visite-relief.webp | 62 834 | `d02416cd3bfba6e87b736c793a20c2c89d23ce61ad3d818f172d4a8f1c1f88e6` |

Le contrôle des HTML décode les ressources avec validation base64 et compare la texture du GLB au JPEG du plan. La recette Chromium a exercé 26 contrôles sur la visite fictive et 18 sur l’étude compilée avec les modes aérien, sol et plan. Un favicon absent du gabarit interne a été corrigé puis vérifié. Sur GPU logiciel SwiftShader et à 1024 × 768, une mesure de rotation par version donne 7,71 images/s pour la référence et 8,28 pour le candidat. Le tas JavaScript utilisé après rotation est respectivement de 28,98 et 21,17 Mio. Ces valeurs couvrent une recette locale ; la cadence sur GPU physique et la mémoire GPU restent à mesurer. Le plan tactile 390 × 844 conserve la navigation au clavier sans WebGL. Sans JavaScript, l’illustration et le lien de retour restent utilisables. [Recette de la visite](../../scripts/recette-visite-navigateur.py)
