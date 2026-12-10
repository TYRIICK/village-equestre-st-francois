# Visite du village équestre · Fusion test 1

## Deux parcours validés le 8 décembre 2026

Depuis la vitrine, **Découvrir la visite interactive** ouvre la maquette fictive en lecture seule. Depuis **Administration → Vue du haras → Ouvrir la visite du village fictif**, le super-administrateur peut également utiliser le suivi de la maquette. La visite publique ne charge aucun module de suivi, même si le navigateur a déjà une session administrateur.

| Entrée | Destination | Données |
|---|---|---|
| Vitrine, rubrique « Préparer votre venue » | `/visite-village` | Présentation du terrain fictif et de ses scénarios. |
| Vue du haras | `/admin/visite-village` | Même terrain, avec des observations de démonstration conservées dans le navigateur. Le lien de retour conserve la zone d’origine. |

## Audits des branches sources

**V.DK** au commit `1d7ba00`. L’accueil, le catalogue et les demandes ont une entrée PHP. Le récapitulatif temporaire laisse la réservation à confirmer. Montures, coordination et plan utilisent la base SQLite locale. Le plan conserve ses lieux sans contour et son JPEG privé. Le planning et la caisse restent simulés. Le routeur contrôle les méthodes HTTP, le rôle et la boucle locale. Sources : [mémoire de reprise](reprise-v1.md), [modèle métier](06-modele-donnees-et-regles-systeme.md), [arbitrages](07-incoherences-et-arbitrages.md), [coordination](14-coordination.md) et [vue du haras](15-vue-du-haras.md).

**AURUM** au commit `f57770e`. La visite originale propose plan, maquette 3D, marche au sol, couches géographiques et scénarios V0 à V3. Les fiches de travaux se conservent dans le navigateur et s’échangent par JSON. Le HTML autonome de 14 684 043 octets embarque l’orthophoto, la façade et le modèle détaillé. Les fichiers sources, les maquettes Blender et les relevés restent disponibles dans la [branche AURUM au commit audité](https://github.com/TYRIICK/village-equestre-st-francois/tree/f57770ea14aaa5a7417432a0b9221e8654823ddd).

Les branches ont des historiques indépendants. Une simulation avec `git merge-tree` a identifié un conflit sur `.gitignore`. Une fusion avec les deux historiques ferait entrer les images et données réelles dans l’historique de la branche dédiée. La branche de test part donc de V.DK et adapte les fonctions de visite et de suivi d’AURUM à des données fictives. Les lieux de la maquette sont indépendants des coordonnées du JPEG, des occupations et des fiches SQLite. Le registre conserve ses règles et ses identifiants.

## Démarrer en parallèle

Depuis une copie dédiée de `fusion-test-1`, utiliser le lanceur PowerShell existant. La première commande crée le compte local de cette copie et affiche ses identifiants. La seconde démarre le serveur sur la boucle locale à un port distinct du port 8081 usuel.

```powershell
.\demarrer-local.ps1 -Action CreateAdmin
.\demarrer-local.ps1 -Port 8082
```

Ouvrir [la vitrine de test](http://127.0.0.1:8082/client-vitrine.html) ou [la Vue du haras de test](http://127.0.0.1:8082/admin/vue-haras). Pour utiliser simultanément les deux administrations sur le même poste, employer des profils de navigateur distincts car les cookies HTTP du même hôte sont partagés entre les ports. Chaque copie conserve sa propre base dans `.local/`.

La visite géographique intégrale du commit source peut être consultée séparément et hors ligne. Pour en extraire une copie de travail, utiliser depuis la racine du dépôt les commandes ci-dessous. Le fichier produit reste dans le répertoire local ignoré. Ouvrir le HTML après décompression pour retrouver le parcours original, y compris les ressources incorporées.

```powershell
git fetch origin AURUM
New-Item -ItemType Directory -Force .local | Out-Null
git archive --format=zip --output=.local/visite-aurum-f57770e.zip f57770ea14aaa5a7417432a0b9221e8654823ddd VISITE_INTERACTIVE/Visite_Village_Equestre.html
```

Les contrôles exécutés sur cette intégration sont consignés dans [la mémoire de reprise](reprise-v1.md#fusion-test-1).

## Rejouer les contrôles de la visite

Avec Python et le PHP local configuré comme dans [la recette V1](11-testing.md), lancer les deux scripts depuis la racine de la branche. Le second réutilise les dépendances Python de la recette Chromium. Son option facultative `--axe` accepte le chemin local vers `axe.min.js`.

```powershell
python scripts/recette-visite-village.py
python scripts/recette-visite-navigateur.py --chrome "C:/Program Files/Google/Chrome/Application/chrome.exe"
```

Le format d’échange du suivi porte sur les trois lieux fictifs et leurs quatre versions. Les fichiers d’annotations géographiques de la visite AURUM complète se rouvrent dans la visite d’origine. Un import de la maquette fictive met à jour les couples lieu/version qu’il contient. Les autres fiches restent accessibles.
