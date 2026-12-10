# Coordination quotidienne du haras

## Cartographie de départ

| Besoin | Existant et écart | Modification | Vérification |
| --- | --- | --- | --- |
| Voir les priorités du jour | Tableau des postes, planning fictif | Aujourd’hui lit les échéances, blocages, signalements et comptes rendus | Même tâche visible dans les vues concernées |
| Affecter une intervention | Compte administrateur unique, équipe fictive | Fiche collaborateur indépendante, compte local lié, création et affectation de tâche | Comptes séparés, refus hors périmètre |
| Exécuter un travail | Aucun suivi persistant | Mon travail, avancement, commentaire et compte rendu | Modification autorisée à la personne affectée, conflit sur une version ancienne |
| Suivre chevaux et matériel | Registre Montures en SQLite, aucun inventaire matériel | Équipement identifié, signalement et historique à partir de la ressource | Lien vérifié pour un cheval et un équipement |
| Situer les échéances | Planning d’activités de démonstration | Agenda de coordination par période, avec périmètre par utilisateur | Date et périmètre cohérents avec Mon travail |
| Relier le reste de l’exploitation | Accueil, groupes, planning et caisse essentiellement simulés | Accès conservés et séparation explicite dans le tableau de bord | Aucune session, offre, vente ou règle commerciale créée par la coordination |

## Parcours local

1. Se connecter avec le compte administrateur local et ouvrir **Équipe**. Créer une fiche, puis lui associer un identifiant et un mot de passe locaux. La fonction et les responsabilités décrivent le travail sans conférer de permission.
2. Créer un équipement dans **Équipements**, ou choisir une fiche existante dans **Montures**. **Signaler** enregistre une observation ou un défaut sur la ressource choisie. Un collaborateur peut signaler puis revenir à **Mon travail**.
3. Dans **Aujourd’hui**, l’administrateur ouvre le signalement, crée une tâche, indique une échéance et des consignes, et choisit un responsable. La priorité est un libellé saisi librement. Une tâche sans responsable apparaît comme telle et peut être affectée ensuite.
4. Se connecter dans un autre profil de navigateur avec le compte du collaborateur. **Mon travail** et **Agenda** présentent ses tâches. Depuis une fiche, renseigner l’avancement, éventuellement un commentaire, le motif en cas de blocage et le compte rendu pour terminer.
5. L’administrateur retrouve le résultat dans **Aujourd’hui** le jour de la fin, et peut le relire depuis l’historique de la ressource. L’agenda présente les échéances des tâches, par défaut sur sept jours, en date locale du haras.

Les échéances, dossiers et événements sont affichés depuis SQLite. Les activités, absences, indisponibilités et validations métier signalées comme indisponibles n’ont pas encore de données dans ce registre. La création d’une tâche décrit un travail prévu. L’état terminé reflète une réalisation déclarée et datée. Il ne valide ni une qualification ni l’aptitude d’un cheval.

## Permissions et statuts

| Action | Super-administrateur local | Collaborateur local |
| --- | --- | --- |
| Consulter la coordination | Aujourd’hui, équipe, équipements, historique par ressource, toutes les tâches et échéances | Tâches et échéances affectées à sa propre fiche, détail et historique de ces tâches |
| Signaler un fait | Oui | Oui, avec le nom de la ressource à sélectionner |
| Créer les fiches et comptes locaux | Oui | Accès réservé à l’administration |
| Créer une tâche, affecter ou réaffecter | Oui, tâche ouverte | Accès réservé à l’administration |
| Mettre à jour, bloquer, commenter et remettre un compte rendu | Consultation des résultats | Sur la tâche ouverte dont il est le responsable |
| Valider une réalisation, statuer sur la disponibilité ou signer | À arbitrer avant activation | À arbitrer avant activation |

Cette matrice est une proposition technique **limitée au développement local**, pour rendre le parcours demandé utilisable. Les rôles documentés d’exploitant, direction, responsable d’exploitation, accueil et moniteur ne sont pas assimilés à ces deux rôles de connexion. L’autorité d’approbation, de signature, de diffusion et la matrice en exploitation restent à confirmer avec la direction, en particulier l’audit 15.

Depuis S01, **Équipe** permet également à l’administrateur d’accorder ou de retirer la saisie des demandes à un compte actif. Cette habilitation ouvre tous les dossiers d’appel en lecture et correction. Par défaut, un collaborateur lit seulement les demandes dont il est le moniteur désigné, avec la fiche des cavaliers. Voir le [parcours et ses contrôles d’accès](21-recette-s01.md).

La tâche démarre **À faire**. La personne affectée peut passer entre **À faire**, **En cours** et **Bloquée**, ou terminer. Un blocage demande un motif. La fin exige un compte rendu et horodate la réalisation déclarée. **Terminée** est terminal dans ce jalon. Une approbation, une réouverture ou une correction après fin demandent une règle adoptée. Une réaffectation ouverte conserve le statut et ajoute un événement.

## Données, conservation et retour arrière

`collaborateur` est une fiche d’équipe. `equipe_compte` établit au plus un lien de connexion locale vers cette fiche. `equipement` est un matériel identifié. `signalement` référence exactement un `equide` ou un `equipement`. `tache` référence un signalement ou un lieu du plan et éventuellement un responsable. `tache_evenement` est un journal ajouté dans la transaction de mutation, protégé contre la modification et la suppression. Les auteurs sont les identifiants de connexion et les horodatages sont stockés en UTC. Les échéances sont des dates civiles.

Les migrations [002](../migrations/002-coordination.sql) et [003](../migrations/003-equipe-comptes.sql) complètent la base PDO SQLite locale existante dans une transaction. Les clés étrangères sont actives. Les créations utilisent une clé de requête et comparent le contenu avant de réutiliser un résultat. Le suivi et la réaffectation contrôlent la révision pour refuser une écriture périmée. Les secrets, données locales et copies de sauvegarde sont ignorés par Git.

MySQL/MariaDB restent des orientations pour un déploiement partagé. Leur adoption demandera un plan testé de portage des tables, index, transactions, journaux et comptes. Le choix de SQLite pour ce poste évite un second stockage et fournit l’intégrité transactionnelle nécessaire à ce jalon.

Une sauvegarde cohérente de la version 1 a été produite avec l’API de sauvegarde SQLite avant l’activation locale, dans `.local/backups/`. `PRAGMA quick_check` a renvoyé `ok` et les comptes de lignes de l’administrateur et des montures ont été relevés. Pour revenir en arrière, arrêter PHP, conserver une copie intègre de la base la plus récente, puis restaurer la sauvegarde v1 avec le code v1. Les opérations entrées depuis la sauvegarde restent consultables après reprise du code et de la copie v3 correspondants. Éviter de mélanger manuellement les deux fichiers. Vérifier `quick_check`, les nombres de fiches et la connexion après restauration. Cette procédure n’a pas été exécutée sur vos données.

## Registres progressifs du lot ADM-01 · 9 décembre 2026

Le lot reprend la décision de Nikita dans `PROMPT-CODEX-KARUKERA-REFONTE-ADMIN-LOT-01.md`, sections 3 et 5 à 8. **Équipe**, **Montures** et **Saisir une tâche** enregistrent les renseignements connus dans la base locale. La dictée présente les mêmes objets dans un aperçu révisable. Une confirmation crée un identifiant utilisable immédiatement. Le numéro affiché sur une fiche anonyme provient de sa clé SQLite. Une personne peut avoir une fonction renseignée avant son nom. La création de son compte et l’octroi de droits restent des actes explicites.

| Écran | Données enregistrées et règle de lecture |
| --- | --- |
| Montures | Nom et photo au premier niveau. Type, identification, âge déclaré ou estimé, référence de l’âge, poids en kg et date du poids restent facultatifs. L’âge connu seul se rapporte au jour de la déclaration ou à la date précisée. La naissance conserve sa propre date. |
| Disponibilité déclarée | La fiche conserve un état déclaré, ses motifs et la date d’observation lorsqu’elle est connue. Plusieurs motifs peuvent expliquer le même état. Ces observations alimentent la consultation du registre. Toute affectation en séance attend les règles des audits 5 à 7. |
| Documents et palmarès | Le texte sur le passeport, les pièces réellement reçues et les résultats sont distincts. Les JPEG, PNG, WebP et PDF de 4 Mio maximum sont enregistrés avec leur fiche dans SQLite et servis après contrôle d’accès. Une photographie refusée lors de la saisie laisse la fiche accessible. Les résultats peuvent avoir un événement, une date ou un classement, et les notes de palmarès antérieures restent consultables. |
| Tâches | La préparation contient les champs connus, le domaine d’entretien et le responsable proposé. L’action **Planifier** vérifie le titre, les consignes et l’échéance. Le collaborateur retrouve alors la tâche dans son travail. Une préparation archivée reste consultable par son identifiant et garde ses événements. |

Les [migrations des fiches](../migrations/009-fiches-progressives.sql), [des préparations](../migrations/011-preparation-et-archives.sql) et [des observations](../migrations/022-precisions-registres.sql) conservent les clés et liens antérieurs. Les fichiers joints font partie de la sauvegarde SQLite.

La [recette HTTP des registres](../scripts/recette-adm-registres.py) du 9 décembre a relu une monture initialement anonyme, âgée de huit ans estimés au 9 décembre. Une photo et un poids illisibles ont laissé l’âge enregistré. La réponse HTTP authentifiée de la fiche a pris 38,2 ms sur un essai local, hors rendu navigateur. Un second envoi a complété la même fiche avec une photo WebP et un poids de 343,5 kg. Le test a comparé la photo et le passeport PDF fictif aux originaux octet par octet. L’URL du passeport sur la fiche d’une autre monture a renvoyé HTTP 404. Le résultat fictif « Rencontre fictive · Deuxième » a conservé sa date inconnue après archivage. La recette a aussi vérifié le conflit de révision, le rejeu de la pièce, le maintien d’une fonction sur saisie invalide, l’absence de compte créé et l’historique d’une tâche de terrain sur le même responsable. `quick_check` a renvoyé `ok` et `foreign_key_check` aucune ligne. Les recettes Montures, Coordination et Vue du haras ont réussi sur des copies jetables.

## Lots suivants

| Priorité | Parcours attendu | Dépendances et critère de recette |
| --- | --- | --- |
| 1. Routines et consignes | Définir une fréquence adoptée, produire et exécuter des tâches prévues | Fréquences, exceptions, validation et rôles validés. Tester les réessais et les échéances sans doublon |
| 2. Suivi des chevaux | Consigner un mouvement, une intervention et une décision de disponibilité attribuée | Audits 5, 6 et 7, documents autorisés. Vérifier l’historique et l’absence de changement automatique d’aptitude |
| 3. Maintenance et stocks | Suivre défaut, intervention et mouvements d’un consommable | Unités, seuils et responsabilités confirmés. Rejouer les mouvements, vérifier quantité et historique |
| 4. Installations | Déclarer une indisponibilité, une occupation ou une intervention | Inventaire et capacités adoptés. Vérifier les chevauchements selon les règles de chaque espace |
| 5. Activités et planning | Planifier et relier les ressources et les groupes | Capacités, qualifications et contraintes documentées. Tester les collisions et la période par ressource |
| 6. Accueil et groupes | Enregistrer dossier, demande, devis et réservation avec leurs états | Offres adoptées, délégations et délais arbitrés. Tester accord, capacité, refus et données historiques |
| 7. Caisse et pilotage | Percevoir, rapprocher, enregistrer dépenses et clôturer | Politique de ventilation et signature, audit 13. Tester rejouabilité, séparation attendu/perçu et définitions des indicateurs |

[Reprise technique](reprise-v1.md) · [Administration locale](13-administration-locale.md) · [Recette](11-testing.md)
