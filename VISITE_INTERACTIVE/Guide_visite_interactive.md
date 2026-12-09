# Visite interactive du Village équestre de Saint-François

1. Ouvrir [Visite_Village_Equestre.html](Visite_Village_Equestre.html) dans un navigateur. Le fichier contient le modèle, le plan et les textures et fonctionne hors ligne.
2. Cliquer sur **Visite guidée**, puis utiliser **Suivant** ou choisir une étape dans la liste. Les étapes donnent le repère, les pages du dossier et les mesures à vérifier.
3. Passer de la **3D** aérienne à **Au sol** pour voir les étapes à hauteur de visiteur, ou à **Plan** pour lire l’orthophoto verticale. Ouvrir **Options de la carte** pour régler le contour AI 460, les repères, les implantations et les animations. En 3D, les bâtiments et la végétation peuvent aussi être masqués pour dégager le terrain.
4. Sélectionner **V0 · Terrain actuel**, **V1 · Premiers travaux**, **V2 · Travaux suivants** ou **V3 · Évolutions futures**. Un repère de suivi est visible à partir de la version qui lui est attribuée. Le dossier 2027–2029 et ses hypothèses chiffrées restent consultables sous le suivi.

Le bouton **Menu** reste accessible en haut de la page. Il ouvre directement la carte, le mode marche, les six couches, le suivi, les activités, le dossier et les sources. **Activités** affiche les fiches de ce type dans la version sélectionnée. Utiliser **Tab**, les flèches du clavier ou **Échap** pour parcourir ou fermer le menu.

Dans une vue 3D, cliquer sur un bâtiment, sur le bassin ou sur une surface de sursol affichée ouvre la fiche correspondante dans le panneau. Le cadrage reste sur le point observé. Sur mobile, le bouton **Fiche** mène au panneau.

Dans **Suivi de la fiche**, choisir un statut pour l’enregistrer immédiatement. Saisir une observation dans **Note de suivi** et cliquer sur **Enregistrer la note**. La version d’enregistrement figure dans la fiche. Une version suivante reprend le dernier état disponible et conserve ses propres modifications dès la première saisie. **Voir dans le suivi** retrouve cette fiche sous **Fiches du site**. **Ouvrir la fiche** ramène à l’élément sur la carte.

Sous les couches, **Statuts du site** affiche les fiches de la version active. Les emprises du plan et les contours 3D suivent la même légende. L’ocre indique **À faire**, le bleu **En cours**, le violet **Validé** et le vert **Terminé**. Cliquer sur un statut filtre les couleurs et les repères. **Tous** les réaffiche et les repères ouvrent leurs fiches au clic. Les fiches sans suivi gardent leur apparence habituelle. Pour une visite sans repères de suivi, décocher **Statuts du site** dans **Options**.

## Choisir une couche de la carte

- **Visite** affiche l’orthophoto ou la maquette avec le parcours guidé. Les vues **3D**, **Au sol** et **Plan** sont accessibles depuis les couches de la carte.
- **Circulations** distingue la route, l’accès empierré et l’allée centrale. Le Chemin de la Princesse est nommé sur le plan. La BD TOPO indique une chaussée de 5 m à double sens sur les tronçons affichés. Les flèches représentent quatre trajets d’étude. En vert-bleu, l’aller de l’arrivée **2** vers l’entrée **3** et son retour. En ocre, la liaison équestre vers les abords du rond. En rouge, l’approche secours par le sud jusqu’à l’arrivée. Utiliser **Public**, **Chevaux**, **Secours** ou **Voies seules** pour isoler les tracés. Les longueurs affichées se mesurent le long des axes du plan. [Sources des voies et tracés](reseauSite.js)
- **Bâtiments** couvre les emprises IGN et les toitures étudiées. Choisir une emprise ou une fiche pour la recadrer, lire l’emprise au sol en m² et l’inspecter en **3D** ou **Au sol**. Les rives, les jonctions de pans et les soubassements des quatre volumes repris améliorent la lecture des silhouettes. Leurs finitions restent indicatives et les ouvertures sont à relever.
- **Structures** recense les éléments visibles au-delà des bâtiments. Les surfaces bleues correspondent à des équipements ou éléments repérés, les formes vertes au sol LiDAR et les formes ocres au sursol à identifier. Les indices en tirets demandent un relevé de terrain. En 3D, le plan d’eau et ses bords sont matérialisés avec une cote de présentation. Les surfaces ocres suivent les échantillons de hauteur IGN. La nature, les côtés et les usages de ces structures restent à confirmer. [Inventaire et coordonnées](inventaireStructures.js)
- **Relief** affiche les courbes de niveau tous les 0,5 m. Choisir un profil pour lire la coupe et ouvrir sa vue **Au sol**. Au départ du profil du chemin central, l’indicateur affiche la pente dans le sens du regard sur les cinq mètres suivants. Le trait d’une coupe représente une mesure en plan.
- **Zones** situe la carrière, le rond, le secteur piscine et les parcelles. Les fiches indiquent la provenance des surfaces, qu’elles viennent du tracé visible, de Data ES ou du cadastre.

Les parcours proposés demandent un relevé des portails, du cheminement protégé du public, de la séparation avec les chevaux et du gabarit d’accès secours. L’échelle dans les vues Plan permet d’estimer une distance à l’écran et suit le zoom.

## Examiner la carte à 360°

- En **3D**, glisser pour tourner autour du secteur. Dans le menu **360°**, choisir l’une des huit directions, régler l’inclinaison ou choisir la vue verticale au centre du pavé. **Tour complet** fait un tour de la maquette et s’interrompt à la demande.
- En **Au sol**, glisser pour regarder tout autour à 1,65 m au-dessus du terrain. Activer **Marcher** pour prendre la main au clavier. **↑** avance, **↓** recule, **←** et **→** font un pas de côté. **ZQSD**, **WASD** et le pavé à l’écran permettent les mêmes déplacements. La marche suit le relief et s’arrête aux murs et aux clôtures modélisés. **Échap** quitte la marche. Les flèches orientent la vue quand la marche est inactive. Les touches + et − règlent le zoom.
- Dans **Secteur à examiner**, choisir la carrière, le rond de longe, l’accès ouest ou l’un des bâtiments repérés. Le menu recadre le secteur dans la vue active. Choisir **Repère de la visite** pour revenir à l’étape en cours.

Le terrain 3D suit le LiDAR HD IGN avec un maillage de 2 m sur 460 × 570 m. L’orthophoto IGN est conservée à son calage d’origine. En vue rapprochée, les enduits et les rives du bâti se précisent et jusqu’à 24 arbres proches affichent des branches, du feuillage et de l’écorce détaillés. Le grain du sable repose sur un matériau photographique de référence. Les finitions et les volumes au sol restent indicatifs. Le plan interactif prend le relais lorsque WebGL est désactivé. [Dense Sand, Dimitrios Savva, Poly Haven, CC0](https://polyhaven.com/a/dense_sand)

L’arrivée reste au **point 2**. Le **point 3** indique l’entrée publique suivante, côté piscine. Le repère **Scène · provisoire** est placé derrière le bâtiment associé à la piscine selon l’indication reçue. Le portail, le cheminement et les contours de la scène seront à préciser avec les photos terrain. La façade du Saloon est documentée séparément et son emplacement reste à relever.

La galerie Karukera Horses du Petit Futé apporte deux vues utiles. La première montre le sable clair et les lisses de la carrière. La seconde montre un long toit rouge, des travées ouvertes et un auvent sur poteaux. Le raccord des façades à chaque emprise reste à vérifier avec des prises de vue du site. [Vue de la carrière](https://petitfute.twic.pics/medias/professionnel/2182411/premium/900_600/68b59754a4294.png?pf=v2&twic=v1%2Fresize%3D900) · [Vue des bâtiments en arrière-plan](https://petitfute.twic.pics/medias/professionnel/2182411/premium/900_600/68b5975f87466.png?pf=v2&twic=v1%2Fresize%3D900)

La passe de géométrie simplifiée distingue quatre toitures du noyau. Le bâtiment de la piscine présente des croupes asymétriques, le long bâtiment de l’arrivée deux pans faibles, le toit rouge à l’est du rond deux pans plus nets, et la couverture claire entre le rond et la carrière une pente légère. Ces formes sont interprétées à partir des emprises et du profil altimétrique IGN. [Données de la passe bâti](formesBatiments.data.json)

## Dessiner une décision et suivre ses travaux

1. Dans **Suivi des travaux**, choisir la version, le type et la forme, puis **Dessiner sur le plan**. Cliquer pour poser un point ou une croix, glisser pour un cercle, ou poser les sommets d’un trait ou d’un polygone. Valider le tracé pour ouvrir sa fiche.
2. Donner un intitulé et choisir **À faire**, **En cours**, **Validé** ou **Terminé**. Les cercles et polygones indiquent la surface horizontale en m². Le filtre **Activité** regroupe les espaces que l’on veut affecter à un usage.
3. En **V1–V3**, une surface d’aménagement ou d’activité avec une hauteur s’affiche en 3D. Le volume est plein au statut **Terminé**. Un cercle ou un polygone de retrait terminé masque le bâti et la végétation 3D situés dans le périmètre. L’orthophoto reste le fond historique.
4. Les fiches se sauvegardent dans le navigateur et se mettent à jour entre les onglets du même fichier. Utiliser **Exporter JSON** pour garder une copie ou **Importer JSON** pour fusionner des fiches reçues.

## Éditer les scénarios dans Blender

Ouvrir la [copie Blender de la visite](Village_equestre_Saint_Francois_Scenarios_Visite.blend) dans Blender 5.2 ou ultérieur. La scène **Saint-François | Scénarios 2027–2029** s’ouvre sur **V0 · Terrain actuel**. Le menu des calques de vue propose les quatre états cumulatifs. Le site de référence est verrouillé à la sélection dans cette scène. Les repères et les implantations des scénarios sont éditables dans leurs collections.

La collection **Repères publics · à relever** indique l’arrivée **2**, l’entrée publique **3**, la piscine **P**, son bâtiment **B** et la scène provisoire **S**. L’entrée et la scène sont signalées en orange dans le [rendu aérien Blender](Apercu_Blender_Repere_Piscine.png). Les dimensions sont en mètres et les repères sont calés dans le même système de coordonnées que le plan.

La [maquette Blender V0](../V0_BLENDER/Village_equestre_Saint_Francois_V0.blend) contient les scènes de référence. Les tracés de chantier, les statuts et les finitions rapprochées se consultent dans le fichier HTML. Les repères publics et les emprises du dossier sont partagés via `parcours.js` et le [script Blender](construire_scenarios_blender.py). Depuis ce dossier, `npm install` puis `npm run build` reconstruisent la page avec les données et le modèle fournis.

GSAP anime les transitions, le graphique et les effets de texte adaptés de Magic UI. Le réglage système de réduction du mouvement s’applique dès l’ouverture. [GSAP SplitText](https://gsap.com/docs/v3/Plugins/SplitText/) · [Text Animate](https://v3.magicui.design/docs/components/text-animate) · [Number Ticker](https://v3.magicui.design/docs/components/number-ticker)
