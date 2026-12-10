---
name: karukera-database-integrity
description: Sauvegarder et comparer la base SQLite locale du haras avant une fusion, une migration ou une restauration.
---

# Conservation de la base PDO SQLite

Identifier le chemin effectivement configuré et les copies de recette. Le fichier historique de l’administration est `.local/admin-auth.sqlite`. Les preuves locales, les anciennes sauvegardes et les caches Chromium peuvent également contenir des fichiers SQLite. Conserver un inventaire de leur rôle.

Ouvrir la source en lecture seule (`mode=ro`). Prendre une transaction de lecture, puis utiliser `sqlite3.Connection.backup` vers un fichier neuf. Cela inclut les écritures validées présentes dans le journal WAL. Calculer la version par `PRAGMA user_version`, l’empreinte du schéma par une lecture ordonnée de `sqlite_master` et les effectifs par table. Une empreinte logique de la sauvegarde et de la source prise dans la même transaction permet de vérifier aussi les contenus sans les imprimer.

Restaurer le fichier sauvegardé dans un deuxième emplacement isolé. Exécuter `PRAGMA integrity_check` et `PRAGMA foreign_key_check`, puis comparer schéma, version et contenu au relevé initial. Une restauration testée de la base v23 a conservé les 26 tables lors de la fusion du 9 décembre 2026. Pour une autre version, utiliser les valeurs de départ effectivement relevées.

Conserver le manifeste et les bases dans un emplacement local privé. Les suites fonctionnelles créent leur propre schéma et des données fictives. Comparer le relevé privé avant et après recette. Si la base de travail évolue, distinguer les écritures utilisateur des effets de la recette avant tout rapprochement. Refaire la restauration dans un répertoire neuf en cas d’erreur d’intégrité et conserver les deux sources.
