---
name: karukera-semantic-merge
description: Réconcilier une évolution AURUM avec les contrats de routes, formulaires, sessions et états métier DK lors d’une fusion de branches.
---

# Compatibilité AURUM et DK

Partir du HEAD local et d’une copie des changements de travail. Utiliser `git merge-base <head-local> <commit-aurum>` et deux deltas distincts. Le delta du dernier commit mesure la livraison du collègue. Le delta depuis la base commune inclut aussi les changements antérieurs indispensables. Dans la fusion du 9 décembre 2026, le premier parent d’AURUM et l’ancêtre commun de DK différaient.

Former la réunion des chemins modifiés par chaque côté. Pour chaque chemin consigner l’état local, les deux deltas distants, les dépendances, le risque, la règle retenue et le résultat vérifiable. Tracer les inclusions PHP de `public/index.php`, les liens et ancres, les attributs de formulaires, les sélecteurs JS et le service qui écrit réellement dans SQLite. Conserver les références métiers de `docs/04-parcours-client-et-reservations.md` et les arbitrages ouverts.

Conserver le routeur, les droits et la persistance DK tout en raccordant le catalogue, les pages et les retours contextuels AURUM. La demande publique préparée en session et le dossier enregistré au guichet ont des contrats distincts. Tester les deux, y compris le retour à l’offre et la réouverture d’une fiche par identifiant. Vérifier la connexion et les menus avec deux rôles et deux profils navigateur.

Relire les fichiers en conflit à partir des deux sources originales. Comparer les routes, les paramètres, les appels aux services et les sections de vue conservées. Rejouer les assertions des deux parents sur des données fictives. Pour une assertion en échec, reproduire sur le parent approprié, noter si elle préexistait, corriger sur le candidat et rejouer le même cas.
