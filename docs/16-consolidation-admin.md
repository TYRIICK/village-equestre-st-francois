# Administration consolidée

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

La recette vérifie aussi l’isolation des démonstrations et pages publiques, les permissions des nouvelles fiches et le rejet des retours externes. Le code de connexion, la base locale, les comptes et les migrations restent au schéma 4.

[Recette de la consolidation](11-testing.md#administration-consolidée)
