# S01 · Démonstration et recette des demandes

**Niveau livré le 8 décembre 2026 : démonstration locale de capture et de transmission d’un appel.** Le même numéro de demande suit la saisie à l’accueil, la case de l’agenda, la consultation du moniteur et les corrections. Le [cadrage et ses 66 points](20-sprint-s01.md) recensent les décisions à obtenir avant un pilote.

## Rejouer l’appel

Pour la revue à deux rôles, utiliser le [lanceur de démonstration R22](../scripts/demo-demandes.py). Il prépare une copie temporaire sur la boucle locale avec un compte d’accueil, un compte référent et une balade en main à 09 h 30. Dans le terminal PowerShell décrit en fin de page, lancer `& $pythonRecette scripts/demo-demandes.py --jour 2027-01-10`. Sans `--jour`, le lanceur utilise la date du jour en Guadeloupe. Les adresses de connexion et les mots de passe temporaires sont affichés dans ce terminal.

Ouvrir les deux comptes dans deux profils de navigateur distincts, puis suivre le lien vers la journée. L’accueil complète à **31,5 kg** le poids de Camille. Le référent actualise la fiche et relit le poids. Pour jouer l’appel depuis le début, l’accueil peut aussi saisir une nouvelle demande et lui désigner le référent de démonstration. Appuyer sur **Entrée** dans le terminal termine la démonstration et supprime la copie.

### Relevé terrain R22 à compléter avec l’équipe

Sur le poste de revue, noter la date, les rôles présents, l’appareil, le système et la version de Chrome. Pour mesurer la saisie de l’appel, partir d’une demande vierge sur les deux supports. La balade préremplie sert à mesurer seulement la correction et sa relecture. Utiliser des noms fictifs.

| Observation sur le même type d’appel (B65) | Supports habituels | Démonstration |
| --- | --- | --- |
| Nombre de cavaliers et champs inconnus à l’appel | | |
| Nombre d’inscriptions initiales et de recopies jusqu’au moniteur | | |
| Durée du recueil jusqu’au dossier retrouvable | | |
| Temps et nombre de recherches pour retrouver le bon cavalier | | |
| Nombre de corrections manuelles pour transmettre le nouveau poids | | |
| Dossiers encore incomplets / dossiers examinés | | |

Pour B66, consigner la difficulté dans les mots de l’utilisateur, puis la décision prise, son auteur et la personne chargée de la suite. Les cases vierges indiquent des observations à recueillir.

### Parcours sur une installation locale déjà préparée

1. Démarrer le projet avec `ouvrir-admin.cmd`. Pour la première utilisation sur une copie neuve, suivre le [guide d’installation](10-local-setup.md). Sur une base existante, préparer une sauvegarde SQLite cohérente avant le premier accès qui applique les migrations.
2. Dans **Équipe**, utiliser des fiches et des comptes fictifs. L’administrateur peut **Accorder la saisie des demandes** au compte qui joue l’accueil. Garder un second compte pour le moniteur. Deux profils de navigateur permettent de consulter les deux sessions simultanément.
3. Depuis **Agenda des demandes**, ouvrir **Saisir une demande**. Essayer un contact fictif qui appelle pour deux cavaliers. Sélectionner **Balad a Chouval**, désigner le moniteur et renseigner les caractéristiques connues. Enregistrer en laissant l’horaire et un poids vides. Le dossier reçoit un numéro et figure dans **Demandes sans horaire**.
4. Reprendre ce numéro, saisir le rendez-vous souhaité et distinguer l’arrivée du départ. Le scénario de recette utilise le dimanche 10 janvier 2027, arrivée à 23 h 20 et activité à 23 h 55, pour éprouver la limite de semaine en Guadeloupe. Ces heures fictives ont été choisies pour le test.
5. Avec le compte moniteur, ouvrir la semaine du 4 janvier puis la case de la demande. Lire les cavaliers, le poids manquant et la préparation. **Retour à la semaine** ramène à la période consultée.
6. Dans la session accueil, compléter le poids puis enregistrer. Actualiser la fiche moniteur. La valeur apparaît pour le même cavalier. Pour observer un conflit, ouvrir le formulaire dans deux comptes de saisie, corriger dans le premier, puis soumettre depuis le second. Comparer les versions et reprendre explicitement la correction souhaitée.

### Rejouer les précisions de Nikita

- **Balade en main.** Choisir cette activité, renseigner un enfant et ajouter deux adultes fictifs. Désigner celui qui tient le poney. La fiche identifie le binôme et l’autre adulte présent. Ajouter un second enfant et essayer de lui attribuer le premier meneur. La saisie signale le conflit. On peut conserver ce nouvel enfant avec son meneur à désigner, puis le relier au deuxième adulte. Le référent qui lit le dossier reste indépendant de l’accompagnement sur le terrain.
- **Départ commun.** Créer des dossiers de même activité, date et heure. Depuis une fiche, choisir l’autre demande et indiquer que l’équipe a donné sa disponibilité pour ce regroupement. La semaine présente une case de départ et les liens vers les dossiers autorisés. Pour reporter une demande seule, la détacher avant de changer son horaire. L’action conserve auteur et heure. La demande reste provisoire.
- **Balade féerique.** Le projet prévoit un groupe de huit enfants au maximum, avec un parent distinct par enfant. Un parent supplémentaire peut venir avec un supplément à chiffrer. Ces éléments restent documentés pour le futur parcours. Aucune vente, capacité réservable ou ligne d’encaissement n’a été ouverte.

L’écran d’appel conserve le canal `telephone` et le rôle de chaque cavalier ou adulte accompagnateur. Les devis de groupe gardent leur propre démarche. La consommation de places attend les règles de confirmation et de capacité de D03/D06. L’agenda des tâches et le planning d’exploitation restent accessibles dans la navigation habituelle.

## Comportements livrés par ticket

| Ticket | Livrable, décisions et fichiers | État au 8 décembre |
| --- | --- | --- |
| S01-01 | Audit des écrans, du schéma v4 et du modèle V1. [Inventaire, sources, D01–D09 et suivi B01–B66](20-sprint-s01.md). | Audit technique réalisé. Exemples terrain, capacité de Nikita et décisions de pilote ouverts. |
| S01-02 | Une réservation, son contact versionné et ses participations ordonnées. [Migration 005](../migrations/005-demandes.sql), [binômes et migration 006](../migrations/006-meneurs.sql), [départs et migration 007](../migrations/007-departs.sql), [chargeur](../app/database.php), [dossiers](../app/demandes-data.php), [meneurs](../app/demandes-meneurs.php), [regroupements](../app/demandes-departs.php). D01 s’appuie sur la fiche p. 27 et le cas précisé. D02 permet un départ commun après vérification de l’équipe. | Vérifié sur la démonstration et sur des bases fictives antérieures. |
| S01-03 | Création au téléphone, choix explicite d’un contact connu, ajout de cavaliers, reprise d’appel, conservation de saisie en erreur. [Contrôleur](../app/demandes-controller.php), [formulaire](../app/views/demandes-formulaire.php). D04 reste ouvert pour les champs métier obligatoires. | Vérifié pour les appels fictifs. |
| S01-04 | Semaine de sept jours, aujourd’hui, déplacement entre semaines et liste des demandes sans horaire. [Agenda](../app/views/demandes-agenda.php), [regroupement depuis la fiche](../app/views/demandes-depart.php), [vue commune](../app/views/demandes.php), [styles](../prototype/assets/demandes.css), [routeur](../public/index.php), [navigation](../app/views/admin-navigation.php). | Une case par demande indépendante ou par départ partagé explicitement constitué. |
| S01-05 | Autorisation de saisie explicite, lecture restreinte par dossier, correction et détection de version périmée. [Comptes](../app/auth.php), [action d’habilitation](../app/coordination-controller.php), [écran Équipe](../app/views/coordination.php), couche données et contrôleur S01. D07 reste ouvert pour l’exploitation. | Vérifié avec administrateur, accueil et moniteur distincts. |
| S01-06 | Une demande porte l’état provisoire. La fiche signale manques et absence d’affectation séparément. Le poids est saisi en kg et conservé en grammes entiers. [Fiche](../app/views/demandes-fiche.php) et couche données S01. | Capture vérifiée. Le passage à « confirmé » reste bloqué par D03–D06. |
| S01-07 | Le moniteur désigné consulte ses dossiers, les horaires et les caractéristiques individuelles. L’attribution d’un dossier ouvre cette lecture. La fonction déclarée sur la fiche Équipe n’est pas une habilitation. [Fiche](../app/views/demandes-fiche.php) et requêtes de lecture S01. | Consultation vérifiée. L’affectation d’un cheval dépend de B38–B45. |
| S01-08 | [Recette HTTP et SQLite](../scripts/recette-demandes.py), [recette Chromium](../scripts/recette-demandes-navigateur.py), [contrôle de navigation consolidée](../scripts/recette-consolidation.py). | Recette technique sur copies jetables. Revue avec les utilisateurs et mesures terrain à organiser. |

## Résultats des scénarios

Les vérifications utilisent le routeur normal, plusieurs sessions et des bases jetables. Le compte rendu différencie le comportement observé et la règle métier qui reste à adopter.

| Scénario | Résultat et preuve |
| --- | --- |
| R01 · Créer une demande | Réussi. La création produit un numéro unique. La demande planifiée apparaît dans sa semaine et sa fiche. |
| R02 · Consulter avec le rôle habilité | Réussi. L’agenda et la fiche du moniteur désigné montrent l’activité, le rendez-vous et les bons cavaliers. |
| R03 · Revenir à la semaine | Réussi. Ouvrir puis fermer la fiche du dimanche conserve la semaine du 4 janvier. Une autre semaine a ses propres entrées. |
| R04 · Correction partagée | Réussi. La modification d’une caractéristique par un compte de saisie apparaît à la lecture par le moniteur. |
| R05 · Poids absent | Réussi. SQLite conserve NULL. La fiche indique « Poids à renseigner ». La liste des demandes sans horaire permet de reprendre l’appel. |
| R06 · Valeurs frontières | Réussi pour la capture et le repère affiché. 89,9 et 90 kg sont enregistrés sans signal de dépassement. À 90,1 kg le message invite à vérifier l’activité avec le moniteur. L’application d’un plafond à la confirmation reste bloquée par D05. |
| R07 · Modification après confirmation | Bloqué pour le scénario métier. D03 et D05 doivent préciser la transition et son périmètre. Aucun dossier confirmé dans cette démonstration. |
| R08 · Préparation à faire | Réussi. Une fiche sans cheval indique l’absence d’affectation pour le cavalier et dans la préparation du dossier. |
| R09 · Contact distinct et groupe | Réussi. Le contact garde sa propre identité. Deux cavaliers ont des âges, poids, tailles et niveaux distincts. En balade en main, le parent appelant est repris parmi les adultes sans retaper son nom. Un enfant peut avoir un meneur et un adulte supplémentaire. Attribuer le même meneur à deux enfants est refusé. Un brouillon garde le meneur manquant visible jusqu’à sa désignation. |
| R10 · Droits côté serveur | Réussi. Le compte lecteur se voit refuser les formulaires en accès direct. Après réattribution, l’ancienne fiche devient introuvable pour lui. Les coordonnées du contact sont absentes des vues moniteur. La révocation du droit accueil prend effet sur une session ouverte. |
| R11 · Deux corrections | Réussi. Deux comptes ouvrent la même révision. La seconde écriture reçoit HTTP 409, conserve la saisie et affiche les valeurs enregistrées. La reprise explicite passe un nouveau contrôle de version. |
| R12 · Double soumission | Réussi. Rejouer la création renvoie au même numéro. Rejouer une correction conserve la même révision. Réutiliser la clé avec un autre contenu signale un conflit. |
| R13 · Échec de stockage | Réussi. Une erreur SQLite provoquée au moment d’inscrire un cavalier annule la création du dossier et du contact. Le formulaire revient avec la saisie. Le réessai réussit après levée de l’erreur. |
| R14 · Mesure ancienne | Non applicable aux caractéristiques des cavaliers. La sélection d’un contact connu reprend explicitement ses coordonnées. Sur une nouvelle demande, les mesures des cavaliers sont vierges. Chaque dossier garde les coordonnées qu’il a utilisées. |
| R15 · Clavier et statuts | Réussi dans Chromium. Tabulation, focus visible, activation des boutons, affichage en couleurs forcées, ouverture du départ, correction et retour à la semaine vérifiés. |
| R16 · Jour et heure locale | Réussi. Le rendez-vous du dimanche à 23 h 55 figure dans la semaine qui se termine ce jour-là. Sa fiche conserve aussi l’arrivée à 23 h 20. Les horaires civils suivent `America/Guadeloupe`. |
| R17 · Affectation avec auteur | Non applicable. L’affectation manuelle reste dans le lot de préparation, conditionné par D03 et les critères B40–B43. |
| R18 · Confirmation et préparation | Séparation visible et vérifiée pour une demande provisoire. Le test portant sur une combinaison effectivement confirmée reste bloqué par D03/D05. |
| R19 · Disponibilité et sanitaire | Non applicable. Les demandes ne lisent aucune disponibilité équine ni restriction sanitaire. Le registre Montures conserve sa recette propre. |
| R20 · Dernière place ou ressource | Non applicable pour la consommation de ressources. L’équipe signale sa disponibilité pour le regroupement. Le contrôle de révision protège sa composition. La réservation d’une dernière place ou d’un moniteur attend D03/D06. |
| R21 · Reprise externe | Non applicable. Les migrations 005 à 007 étendent le schéma SQLite local. Aucun agenda ni fichier de cavaliers externe n’a été importé. |
| R22 · De l’appel au moniteur | Réussi en recette technique. Le même numéro et la correction sont relus par le moniteur, y compris après redémarrage du serveur de test. L’accueil et le moniteur du haras doivent encore jouer ce cas. |

## Contrôles et données

- La suite HTTP S01 exerce la migration v4 → v7 et vérifie la conservation d’une monture antérieure fictive. `PRAGMA quick_check` renvoie `ok` et `foreign_key_check` ne signale aucun défaut. Le stockage de démonstration du poste n’a pas servi de base de recette.
- Les suites HTTP **Montures**, **Coordination**, **Vue du haras**, **Consolidation** et **Expérience client** ont réussi. La navigation du collaborateur comporte le nouveau lien vers ses demandes.
- Chromium a passé **40 contrôles S01**. Les pages de saisie, fiche, semaine et départ commun ont été vérifiées à 1440, 834 et 320 px. Axe a relevé respectivement 24, 26, 21 et 21 règles satisfaites, aucune violation et aucun contrôle indéterminé sur ces quatre états. La vérification inclut l’ouverture de la fiche du référent après une correction. Le lecteur d’écran et les appareils physiques de l’équipe restent à tester.
- Le contrôle B19 a regroupé trois appels fictifs en une case après déclaration de disponibilité. Relancer la demande de regroupement conserve le départ. Une fiche rattachée doit être détachée avant un report individuel. Les captures du cas enfant–adulte et du départ commun sont dans `.local/recette-s01/captures/`.
- Dans R22, une soumission de création produit un dossier, affiché dans deux sessions sans recopie. Une soumission de correction met à jour la valeur consultée. Les chronos et les écarts avant/après en situation réelle restent à relever avec l’équipe selon B65.
- Le prototype historique a passé 399 contrôles Chromium. Les dix empreintes documentaires et les dix-sept entrées du registre concordent. Les empreintes de l’édition d’origine des deux fiches métier mises à jour restent dans `prototype/mock-data.js`.
- Les fichiers de pièce jointe, captures, sessions et bases de travail restent locaux. Pour revenir au code v4 après utilisation de v7, conserver une sauvegarde cohérente de v7, puis associer l’ancien code à une sauvegarde v4 vérifiée. Les dossiers créés depuis cette sauvegarde restent dans la copie v7.

La revue B66 doit enregistrer les retours du haras et les réponses datées de leurs auteurs. Les points ouverts, les supports à examiner et les conditions de bascule figurent dans le [registre du sprint](20-sprint-s01.md).

## Vérifications de la reprise du 8 décembre

La session commencée le 8 décembre a été vérifiée jusqu’au 9 décembre 2026. Le 9, le lanceur R22 a été exercé avec deux connexions distinctes sur la boucle locale. Le compte référent a pu lire le poids corrigé et a reçu HTTP 403 sur le formulaire de modification. Le compte accueil a créé un autre appel. L’arrêt par Entrée a fermé le serveur et supprimé la copie temporaire. Chrome est le navigateur indiqué par Nikita pour la revue avec le moniteur.

| Ticket | Scénario exécuté | Résultat |
| --- | --- | --- |
| S01-04 · B32/B36, R03/R15 | Depuis la fiche, revenir au clavier vers un dossier isolé, un membre de départ et une demande sans horaire. Reporter le dossier hors semaine dans une seconde session pendant la consultation. | Réussi. Chromium vérifie la période, l’élément actif et son contour visible. Après report, le focus rejoint l’explication de l’absence du dossier. |
| S01-05 · B23/B51, R11/R12 | Ajouter un second cavalier, puis renvoyer le formulaire déjà reçu avec un changement de niveau. Le test suivait la reprise que proposait l’ancien écran. | Défaut reproduit avant correction avec trois lignes pour deux cavaliers. Après correction, le serveur répond 409, conserve la saisie et offre d’ouvrir le dossier déjà enregistré. La correction suivante utilise l’identifiant du second cavalier. La base conserve deux cavaliers. Le conflit entre deux éditeurs distincts reste reprenable. |
| KH-001 · B33/B34/B37 | Choisir le 10 janvier 2027 depuis l’agenda. Le référent a une demande à 09 h 30 dans un départ partagé et une demande datée sans heure. Un autre dossier du départ est attribué hors de son périmètre. Ouvrir la fiche sans horaire, revenir, puis consulter le lendemain. | Réussi. Deux dossiers, deux cavaliers et un poids à renseigner dans sa journée. Le lien rejoint le bon enfant, la fiche corrigée conserve son numéro, le retour retrouve le focus et la journée suivante est vide. |

La suite HTTP complète des demandes a réussi, y compris la relecture R22 après redémarrage. Pour KH-001, elle vérifie qu’un départ de trois dossiers apparaît une seule fois chez l’accueil et que son référent ne compte que le dossier qui lui est attribué. Après saisie d’un poids, le décompte des poids manquants passe de un à zéro. Un report déplace le dossier au bon jour, les demandes sans date restent hors de la liste quotidienne et une date impossible reçoit HTTP 400. La [recette HTTP](../scripts/recette-demandes.py) conserve ces cas de régression.

La lecture quotidienne utilise `reservation`, `participation` et les départs de la base v7. La requête de [lecture des demandes](../app/demandes-data.php) applique le même périmètre du compte que l’agenda hebdomadaire. Le [contrôleur](../app/demandes-controller.php), la [vue de la journée](../app/views/demandes-jour.php) et la [navigation](../app/views/demandes.php) portent la date jusqu’au retour à la liste. Une demande sans date reste retrouvable dans la semaine sous **Demandes sans horaire**. Une date seule la fait aussi apparaître dans la préparation du jour choisi.

Sur Windows, le contrôle PHP a vérifié la syntaxe des 34 fichiers `.php` sous `app/`, `public/` et `scripts/`. PHP 8.4.28 charge PDO SQLite 3.54.1. Les scripts ont utilisé Python 3.12.16 et Chrome 159.0.8154.58. La recette de consolidation a réussi pour la navigation par rôle et les trois parcours cheval, équipement et collaborateur. Son premier essai en environnement isolé n’a pu joindre le serveur local. La même recette a abouti sur la boucle locale avec l’autorisation requise par cet environnement.

La recette navigateur a réussi **59 contrôles**. Les cinq états, en 1440, 834 et 320 px, tiennent dans la largeur de la fenêtre. Axe 4.10.3, exécuté en 320 px sur ces états, relève 24 règles satisfaites sur la saisie, 26 sur la fiche, 23 sur la semaine et sur le départ commun, 24 sur la préparation du jour, avec zéro violation ou résultat indéterminé. Les captures de la préparation du jour en 1440 et 320 px ont été relues dans `.local/recette-s01/captures/`. L’essai sur les appareils physiques du haras et la validation métier restent ouverts.

Depuis la racine du dépôt, ces commandes utilisent le Python disponible sur ce poste et les dépendances installées dans `.local/`. Les scripts HTTP et Chromium créent et ferment chacun leur serveur sur un port local temporaire.

```powershell
$pythonRecette = 'C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/python/python.exe'
$env:PYTHONUTF8 = '1'
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
& $pythonRecette scripts/recette-demandes.py
& $pythonRecette scripts/recette-demandes-navigateur.py --axe .local/axe-client/package/axe.min.js --captures .local/recette-s01/captures
& $pythonRecette scripts/recette-consolidation.py
```

## Vérification du 9 décembre · Entrée pendant la correction R22

Depuis la préparation du 10 janvier fictif, l’accueil a ouvert la balade de 09 h 30 et saisi **31,5** dans le champ Poids de Camille. Avant le correctif, Entrée lançait une recherche de contact et le formulaire demandait un terme de recherche. Après le correctif, la même touche enregistre la valeur sur le même numéro de dossier. Le retour à la journée replace le focus sur ce dossier et le compteur de poids manquants affiche zéro. Entrée dans le champ de recherche propose toujours le contact connu.

La recette navigateur ci-dessus a passé **66 contrôles Chromium**, en vérifiant les cinq écrans à 1440, 834 et 320 px. Axe a relevé zéro violation et zéro résultat indéterminé sur ces cinq écrans. La recette HTTP et SQLite a réussi jusqu’à la relecture R22 après redémarrage. Un essai complémentaire à deux sessions dans Chrome a vérifié R11. Après une correction concurrente à 29,8 kg, le formulaire garde la proposition à 31,5 kg. Entrée dans le champ Poids laisse la valeur enregistrée intacte. L’activation du bouton de reprise enregistre la proposition et avance d’une seule révision. Ces observations proviennent des copies fictives. Les mesures de l’accueil et du moniteur restent à recueillir.
