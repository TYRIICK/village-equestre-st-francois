---
name: karukera-safe-git-integration
description: Protéger l’état Git et les fichiers privés du haras avant une intégration de branches ou une reprise de modifications non commitées.
---

# Point de récupération Git du haras

Relever `git rev-parse --show-toplevel`, le HEAD complet, les remotes, `git worktree list --porcelain` et les éventuels marqueurs de fusion ou rebasage. Conserver les sorties de `git status --porcelain=v1 -z --untracked-files=all` et `git ls-files --stage -z` dans une destination privée ignorée.

Créer une branche de récupération sur le HEAD identifié. Archiver séparément l’index binaire, les diffs index/travail, les fichiers de travail octet par octet, les non-suivis métier, la configuration et les ressources locales utiles. Inventorier les exclusions, dont profils Chromium et sessions actives. Une copie récursive de `.local` peut englober des worktrees et sa propre destination. Pour SQLite, passer par la sauvegarde transactionnelle. Le 9 décembre 2026, 119 fichiers métier non suivis auraient échappé à la seule création d’une branche.

Pour une restauration autonome, `git bundle create projet.bundle --all`, puis `git bundle verify projet.bundle`. Sur un clone neuf sans checkout, restaurer l’index brut dans le Git du clone et les fichiers à leurs chemins relatifs. Si l’index contient des objets ajoutés jamais commités, préserver ces blobs séparément ou les rendre accessibles dans l’archive privée. Comparer les entrées d’index, le statut détaillé et les SHA-256 du travail, y compris les terminaisons de ligne. Conserver les copies privées hors du document root.

Avant la promotion, refaire la comparaison avec le dépôt principal et relever les nouveaux commits ou fichiers. Réconcilier toute évolution dans la branche isolée. En cas de divergence inexpliquée, restituer la sauvegarde dans un dossier neuf et comparer les versions avant toute intervention sur la copie exploitée.
