# Reprendre Karukera Horses

- Lire [l’état du projet et l’index de reprise](docs/reprise-v1.md), puis [la mémoire métier](docs/00-INDEX.md).
- Consulter la fiche métier pertinente, le modèle V1 et le registre des arbitrages avant de modifier un parcours. Conserver les références de source et les décisions datées.
- Le registre Montures utilise la table `equide` dans la base PDO SQLite locale existante. Consulter le [schéma déployé](docs/reprise-v1.md#registre-des-montures) avant une évolution et versionner les changements dans `migrations/`. Les emplacements et montures anonymes du planning restent des données de démonstration.
- Pour la coordination de l’équipe, consulter [le parcours, la matrice locale et les lots suivants](docs/14-coordination.md). Les fonctions du haras n’accordent pas de droits techniques par déduction. Garder les validations et règles de disponibilité en attente des arbitrages documentés.
- Pour la [vue du haras](docs/15-vue-du-haras.md), conserver le fond réel hors de Git. Les contours sont des coordonnées relatives au JPEG de référence. Un lieu sans contour reste dans « À positionner » et un lien de ressource ne prouve aucune occupation.
- Pour la [visite du village issue d’AURUM](docs/19-fusion-test-1.md), conserver la lecture seule depuis la vitrine et réserver le suivi au super-administrateur depuis la Vue du haras. Utiliser le terrain fictif du module et respecter les repères indépendants des deux plans.
- Pour reconstruire le front AURUM ou vérifier une fusion, consulter le [dossier Fusion test 2](docs/fusion-test-2/00-EXECUTIVE-SUMMARY.md). Le mode ordinaire utilise la visite fictive. L’étude locale reconstruit les données géographiques depuis des commits identifiés et les conserve sous `.local/`.
- Préserver le prototype, ses ressources locales et ses parcours clients et internes. Utiliser uniquement des données fictives dans la démonstration.
- Garder les montants en centimes et les états de séance, réservation et encaissement indépendants. Une estimation ou un acompte ne confirme pas une réservation.
- Exécuter les contrôles du parcours touché et documenter les résultats dans la mémoire de reprise.
- Garder secrets, données réelles et fichiers de travail locaux hors de Git. Tout démarrage de démonstration doit rester sur la boucle locale.
