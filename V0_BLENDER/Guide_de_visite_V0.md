# Village équestre de Saint-François

## Guide de visite · V0 · 7 décembre 2026

Ouvrir `Village_equestre_Saint_Francois_V0.blend` dans Blender 5.2 ou ultérieur. Le fichier s’ouvre sur **Site existant | Rendu réel**. Les deux caméras montrent la carrière et le rond, puis l’ensemble du village. Le terrain, les toits et le sable affichent l’orthophoto IGN. Les matériaux et l’éclairage se règlent dans cette scène.

La scène **Site existant | Low poly** conserve l’aspect facetté de la variante géométrique. Les arbres, le bâti et le sable se modifient dans leurs collections. La façade stylisée a sa scène **Saloon | Façade low poly**.

La scène **Site existant | Saint-François** présente la version documentaire, avec trois caméras pour l’ensemble, le noyau équestre et une vue basse de la carrière. La scène **Saloon | Façade d’après photo** présente la façade détaillée. Les sources et les cotes à lever figurent dans [Reconstitution du site existant](Reconstitution_site_existant.md).

La scène **Cadre 3D | Village et abords** reste disponible pour la lecture du cadastre. Les volumes dont le centre tombe dans AI 460 sont en turquoise. Le bâti voisin est en ivoire.

Pour retrouver l’implantation proposée et sa visite, choisir la scène **Saint-François | V0 de travail**. Pour un plan vertical, sélectionner **Vue en plan | orthographique** dans **30 Caméras et parcours**, puis utiliser `Ctrl` + `Pavé numérique 0` pour activer la caméra. `Pavé numérique 0` permet d’entrer ou de sortir de la vue caméra.

Le sélecteur de scène en haut de Blender permet de passer à **Référence IGN | AI 460 et AI 459**. Utiliser **F12** pour voir l’orthophoto avec les contours. Cette scène est calée en EPSG:32620 et son fond et ses contours sont verrouillés. La carte **Carte_reference_IGN_V0.png** permet une lecture directe. La scène de travail reste en repère local jusqu’au relevé des bâtiments, des portails et des zones.

Choisir **Relief IGN | MNT de repérage** pour voir l’orthophoto plaquée sur le terrain, en vue oblique et à échelle verticale réelle. Le maillage suit 2 726 altitudes RGE ALTI® sur une grille de 10 m. Le fichier **Vue_relief_IGN_V0.png** permet de consulter cette vue directement. Les cotes d’un seuil, d’un fossé ou d’une rampe restent à lever sur place.

### Visite au sol

Choisir **Visite au sol | 1,65 m** comme caméra active et lire la timeline avec **Espace**. Le parcours de 480 images à 24 i/s dure 20 secondes. Cliquer sur un repère de la timeline pour aller directement à l’étape.

| Image | Étape | Observation à faire pendant le repérage |
|---:|---|---|
| 1 | Arrivée / parking | Identifier le portail piéton réel et suivre le trajet depuis le stationnement, de jour puis de nuit. |
| 100 | Accueil | Repérer la file, la visibilité des sorties et l’endroit où les piétons pourraient rencontrer un véhicule. |
| 240 | Vers le Saloon | Comparer la façade avec la photo intégrée. Mesurer porche, marches, seuil et continuité du chemin. |
| 360 | Vers le public | Vérifier les cheminements, les sanitaires et les limites à mettre en place pour éviter l’accès aux chevaux. |
| 480 | Zone pilote et scène | Tester la vue et l’orientation du son. Refaire le trajet vers le point de rassemblement et parcourir l’axe secours séparément. |

### Éditer une variante

1. Utiliser **Enregistrer sous** pour travailler sur une variante de la V0.
2. Dans **20 PROPOSITIONS**, déplacer les équipements dans leur collection. Pour les itinéraires à plusieurs segments, sélectionner l’objet parent qui porte le nom de l’itinéraire, puis utiliser **G**. Le corps et le porche du Saloon se déplacent ensemble depuis leur parent dans **11 Saloon**.
3. Pour afficher l’option pluie, réactiver **24 Variante pluie** dans l’Outliner. Au besoin afficher les colonnes de restriction dans le filtre de l’Outliner pour réactiver le moniteur et le rendu.
4. La photo du Saloon est incorporée dans le fichier, hors du support de travail. Cadrer la collection **02 Saloon | façade documentée, photo** en vue de dessus avec les superpositions activées, ou ouvrir l’image **Saloon | photo source 06-12-2026** dans l’Éditeur d’images. La photo et le support ont leurs transformations verrouillées.
5. Après déplacement, vérifier les chevauchements et actualiser la carte SVG à partir du nouveau plan. La carte correspond à l’implantation livrée.

Le parcours simule un point de vue. Les pentes, revêtements, dimensions d’accès et cheminements utilisables restent à mesurer. La variante pluie sert à discuter d’un accueil abrité par pluie ordinaire. Le lieu de repli par orage reste à faire valider.

### Trois actions au repérage

1. Récupérer les exports d’origine listés dans le fil cadastral et les comparer au fond IGN intégré. Faire confirmer l’emprise utilisée par l’exploitation.
2. Faire une visite avec l’exploitation et le référent équin. Lever les cotes, vérifier les séparations, puis parcourir les itinéraires public et secours.
3. Recaler le modèle et la carte, puis organiser une répétition à blanc. Décider du pilote une fois les mesures, l’exploitation, les secours et le cadrage de la mairie validés.
