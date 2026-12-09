# Reconstitution du site existant · Saint-François

## Scènes et périmètre

Le fichier de travail s’ouvre sur **Site existant | Rendu réel**. La scène **Site existant | Saint-François** regroupe la reconstruction documentaire décrite ici. **Saloon | Façade d’après photo** se sélectionne en haut de Blender. Les aménagements proposés et leur parcours de visite sont dans **Saint-François | V0 de travail**.

### Rendu réel

Cette scène réutilise les coordonnées, la géométrie et les dimensions de **Site existant | Low poly**. Les UV projettent l’orthophoto IGN sur le terrain, les voies, les couvertures et le sable. Les feuillages conservent leurs volumes LiDAR interprétés, avec des normales lissées, une teinte lue à la verticale des couronnes et une projection photo sur les cimes. Le grain du sable, les enduits des murs, le relief de l’écorce et la lumière sont des traitements de rendu. Les vues de la carrière et des abords sont calculées dans Cycles sur deux cœurs.

### Variante low poly

La scène stylisée reprend le repère du site. Le sol compte **9 424 triangles** calés sur le LiDAR, à des pas de 5 et 10 m. Les 77 bâtiments BD TOPO sont présents, dont 12 emprises arrêtées au bord du cadre. Une toiture lue sur l’orthophoto possède sa propre collection. Les 545 couronnes sont des volumes d’interprétation du sursol LiDAR recoupé avec l’orthophoto et les zones arborées.

Les surfaces de sable s’appuient sur les mêmes contours de carrière et de rond et sur six teintes mates. La scène Saloon low poly reprend les éléments visibles de la façade, avec 2 154 triangles pour le bâtiment. Sa position sur le site reste à relever.

Le site et ses abords couvrent 460 × 570 m en EPSG:32620. L’origine locale correspond à E 684270 / N 1800740. La collection **Cadastre indicatif** contient les contours AI 460 et AI 459 et peut être affichée dans l’Outliner. La contenance de la parcelle AI 460 est de 54 150 m². L’emprise réellement utilisée par l’exploitation reste à confirmer. [Cadastre IGN · AI 460](https://apicarto.ign.fr/api/cadastre/parcelle?code_insee=97125&section=AI&numero=0460)

| Élément | Provenance et modélisation | Limite de fidélité |
|---|---|---|
| Sol | 263 231 points LiDAR HD IGN au pas de 1 m. Tous les sommets du terrain ont été comparés à la grille. Les points intérieurs à AI 460 vont de 39,30 à 45,83 m. | Vérifier les seuils, fossés, plateformes et petites irrégularités à l’échelle du chantier. |
| Bâtiments | 65 emprises BD TOPO entières dans le cadre. Un contour de toiture supplémentaire est visible sur l’orthophoto et figure dans la collection à identifier. 61 toits utilisent les mesures de sursol filtrées dans leur emprise, les autres des hauteurs d’extrusion documentées sur l’objet. | Relever les façades, ouvertures, pentes non résolues, matériaux et usages. Les emprises coupées au bord du cadre restent dans les données sources. |
| Grande carrière | Contour visible d’environ 4 463 m², drapé sur le terrain et texturé par l’orthophoto. La fiche Data ES E001I971250007 déclare 100 × 50 m, 5 000 m² et un sol en sable. | Lever le périmètre complet, la limite intérieure visible, les entrées, les lisses et la position des éclairages. |
| Rond de longe | Contour visible de diamètre voisin de 20 m. La fiche Data ES E002I971250007 déclare 314 m². Sa coordonnée déclarée est décalée d’environ 20 m par rapport au centre visible. | Confirmer sur place le repère du rond, la hauteur, la matière de la clôture et son ouverture. |
| Chemin de la Princesse et accès | Axes de la BD TOPO et chemin central visible sur l’orthophoto. La jonction ouest de l’accès empierré se lit dans les deux sources. | Vérifier les largeurs utiles, les portails et le droit d’usage des accès. |
| Végétation | Sursol LiDAR recoupé avec l’orthophoto et les zones arborées BD TOPO. Les tops de canopée sont reliés en maillage, avec bords arrondis et troncs indicatifs. | Relever les espèces, les pieds des arbres et les changements depuis les acquisitions. |
| Saloon | 330 éléments éditables reconstruits d’après la photo du 6 décembre 2026. Enseigne, porche, lisses, marches, bardage et mobilier visible. La photo est incorporée. | Identifier le bâtiment sur le plan, relever l’orientation et une largeur mesurée, photographier les côtés et l’arrière. |

Sources · [IGN LiDAR HD terrain](https://www.data.gouv.fr/datasets/mnt-lidar-hd) · [IGN LiDAR HD surface](https://www.data.gouv.fr/datasets/mns-lidar-hd) · [IGN LiDAR HD hauteur hors sol](https://www.data.gouv.fr/datasets/mnh-lidar-hd) · [Data ES · installation I971250007](https://equipements.sports.gouv.fr/api/explore/v2.1/catalog/datasets/data-es/records?where=inst_numero%3D%22I971250007%22) · [Photos d’activité auprès de la carrière](https://www.petitfute.com/v36597-saint-francois-97118/c1171-sports-loisirs/c1253-loisirs-et-sports-individuels/c289-randonnee-a-cheval-en-ane/2182411-karukera-horses.html)

## Modules terrain et contrôle

Le profil Blender 5.3 contient **TerraScape** pour le terrain procédural et **Down to Earth** pour plaquer des objets sur une surface. Le banc de rendu 5.2.3 tourne en console masquée. L’import métrique du raster LiDAR repose sur les outils natifs de Blender et conserve les coordonnées et altitudes de la grille.

La réouverture et les contrôles ont vérifié le calage, les 65 empreintes, les sommets des deux contours équestres, la canopée, l’empreinte de la photo Saloon incorporée et l’accès à l’ancien scénario. La planche de captures associe les vues du site géoréférencé au rendu de façade.

## Repères à capter sur place

1. Une vidéo continue de l’entrée au rond et à la carrière, avec un arrêt aux angles et portails visibles.
2. Le Saloon géolocalisé sur la carte, ses quatre faces et une dimension d’échelle comme la largeur de la travée d’entrée.
3. Les longueurs et largeurs utiles de la carrière et du rond, les entrées, les clôtures, les mâts et les seuils.
4. Les boxes, les espaces sous toiture, les usages des bâtiments et les parcelles réellement utilisées.
