---
name: karukera-business-regression
description: Comparer deux versions de Karukera Horses sur les parcours métier, les écritures SQLite et leur relecture après redémarrage lors d’une fusion ou d’un changement transversal.
---

# Vérifier les parcours métier

Retrouver dans `docs/reprise-v1.md` l’état réellement livré et dans `docs/04-parcours-client-et-reservations.md` et `docs/07-incoherences-et-arbitrages.md` la décision que le parcours peut prendre. Prélever la référence dans les fichiers de travail si le sprint y comporte des modifications. Utiliser une base fictive indépendante pour chaque version. Les helpers de `scripts/recette-montures.py` créent une instance sur un port libre de la boucle locale.

- Vérifier le départ public dans `app/client-demarches.php` avec `python scripts/recette-experience-client.py`. Le parcours famille ou groupe de la version de référence conserve son brouillon en session. Contrôler le récapitulatif, la reprise après actualisation et les tables métier avant et après le parcours. Le dossier instruit par l’accueil appartient au registre persistant dont le contrôleur est `app/demandes-controller.php`.
- Pour une évolution de l’agenda, exécuter `python scripts/recette-demandes.py`. Suivre l’identifiant du dossier, les cavaliers, leurs meneurs et le départ commun. Vérifier la révision, le retour au jour choisi et la relecture depuis le compte du référent. Pour une séance en préparation, exécuter `python scripts/recette-seances.py` et conserver séparément l’état de la séance, de la demande et du paiement.
- Pour les effets sur les autres registres, choisir `recette-montures.py`, `recette-coordination.py`, `recette-plan-haras.py` et `recette-consolidation.py` dans `scripts/`. La reprise d’une validation doit conserver le nombre d’objets attendu et leur identité. Après redémarrage, rouvrir la fiche depuis son entrée habituelle et comparer les références en base.

Exemple de défaut observable lors d’un renvoi concurrent de correction de demande : le second formulaire peut perdre un cavalier déjà créé. La recette S01 compare son identifiant et la saisie encore visible. Si une version échoue, rejouer la même entrée sur la référence, relever l’état en base avant toute nouvelle soumission, puis rejouer les deux parcours après correction. Pour les règles de saisie par champ et les fiches partielles, consulter le [skill de saisie progressive](../karukera-saisie-progressive/SKILL.md).
