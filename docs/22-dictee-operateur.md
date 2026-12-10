# KH-005 et ADM-01 · Dicter, vérifier et enregistrer dans l’administration

## Règle en vigueur depuis ADM-01, le 9 décembre 2026

Nikita demande à la directrice ou à l’accueil de vérifier les modifications proposées et de confirmer la sélection visible avant chaque écriture vocale. Une fois confirmée, une fiche partielle obtient son identifiant dans le registre métier. Source remise par Nikita, `PROMPT-CODEX-KARUKERA-REFONTE-ADMIN-LOT-01.md`, SHA-256 `7de4e1baa974fde1c590bfb78d666e48428b4c3ff31c30ba844900899d5d2ed5`. [Décisions du projet](07-incoherences-et-arbitrages.md)

Ouvrir la dictée dans l’en-tête, enregistrer une seule fois ou joindre un fichier, puis relire la transcription. La saisie au clavier ouvre le même aperçu. Choisir les actions prêtes, corriger les champs et sélectionner la fiche s’il existe des homonymes. **Confirmer et enregistrer** applique la révision relue. Le résultat donne les champs enregistrés et un lien vers la fiche. Le complément manuel conserve son numéro. Une demande sans date conserve l’heure déclarée et reste dans l’agenda des dossiers à compléter. [Contrôleur](../app/dictee-admin-http.php) · [Services](../app/dictee-admin.php)

| Formulation de démonstration | Fiche et effet de la confirmation | Accès |
|---|---|---|
| « Ajoute une monture nommée Tango, environ 8 ans » | `equide`, âge estimé et date de la déclaration | Administrateur |
| « Ajoute Paul dans l’équipe, sa fonction c’est l’entretien » | `collaborateur`, nom et fonction | Administrateur |
| « Crée une tâche de nettoyage demain » | `tache`, préparation à compléter | Administrateur |
| « Ajoute un contact nommé Lina Exemple » | `contact` et version des coordonnées | Accueil habilité ou administrateur |
| « Prends un rendez-vous à 18 h » | `reservation`, demande provisoire avec heure déclarée | Accueil habilité ou administrateur |

Le profil actif `0.3.0` déclare les domaines disponibles. La commande `php scripts/dictee-profil.php outils` décrit les intentions, les champs correctibles, l’adaptateur, le droit, l’effet et l’écran de chaque outil. L’interpréteur français local résout les déclarations, puis le serveur choisit les services autorisés. Les actions de paiement, de publication, d’invitation et de confirmation commerciale restent dans leurs parcours propres. La transcription utilise le service déjà configuré sur Ubuntu. [Profil](../config/dictee/profil-0.3.0.json) · [Registre des outils](../app/dictee-admin-outils.php) · [Service audio](23-dictee-ubuntu.md)

La migration 021 ajoute `dictee_proposition`. Chaque proposition dépend du projet, du compte et de la version de profil. L’aperçu expire après 30 minutes. Le nettoyage des lignes expirées depuis 30 jours s’effectue lors d’une nouvelle préparation. La confirmation relit la révision et les droits sous verrou SQLite. Les opérations liées partagent un point de sauvegarde. Un refus de contrainte dans ce groupe conserve les autres groupes valides. Une relecture de résultat attend la fin de la transaction précédente. Les fiches et leurs reçus métier gardent leurs propres règles de conservation. [Migration](../migrations/021-propositions-admin.sql) · [Recette](24-recette-dictee.md)

## Historique KH-005 · règle remplacée par ADM-01 le 9 décembre 2026

Nikita demande dans son instruction collée du 9 décembre qu’un ordre volontaire et clair de création, envoyé par un compte habilité, enregistre immédiatement une demande au statut `demande`. L’accueil peut ensuite la compléter par dictée ou par le formulaire. L’activité, les coordonnées, le départ et les mesures peuvent encore être inconnus. La confirmation opérationnelle, le paiement et l’affectation conservent leurs décisions et leurs parcours propres. La pièce `PROMPT-CODEX-KARUKERA-CORRECTIF-ACTIONS-SAISIE-PROGRESSIVE.md` accompagne cette demande (SHA-256 `be2484958655dd4cf448fed91a87200b92dd2c48f5f9a37dbb69e6ea8be64b49`). [Arbitrages métier](07-incoherences-et-arbitrages.md) · [Sprint S01](20-sprint-s01.md)

Depuis **Agenda des demandes → Préparer par dictée**, saisir « Crée une réservation pour Lina Exemple samedi, c’est elle qui monte », puis choisir **Envoyer l’instruction**. Avec le microphone ou un fichier, choisir **Envoyer l’instruction vocale** pour transcrire et agir en un envoi. **Transcrire cet audio pour le relire** dépose uniquement le texte dans l’éditeur. Pour une simulation, commencer par « Simule ». Le numéro et le lien de la fiche s’affichent après relecture de l’écriture SQLite.

Après la création, « Elle pèse 72 kilos » renseigne le cavalier identifié et « Son email est lina@example.test » renseigne le contact déclaré. Quand deux cavaliers correspondent au pronom, l’accueil précise le prénom avant l’écriture de la mesure. À la prochaine connexion, ouvrir la fiche et choisir **Compléter cette demande par dictée**. Une nouvelle instruction explicite de création ouvre un nouveau dossier. Les fiches sans créneau se retrouvent en bas de l’agenda, dans **Demandes sans horaire · Dossiers à compléter**, quelle que soit la semaine affichée.

### Langage, service et écran

| Formulation envoyée | Intention, champs et résolution | Service et effet | Restitution |
|---|---|---|---|
| « Crée une réservation », « Prends rendez-vous pour Lina samedi », « Ajoute une réservation » | `reservation.create`. Le catalogue et le répertoire résolvent seulement les références établies. | POST `/admin/demandes/dictee` → `demandeCapturer` → `demandeEcrireVersion`. Une réservation et son reçu sont écrits ensemble. | Numéro canonique, état provisoire, renseignements connus et à compléter, lien vers la fiche. |
| « Inscris cette personne à cette balade » | Création d’une demande relative à cette balade. Une identité ou une activité à préciser restent libres. | Même service de capture. Le départ commun se rattache depuis le parcours métier prévu. | Agenda ou liste des demandes sans horaire. |
| « Elle pèse 72 kilos », « Son email est… » | `reservation.complete`. Identifiant du dossier, révision lue, identifiant de participation pour un cavalier existant. | Même service, modification des seuls champs déclarés. Le contact déclaré reste propre au dossier. | Même numéro et fiche actualisée. |
| « Recherche Lina Exemple » | `contact.search` avec nom ou coordonnées. | Lecture du répertoire via `demandeContacts`. | Correspondances à l’écran, aucune réservation créée. |
| « Simule une réservation pour Lina » ou préparation sans ordre d’enregistrement | Prévisualisation ou `reservation.prepare`. | Interprétation et préparation en session. | Aperçu et, selon le contexte, reprise manuelle. |
| « Ne crée pas », question, hypothèse, parole rapportée ou action indéterminée | Portée analysée avant tout appel d’écriture. | Consultation, explication ou clarification. | Le dossier en cours reste accessible. |

### Rupture reproduite et correction

Sur la copie v7, la phrase de création pour Lina arrivait à `dicteeExtraire` avec l’intention initiale `reservation.prepare`. Le contrat excluait `reservation.create` de la liste des sorties. La phrase aboutissait à `out_of_scope` sans reçu. Une transcription synthétique de ce même ordre subissait le même arrêt. Le formulaire manuel, avec le nom et la date, créait une réservation et renvoyait vers la fiche. En aval, `dicteeEvaluer` exigeait une proposition, et `dicteePage` réservait l’écriture au clic de confirmation sur copie marquée. Les compléments après transmission n’avaient qu’une reprise manuelle. [Interpréteur](../app/dictee-comprehension.php) · [Ancien et nouveau parcours](../app/dictee-page.php)

Le profil actif `karukera.operator_booking` version **0.2.0** relie les intentions autorisées aux services du projet. Les déclarations sont validées dans le domaine. L’écriture vérifie le compte, le projet, le type d’objet, les identifiants, les champs autorisés et, pour une modification, la révision. La clé du tour dépend du contexte aléatoire du serveur, de l’acteur et de la révision affichée. Un nouveau `request_id` pour ce tour retrouve le même reçu. Après une réponse perdue, le reçu est relu avant une reprise. Un échec pendant la transaction l’annule entièrement. Le complément en attente d’une création est conservé pendant la réconciliation. [Profil](../config/dictee/profil-0.2.0.json) · [Adaptateur](../app/dictee-capture.php) · [Service canonique](../app/demandes-capture.php)

La migration **008** ajoute à la table `reservation` le marqueur de capture progressive, les coordonnées déclarées, l’effectif et les mentions à résoudre. Elle complète la table `reservation_ecriture` existante pour le rejeu de la commande. Les fiches antérieures gardent leur fonctionnement. Le 9 décembre, la base locale sur le poste est passée de v7 à v8 avec zéro demande réelle présente, intégrité SQLite `ok` et aucune référence étrangère invalide. Les dossiers de recette restent dans leurs propres bases. [Migration](../migrations/008-capture-progressive.sql)

La sauvegarde antérieure au correctif est `.local/backups/kh005-capture-20261209-192133/`. Elle contient les sources de départ et `admin-auth.sqlite` v7 copiée à chaud par l’API de sauvegarde SQLite. Pour examiner l’état antérieur, utiliser une copie privée de cet ensemble. Sur une installation ayant reçu de nouvelles commandes, conserver la base v8 et ses reçus en sauvegarde avant toute intervention. Les commandes et preuves de la version actuelle figurent dans la recette. [Recette progressive](24-recette-dictee.md#saisie-progressive-du-9-décembre-2026)

## Historique du premier raccordement, avant la saisie progressive

**S01, 9 décembre 2026.** Depuis l’Agenda des demandes, l’accueil habilité ouvre **Préparer par dictée**. Depuis une fiche, **Dicter une nouvelle demande** garde un lien vers la fiche d’origine. Un texte saisi au clavier suffit. Si le service audio est configuré, l’opérateur peut joindre un enregistrement ou utiliser le microphone, demander la transcription, la corriger, puis envoyer le texte. Les noms propres et les heures méritent une relecture. [Transcription Ubuntu](23-dictee-ubuntu.md) · [Recette VA01–VA40](24-recette-dictee.md)

### Essai fictif du premier raccordement

Sur l’écran de connexion, saisir les identifiants du compte d’accueil et choisir **Se connecter et ouvrir la dictée vocale**. Pour enregistrer sur place, choisir **Dicter au microphone**, autoriser le microphone au premier clic, puis choisir **Arrêter la dictée**.

Pour utiliser un enregistrement existant, choisir **Joindre un fichier audio**, puis **Transcrire cet audio**. Le service convertit le fichier automatiquement, y compris un mémo vocal M4A ou un message Ogg/Opus. La limite est de **30 secondes et 16 Mio par fichier**. Si la dictée est plus longue, envoyer des extraits successifs sur le même écran. Chaque transcription s’ajoute au texte à relire. Le texte envoyé pour préparer la proposition peut compter jusqu’à 2 000 caractères.

1. Depuis la racine Windows, lancer la démonstration ci-dessous. Elle crée deux comptes et une base jetable, affiche les accès dans le terminal et conserve sa fenêtre ouverte pendant l’essai. Entrée arrête le serveur et supprime la copie.
2. Ouvrir la dictée avec le compte d’accueil. Essayer « Prépare une balade en main demain vers 9 h pour Lina Exemple ». Répondre « Départ à 9 h 30 ». Relire la date, le contact, l’activité et l’heure. Les cavaliers et adultes se renseignent séparément.
3. Choisir **Ouvrir le formulaire prérempli** pour compléter les participants et désigner le référent, ou **Enregistrer la demande provisoire de démonstration** lorsque ce bouton est proposé. La fiche créée et le jour correspondant donnent accès au même numéro de dossier. Le référent voit le dossier après sa désignation dans le parcours manuel S01.
4. Si la réponse à un enregistrement se perd, réessayer la même confirmation ou ouvrir **Vérifier le résultat d’un enregistrement interrompu** depuis la proposition. Ce lien peut être gardé avant le clic. Il exige un compte actuellement habilité et une opération de cet acteur. Si aucun reçu n’est accessible, vérifier le dossier dans l’agenda avant toute nouvelle saisie.

```powershell
$pythonDictee = 'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/python/python.exe'
$env:PYTHONUTF8 = '1'
& $pythonDictee scripts/demo-demandes.py
```

Dans la copie principale, `ouvrir-admin.cmd` lance l’administration sur `127.0.0.1:8081`. Le préremplissage y utilise la session de l’opérateur. Le bouton d’écriture directe exige à la fois l’environnement local, `KARUKERA_DICTEE_DEMO=1` et le marqueur privé créé à l’initialisation d’une **fixture neuve** par le lanceur. Le formulaire de saisie manuel garde ses habilitations et son fonctionnement habituel. La démonstration peut utiliser le répertoire privé du connecteur de la copie principale par `KARUKERA_DICTEE_SERVICE_DIR`. Le lanceur ne duplique pas les clés.

### Sources et décisions initiales

La demande collée du 9 décembre commande ce lot. Le dossier joint version 0.1 et le prompt joint reprennent le cadrage documentaire et les cas VA. Leurs SHA-256 sont respectivement `e655d32b44e4bc97da2f1c5a87c3911f2485d8ed843cac99601a4add233366a7` et `2c8b3475d0ee9ee60604c6348063331b23e97fdddf2a3a1b9ebac774d593b7d2`. Le backlog et le prompt du programme ont été retrouvés sous `.codex-attachments/`. Pour la pièce « Besoins direction », la référence, l’empreinte et la lecture du 8 décembre figurent dans le registre du sprint. L’audit du 9 s’appuie sur cette trace et sur la base v7 observée. [Sources S01 et décisions datées](20-sprint-s01.md) · [Arbitrages](07-incoherences-et-arbitrages.md)

| Qualification | Application dans KH-005 |
| --- | --- |
| E01–E09 | Réduire les recopies, retrouver la même demande, conserver les coordonnées et les caractéristiques de la bonne personne. |
| E10–E14 | Le moniteur prépare sa prestation. E11 rapporte 90 kg, avec un périmètre à établir. E13 réserve le choix de la monture au moniteur. |
| P, choix technique de développement du 9 décembre, Codex | Utiliser le circuit provisoire S01 sur copie fictive, après relecture. L’état cible est `demande`. Le clic ne retient aucune place. Le dossier peut être transmis au formulaire manuel. |
| Décisions partielles, Nikita, 8 décembre | Balade en main avec meneur distinct par enfant, sortie en mer distincte, regroupement explicite selon disponibilité de l’équipe, Chrome pour le moniteur. Le profil de dictée résout « balade en main » uniquement. Une mention « mer », « forêt » ou « campagne » reste à préciser dans le catalogue. |
| Q, D01–D09 | Reste à préciser le périmètre des groupes, les obligations par étape, les capacités et horaires réels, la portée du poids, le pouvoir de confirmer et le pilote. Les propositions de conservation et de latence sont des réglages de développement. |

Les références du lot sont B07–B23 et B47–B52. Les tests de capture, d’agenda, de transmission et de reprise s’appuient sur CA01–CA08, CA10–CA11, R01–R15 et R22 selon applicabilité. CA09 et CA12–CA15 restent conditionnels à leurs lots, dont l’affectation, les ressources et l’import. Les audits 3, 4, 7, 12 et 15 ainsi que V03, V04, V05 et V10 continuent à encadrer les étapes dépendantes. [Parcours](04-parcours-client-et-reservations.md) · [Modèle](06-modele-donnees-et-regles-systeme.md)

### Inventaire vérifié avant raccordement

| Élément | Classe | Comportement retenu |
| --- | --- | --- |
| Compte et permissions | Réutilisé | `currentUser()` recharge la version des identifiants et les habilitations. La dictée exige la saisie effective ou le rôle technique local. Le moniteur désigné consulte ses dossiers via le filtre existant. |
| Répertoire des contacts | Adapté | Recherche serveur versionnée, plafonnée en dictée. Une correspondance exacte unique reprend l’ID et la version de la base. Les homonymes demandent un choix. Une divergence dans les coordonnées renvoie au contrôle du formulaire. |
| Catalogue et planning | Adaptés / inconnu | `demandeActivites()` fournit les identifiants de capture. L’agenda des demandes est distinct de l’agenda des tâches. Capacité réelle, occupation et départ garanti restent inconnus. |
| Écriture et effets | Réutilisés | `demandeEnregistrer()` valide, ouvre une transaction SQLite `BEGIN IMMEDIATE`, inscrit les coordonnées nécessaires, le dossier et ses participations et enregistre le reçu. L’audit du chemin d’appel ne trouve ni paiement, ni notification, ni affectation de cheval, ni réservation de capacité, ni regroupement implicite. La dictée refuse toute mise à jour implicite d’un contact connu. |
| Fiche, lecture moniteur, reprise | Réutilisées | Une seule base et un seul ID. La désignation manuelle du référent ouvre la lecture sous le périmètre existant. La fiche conserve le statut provisoire et les manques. Les dossiers sans date restent dans les demandes sans horaire. |
| Compréhension et service | Ajoutés autour de l’existant | Règles françaises locales pour le texte. Sur Ubuntu, le connecteur utilise le moteur de transcription identifié par SSH. Mesures et portée du candidat de compréhension CPU dans le rapport Ubuntu. |
| Hébergement distant | Inconnu | Le routeur courant accepte le serveur de développement PHP sur la boucle locale Windows. Aucune connexion applicative distante o2switch n’a été établie dans ce lot. |

### Contrats et reprise technique de la version initiale

L’origine de la saisie est fixée par le backend. Le canal stocké pour une création directe de démonstration est `dictee_operateur`. Une demande enregistrée depuis le formulaire prérempli porte `dictee_reprise_manuelle`. Le parcours téléphonique lancé depuis le formulaire ordinaire conserve `telephone`. La recette vérifie les deux chemins de dictée sur la base de développement.

Les demandes navigateur sont des formulaires HTML natifs. L’adaptateur PHP retire les champs de transport `action` et `csrf`, vérifie l’égalité exacte des clés, puis traduit la révision entière avant validation du contrat. Le contexte d’écran opaque se résout dans la session de l’acteur. La fiche source, lorsqu’elle existe, est relue côté serveur. Les identifiants, permissions, versions, horloge et fuseau sont fixés côté serveur. [Entrée](../config/dictee/entree.schema.json) · [Compréhension](../config/dictee/comprehension.schema.json) · [Proposition côté serveur](../config/dictee/proposition.schema.json) · [Confirmation](../config/dictee/confirmation.schema.json) · [Exemples synthétiques](../config/dictee/exemples.json)

- `contact.search` recherche un contact. `activity.resolve` résout une mention adoptée. `availability.check` signale la disponibilité non vérifiable (D06 / audit 7). `reservation.prepare` et `participant.complete` actualisent le dialogue. Une modification de dossier enregistré par dictée reste exclue.
- L’interpréteur valide la structure, les extraits justificatifs et les mesures. Les expressions calendaires sont ancrées dans l’heure de Guadeloupe de chaque énoncé. Un nouvel envoi de la même requête garde sa date. Une ancienne révision reçoit un conflit. Le profil d’exécution et la session sont distincts. [Profil](../config/dictee/profil-0.1.0.json) · [Compréhension](../app/dictee-comprehension.php)
- Le contrôleur recalcule la validité du formulaire, les contacts, les décisions et les actions permises. Une proposition valable cinq minutes contient le contenu normalisé, l’empreinte, la portée de l’acteur, la version du profil, l’état cible et la clé d’opération. Les corrections restent en session jusqu’au transfert explicite ou au clic de création. Le passage au manuel fige le transfert pour cette révision et réutilise la même clé. [Dialogue](../app/dictee-dialogue.php) · [Contrôleur](../app/dictee-page.php)
- Pour la création de démonstration, la clé découle exclusivement de l’acteur autorisé, du projet, de la proposition aléatoire côté serveur et de sa révision. La clé imposée et l’unicité existante `(auteur, cle_requete)` donnent une seule écriture pour cette révision. La transaction recontrôle le profil, le contenu, le droit de saisie, le contact et la fiche source d’un « même horaire ». Le reçu durable est commis avec le dossier. Un réessai conserve la clé. Le lien de résultat fonctionne après expiration du dialogue et redémarrage. [Stockage canonique](../app/demandes-data.php) · [Schéma du reçu](../migrations/005-demandes.sql)
- L’inactivité expire un dialogue après 30 minutes et sa durée maximale est de deux heures. Les journaux de diagnostic sont sous `.local/dictee-journal/` et portent des identifiants techniques, des codes et des durées. La rotation retire les fichiers de plus de 30 jours lors du premier journal de la journée. Le texte et l’audio sont exclus de ces traces. Les reçus métier restent dans SQLite. Le projet de démonstration est unique. Une nouvelle installation doit avoir son propre répertoire privé, ses sessions et ses autorisations de service.
- Le profil se consulte depuis la racine par `& 'C:/wamp64/bin/php/php8.4.28/php.exe' -n scripts/dictee-profil.php etat`. Les commandes `activer FICHIER` et `precedent` valident la structure, les associations permises et leurs décisions, puis basculent sous verrou et remplacement atomique. Un candidat rejeté conserve l’état courant. Une activation ou un retour change la génération et invalide les propositions en cours. Les preuves de ce mécanisme utilisent une copie de test. [Outil CLI](../scripts/dictee-profil.php) · [Contrôles des contrats](../scripts/recette-dictee-contrats.php)

### Sauvegarde et retour de la version initiale

L’essai de restauration du 9 décembre a recopié la sauvegarde v7 dans un sous-répertoire temporaire privé par l’API SQLite. La comparaison de l’intégralité des deux exports logiques a réussi. Le contrôle d’intégrité a rendu `ok` et le contrôle des clés étrangères n’a retourné aucune anomalie. La base principale est restée en place.

Après les recettes, une comparaison ligne à ligne en lecture seule a retrouvé les mêmes réservations, participations, contacts, versions de coordonnées et reçus dans la base principale et dans la sauvegarde de départ. Le serveur local au port 8081 a été démarré avec le PHP de WampServer. La connexion a répondu HTTP 200 et l’accès anonyme à la dictée a renvoyé HTTP 303 vers `/admin/connexion`.

La copie principale est sur `main` à `1d7ba00`, avec des modifications S01 préexistantes, dont le parcours repris dans le worktree `programme-s01-20261208` à `058e0ee`. Avant les changements, les fichiers de `app/`, `public/`, `migrations/`, `scripts/`, `docs/`, `prototype/js/` et la feuille de style des demandes ont été sauvegardés dans `.local/backups/dictee-20261209-175709/`. La base a été sauvegardée avec l’API en ligne `sqlite3.Connection.backup()`. La copie est en version 7 et `PRAGMA integrity_check` a rendu `ok`. KH-005 conserve le schéma SQLite v7.

Pour vérifier un retour, travailler dans un nouveau répertoire privé, reproduire l’arborescence du projet, y placer les fichiers sauvegardés et y ouvrir uniquement une copie de la sauvegarde SQLite. Rejouer la recette HTTP S01 dans cet environnement. Sur une installation ayant reçu de nouvelles écritures, conserver d’abord une sauvegarde cohérente de l’état courant et ses reçus. Le retour applicatif peut réutiliser la base v7. Le retour de configuration du profil et celui du service sont indépendants. [Exploitation Ubuntu](23-dictee-ubuntu.md)

Les commandes de repérage exécutées comprennent `git status --short --branch`, `git diff --stat`, `git worktree list`, `git log -1 --oneline` et `rg --files`. Le contrôle PHP a utilisé `C:/wamp64/bin/php/php8.4.28/php.exe -n -l`. Les tests des demandes, de consolidation et des montures ont tourné sur bases fictives. Les 66 contrôles Chromium historiques S01 ont réussi. L’outil axe n’a signalé aucune violation sur leurs cinq vues. [Mesures et procédures de la recette dictée](24-recette-dictee.md)
