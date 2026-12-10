---
name: karukera-admin-protection
description: Vérifier qu’une intégration de la vitrine ou du routeur conserve les modules, les rôles et les données de l’administration Karukera Horses.
---

# Protéger l’administration pendant une intégration

Lire la matrice des rôles dans `docs/14-coordination.md`, puis suivre les conditions d’entrée de `public/index.php` vers `app/auth.php`, le contrôleur concerné et `app/views/admin-navigation.php`. Pour les indicateurs, garder les règles de population et de période du [skill des indicateurs](../karukera-indicateurs-admin/SKILL.md). Vérifier sur une instance PHP locale jetable avec comptes fictifs.

1. Relever le code HTTP et la destination des routes de tableau de bord, Aujourd’hui, Mon travail, agenda, demandes, contacts, dictée, séances, montures, Vue du haras et démonstrations. Rejouer l’inventaire en anonyme, direction, collaborateur avec droit de saisie et collaborateur sans ce droit. Comparer les liens visibles et l’autorisation serveur au même rôle. La fonction déclarée d’un collaborateur et son droit technique vivent dans des registres distincts.
2. Vérifier un lien de détail, un retour après correction et la persistance après redémarrage. Exécuter `python scripts/recette-consolidation.py`, `python scripts/recette-adm-registres.py` et `python scripts/recette-pilotage.py`. Pour un changement du tableau de bord, `python scripts/recette-dashboard.py --axe .local/axe-client/package/axe.min.js` ouvre depuis le navigateur les fiches que compte SQLite.
3. Vérifier que les lectures publiques restent possibles avec la session de la direction déjà ouverte. Relever les décomptes ou empreintes des données fictives avant et après les lectures. Tester la déconnexion et le retour au formulaire de connexion. Sur deux serveurs ouverts sur le même hôte, employer des profils ou des jarres de cookies distincts : un changement de port conserve la portée du cookie.

Un menu manquant peut masquer une route encore opérationnelle. Rechercher la perte dans la construction de la navigation puis dans le contrôleur si la requête directe change de résultat. Conserver la version de référence en service jusqu’à la vérification des rôles, de l’intégrité SQLite et des mêmes fiches sur la copie corrigée.
