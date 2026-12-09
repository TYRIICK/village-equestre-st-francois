# Relevé des données · Saint-François · V0

**7 décembre 2026 · État initial de repérage**

La scène de reconstruction documentée et sa liste de mesures à reprendre figurent dans [Reconstitution du site existant](Reconstitution_site_existant.md). Le tableau ci-dessous décrit les données et le scénario de repérage de la V0.

| Donnée | État | Preuve ou contrôle attendu | Référent attendu |
|---|---|---|---|
| Localité du projet | CONFIRMED dans le dossier | Dossier consolidé du 05.12.2026, p. 1. Adresse d’accès exact à relever. | Exploitation |
| Façade du Saloon | CONFIRMED sur photo | Photo WhatsApp du 06.12.2026 à 10.34.29. Mesurer façades, porche, marches, ouvertures et rattachement au plan. | Exploitation et personne chargée du relevé |
| Exports d’origine du fil cadastral | BLOCKED pour les fichiers | Le fil identifie notamment `Village_equestre_Fonds_QGIS_SVG.zip` et `Village_equestre_Carte_modifiable.html`. Comparer les sources datées et reprendre leurs tracés si accessibles. | Titulaire du fil équestre |
| Nord et calage métrique | CONFIRMED pour la référence IGN, BLOCKED pour le scénario | Référence en EPSG:32620, origine locale E 684270 / N 1800740, nord de grille en haut. Pour caler le scénario, relever deux points fixes, puis contrôler sur un troisième. | Géomètre ou chargé du relevé |
| Orthophoto et limites | CONFIRMED pour les couches IGN | Orthophoto BD ORTHO reçue via Géoplateforme, date d’acquisition à vérifier. Cadastre API Carto AI 460 (54 150 m²) et AI 459. Faire confirmer l’emprise d’exploitation et le droit d’usage. | Exploitation et géomètre |
| Environ 8 ha | DECLARED_NOT_PROVEN | Dossier p. 1 et 3. Faire confirmer l’emprise ; lever la surface nette de la zone publique, séparément. | Exploitation |
| Terrain et relief | CONFIRMED pour l’échantillon RGE ALTI®, ASSUMED pour le scénario | Scène relief calée sur l’orthophoto de 460 × 570 m. Sur les 538 points de grille intérieurs à AI 460, les altitudes IGN s’échelonnent de 39,38 à 44,79 m. Les extrêmes entre points peuvent différer. Le support de scénario de 120 × 90 m reste plat. Relever pentes, fossés, zones basses, zones boueuses, arbres et réseaux. | Référent site et personne chargée du relevé |
| Boxes et paddocks | ASSUMED | Relever contours, portails réels, clôtures, circulation du personnel et des chevaux, zone équine calme et distance à la scène. | Exploitation et référent équin |
| Cadre bâti 3D | CONFIRMED pour les emprises BD TOPO modélisées | 65 volumes issus de la BD TOPO®, dont 7 avec leur centre dans AI 460. La hauteur de 64 volumes vient de l’attribut IGN. Une hauteur manquante est estimée à 3 m et signalée dans l’objet. Les volumes aux toits simplifiés excluent 12 emprises partiellement hors cadre. Attribuer les bâtiments et les équipements équestres sur place. | Exploitation et personne chargée du relevé |
| Public, accueil, sanitaires | ASSUMED | Vérifier continuité du chemin, pentes et seuils, largeur libre, zone de file, éclairage, visibilité, sanitaires et sorties. | Accueil, site et référent accessibilité |
| Parking et livraisons | ASSUMED | Vérifier état du sol, accès, manœuvres, trajet piéton, horaires des livraisons et capacité réellement utilisable. | Logistique |
| Portail, axe et aire secours | ASSUMED | Confirmer emplacement, adresse, largeur et hauteur utiles, pente, portance, rayon de giration et disponibilité pendant l’exploitation. | Référent secours et services compétents |
| Sorties et rassemblement | ASSUMED | Lever débouchés et obstacles, vérifier la zone sûre sur place et sa séparation des secours et des chevaux. | Exploitation et référent sûreté |
| Scène, régie et bruit | ASSUMED | Vérifier orientation, riverains, distance aux chevaux, électricité et limites du matériel. Tester le son et les conditions d’arrêt avec le référent équin. | Technique et référent équin |
| Pluie, vent et orage | NOT_TESTED | Faire le trajet humide. Repérer l’eau et le repli réel. Fixer les conditions de suspension et de reprise avant le pilote. | Direction, site et technique |
| Jauge et ouverture | BLOCKED | Plan coté et mesures, validation des flux, des secours et cadrage des services compétents. | Organisateur et exploitation |

## Conflits à tester en priorité

- **Parking / accueil** · contrôler le franchissement entre les places et la file d’entrée. Remplacer les tracés théoriques par le parcours réel et organiser les périodes de livraison.
- **Sortie / secours** · parcourir simultanément les deux itinéraires avec les référents. Le rassemblement et le stationnement doivent permettre l’arrivée et la manœuvre des secours.
- **Public / chevaux** · confirmer la clôture, le portail de service et la capacité à interrompre la diffusion sonore. Relever les points où le public peut s’approcher sans contrôle.
- **Pluie / accessibilité** · contrôler les seuils et zones glissantes. La variante montre un accueil abrité et un itinéraire à vérifier. Faire confirmer un repli adapté au risque réel.

Sources de travail · dossier consolidé 2027–2029, p. 3, 6–10, 12, 14 et 42 · passation Codex du 07.12.2026 · photo de façade du 06.12.2026 · référence IGN et exports signalés dans le fil. Les URL de requête et l’emprise projetée figurent dans `REFERENCE_IGN/Calage.json`.

## Relevé complémentaire des structures et du relief · 8 décembre 2026

L’examen de l’orthophoto IGN à 25 cm par pixel, du MNT, du MNS et du MNH IGN à 1 m couvre AI 459, AI 460 et leurs accès immédiats. Il a produit 46 repères. Cinq correspondent à des éléments déjà représentés, dix à des surfaces visibles, un au creux du terrain, huit à des emprises avec un signal de sursol cohérent et vingt-deux à des indices à vérifier. Les coordonnées, la provenance et le statut de chaque repère figurent dans l’inventaire de la visite. [Inventaire métrique](../VISITE_INTERACTIVE/inventaireStructures.js)

| Repère | Lecture des sources | À relever |
|---|---|---|
| Piscine et plage claire nord-ouest | Bassin d’environ 14 × 5,5 m. Le contour tracé couvre 73,3 m² et le LiDAR lit une surface presque plane. Le bassin, sa margelle et la plage lisible sont matérialisés dans la visite. | Profondeur, bord sous les ombres, cote d’eau et profil de margelle. |
| Creux oblong au sud du rond | Sur la coupe à Z = 106 m, le MNT à 1 m indique 39,33 m au point bas échantillonné entre 40,87 et 41,00 m de part et d’autre. La forme est visible dans le relief existant. | Limite sous les arbres, relation avec le rectangle clair et usage. |
| Structure à traverses au nord et sept autres formes | La bande principale mesure environ 37,6 × 8 m. Son MNH médian est de 2,38 m. Les huit emprises disposent d’une représentation de la hauteur lue par le raster dans la couche Structures. | Appuis, couverture, bords cachés, accès et fonction de chacun de ces éléments. |
| Chemin central et niveau des équipements | Le chemin gagne 2,96 m sur 72,24 m dans le MNT à 1 m. Un tronçon gagne 0,65 m en environ 5 m. Le rond se situe environ 2,9 m au-dessus du centre de la carrière. | Seuils, ressauts ponctuels et surfaces de passage à confirmer à pied. |
| Limites en prairie, bandes et lisières | Les traits visibles sont repérés et rattachés à la photo ou au LiDAR. | Nature des limites, présence et hauteur des clôtures, passages et drainage. |

La lecture couvre les formes discernables dans les sources utilisées. Les éléments sous couvert, sous toiture ou de largeur submétrique restent à relever sur place.

[Fil Recherche cadastrale Guadeloupe](https://chatgpt.com/c/6b15a30e-c6a0-83ea-8fe6-38770e7c9a71) · [API Carto AI 460](https://apicarto.ign.fr/api/cadastre/parcelle?code_insee=97125&section=AI&numero=0460) · [Géoplateforme IGN](https://cartes.gouv.fr/aide/fr/guides-utilisateur/utiliser-les-services-de-la-geoplateforme/diffusion/wms-raster/)

Données altimétriques · `REFERENCE_IGN/Altimetrie_IGN_10m.json`, ressource `ign_rge_alti_wld`, géométrie planimétrique en EPSG:32620 et altitudes IGN. L’écart de 5,41 m concerne les points de la grille à l’intérieur d’AI 460. [Service de calcul altimétrique IGN](https://cartes.gouv.fr/aide/fr/guides-utilisateur/utiliser-les-services-de-la-geoplateforme/calcul-altimetrique/)

Emprises de bâtiments · `REFERENCE_IGN/Batiments_BD_TOPO.geojson`, couche `BDTOPO_V3:batiment` extraite en EPSG:32620 sur la même emprise que l’orthophoto. [Service WFS de la Géoplateforme IGN](https://cartes.gouv.fr/aide/fr/guides-utilisateur/utiliser-les-services-de-la-geoplateforme/diffusion/wfs/)
