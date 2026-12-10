# Carnet, navigation et performances

La comparaison sur Windows utilise le même Chrome 159, les mêmes ressources d’étude et la même préférence de mouvement réduit pour les captures. Sur l’accueil, les activités et le plan, les six captures à 390 et 1440 pixels sont identiques pixel par pixel à celles du commit AURUM. Les tests de mouvement ont été effectués séparément. Au défilement, l’emblème quitte le centre du prologue et rejoint la navigation. L’animation de l’accueil fonctionne avec les titres compilés seuls.

| Vérification | Résultat |
|---|---|
| Largeurs | 49 vues dans Chrome et 49 dans Edge, sept routes à 320, 390, 768, 834, 1024, 1440 et 1920 pixels. Aucun débordement horizontal ni erreur console sur ces visites. |
| Navigation publique | 158 contrôles Chromium. Aller-retour de cinq offres au clavier ou au toucher émulé, avec et sans scripts applicatifs. Le produit, le filtre et l’ancre de retour sont conservés. |
| Accessibilité | Neuf états axe sans violation signalée. Le contraste minimal mesuré du dégradé de l’accueil est de 6,65:1. Certaines superpositions de texte et d’image restent signalées pour vérification manuelle. |
| Administration | Douze états du menu avec trois rôles, à 390 et 1440 pixels, avec les scripts disponibles ou bloqués. Le focus et les raccourcis restent utilisables. |
| Carte détaillée | Rotation, vue au sol, plan au clavier, retour contextuel, illustration sans JavaScript et plan sans WebGL. Sur SwiftShader, 8,28 images/s et 21,17 Mio de tas JavaScript en étude, contre 7,71 images/s et 28,98 Mio pour la source. Une mesure par version. |

Deux défauts du front ont été corrigés. Les liens du pied de page de l’accueil avaient un texte sombre sur fond sombre. Le fil d’Ariane du catalogue filtré se retrouvait partiellement sous l’en-tête fixe après l’ouverture de l’ancre. Le contraste a été rétabli avec les couleurs du carnet. La marge de défilement laisse désormais au lien Accueil une cible de 44,6 × 44 pixels, entièrement visible. Le test tactile attend la stabilisation de la cible après la navigation avant de déclencher un vrai événement de pointage.

## Firefox et WebKit

Firefox 153.0 et WebKit 26.5 pour Windows, exécutés par Playwright 1.62.1 sur la copie d’étude du port 8085, ont chacun affiché six pages à 320, 390, 768, 834, 1024, 1440 et 1920 pixels. Les 84 combinaisons portaient sur l’accueil, les activités, la rencontre, le plan, les groupes et la préparation de réservation. Les titres étaient visibles à chaque largeur ; les mesures n’ont détecté aucun débordement horizontal.

Les deux moteurs ont animé l’emblème au défilement et respecté le réglage de mouvement réduit. Le menu mobile s’ouvre au clavier, le catalogue est accessible et le retour arrière rejoint l’accueil. Depuis Plan et accès, le modèle détaillé atteint l’état prêt ; le plan se déplace avec la flèche droite, puis le lien contextuel ramène à la page d’origine. Avec JavaScript désactivé, le navigateur charge l’illustration statique et conserve ce retour. Ces parcours n’ont produit aucune exception JavaScript, erreur console, erreur HTTP ou requête externe observée. La recette porte sur les moteurs Windows avec viewport émulé.

Dans les preuves locales, `firefox-recette.json` et `webkit-recette.json` donnent les résultats. Les quatre captures nommées `firefox-390-accueil.jpg`, `firefox-390-plan.jpg`, `webkit-390-accueil.jpg` et `webkit-390-plan.jpg` conservent les écrans mobiles.

## Comparaison de laboratoire

Profil 390 × 844, DPR 1, processeur ralenti quatre fois, latence 40 ms et réception 1,6 Mbit/s, cache froid. Valeurs médianes de trois essais sur ce poste. Les mesures de la source artistique et du candidat incluent le bundle des titres.

| Page | LCP DK | LCP AURUM | LCP candidat | Octets candidat | Requêtes candidat |
|---|---:|---:|---:|---:|---:|
| Accueil | 860 ms | 1 384 ms | 1 488 ms | 769 553 | 18 |
| Fiche activité | 860 ms | 1 264 ms | 1 304 ms | 598 965 | 17 |
| Projet familial | 572 ms | 1 524 ms | 1 456 ms | 427 862 | 17 |
| Projet de groupe | 564 ms | 1 584 ms | 1 556 ms | 438 046 | 17 |

Le CLS médian du candidat vaut zéro sur ces quatre pages. Le temps entre requête et premier octet est d’environ 40 ms avec la latence émulée. Le cumul des durées des requêtes script sur l’accueil est de 5,26 s, certaines requêtes s’exécutant en parallèle. Three.js et le modèle détaillé se chargent à l’ouverture de l’étude. Le LCP de l’accueil est supérieur de 628 ms au DK initial. La recette ne mesure pas l’INP d’utilisateurs réels, la consommation GPU ni la fluidité sur téléphone physique.

Les preuves locales se trouvent dans `.local/fusion2-preuves/` du dossier principal. Les fichiers `comparaison-390-accueil.jpg`, `comparaison-1440-accueil.jpg`, `ecarts-captures.json`, `mesures-aurum.json` et `mesures-candidat.json` permettent de revoir les images et les répétitions. Les mesures DK sont dans `.local/fusion2-baseline/avant/mesures.json`.
