# Reprise technique V1

## Passation du lot navigation

Les menus et les actions principales utilisent les pictogrammes du haras. Les pages éditoriales et les fiches donnent environ trois cinquièmes de leur composition principale au visuel sur grand écran. Les liens de retour tiennent compte de l’origine et du filtre. La navigation interne et les replis des visites ont également été revus.

Pour reconstruire la 3D depuis une copie neuve, utiliser les références existantes du même dépôt au commit AURUM `f57770ea14aaa5a7417432a0b9221e8654823ddd`. Dans une deuxième copie de ce commit, repérer `V0_BLENDER/REFERENCE_IGN` et définir `VISITE_IGN_DIR` sur son chemin absolu avant le build. Les six sources utilisées ont été comparées à cette révision. Installer les dépendances du module, créer `.local/aurum`, puis exécuter `node app/aurum/VISITE_INTERACTIVE/build.mjs .local/aurum/visite.html` depuis la racine.

La recette locale a parcouru 77 documents ou variantes et 1 009 liens contextualisés lors du contrôle intermédiaire. La matrice Chromium de la vitrine a couvert 256 combinaisons de page, largeur et préférence de couleur. Les cinq démarches ont été soumises avec des données fictives. Les résultats concernent le serveur local et les fixtures. [Inventaire des routes](qa-navigation/HARAS_FULL_ROUTE_INVENTORY.md)

## Vitrine locale du 9 décembre 2026

Chaque entrée du menu ouvre une page. Activités présente ensemble les cinq expériences. La rencontre déroule Chimen a Chouval en famille. Plan et accès donne accès à la maquette et aux repères d’arrivée. Le catalogue conserve les filtres par public. Groupes présente les trois formules et leurs demandes de devis. Les anciennes ancres de l’accueil restent accessibles. [Activités](http://127.0.0.1:8084/activites) · [La rencontre](http://127.0.0.1:8084/la-rencontre) · [Plan et accès](http://127.0.0.1:8084/plan-et-acces) · [Catalogue](http://127.0.0.1:8084/client-vitrine.html) · [Groupes](http://127.0.0.1:8084/groupes)

Les fiches ouvertes depuis une page éditoriale conservent sa rubrique dans le menu. Leur lien de retour retrouve l’offre choisie. Les formulaires et leurs récapitulatifs temporaires conservent la même origine. Depuis Plan et accès, le retour de la visite 3D ramène à cette page. La demande publique se teste avec des données fictives et reste dans la session locale.

L’emblème de l’accueil apparaît sur 1,6 seconde. À 1 440 × 900, le passage de 5 % à 95 % du trajet vers le bandeau occupe désormais 444 px de défilement, contre 120 px précédemment. À 390 × 844, il occupe 360 px, contre 96 px. [Revoir le logo](http://127.0.0.1:8084/#haut)

Les fins de titres en couleur utilisent la fonte variable locale Fraunces Italic en graisse 900. Chaque mot monte légèrement et gagne en netteté et en graisse à sa première entrée à l’écran. Le rendu HTML et CSS suffit pour afficher le titre en gras avec le mouvement réduit ou JavaScript désactivé. L’effet adapte le mouvement par mots de Magic UI au site PHP. [Magic UI, Text Animate](https://magicui.design/docs/components/text-animate)

**Validation locale.** Build AURUM, syntaxe PHP et JavaScript, puis recette HTTP sur copie jetable avec `scripts/recette-experience-client.py`. Les neuf allers-retours entre pages et fiches, les demandes fictives, les filtres et le repli du plan ont été contrôlés. Dans Chromium, le menu fonctionne au clavier et au toucher émulé. Les titres ont été vérifiés à 320, 390, 768 et 1 440 px. Le modèle public se charge et les commandes de relief, de plan et de rotation au sol répondent. La validation mobile a été réalisée par émulation.

## État importé le 6 décembre 2026

Le répertoire de travail était vide. Le commit initial 115962b importe les deux archives sources. Les dix Markdown importés concordent octet par octet avec les pièces jointes. Les éléments du dossier restent des références documentaires et les jeux de données à l’écran sont destinés à la démonstration.

| Entrée | Fonction disponible dans la démonstration | Travail métier restant |
| --- | --- | --- |
| Hub | Accès aux profils et aux 17 sujets du registre | Accès contrôlé aux rôles internes |
| Vitrine | Catalogue des cinq offres, filtres, comparateur et huit stations | Publication des tarifs et contenus adoptés |
| Réservation | Demandes familiales et balade, saisie et récapitulatif | Persistance, validation serveur et confirmation transactionnelle |
| Guichet et groupes | Panier, estimation de groupe, aperçu imprimable | Devis persistants, accord traçable et émission autorisée |
| Exploitation | Planning simulé, équipes, montures, occupations et temps écoulé | Affectations concurrentes, qualifications, capacité et repos adoptés |
| Caisse | Acompte, solde, dépenses, comptage et aperçu de clôture | Mouvements persistants, droits de caisse, rapprochement et clôture traçable |

Le prototype tourne en HTML, CSS et JavaScript avec Tailwind précompilé. Les offres et exemples résident dans `mock-data.js`. Les transitions entre pages utilisent notamment `sessionStorage`, et certains champs restent en mémoire d’écran. Le mode organisateur pilote l’affichage via l’URL. Les écrans internes étaient accessibles directement dans la version importée. Le serveur PHP applique désormais un accès local authentifié. Les images sont des illustrations générées, le planning est fictif et les emplacements et fonctions anonymes ne constituent pas un inventaire réel.

## Registre des montures

Le super-administrateur local dispose d’un registre, de fiches et de formulaires de création et de modification. La table `equide` suit le [modèle métier V1](06-modele-donnees-et-regles-systeme.md). La base SQLite PDO existante garde son chemin historique `.local/admin-auth.sqlite` et sert de stockage local aux comptes et aux fiches. MySQL et MariaDB ont été repérés dans WampServer. La préférence initiale pour une base serveur reste une orientation pour la suite du produit, sans migration générale pour ce premier registre.

| Colonne | Type SQLite | Comportement |
| --- | --- | --- |
| `id` | `INTEGER PRIMARY KEY` | Identifiant stable de la fiche |
| `nom` | `TEXT NOT NULL` | Nom obligatoire, 120 caractères maximum |
| `type_equide` | `TEXT` | Type facultatif, 80 caractères maximum |
| `reference_identification` | `TEXT` | Référence facultative, 120 caractères maximum |

Une valeur facultative vide est enregistrée comme `NULL`. Les limites sont techniques. Le type et la référence acceptent du texte libre dans l’attente d’un référentiel ou d’une règle d’unicité adoptés. La migration [001-equide.sql](../migrations/001-equide.sql) est appliquée en transaction au premier accès authentifié au registre. Elle ajoute la table et inscrit la version 1 dans `PRAGMA user_version`. Elle conserve la table des comptes et commence avec un registre vide. Revenir au code précédent laisse les fiches dans la base locale.

Les cartes de l’exploitation conservent leurs places anonymes, leurs affectations et leurs occupations simulées. Les liens futurs devront associer les identifiants stables aux affectations et aux occupations datées. Les règles de repos, de rotation, de doublure et de qualification restent soumises aux audits 5, 6 et 7. Le rapprochement de la référence d’identification et la politique de doublons doivent être précisés si un inventaire officiel est repris.

## Rôles et périmètre

Le premier parcours transversal de la coordination est décrit dans [Administration métier et coordination](14-coordination.md), avec la matrice locale et les dépendances des prochains lots. Les références métier 00 à 09 restent les sources de cadrage.

La famille et les cavaliers préparent une demande. L’organisateur instruit une demande de groupe. L’accueil et la caisse saisissent demandes et mouvements, le moniteur intervient sur la préparation et la monte, et la direction porte les décisions commerciales et opérationnelles. La matrice de permissions serveur doit reprendre les pouvoirs documentés, dont les responsabilités d’autorisation, de signature et de diffusion de l’audit 15. Voir [acteurs et glossaire](01-entreprise-et-glossaire.md) et [parcours](04-parcours-client-et-reservations.md).

## Feuille de route

1. Créer le socle PHP MVC en conservant les vues et la direction artistique. Prévoir un point d’entrée public, configuration par environnement, migrations PDO, sessions, hachage des mots de passe, contrôle serveur des rôles, protection CSRF, échappement, validation et journal d’audit. Tester les refus d’accès et l’isolation des données.
2. Livrer une demande persistante familiale, individuelle ou de groupe, avec historique d’état et pièces de référence. Appliquer les validations indépendantes des décisions et garder la confirmation séparée de la demande.
3. Relier les séances, le personnel et les équidés. Tester les chevauchements et la confirmation concurrente de la dernière place. Faire adopter les jauges, qualifications, horaires et conditions de repos avant l’ouverture des départs.
4. Mettre en service les versions de tarifs adoptées, le guichet et le suivi des devis. Ensuite relier vente et caisse avec montants en centimes, clés d’opération uniques, rapprochement et droits de clôture. Tester les réessais, les historiques incomplets et la reprise distinguant détail et agrégat papier.
5. Conduire la recette avec les équipes sur jeux fictifs, documenter la sauvegarde et la reprise, puis faire valider les parcours et contenus publics.

Les entités, états et résultats attendus sont recensés dans [le modèle V1](06-modele-donnees-et-regles-systeme.md). La palette sable, canopée, cuir et laiton, Fraunces et Plus Jakarta Sans, le schéma des stations et la hiérarchie des écrans constituent la référence visuelle de reprise. Les évolutions identifiées dans [le périmètre V2](08-hors-perimetre-et-evolutions-v2.md) restent à planifier séparément.

## Validations de la direction

- Offre, identité commerciale, grille tarifaire et date d’effet, dont anniversaire, formules familiales et conditions scolaires.
- Horaires, accès sans réservation, jauges, encadrement, repos et critères d’exception, notamment pour la balade.
- Habilitations et délégations de signature et publication, ventilation de caisse et critères de clôture.
- Contenus et supports autorisés à la diffusion. Les 17 décisions et leurs sources figurent dans [le registre d’arbitrages](07-incoherences-et-arbitrages.md).

## Guides

- [Index métier](00-INDEX.md)
- [Installation locale](10-local-setup.md)
- [Recette](11-testing.md)
- [Administration locale](13-administration-locale.md)
- [Coordination quotidienne](14-coordination.md)
- [Vue du haras et fond aérien local](15-vue-du-haras.md)
- [Navigation et parcours de l’administration consolidée](16-consolidation-admin.md)
- [Expérience client, démarches et états publics](17-experience-client.md)
- [Carnet du haras, composition et parcours publics](18-carnet-du-haras.md)

## Fusion test 1

Décision du 8 décembre 2026. La [visite du village équestre](19-fusion-test-1.md) est accessible en lecture seule depuis la vitrine. L’entrée depuis la Vue du haras donne également accès au suivi local de la maquette fictive pour le super-administrateur. La maquette et les repères géographiques réels restent disponibles dans la branche AURUM. Les coordonnées du plan de gestion, le registre des montures, les montants et les états métier restent régis par le modèle V1.

Les cinq recettes HTTP du 8 décembre ont réussi sur des bases jetables : Montures, Coordination, Vue du haras, Consolidation et Expérience client. Le prototype historique a passé 399 contrôles Chromium avec zéro erreur JavaScript, 10 empreintes concordantes et 17 entrées d’audit concordantes. Le contrôle navigateur du catalogue a passé ses 66 contrôles à la seconde exécution, après une expiration en attendant l’ouverture du formulaire famille lors de la première. Axe n’a signalé aucune violation sur les neuf états de cette recette.

Lors d’une extraction Windows avec `core.autocrlf=true`, les dix fichiers sources de la mémoire se retrouvaient en CRLF, ce qui invalidait leurs empreintes. La règle ciblée dans `.gitattributes` conserve leurs octets LF lors de l’extraction.

La recette de fusion a vérifié les deux parcours HTTP, les retours vers l’accueil, le catalogue et la zone sélectionnée, les droits du visiteur, du collaborateur et du super-administrateur, ainsi que l’intégrité des données SQLite. Les 26 contrôles Chromium sur la visite et le suivi ont réussi, avec export et réimportation d’une note fictive, héritage du statut et changement de projection. Axe n’a signalé aucune violation sur les deux vues testées. La transition native entre le catalogue et la visite publique a été corrigée au cours de cette recette. Les contrôles navigateur portent sur Chromium de bureau, dont une fenêtre de 390 px de large.

## Intégration locale du suivi AURUM

Le [suivi AURUM 3D](/admin/visite-aurum) est une ressource du tableau de bord et de la Vue du haras. La route réutilise la session et le rôle super-administrateur de Karukera. Le rendu reprend les sources publiées d’AURUM au commit `f57770e`. Les notes de démonstration sont stockées dans le navigateur par compte et les montants présentés sont fictifs.

Dans l’accueil, **Préparer votre venue → Explorer le village en 3D** ouvre le même terrain en lecture seule. La visite affiche les vues 3D, au sol et plan avec zoom et réinitialisation. Le lien du catalogue est accessible dans la rubrique « Préparer votre venue ». La carte fictive précédente reste disponible à `/visite-village` et sert de repli quand le nouveau rendu n’a pas été généré.

Installer les dépendances dans `app/aurum/VISITE_INTERACTIVE`, créer `.local/aurum`, puis lancer `node app/aurum/VISITE_INTERACTIVE/build.mjs .local/aurum/visite.html` depuis la racine. Cette commande produit le suivi, la visite en lecture seule et le script GSAP de l’accueil. Le lanceur PHP de Karukera peut ensuite servir l’application avec PDO SQLite. Le titre des activités utilise une apparition avec ScrollTrigger qui respecte la préférence de mouvement réduit. [Blur Fade de Magic UI](https://magicui.design/docs/components/blur-fade)

Validation locale le 8 décembre 2026. Vérification du tableau de bord authentifié, du chargement du canvas WebGL, des quatre versions et des fiches de démonstration. Maillage détaillé identique à la référence AURUM. Contrôles de l’accès anonyme, de la syntaxe PHP, de la persistance des notes et de leur import/export JSON.

Contrôle du front en local. Même empreinte SHA-256 du GLB dans les deux rendus et sur la route publique. Vérification du chargement WebGL, des commandes Plan, Au sol et 3D, du retour à l’accueil, de la largeur à 390 px et de l’apparition d’un titre au défilement dans Chromium. Aucun déploiement.

## Ouverture cinématique du carnet

Le premier écran de l’accueil réutilise le portrait de l’alezan et les polices Fraunces Carnet et Plus Jakarta Sans. Sur grand écran, le plan reste en place le temps d’élargir le cadre et de rapprocher le sujet avec GSAP ScrollTrigger. L’image et les actions suivent le défilement natif après la séquence. Sur écran étroit, le cadrage évolue légèrement pendant le défilement normal. La préférence de mouvement réduit laisse une image fixe.

Vérification locale dans Chromium à 1 484, 834 et 390 px. Contrôles du cadrage initial, du plan pendant le défilement, de la sortie et du retour au début, du lien vers les activités et de l’accès direct aux informations pratiques. Les fenêtres étroites n’ont présenté aucun débordement horizontal.

## Troisième section de l’accueil · Les activités

L’ancre [À chacun son échappée](http://127.0.0.1:8084/#activites) se trouve après l’emblème et le portrait de l’alezan. Sur ordinateur, les cinq choix illustrés sont à gauche. La photographie de l’activité sélectionnée, sa description et « Voir la fiche » sont à droite. La découpe en diagonale et le léger changement de cadrage accompagnent cette seule photographie. Les cinq vignettes sont dérivées des illustrations d’origine et pèsent ensemble 26 100 octets.

Sur téléphone, les cinq choix occupent deux rangées. Le résumé et l’action précèdent la photo. Si nécessaire, un appui ajuste le défilement juste assez pour montrer le résultat. Le clavier conserve le focus sur le choix, et le raccourci « Aller à l’aperçu » permet de rejoindre son article. Les liens ordinaires servent la même sélection via PHP sans JavaScript. Le chapitre Chimen passe ensuite de la vue d’ensemble à un gros plan sur la brosse, avec le titre placé avant l’image sur téléphone.

Recette locale dans Chromium à 320, 390, 768 et 1 440 px. Les vingt sélections ont ouvert les fiches attendues. À 390 × 844, après un appui sur la balade depuis l’ancre, le bouton commence à 583 px contre 982 px avant la refonte. Les tests couvrent les clics rapprochés, l’historique, le rechargement, la récupération après erreur d’image, le clavier, le mouvement réduit, le repli sans JavaScript et le filtre groupes du catalogue autonome. Le menu secondaire tient également sur une ligne de liens à 320 px. Les petits écrans ont été émulés.

## Quatrième section de l’accueil · Chimen a Chouval

Quand le bas des activités entre dans la fenêtre, la lisière ivoire se retire du fond vert. Un même ScrollTrigger rapproche l’illustration de la main sur la brosse et dessine le trait doré à côté de « Chimen a Chouval ». Revenir en arrière déroule ces gestes en sens inverse. L’amplitude est plus courte sur téléphone. Le titre et le lien gardent leur place pendant la lecture. L’ancre ouvre le gros plan sous le menu, également disponible avec le mouvement réduit ou JavaScript désactivé. [Ouvrir Chimen en local](http://127.0.0.1:8084/#histoire)

Contrôle local du 8 décembre 2026 dans Chromium de 320 à 1 440 px, dont tablette et téléphone émulés en portrait et paysage. Le défilement dans les deux sens, le changement de taille et de préférence de mouvement en cours de lecture, la sélection d’activité conservée et l’accès clavier à la fiche famille ont été vérifiés. À 390 × 844, l’ancre place la section à 105 px, juste sous le menu.

## Identité et parcours publics du 8 décembre 2026

### Cinquième section et fin de visite

Depuis Chimen, le cadre s’ouvre sur la maquette et la caméra recule jusqu’à la vue d’ensemble. Le titre et le lien « Ouvrir le plan 3D » restent fixes. La vignette provient du relief et des bâtiments du modèle public. Le rendu utilise des matériaux unis. Les deux WebP mesurent 1 248 × 702 et 600 × 338 px. La page d’accueil charge la vignette et le visiteur ouvre le moteur 3D à la demande. Sur téléphone, le bouton précède la maquette. La localisation et la préparation d’un échange précèdent les liens de pied de page. [Ouvrir la section en local](http://127.0.0.1:8084/#infos-pratiques)

Le menu dessert les activités, Chimen (« La rencontre »), les informations pratiques (« Plan et accès »), le catalogue et les groupes. Jusqu’à 768 px, « Menu » ouvre la navigation et indique le chapitre actif. Le volet natif reste disponible sans JavaScript. Dans la visite, le retour reconduit à cette section. Sans JavaScript, une image et une légende remplacent les commandes interactives.

La recette locale a couvert le passage de Chimen au plan dans les deux sens, le menu au clavier et au toucher, le focus, les vues 3D, plan et au sol, le retour vers les informations pratiques, le contact et le retour en haut. Contrôles dans Chromium à 320, 390, 834 et 1 440 px avec émulation des petits écrans et de la préférence de mouvement réduit. Les titres et les textes utilisent respectivement Fraunces Carnet et Plus Jakarta Sans.

### Raccord du logo à l’ouverture

La hauteur de l’introduction réserve la course de la scène fixe. L’emblème rejoint la colonne de la marque, puis son emplacement de 44 px dans le bandeau avant la sortie du paysage. L’arrivée directe sur un chapitre ouvre le menu avec sa petite marque. Pour reproduire le raccord signalé, ouvrir l’accueil à 1 812 × 680 et défiler jusqu’à placer la section de l’alezan à 565 px du haut. Le paysage et cette section se rejoignent alors tous deux à 565 px. Le retour en haut recentre l’emblème. [Revoir l’introduction en local](http://127.0.0.1:8084/#haut)

### Versions précédentes

L’emblème associe l’étrier du haras à une vague de Saint-François. Les reflets champagne et le retour en émail vert sont intégrés au rendu ImageGen. Le [PNG source transparent](../prototype/assets/embleme-etrier-houle.png) mesure 1 254 × 1 254 px. Le site affiche une [version WebP](../prototype/assets/embleme-etrier-houle.webp) de 640 × 640 px et 70 472 octets. L’accueil, le catalogue, les démarches et la visite AURUM emploient cette identité. Les titres utilisent Fraunces Carnet et les éléments de lecture Plus Jakarta Sans.

Sur l’[accueil local](http://127.0.0.1:8084/), le logo apparaît au centre pendant que le paysage se rapproche. Il rejoint ensuite son emplacement de 44 px dans la navigation et y reste pendant la lecture. Le lien « Entrer au haras » conduit directement à l’ouverture sur l’alezan. Le mouvement réduit et le repli sans JavaScript donnent une introduction fixe, sans distance de défilement ajoutée.

Les informations pratiques donnent accès au plan, puis à la localisation et au contact. Dans les démarches, le guide et les champs sont côte à côte sur ordinateur et se succèdent sur téléphone.

Les contrôles locaux couvrent le clavier, les cinq fiches, le filtre groupe, les démarches fictives famille et groupe, la modification du récapitulatif et l’impression. Les vues plan, 3D et au sol et le retour à l’accueil ont été exercés dans Chromium. Le modèle public servi conserve l’empreinte SHA-256 `3fdc9f456d87ee16aca1ef319765c9e59b8a4997351b9d46e3d3288c06fee150`. Le build, les contrôles de syntaxe PHP et JavaScript et la recette HTTP `scripts/recette-experience-client.py` ont réussi.

En navigateur, le centrage, le maintien pendant le mouvement du décor et le rangement dans l’en-tête ont été contrôlés à 1 484, 834, 390 et 320 px. Les essais incluent le défilement inverse, le redimensionnement, le retour en haut, la préférence de mouvement réduit et la navigation PHP sans JavaScript. Sur Pixel 7 émulé à 390 × 844, un glissement de 113 px conserve le centre de l’emblème à (195, 422) tandis que le paysage change de cadrage. La visite au sol a effectué une rotation complète au toucher. À 320 px les quatre liens de navigation tiennent sur une ligne, avec ou sans JavaScript. Les dimensions mobiles correspondent à une émulation Chromium. Cette version est locale.

<details>
<summary>Consigne visuelle utilisée dans ImageGen</summary>

> Créer le symbole ORIGINAL d’une marque équestre contemporaine de Saint-François en Guadeloupe, destiné à une enseigne de sellerie haut de gamme et à l’ouverture de son site. Idée exclusive : « L’étrier de houle ». Un vrai étrier anglais simplifié reconnaissable à son petit œil oblong d’attache au sommet et à ses épaules ; sa traverse inférieure se soulève et se retourne en une seule vague de mer asymétrique. Le jour entre les rubans forme un S discret. Composer ces deux idées en UN pictogramme très sûr et mémorable, découpable en une seule couleur, environ 85% aussi large que haut. Deux rubans sculpturaux larges au maximum, geste asymétrique, intérieur généreusement ajouré, silhouette calme et graphique, dessin d’identité visuelle éditoriale française, vendable sur du cuir, une casquette ou la porte d’un haras. Rendu objet en 3D physiquement réaliste, presque frontal : face extérieure en bronze champagne satiné, chanfreins polis avec beaux reflets linéaires, face de retour de la vague en émail vert profond presque pétrole et pourtour champagne. Lumière de studio douce et directionnelle, élégance retenue. Un seul emblème vertical centré optiquement dans une toile carrée avec marges symétriques, entièrement visible, isolé sur vrai fond PNG transparent y compris les ajours. Aucun texte, mot, initiale imprimée, numéro, plaque rectangulaire, médaillon, sceau, écusson, couronne, palmier ni tête de cheval. Aucune scène, aucun socle, aucune ombre extérieure. Le résultat doit évoquer une pièce de sellerie signée, pas un ancien logo extrudé.

</details>
