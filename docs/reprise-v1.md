# Reprise technique V1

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
