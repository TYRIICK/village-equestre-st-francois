# Administration consolidée

La direction doit encore préciser si un contact sans coordonnées entre dans la relance quotidienne et ce que le guichet conserve d’une demande de groupe. Les variantes, leurs conséquences et les tests à préparer figurent dans les [arbitrages ouverts du sprint du 9 décembre](29-sprint-audit-smoon.md#deux-décisions-de-produit).

## ADM-01 · Pilotage et travail du jour

Décision de Nikita du 9 décembre 2026, reprise dans le lot ADM-01, sections 3 et 4. La première section de l’accueil administrateur présente l’activité de l’entreprise. La deuxième ouvre les dossiers à traiter. Les agendas des demandes et des tâches conservent leurs accès. Les besoins et sources métier figurent dans [le modèle V1](06-modele-donnees-et-regles-systeme.md), les [arbitrages 5, 6, 7, 13 et 15](07-incoherences-et-arbitrages.md) et les [décisions D02 à D09](20-sprint-s01.md).

| Lecture | Définition et accès au détail |
| --- | --- |
| Demandes reçues | Dossiers non archivés de `reservation`, par date locale de création. Chaque dossier compte une fois, même dans un départ commun. Les dates souhaitées et les dates de paiement sont indépendantes de cette mesure. Le graphique regroupe les jours en douze intervalles au maximum. Le détail recense les mêmes identifiants. |
| Tâches à échéance et personnes affectées | Tâches en préparation `planifiee` dont l’échéance civile tombe dans la période, tous états d’avancement inclus. Le nombre de personnes compte les responsables distincts. Le détail ouvre les tâches ou les fiches des responsables. Une tâche sans responsable entre dans le nombre à affecter. Les effectifs de présence par créneau restent à établir. |
| Cheptel actif et état déclaré | Fiches `equide` non archivées à la lecture. Chaque fiche entre dans un seul groupe selon la déclaration datée du jour du haras. Une déclaration ancienne ou sans date figure dans « À renseigner ». Un texte libre de motifs peut mentionner plusieurs faits. Cliquer sur un groupe ouvre les montures qui le composent. |
| Places et encaissements | La base locale ne définit ni inventaire de places proposées ni journal des paiements. La capacité reste à renseigner et la source des encaissements est indiquée comme absente. Les démonstrations de devis, de guichet et de caisse restent accessibles depuis la navigation. |
| À traiter et Aujourd’hui | Même lecture des tâches, signalements en attente de tâche, demandes provisoires et fiches marquées à compléter. Les filtres se recoupent, mais une ligne représente un seul objet. Le responsable, l’échéance et la priorité reprennent la fiche. Une priorité saisie « urgent », « urgente » ou « critique » déclenche le filtre Urgences. La date d’échéance commande le retard. Aujourd’hui présente également les tâches terminées ce jour. |

La période par défaut va du lundi au dimanche de la semaine civile en Guadeloupe. Les lectures groupées du tableau de bord partagent une transaction SQLite. Le haut de la page indique l’instant de lecture. Le filtrage fonctionne au clavier avec ou sans JavaScript. Le compteur « Encadrement » ouvre les tâches planifiées sans responsable dont l’échéance tombe sur la période. Dans « À traiter » et Aujourd’hui, « Tâches d’entretien par domaine » répartit les tâches de la sélection entre chevaux, matériel et terrain. Choisir d’abord « Échéances dépassées » ou « Prévues aujourd’hui » permet de voir le domaine et l’échéance ensemble. Un signalement entre dans cette répartition quand une tâche lui a été associée.

La [recette de pilotage](../scripts/recette-pilotage.py) alimente une copie jetable, vérifie les bornes UTC correspondant à minuit en Guadeloupe, les archives, le détail de chaque série et le passage d’un signalement à une tâche urgente sur les deux écrans. Le 9 décembre, les contrôles HTTP et neuf contrôles Chromium ont réussi, avec zéro violation signalée par axe sur le tableau de bord et Aujourd’hui. Les captures fictives à 360 et 1440 pixels sont dans `.local/recette-adm-pilotage/`. Les mesures HTTP d’un essai étaient de 104 ms à l’ouverture du tableau, 35 ms pour la période avec détail et 128 ms pour la fiche de monture. Les suites coordination et consolidation ont réussi sur leurs copies isolées.

## Parcours et navigation

La navigation commune couvre le tableau de bord, Aujourd’hui, les pages de coordination, les fiches et le plan. L’administrateur retrouve les écrans simulés sous **Démonstrations**. Le collaborateur retrouve **Mon travail**, **Agenda** et **Signaler**. Sa visibilité reste limitée à ses propres tâches et aux informations nécessaires pour déposer un signalement.

| Écran | Utilisation |
| --- | --- |
| `/admin/coordination/aujourd-hui` | Examiner les signalements à traiter, les retards, les blocages, les tâches sans responsable, le travail du jour et les résultats. Toute catégorie peut être filtrée. |
| `/admin/coordination/agenda` | Filtrer les échéances par période et statut. Le compte administrateur peut également choisir un collaborateur. |
| `/admin/coordination/mon-travail` | Retrouver et filtrer ses affectations avec le compte collaborateur. |
| `/admin/montures/{id}` | Ouvrir les observations, les tâches, les comptes rendus et les lieux liés d’un cheval ou d’un poney. |
| `/admin/coordination/collaborateur?id={id}` | Ouvrir les responsabilités, le compte associé, les tâches affectées, l’historique et l’agenda filtré. |
| `/admin/coordination/equipement?id={id}` | Ouvrir les signalements, les tâches, les comptes rendus, les événements et les lieux liés à l’équipement. |
| `/admin/vue-haras?zone={id}` | Ouvrir la fiche du lieu, ses liens, les tâches qui y sont nées et le suivi des ressources liées. |

Les fiches, la coordination et le plan lisent les mêmes tâches, signalements et événements SQLite. Une observation ou un défaut ouvre le formulaire avec la ressource présélectionnée. Un signalement permet ensuite de créer la tâche. Depuis un lieu, la tâche peut avoir directement ce lieu pour origine.

Les retours explicites conservent les paramètres de l’écran d’origine, notamment la période, le statut, le collaborateur, le filtre d’Aujourd’hui ou le lieu choisi. Les URL de retour sont limitées aux routes internes autorisées. Le plan mémorise le cadrage dans l’onglet et **Recentrer** rétablit le cadrage initial. La liste donne accès aux 13 lieux dont les contours restent à définir.

Un lien vers un lieu ne prouve aucune occupation. L’emplacement libre d’un équipement reste distinct de ses liens sur le plan. Le rôle d’un équidé comme monture est à distinguer de sa fiche d’identification. Le planning d’activités, l’accueil et la caisse restent simulés et les arbitrages métier restent ouverts.

## Trois parcours de recette sur copie isolée

Le fichier `consolidation-admin-karukera-codex.md` est resté en suspens. Les parcours suivants sont dérivés des priorités communiquées dans le chat.

1. **Cheval et observation** — depuis la fiche, ouvrir le signalement prérempli, créer une tâche et l’affecter. Le collaborateur renseigne le travail effectué. L’administrateur relit le résultat depuis la fiche et son historique.
2. **Équipement et équipe** — depuis la fiche équipement, signaler un défaut et affecter une tâche. Ouvrir la fiche du responsable puis son agenda filtré, réaffecter la tâche et vérifier que le retour conserve la période, le statut et le collaborateur. Le nouveau responsable remet le compte rendu, visible sur l’équipement.
3. **Lieu et travail du jour** — choisir un lieu sans contour par la liste du plan, créer et affecter sa tâche, puis saisir le résultat avec le compte collaborateur. Vérifier le retour au lieu sélectionné et la présence du résultat dans Aujourd’hui.

La recette vérifie aussi l’isolation des démonstrations et pages publiques, les permissions des nouvelles fiches et le rejet des retours externes. Cette première consolidation a été livrée sur le schéma 4. Le schéma déployé depuis ADM-01 et la procédure de vérification figurent dans la [mémoire de reprise](reprise-v1.md).

[Recette de la consolidation](11-testing.md#administration-consolidée)
