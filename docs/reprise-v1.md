# Reprise technique V1

## Journal d’audit des instructions validées

Chaque envoi de réservation validé dans l’Agenda ou le panneau produit une trace dans `.local/dictee-audit/AAAA-MM-JJ.jsonl` (jour UTC). L’en-tête HTTP `X-Karukera-Audit` et le champ `commande` contiennent la même référence dérivée de la clé aléatoire du tour. Regrouper les lignes par `commande`, puis par `tentative`, et les ordonner par `seq`. `utc` date chaque étape et `ms` mesure le temps écoulé depuis le début de la tentative. `source=audio` signifie que le cycle contenait une transcription que l’opérateur pouvait modifier avant l’envoi.

Suivre `appel_ubuntu`, `interpretation`, `appel_metier`, `retour_metier` puis `relecture_recu`. La réponse d’Ubuntu fournit les règles, les candidats et les champs. Le commit et le reçu SQLite établissent l’écriture. `revision_operation` désigne la révision du reçu et `revision` celle de la fiche au moment de la lecture. Une clarification peut s’arrêter à `fin` avec `not_requested`. Un rejeu peut retrouver le résultat en session ou en base. Une lecture de reçu porte sa propre tentative `reconciliation`.

Le journal conserve les noms des champs, le calendrier déclaré et le numéro technique du dossier. Les noms de personnes, le texte libre, l’audio et les identifiants de connexion en sont exclus. Le stockage privé est situé hors de `public/`. À la création du fichier quotidien, le site purge les jours antérieurs aux 30 derniers jours UTC. Chaque journée conserve au plus deux fichiers de 4 Mio, le segment précédent porte le suffixe `.1.jsonl`. Une panne de journal émet le code technique PHP `dictee_audit_indisponible`. La base et le reçu permettent de vérifier l’état métier même si la trace est partielle. Les refus survenus avant l’entrée dans le traitement autorisé de l’instruction relèvent des contrôles HTTP.

## Réservation dictée · saisie progressive du 9 décembre 2026

Depuis **Agenda des demandes → Dictée**, l’opérateur habilité peut saisir ou transcrire « Je veux prendre un rendez-vous le 16 », puis choisir **Envoyer l’instruction de réservation**. La fiche créée apparaît dans l’agenda parmi les demandes à préciser. Les compléments « Le contact est Sophie Exemple » et « À 15 h 30 » utilisent la même fiche. **Commencer une nouvelle demande** ouvre une nouvelle saisie. Dans la dictée de l’en-tête, une demande de rendez-vous en contexte neutre permet de choisir **Réservation client**. L’autre bouton **Préparer un aperçu** conserve le fonctionnement ADM-01 pour les opérations à relire.

La connexion PHP réutilise le projet, le jeton serveur et l’identité SSH à commande imposée du connecteur de transcription. L’interpréteur doit accepter l’opération `interpret` de la version de profil active. Les écritures et les reçus restent dans les tables SQLite existantes. Le jour, le mois et l’année déclarés séparément demeurent dans les mentions jusqu’à la constitution d’une date complète. Les horaires sans date et la provenance des composantes sont visibles sur la fiche. Une demande provisoire ne réserve aucune ressource.

La [recette HTTP sur base fictive](../scripts/recette-voix-actions.py) démarre deux instances PHP successives. Définir `KARUKERA_DICTEE_SERVICE_DIR` sur la configuration privée de développement lorsque la recette s’exécute hors du dépôt principal. Le reçu de création du dossier fictif n° 1 a été retrouvé après redémarrage, avec son nom et son heure après deux compléments. Le rejeu concurrent de la création, le changement de contenu, un conflit de révision, le retrait du droit et l’indisponibilité du connecteur ont été exercés. Le parcours de préparation historique demeure décrit dans les sections datées ci-dessous.

## Sprint de correction · 9 décembre 2026

La branche `correction/audit-smoon-20261209` corrige les trois priorités et les huit constats complémentaires de l’audit de `9578c01`. Le schéma candidat est **SQLite 24**. Une déclaration de poids conserve désormais sa participation, une dictée ambiguë demande une précision et le droit de saisie peut être retiré depuis les fiches archivées. Les anciens aperçus vocaux encore ouverts sont à préparer de nouveau. La première ouverture de cette version ordinaire demande de se reconnecter. Les anciens récapitulatifs publics liés au nom de cookie précédent ne sont plus accessibles depuis cette instance.

Le [bilan du sprint](29-sprint-audit-smoon.md) donne les cas rejoués, les limites terrain, les fichiers et les décisions à recueillir. Les [mesures HTTP](28-performance-file.md) couvrent les deux écrans jusqu’à 50 000 demandes. Pour le prochain essai, faire jouer R22 sur données fictives avec l’accueil et le moniteur, puis consigner l’appareil, la qualité de capture et la décision sur la relance des contacts.

## Revue transversale · 9 décembre 2026

La [revue du projet avec le catalogue Smoon](27-revue-transversale-smoon.md) porte sur `main` à `9578c01`. Avant le pilote avec de vrais dossiers, traiter en priorité la sélection d’une monture au nom composé dans la dictée, l’identité d’un cavalier dont le poids reste à préciser et le retrait du droit de saisie d’un compte associé à une fiche archivée. Le rapport donne les cas fictifs, les critères de correction et les contrôles rejoués.

## Fusion test 2 · 9 décembre 2026

Le [dossier de fusion AURUM × DK](fusion-test-2/00-EXECUTIVE-SUMMARY.md) relie le commit artistique `c7f7dd7` au socle métier local `2a4daee`. La [décision de livraison](fusion-test-2/12-RELEASE-DECISION.md) décrit les profils disponibles, la protection des données de travail et les limites de recette. Les constats ci-dessous retracent les sprints qui précèdent cette intégration.

## Point de reprise du programme · 9 décembre 2026

**Sprint actif S01 · Une seule saisie de l’appel à la consultation du moniteur.** La réalisation locale a commencé le 8 décembre. La fenêtre de revue proposée va du 9 au 22 décembre, heure de Guadeloupe. L’[audit S01, les sources et les treize fenêtres du programme](20-sprint-s01.md) et la [recette détaillée](21-recette-s01.md) servent de backlog et de journal de vérification.

| Travail | État de la livraison locale |
| --- | --- |
| ADM-01 · Accueil de l’administration | **Vue d’ensemble** ouvre le tableau de bord. **À traiter** et **Aujourd’hui** lisent la même file. L’agenda reste accessible depuis la navigation. [Sources des indicateurs](16-consolidation-admin.md) |
| KH-005 / ADM-01 · Dictée et saisie progressive | Le profil **0.3.0** prépare les fiches et demande confirmation de la sélection visible. Le résultat contient les identifiants enregistrés. La correction d’aperçu et le complément de fiche se font au clavier. [Recette du lot et exemples fictifs](26-recette-adm01.md) · [Service Ubuntu](23-dictee-ubuntu.md) |
| S01-04 · Retrouver la demande dans l’agenda (B32/B36) | Correctif terminé. Au retour, le focus rejoint le dossier isolé, son lien dans le départ commun ou sa ligne sans horaire. Après report hors de la période, un message explique son absence. |
| S01-05 · Reprise d’une correction déjà reçue (B23/B51) | Correctif terminé. Un formulaire renvoyé avec la même clé et un contenu différent conserve la seconde saisie à l’écran et donne accès au dossier enregistré. Le cavalier ajouté au premier envoi garde son identifiant et figure une seule fois dans le dossier. |
| KH-001 · Préparation du jour (B33/B34/B37) | Terminé en démonstration locale. Dans **Agenda des demandes**, choisir la journée puis **Ouvrir la préparation du jour**. La liste montre les rendez-vous par heure, les départs communs puis les demandes de cette date dont l’heure reste à préciser. Les décomptes portent sur les seuls dossiers visibles. Les fiches et les corrections conservent la journée d’origine. |
| S01-06 / KH-002 · Confirmation et affectation | Bloqué pour l’ouverture de ces fonctions. La direction et le moniteur doivent préciser D03–D07 et B40–B43. Le statut provisoire et les manques restent visibles durant la démonstration. |
| S01-08 · Ticket actif, revue d’usage | Le [lanceur de revue](../scripts/demo-demandes.py) fournit deux accès temporaires sur une base fictive. Parcours technique vérifié. B65/B66 attendent l’accueil et le moniteur pour jouer R22 sur leur appareil, observer la saisie et le retour à la fiche, et consigner leur retour daté. |
| S01-03/05 · Correction du poids au clavier (B36/B49) | Le 9 décembre, le défaut de la touche Entrée dans le champ Poids a été reproduit puis corrigé. Les 66 contrôles Chromium et la recette HTTP ont réussi. L’essai à deux sessions vérifie la reprise explicite d’une correction concurrente. [Résultats R22](21-recette-s01.md#vérification-du-9-décembre--entrée-pendant-la-correction-r22) |

**Prochaine action de revue.** Rejouer l’[appel fictif sur la copie jetable](21-recette-s01.md#rejouer-lappel), ouvrir la préparation du jour avec le compte référent et relever le nombre de recopies sur un cas comparable avec l’accueil. Nikita indique le 8 décembre que le moniteur utilise **Chrome**. Relever l’appareil et sa version du navigateur lors de l’essai. Pour ouvrir KH-002, recueillir sur ce cas les critères de choix de la monture, les restrictions utilisables et la personne habilitée à les lever. Pour KH-003, demander au responsable des données un extrait anonymisé d’une semaine et une fiche représentative. La capacité du pilote reste à préciser.

**Copie de travail.** Sur `main` (base `1d7ba00`), le parcours S01 est présent sous forme de modifications locales. La branche `programme-s01-20261208`, dans `.local/programme-s01/`, conserve le socle et la préparation du jour au commit `f06c7f6`. Le correctif clavier du 9 décembre prolonge ce travail et figure aussi dans la copie principale utilisée par le serveur local. Pour retrouver le dernier commit et l’état local, exécuter `git log -1 --oneline programme-s01-20261208`, `git status --short --branch` et `git worktree list`. La visite AURUM a son propre worktree `fusion-test-1` à `0894688`.

**Lancement et contrôles.** Le 9 décembre, la base de travail a atteint la version 23 avec le profil de dictée **0.3.0**. Le contrôle d’intégrité SQLite a réussi et toutes les clés étrangères sont valides. L’administration se lance sur le port 8081. La copie de revue sur le port 8094 conserve la demande de Lina issue de la voix synthétique et les fiches fictives de Tango et Paul. [Livraison ADM-01 et procédure de reprise](25-lot-adm01.md) · [Recette et démonstration](26-recette-adm01.md) · [Lanceur d’administration](../ouvrir-admin.cmd)

**Preuve historique KH-005.** La copie de développement `.local/preuve-capture-20261209/` conserve la fiche n° 1 de Lina Exemple et la fiche n° 13 du précédent essai à deux audios. Pour la revue du parcours actuel, utiliser les [preuves ADM-01](26-recette-adm01.md).

**Revue KH-005.** Faire jouer un appel fictif par l’accueil dans Chrome, avec un nom propre, une heure approximative et une correction de poids. Relever les corrections de transcription et les ressaisies jusqu’à la lecture par le référent. La confirmation commerciale attend les décisions du haras.

**Import audio KH-005, 9 décembre.** Dans la dictée, choisir **Joindre un fichier audio**, puis **Transcrire cet audio**. Le service Ubuntu convertit automatiquement la piste. Huit formats ont passé la recette de transcription, dont M4A, MP3 et Ogg/Opus. Chrome a affiché le texte modifiable d’un mémo M4A et d’un WAV stéréo de 3,42 Mo. La copie de test comptait zéro demande avant confirmation. La démo locale sur `127.0.0.1:8081` a été relancée avec un plafond de 30 secondes et de 16 Mio par fichier. [Formats, mesures et sauvegarde](23-dictee-ubuntu.md#import-multiformat-du-9-décembre-2026)

**Visibilité du bouton vocal, 9 décembre.** L’écran de connexion propose **Se connecter et ouvrir la dictée vocale**. Pour un compte habilité, **Dicter au microphone** est visible avant le champ texte dès l’ouverture du parcours. La [recette HTTP](../scripts/recette-dictee-connexion.py) a vérifié la destination après connexion et le refus au lecteur. La [recette audio dans Chrome](../services/dictee/recette-navigateur.py) a vérifié le démarrage au clavier, la transcription d’une voix synthétique par Ubuntu et le message de repli quand la capture est indisponible. Les 13 contrôles Chromium du parcours texte ont également réussi.

**Preuves KH-005 du 9 décembre.** Sur 120 préparations texte, le p50 était de 32,2 ms et le p95 de 35,5 ms. Pour 9 transcriptions à chaud sur l’i3, le trajet SSH et ASR a pris 1,85 s au p50 et 2,04 s au p95. L’essai audio dans Chrome a demandé de corriger « demain » et le nom du contact. Le clic a ensuite créé une seule demande provisoire, identique à la fiche ouverte. Les deux noms propres prononcés dans les quatre phrases de test ont été déformés. Le candidat Qwen a échoué sur les cinq variantes de compréhension évaluées et reste désactivé. Le service de transcription Ubuntu est actif.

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
| `nom` | `TEXT` | Nom facultatif en capture ADM-01. Un libellé à l’écran indique le numéro d’une monture sans nom. |
| `type_equide` | `TEXT` | Type facultatif, 80 caractères maximum |
| `reference_identification` | `TEXT` | Référence facultative, 120 caractères maximum |

Une valeur facultative vide est enregistrée comme `NULL`. Le type et la référence acceptent du texte libre. La migration 001 a créé le registre initial. Les migrations ADM-01 ont conservé les identifiants et ajouté la révision, le suivi de complétude, l’archivage, les pièces, les mesures et leurs dates de référence. [Évolution des fiches](../migrations/009-fiches-progressives.sql) · [Suivi et palmarès](../migrations/022-precisions-registres.sql) · [Recette des registres](14-coordination.md)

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

## Sprint S01 du 8 décembre 2026

L’administration locale dispose d’un **Agenda des demandes**. L’accueil habilité enregistre un appel, reprend une demande sans horaire et corrige le dossier lu par le référent désigné. La balade en main relie chaque enfant à l’adulte qui tient son poney. Plusieurs dossiers peuvent former un seul départ dans l’agenda après vérification déclarée de la disponibilité de l’équipe. Les migrations 005 à 007 conservent les contacts, dossiers, binômes et regroupements dans SQLite. La capture et la transmission sont livrées en démonstration fictive sur la boucle locale. La confirmation opérationnelle, la capacité des ressources et la bascule des supports restent ouvertes.

Le [registre S01](20-sprint-s01.md) couvre les 66 points du fichier transmis et les décisions D01 à D09. La recette HTTP a vérifié la saisie, les binômes, les départs communs, les accès et la reprise après conflit ou panne. Les 40 contrôles Chromium S01 et les cinq suites HTTP existantes ont réussi. La [recette et la démonstration](21-recette-s01.md) donnent l’accès au parcours, les résultats R01 à R22 et les limites à reprendre avec l’équipe.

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
