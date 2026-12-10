# Sprint S01 · Une demande de l’accueil à la fiche du moniteur

**Audit du 8 décembre 2026, sur la branche `main` au commit `1d7ba00`.** Le besoin prioritaire est de pouvoir saisir un appel une fois, retrouver la demande dans la semaine et en lire la dernière correction depuis le compte du moniteur. Le premier périmètre est une démonstration interne en boucle locale, sur des dossiers fictifs. L’adoption de l’agenda en exploitation demande une décision distincte de la direction.

## Pièces et portée

| Pièce | Usage dans S01 |
| --- | --- |
| Pièce jointe `KARUKERA-ANALYSE-BACKLOG-SPRINT-S01-2026-12-08.md`, version 1.0 du 8 décembre | Source des identifiants E01–E15, CA01–CA15, B01–B66, D01–D09, S01-01–08 et R01–R22. L’empreinte SHA-256 du fichier reçu est `3a11f11d303048ac41e63671e40656cdd23d2f660ca0644b0b2d4690410aa6a6`. |
| `KARUKERA-BESOINS-DIRECTION-ADMINISTRATION-2026-12-08.md`, version 0.1 du 8 décembre | La pièce jointe a été retrouvée et lue intégralement lors de la reprise du 8 décembre. SHA-256 `4ceba29d49955ab477529e81a28564ece79bcedf19d8098fd01600b54fe03b81`. E01–E15 identifient les besoins exprimés et CA01–CA15 les critères proposés. Les §5.1 et 5.4 proposent une liste du jour et un accès aux fiches pour préparer les prestations. [Pièce source dans la bibliothèque](https://chatgpt.com/library?file_id=libfile_7daff41a7fd48191a2ca67e67a142b17&account_id=personal) · [Conversation contenant la pièce jointe](https://chatgpt.com/c/6b18b509-4f60-83ea-a38f-20186b9f9bb4) |
| Transcription fournie par Nikita dans le projet ChatGPT | La transcription a été relue pour la reprise. Elle documente les recopies après l’appel, la semaine en cases, l’ouverture du rendez-vous, le poids et le choix du cheval par le moniteur. [Conversation « Analyse du vocal client »](https://chatgpt.com/c/6b18ad3a-aed0-83e9-908f-a5e621af3718) |
| Précisions directement communiquées par Nikita le 8 décembre 2026 pendant S01 | L’appel porte sur une balade en main. Nikita a précisé le rôle des adultes, distingué la sortie en mer et le projet féerique, puis répondu sur les départs communs. Les réponses et les limites de leur interprétation sont consignées ci-dessous et dans les [arbitrages 3, 7 et 8](07-incoherences-et-arbitrages.md). |
| [Index métier](00-INDEX.md), [glossaire](01-entreprise-et-glossaire.md), [offres](02-offres-et-billetterie.md), [planning et ressources](03-planning-et-ressources.md), [parcours et réservation](04-parcours-client-et-reservations.md) | Les renvois [p. X] se rapportent aux pages physiques indexées par le projet. La fiche de balade p. 27 décrit un support vierge. |
| [Modèle V1](06-modele-donnees-et-regles-systeme.md), [arbitrages](07-incoherences-et-arbitrages.md), [consignes de reprise](09-ai-context.md) | Cardinalités, séparation des états, unités et conditions d’activation. Les questions relatives aux horaires, aux jauges, aux exceptions de balade et aux pouvoirs renvoient en particulier aux audits 4, 7, 12 et 15. |
| [Coordination](14-coordination.md), [administration consolidée](16-consolidation-admin.md), [démarches publiques](17-experience-client.md) | Fonctions déployées avant S01, limites des comptes locaux, des données anonymes et des récapitulatifs en session. |

La branche de test `fusion-test-1` contient la visite AURUM. L’audit porte sur la copie principale fournie pour ce sprint. Les références du prototype et les exemples du plan servent à tester le logiciel. L’observation d’une vraie semaine, d’un appel et d’une transmission à un moniteur reste à organiser.

## S01-01 · Inventaire de l’existant

| Classe | Écrans, code ou données inspectés | Conséquence pour le parcours |
| --- | --- | --- |
| Réutiliser | `public/index.php`, `app/auth.php`, `app/database.php`, migrations 001 à 004 | Le point d’entrée PHP assure les sessions et le contrôle des méthodes. SQLite/PDO applique les clés étrangères et les migrations en transaction. Les comptes d’équipe sont rattachés à une fiche collaborateur. |
| Réutiliser | `app/client-catalogue.php` et écran des expériences | Les codes existants identifient les cinq activités documentées, dont Balad a Chouval et Lékòl a Chouval. Ils permettent de demander une activité avant l’adoption de ses conditions commerciales. |
| Réutiliser | `app/coordination-data.php`, `app/coordination-controller.php`, migrations 002 et 003 | Les transactions d’écriture, clés de requête avec empreinte, révisions et rattachements aux personnes fournissent des mécanismes pour les doubles soumissions et les corrections concurrentes. |
| Adapter | `app/views/admin-navigation.php`, `app/admin-context.php`, `app/views/coordination.php`, écran Agenda | L’agenda existant présente les **échéances de tâches**. Le nouveau parcours doit être accessible dans la navigation interne et retrouver la période de consultation à la fermeture de la fiche. Une demande datée et une échéance de tâche ont deux sens distincts. |
| Adapter | `app/client-demarches.php`, `app/views/client-demarches.php`, écrans Réservation et Groupes | Dates souhaitées, champs par produit, validation PHP et réaffichage des valeurs existent. Le récapitulatif privé du navigateur expire après 30 minutes. Le registre d’appels interne demande un identifiant persistant et des droits individuels. |
| Adapter | `prototype/admin-guichet-groupes.html`, `prototype/js/guichet.js`, `prototype/admin-exploitation.html`, `prototype/js/exploitation.js`, `prototype/mock-data.js` | Le panier, les devis simulés et les départs illustrent des parcours. La semaine de demandes doit lire les dossiers enregistrés. Une place ou un cheval affiché par la simulation ne renseigne aucune demande réelle. |
| Créer | Contrôle en lecture seule du catalogue SQLite local le 8 décembre, `PRAGMA user_version = 4` | Les onze tables présentes étaient `local_admin`, `equipe_compte`, `collaborateur`, `equide`, `equipement`, `signalement`, `tache`, `tache_evenement`, `zone_plan`, `zone_plan_equide` et `zone_plan_equipement`. Le schéma initial ne comporte ni dossier de réservation, ni contact réutilisable, ni participation, ni séance. L’inspection a porté sur les noms des tables. |
| Créer | Saisie d’appel, liste des demandes à compléter, semaine de demandes, fiche partagée | La saisie, le retour après un appel interrompu, les corrections et la consultation par le moniteur doivent partager l’identifiant du dossier. Le registre Montures existant garde ses propres identifiants. |
| Inconnu | Activités réellement vendues, exemples de familles et de groupes, départs partagés, appareils de l’équipe, exports et fiches opérationnelles | Solliciter une semaine et des exemples anonymisés. Recueillir l’origine des unités, des critères d’affectation, des pouvoirs et de la capacité du pilote avant d’automatiser les étapes concernées. |

## Décisions et interlocuteurs

Situation au **8 décembre 2026**. Les décisions de réalisation ci-dessous sont celles de la démonstration locale. Une réponse de l’établissement doit conserver son auteur, sa date, sa pièce de référence et les activités concernées. Les réponses aux arbitrages V1 sont à reporter dans leur [registre](07-incoherences-et-arbitrages.md).

| ID | Fait exploitable et décision locale | Question à instruire et personne concernée |
| --- | --- | --- |
| D01 · Groupe et contact | Le papier prévoit plusieurs cavaliers [p. 27], la V1 un contact organisateur distinct [p. 3–5]. Pour l’appel **balade en main**, Nikita précise qu’un adulte distinct tient le poney de chaque enfant. Un couple peut accompagner un seul enfant ou mener chacun le poney d’un enfant. Un parent seul pour deux enfants laisse un meneur à trouver. La capture conserve le contact de l’appel, les enfants et les adultes avec leurs rôles, y compris un adulte supplémentaire. | Direction et accueil, vérifier sur une fiche anonymisée le moment où les noms sont connus et comment l’équipe complète les liens manquants avant départ. L’âge admissible reste à préciser par activité. |
| D02 · Départ commun | Nikita confirme que plusieurs dossiers peuvent rejoindre le même départ « en fonction de la disponibilité de l'équipe mais plutôt oui ». Cela précise la relation facultative déjà décrite en V1 [p. 2, 9, 27]. En démonstration, l’accueil regroupe explicitement deux dossiers de même activité, date et heure après avoir vérifié l’équipe. Il peut aussi rattacher un dossier à un départ existant ou l’en retirer. Les opérations portent un auteur et une date. L’agenda regroupe les fiches visibles sous ce départ tout en gardant les numéros de dossier. | Direction et accueil, documenter comment vérifier la disponibilité sur le terrain, qui peut l’attester et quelles capacités s’appliquent à chaque activité. La vérification déclarée pour le regroupement ne calcule pas les places vendables. |
| D03 · Confirmation | Le modèle V1 prévoit demande recueillie, accord sur un créneau disponible puis réalisation constatée. Le versement relève de son propre état. Le périmètre local est la capture d’une demande. | Direction et moniteur, désigner la personne habilitée et la preuve de l’accord. Préciser si l’affectation du cheval est indispensable, ainsi que l’effet d’une modification après accord. Audits 7, 12, 13 et 15. |
| D04 · Champs et étapes | La fiche d’appel accepte des données à compléter. L’âge en années est indépendant d’une date de naissance. L’unité de toute nouvelle mesure est visible et la donnée inconnue garde sa valeur absente. La p. 27 ne précise pas les unités des anciennes fiches. | Accueil et moniteur, distinguer les renseignements utiles dès l’appel de ceux demandés à la confirmation et avant départ. Fournir les mots utilisés pour les niveaux et préciser comment reconfirmer une ancienne mesure. |
| D05 · Poids | E11 rapporte un plafond de 90 kg. Pour toute activité ultérieurement reconnue concernée, 89,9 et 90 kg respectent ce seul plafond, 90,1 kg le dépasse. L’inconnu et chacune de ces valeurs doivent pouvoir être recueillis. L’aptitude d’un cheval fait l’objet d’une décision propre. | Direction et moniteur, préciser activités, cas de poids absent ou ancien, contrôle de confirmation et corrections ultérieures. Le passage de demande à confirmation et sa recette restent conditionnés par cette réponse. |
| D06 · Créneaux et ressources | La **balade en main** décrite se fait sans moniteur accompagnant. La **balade en mer** se fait avec un moniteur, pour un public décrit comme surtout adulte. Pour la **future balade féerique**, Nikita annonce huit enfants au maximum par groupe et un parent obligatoire par enfant. Un deuxième parent pourrait venir avec un supplément dont le montant reste ouvert. L’agenda utilise le souhait exprimé en heure de Guadeloupe. | Direction et moniteur, préciser âges admissibles, ratio d’encadrement en mer, durées, qualifications, ressources disponibles et conditions effectives du projet féerique. À la question regroupant les appellations de balades et leur rattachement, Nikita répond « il y 2, prévu d'en avoir plus ». Le nombre évoqué ne permet pas d’identifier les deux appellations. Faire préciser les termes transcrits et la relation éventuelle avec Chimen. Audits 3, 4, 7, 8 et 12. |
| D07 · Lecture et écriture | L’administrateur attribue explicitement la saisie des demandes. Le compte désigné sur une fiche peut en lire les renseignements utiles en préparation. Pour la balade en main, ce référent peut lire le dossier sans accompagner la sortie. Nikita indique **Chrome** comme navigateur du moniteur dans sa réponse du 8 décembre à la question sur l’appareil et le navigateur de la revue. Le fragment « taxi walki » de la transcription antérieure reste à identifier. | Direction, accueil et moniteur, confirmer les titulaires des droits, la visibilité des coordonnées, les remplacements et la saisie simultanée. Relever l’appareil, son système et la version de Chrome lors de l’essai sur place. Audit 15. |
| D08 · Sources et bascule | La base locale est le support des dossiers de démonstration. La p. 27 documente les rubriques du papier. La transcription du 8 décembre nomme « Timetry » pour l’agenda collectif et « Equimondo » pour les fiches équines. Ces graphies sont à vérifier auprès de leurs utilisateurs. | Responsable des données et direction, identifier chaque outil, son propriétaire et les formats accessibles. Fournir un échantillon anonymisé, les identifiants et dates de mise à jour. Désigner la source faisant foi pour chaque type de donnée. |
| D09 · Capacité et pilote | La fenêtre proposée du 9 au 22 décembre compte dix jours de semaine. Les tailles S/M/L décrivent la complexité. | Nikita, préciser le temps disponible et la date de revue. Direction, choisir personnes, activités et périmètre d’un pilote. Sans ces réponses, aucune date de bascule ni capacité en jours de développement n’est établie. |

## Ordre de travail et critères de passage

Les périodes viennent du plan du 8 décembre. Elles servent à ordonner le travail et la recette au fil des changements. La colonne « critère » décrit la preuve à réunir. Les comportements livrés, les vérifications et les limites sont consignés dans le [compte rendu de recette du sprint](21-recette-s01.md).

| Ticket | Fenêtre proposée et taille | Critère contrôlable et dépendances |
| --- | --- | --- |
| S01-01 · Audit | 9–10 décembre · M | Inventaire ci-dessus. Les preuves V1 permettent la capture des groupes et du souhait daté. Les réponses terrain et le calibrage avant pilote restent ouverts. |
| S01-02 · Dossier | 9–16 décembre · M/L | Une référence porte le contact, les différents participants et les valeurs manquantes. Les précisions reçues ajoutent les liens enfant–meneur de la balade en main et le rattachement facultatif à un départ commun. Une écriture interrompue garde la base cohérente. R01, R05, R09, R12–R14 selon la reprise activée. |
| S01-03 · Appel | 11 et 14–16 décembre · M | Créer avec les informations connues, reprendre sans horaire, retrouver et compléter le dossier. Tester le clavier, les erreurs, les homonymes et la double soumission. R01, R05, R09, R12–R15. |
| S01-04 · Semaine | 11 et 14–18 décembre · M | Les cases de demandes datées ont une fiche et un retour à leur semaine. Vérifier la période, une semaine vide, les jours limitrophes et l’affichage étroit. R01–R03, R15–R16. |
| S01-05 · Partage | 17–18 décembre · M | Le compte d’accueil corrige une fois, le compte désigné retrouve la correction et les autres accès sont contrôlés au serveur. Tester écriture concurrente et révocation. R04, R10–R13. |
| S01-06 · États | 17–18 décembre · M | Présenter séparément demande, informations manquantes et préparation. Vérifier les valeurs frontières. Le contrôle de confirmation attend D03–D06. R05–R08, R18 et R20 si les fonctions associées sont activées. |
| S01-07 · Fiche moniteur | 17–18 décembre · S/M | Lire les caractéristiques du bon cavalier et voir chaque affectation manquante. Limiter la fiche du moniteur à son périmètre. R02, R04–R05, R08–R10, R17/R19 si l’affectation est activée. |
| S01-08 · Recette | 21–22 décembre · M | Exécuter R01–R22 selon leur condition. Pour chaque R, conserver résultat, preuve et motif d’un blocage ou d’une non-applicabilité. Faire noter séparément ce qui a été démontré à l’accueil et au moniteur et leurs observations. |

## Programme de treize sprints

La première réalisation locale de S01 est constatée le **8 décembre 2026**. Les fenêtres de quatorze jours du prompt maître restent les repères de revue, en heure de Guadeloupe. Les résultats se lisent dans la [recette](21-recette-s01.md) et le [point de reprise](reprise-v1.md). La capacité des prochaines sessions reste à préciser avec Nikita, notamment pendant les fêtes.

| Sprint | Période de référence | Résultat visé |
| --- | --- | --- |
| S01 | 09–22/12/2026 | L’accueil saisit un appel une fois et le référent retrouve la correction dans la même fiche. |
| S02 | 23/12/2026–05/01/2027 | Le moniteur prépare sa journée et, dès que les règles sont établies, choisit la monture de chaque cavalier. |
| S03 | 06–19/01/2027 | L’équipe vérifie un échantillon avant de déterminer les données à reprendre et les supports à remplacer. |
| S04 | 20/01–02/02/2027 | Traiter les reports, les changements de participants et d’encadrement constatés en usage. |
| S05 | 03–16/02/2027 | Organiser les départs et traiter les conflits selon les durées, capacités et disponibilités établies. |
| S06 | 17/02–02/03/2027 | Adapter la consultation du moniteur aux appareils utilisés sur le terrain. |
| S07 | 03–16/03/2027 | Relier agenda, tâches et signalements si l’équipe confirme cet usage. |
| S08 | 17–30/03/2027 | Fiabiliser les informations opérationnelles des chevaux et leur historique utile. |
| S09 | 31/03–13/04/2027 | Corriger les lenteurs, erreurs et interruptions observées dans les parcours fréquents. |
| S10 | 14–27/04/2027 | Donner à la direction une lecture des dossiers incomplets et du travail en attente. |
| S11 | 28/04–11/05/2027 | Améliorer le parcours que les retours désignent comme prioritaire. La carte reste candidate si ses données et son usage sont confirmés. |
| S12 | 12–25/05/2027 | Étendre les usages éprouvés aux personnes ou aux activités prêtes. |
| S13 | 26/05–08/06/2027 | Consolider les usages, mesurer les résultats et choisir les priorités du cycle suivant. |

### Sélection du 8 décembre et candidats des deux prochains sprints

La reprise de S01 porte d’abord sur **S01-04** (B32/B36, P0). Étant donné une fiche ouverte depuis l’agenda, quand l’utilisateur revient à la semaine au clavier, le focus doit retrouver le dossier d’origine. La recette R03/R15 doit observer la position du focus. Le premier complément sélectionné est **KH-001**, issu de la préparation quotidienne de S02 et pris en avance dans S01. Le [point de reprise](reprise-v1.md) donne le ticket actif et sa dernière vérification.

| Ticket et source | Priorité, taille, statut local | Résultat attendu, dépendances et vérification |
| --- | --- | --- |
| KH-001 · Préparation du jour pour l’accueil et le référent. E08/E10/E12, B33/B34/B37, proposition du backlog §11 | P1 · M · terminé en démonstration | À la date choisie, retrouver les dossiers visibles et leurs manques depuis les données de l’agenda, puis ouvrir le bon dossier. Les essais comparent les lectures de deux rôles, une journée vide et le retour depuis la fiche sur écran étroit. [Preuves de reprise](21-recette-s01.md#vérifications-de-la-reprise-du-8-décembre) |
| KH-002 · Choix manuel du cheval par le moniteur. E13/E14, B38/B40–B43/B50/B52, D06/D07 | P1 · L · bloqué | Pour un participant d’une séance donnée, retrouver le cheval choisi et l’auteur du choix. Recueillir les critères, restrictions, règles d’occupation et habilitations qui s’appliquent avant d’activer l’écriture. Vérifier R17/R19 et R20 si une ressource est réservée. |
| KH-003 · Examiner les supports à reprendre avec l’accueil. E01/E15, B53–B59, D08 | P1 · M · bloqué | Sur une semaine et une fiche anonymisées fournies par le responsable des données, relever les champs, unités, identifiants, lacunes et divergences, puis faire désigner la source qui fait foi. Les fichiers d’exemple et leur description restent attendus. |
| KH-004 · Essai de reprise pour l’accueil, si une reprise est retenue. B59–B61, P/Q, CA15 | P1 · M · backlog | Après KH-003 et la décision sur les dossiers à reprendre, compter les lignes lues, reprises et en anomalie sur une copie de test. Vérifier les rapprochements ambigus et les écarts dans R21 avant toute bascule. |
| KH-005 / ADM-01 · Dictée de l’administration. E01–E09, E11/E13, B07–B23 et B47–B52 | Le dernier vocal de Nikita, transcrit dans ADM-01 le 9 décembre, demande une confirmation de l’aperçu. Il remplace la création immédiate de KH-005. | La direction peut dicter plusieurs opérations, choisir les actions à exécuter et compléter les fiches sur leur identifiant. L’accueil conserve son droit explicite de saisie. D01 et D03–D07 gardent leur portée pour l’exploitation. [Décisions et preuves](26-recette-adm01.md) |

## Suivi des 66 points du plan

**E** désigne un besoin exprimé selon le document transmis, **P** une proposition et **Q** une question à instruire. Les conditions S01-C du plan obligent à livrer et tester le contrôle dès l’ouverture de la fonction associée. La colonne de droite indique le ticket concerné ou le fait qui conditionne sa mise en œuvre.

| Point | Objet et origine | Ticket ou condition de reprise |
| --- | --- | --- |
| B01 | Inventaire de l’existant · P | S01-01, inventaire au commit initial ci-dessus. |
| B02 | Groupe et contact qui ne participe pas · Q | S01-01/02, D01. Cas de la balade en main décrit par Nikita. Fiche anonymisée attendue pour confronter la saisie aux supports. |
| B03 | Plusieurs dossiers pour un départ · Q | S01-01/04, D02. Regroupement confirmé par Nikita sous réserve de disponibilité de l’équipe, repris en B19. |
| B04 | Signification et autorité de confirmation · Q | S01-01/06, D03. L’accord doit être identifiable indépendamment du paiement. |
| B05 | Personnes, appareils, actions et simultanéité · E05/Q | S01-01/05, D07 et D09. |
| B06 | Portée du plafond annoncé et poids absent · E11/Q | S01-01/06, D05. |
| B07 | Recherche de contact identifiable et sélection explicite · P | S01-03, R09/R10. |
| B08 | Identité et coordonnées utiles · E04/Q | S01-03, D04 et D07. |
| B09 | Contact distinct des cavaliers · P | S01-02/03/07, D01, R09. |
| B10 | Action « Le contact participe » · P | S01-03 si l’identité peut être reprise explicitement, R09. |
| B11 | Identité, âge, poids, taille et niveau par cavalier · E03–E04/P | S01-02/03/07, R02/R09. |
| B12 | Unités, âge et catégories de niveau · E03–E04/Q | S01-01/03, D04, R05/R06. Reprendre le niveau déclaré en attendant un vocabulaire adopté. |
| B13 | Information absente conservée et visible · P | S01-02/03/06/07, R05. |
| B14 | Valeur ancienne à reconfirmer · P | S01-02/03/06 et R14 dès qu’une caractéristique est reprise d’une prestation antérieure. |
| B15 | Pas de fusion sur homonymie ou coordonnées communes · P | S01-02/03, R09/R12. |
| B16 | Caractéristiques dans le contexte de la prestation · P/Q | S01-02, D04. Conserver les valeurs du dossier indépendamment des autres prestations. Historique métier à préciser en S02. |
| B17 | Saisie d’une demande pendant l’appel · E01–E02 | S01-03, R01/R22. |
| B18 | Activité et horaire souhaités, durées et besoins réels · E08–E09/Q | S01-01/03/04, D06. Balade en main et sortie en mer distinguées. La féerique est un projet. Les autres intitulés et horaires du pilote restent à établir. |
| B19 | Rejoindre un départ existant · P/Q | S01-C activé, D02/D06. Regroupement et retrait explicites de dossiers, contrôle des révisions et trace de la disponibilité déclarée par l’accueil. Les règles de capacité et leur application transactionnelle relèvent de B50/B52. |
| B20 | Plusieurs personnes distinctes · P/Q | S01-02/03, D01, R09. |
| B21 | Brouillon repris après interruption · P | S01-03, R05. Sans heure, le dossier doit rester retrouvable. |
| B22 | Obligations de création, de confirmation et de départ · Q | S01-01/03/06, D03–D05. |
| B23 | Correction du dossier et de ses participants · E01/P | S01-05, R04/R11. |
| B24 | État, complétude, préparation · P | S01-06/07, R08/R18. |
| B25 | Report, désistement, ajout et changement de moniteur · Q/P | S01-05 pour les corrections autorisées d’une demande. Politique sur un dossier confirmé à arbitrer en D03 pour S02 ou dès que le pilote la nécessite. |
| B26 | Dépassement et nouvelles vérifications après confirmation · E11/P/Q | S01-06, R06/R07, D03/D05. Obligatoire avant toute confirmation standard pour une activité concernée. |
| B27 | Agenda partagé en cases · E05–E06 | S01-04, R01/R02. |
| B28 | Semaine précédente, suivante, aujourd’hui et dates · P | S01-04, R03/R16. |
| B29 | Sens unique de la case · Q/P | S01-04, D02. Une demande isolée a sa case. Un départ constitué regroupe les seuls dossiers visibles pour le compte connecté. Chaque dossier garde sa fiche. |
| B30 | Heure, activité, contact selon droits, encadrement et manques · E08/P | S01-04/07, R02/R05. |
| B31 | Fiche du bon dossier au clic · E07–E08 | S01-04/07, R02. |
| B32 | Retour à la période et aux filtres disponibles · P | S01-04, R03. |
| B33 | Manques actionnables · P | S01-06/07, R05/R08. KH-001 présente les poids manquants, fiches à compléter et meneurs à désigner dans les dossiers visibles du jour. |
| B34 | Appareils réellement utilisés · P/Q | S01-04, KH-001 et R15 en émulation. D07 détermine les appareils indispensables au pilote. |
| B35 | Libellés compréhensibles indépendamment des couleurs · P | S01-04/07, R15. |
| B36 | Ordre de saisie, clavier, erreurs et valeurs réaffichées · P | S01-03, R13/R15. |
| B37 | Consultation utile au moniteur · E08/E10/E12 | S01-07, R02/R04/R09. |
| B38 | Choix manuel, bon cheval, participant, séance et auteur · E13/P | S02. Devient S01-C si D03 exige l’affectation avant confirmation, R17. |
| B39 | Absence de cheval affecté visible · P | S01-07, R08. |
| B40 | Critères et restrictions individuels des chevaux · E14 | S01-01, entretien moniteur à organiser. Requis avant S02/B38. |
| B41 | Provenance, période et responsable de chaque restriction · P | S02 ou S01-C si des restrictions fondent une sélection. |
| B42 | Indisponible et non vérifié · P | S02 ou S01-C à l’affichage de données équines, R19. |
| B43 | Qui suspend et autorise le retour à l’activité · Q | S02 ou S01-C à l’activation de cette action, D07. |
| B44 | Intervention sanitaire et restriction · E15/P/Q | S02/S03, D08, R19. Demander la décision compétente ou la règle qui les relie. |
| B45 | Critères et autorité pour déclarer la préparation terminée · E10/Q | S02 ou S01-C pour un état « prêt », D03/D06/D07, R18. |
| B46 | Aide au choix après documentation des critères · P | S03 ou ultérieur. La décision appartient au moniteur. |
| B47 | Agenda et fiches lisent le même dossier · E01/E05/P | S01-02/04/07, R01/R04/R22. |
| B48 | Droits à la lecture comme à l’écriture · P/Q | S01-05, D07, R10. |
| B49 | Correction relue depuis un deuxième compte · P | S01-05, R04/R22. |
| B50 | Chevauchement, disponibilité et capacité des ressources · P/Q | S02 ou S01-C dès l’engagement d’une ressource, D06, R20. |
| B51 | Écriture périmée signalée, reprise possible · P | S01-05 pour plusieurs éditeurs, R11. |
| B52 | Créations concurrentes sur ressource limitée · P | S01-C avec B50 ou S02, R20, validation V04. |
| B53 | Outils exacts, responsables, formats accessibles · Q | S01-01, D08, inventaire à compléter avant S03. |
| B54 | Semaine, fiche et cas de groupe représentatifs · P | S01-01, D01/D02/D08. Échantillon anonymisé attendu. |
| B55 | Fiche équine et tâche sanitaire représentatives · E15/P | S02/S03, D08, à examiner avant conception d’une reprise. |
| B56 | Cartographie champs, unités, identifiants, fraîcheur, anomalies · P | S01-01 pour la fiche vierge, D08 pour les mesures sur un échantillon, suite S03. |
| B57 | Source faisant foi pour chaque type de données · P/Q | Décision S01 à obtenir avant bascule, D08. |
| B58 | Exports et interfaces disponibles · P/Q | S03, D08. L’analogie visuelle avec Google Agenda ne définit pas une intégration. |
| B59 | Rendez-vous futurs, participants et ressources à reprendre · P/Q | Bascule, D08/D09. |
| B60 | Import d’essai, bilan et traitement des doublons · P | S03 ou bascule si nécessaire, R21. |
| B61 | Périmètre, date de transition et retour en cas d’incident · P | Bascule, D08/D09 et contrôles ci-dessous. |
| B62 | Démonstration complète de l’appel à la correction relue · P | S01-08, R01–R04/R22. |
| B63 | Parcours, erreurs, doubles soumissions, droits · P | S01-08, CA01–CA07 et CA11 si groupe, R01–R16 selon conditions. |
| B64 | Contrôles de préparation et de ressources · P | S01-08 pour toute fonction activée, CA08–CA14, R08/R09/R17–R20. |
| B65 | Ressaisies, durée, accès et complétude · P | S01-08, indicateurs ci-dessous. |
| B66 | Retours d’usage et ordre des prochains lots · P | S01-08, R22. Revue à organiser avec accueil, direction et moniteur. |

## Données à confronter et conditions de bascule

| Domaine | Ce que l’échantillon documentaire permet de lire | Ce qui manque avant une reprise opérationnelle |
| --- | --- | --- |
| Agenda et réservation | La p. 27 sépare date de balade, heure d’arrivée et heure de départ. Le modèle permet un souhait avant attribution. | Une semaine anonymisée, des identifiants stables, le sens de chaque horaire, les reports/désistements, la date de dernière mise à jour et l’outil actuellement tenu par l’accueil. |
| Contact et cavaliers | La p. 27 contient plusieurs blocs nom, âge, poids, taille, niveau et téléphone. Les champs « Partenaire » et les unités du papier sont à interpréter avec leur auteur. | Un exemple individuel et un exemple de groupe pour vérifier homonymes, coordonnées partagées, trous, unités et valeurs anciennes. Les taux d’anomalie restent à mesurer sur des lignes effectivement reçues. |
| Chevaux et restrictions | Une fiche `equide` locale garde l’identité et une référence facultative. Coordination sait enregistrer une observation et le suivi d’une tâche. | Une fiche cheval et une tâche sanitaire anonymisées, dates, identifiants, autorités de décision et gestion des restrictions. La direction doit désigner la source de référence pour chaque domaine. |

Pour ouvrir un pilote, l’accueil et la direction désignent qui saisit quoi, où et à partir de quelle date. Ils choisissent le minimum à reprendre, font vérifier les correspondances et les nombres de dossiers futurs, instruisent les écarts et recensent les doublons avec leur décision. Si un import sert cette reprise, R21 devient obligatoire. Un responsable doit pouvoir revenir au support convenu et rapprocher les modifications intervenues depuis la bascule. Ces étapes requièrent des pièces, une décision et un essai d’équipe. Le sprint de démonstration ne les a pas constatés.

## Mesure et revue d’équipe

| Indicateur B65 | Observation à faire sur le même type de cas avant et après | Repère d’interprétation |
| --- | --- | --- |
| Saisies du même rendez-vous | Suivre un appel jusqu’à la lecture par le moniteur, compter l’inscription initiale puis chaque recopie entre supports. | La cible du parcours est une inscription et zéro recopie du dossier. |
| Durée de saisie | Chronométrer du début du recueil à la demande retrouvable. Distinguer cas individuel, groupe et appel interrompu. | Comparer des appels comparables, avec effectif et champs manquants indiqués. |
| Consultation moniteur | Depuis la semaine, mesurer le temps pour identifier le bon cavalier et lire sa dernière caractéristique. | Noter le nombre de recherches et les difficultés observées. |
| Corrections | Changer une caractéristique ou une heure et compter les corrections manuelles nécessaires dans les différents supports. | La cible du parcours est une correction relue par les comptes autorisés. |
| Informations manquantes | Avant la prestation, relever les dossiers et les champs encore à compléter selon D04. | Rapporter le nombre au total de dossiers examinés et conserver les cas à reconfirmer. |

Les valeurs initiales et les durées terrain restent inconnues. Le compte rendu de R22 doit distinguer le résultat du scénario automatisé de l’observation des utilisateurs. Lors de la revue B66, consigner date, rôle présent, cas joué, difficulté observée, décision et responsable de la suite. S02 porte d’abord sur la préparation quotidienne et les affectations. S03 porte sur les reprises vérifiées et les enrichissements. Les dépendances d’une confirmation ou d’une bascule doivent être avancées si le périmètre adopté les exige.
