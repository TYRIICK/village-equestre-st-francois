# Reprendre Karukera Horses

- Lire [l’état du projet et l’index de reprise](docs/reprise-v1.md), puis [la mémoire métier](docs/00-INDEX.md).
- Consulter la fiche métier pertinente, le modèle V1 et le registre des arbitrages avant de modifier un parcours. Conserver les références de source et les décisions datées.
- Le registre Montures utilise la table `equide` dans la base PDO SQLite locale existante. Consulter le [schéma déployé](docs/reprise-v1.md#registre-des-montures) avant une évolution et versionner les changements dans `migrations/`. Les emplacements et montures anonymes du planning restent des données de démonstration.
- Préserver le prototype, ses ressources locales et ses parcours clients et internes. Utiliser uniquement des données fictives dans la démonstration.
- Garder les montants en centimes et les états de séance, réservation et encaissement indépendants. Une estimation ou un acompte ne confirme pas une réservation.
- Exécuter les contrôles du parcours touché et documenter les résultats dans la mémoire de reprise.
- Garder secrets, données réelles et fichiers de travail locaux hors de Git. Tout démarrage de démonstration doit rester sur la boucle locale.
