# Restauration vérifiée du point DK du 9 décembre 2026

La branche principale était `main`, au commit `dea64cff07eccea9fd80c325b12353d210b77f31`. Son index représentait ce commit. La copie de travail contenait 33 fichiers suivis modifiés et 119 fichiers non suivis. La référence de sécurité `backup/pre-aurum-fusion-20261209` désigne le HEAD initial. La livraison locale `2a4daeecdd121e905b081cfadde877f00bf9a447` représente exactement les 231 chemins de code de la capture, après normalisation Git des fins de ligne. Les fichiers de travail et les données privées ont une sauvegarde indépendante.

## Ce que contient le point de retour

Le dossier ignoré `.local/fusion2-protection/snapshot/` conserve le bundle vérifié avec toutes les références présentes à sa création, l’index binaire, les entrées de l’index, le statut détaillé, les diffs binaires index/travail, la configuration Git privée, un ZIP des fichiers et un manifeste SHA-256. Les données de travail conservées incluent les profils JSON métier de dictée, le fond aérien local, les pièces jointes au projet et les captures/documents conservés par l’utilisateur. Le manifeste recense les exclusions, dont les caches des dépendances, les profils Chromium et les sessions éphémères. Les copies restent sous la responsabilité du compte Windows local.

Dix bases SQLite ont chacune fait l’objet d’une sauvegarde transactionnelle. Pour chaque base, la version, le schéma ordonné, le contenu logique, `integrity_check` et `foreign_key_check` concordent entre la source et le fichier restauré. La base principale comporte 26 tables, à la version 23. Le résultat d’intégrité est `ok` et le contrôle de clés étrangères est vide. Les empreintes de données et les configurations de machine sont dans le manifeste privé.

## Vérifier et restaurer

Depuis la racine du dépôt, utiliser le Python 3 embarqué qui dispose de `sqlite3`. Les commandes ci-dessous emploient `python` pour ce binaire. Sur ce poste, le raccourci Windows Store peut devoir être remplacé par le véritable exécutable.

```powershell
python .local/fusion2-protection/proteger.py verifier
python .local/fusion2-protection/proteger.py restaurer .local/fusion2-restauration-examen
```

Le dossier de destination doit être neuf. La procédure vérifie l’archive, clone le bundle sans checkout, rétablit l’index et les octets de chaque fichier, reconstitue les bases, puis compare le résultat au point de départ. Le clone emploie le bundle local comme remote. La configuration Git d’origine reste disponible pour un examen séparé sous `snapshot/meta/git/`. La répétition du test utilise un autre nom de destination.

La première restauration complète a réussi dans `.local/fusion2-protection/restauration/`. Les 1 283 fichiers restaurés ont la même empreinte que leur source archivée. Le statut détaillé et toutes les entrées d’index correspondent. Les contrôles portent sur les dix bases en plus de ces 1 283 fichiers. La sortie machine est `.local/fusion2-protection/verification.json`.

La destination contient des données de travail privées. Pour une démonstration ou une recette, partir du code seul et provisionner une base fictive. Pour récupérer un travail plus récent, comparer les bases et les fichiers dans la copie d’examen et conserver les modifications postérieures. Le journal de la copie de revue ADM-01 a reçu des lignes après la capture. Son préfixe initial est resté identique.

Après une promotion volontaire du code, `python .local/fusion2-protection/proteger.py verifier-prive` permet de recontrôler séparément les données privées. La comparaison complète du HEAD, de l’index et du code par `verifier` reste pertinente avant la promotion.

## Évolution observée pendant la revue

Pour revenir uniquement au code DK après la livraison, relever le SHA d’intégration dans le journal privé `.local/fusion2-preuves/livraison.json`. Sur une branche de récupération avec un index propre, `git revert --no-edit <SHA-integration>` crée un nouveau commit et conserve l’historique. Contrôler son résultat par `git diff --exit-code 2a4daee HEAD` lorsqu’aucun autre développement n’a suivi la fusion. En présence de développements ultérieurs, examiner leurs dépendances et résoudre les éventuels conflits sur la branche de récupération. Les fichiers générés de l’étude peuvent rester dans le répertoire ignoré. Le code DK ne lit pas ces produits. Une restauration des données suit un examen distinct des écritures intervenues sur le poste.

Une deuxième sauvegarde transactionnelle de la base principale et sa restauration figurent dans `.local/fusion2-protection/concurrent/20261210T002246Z/`. L’horodatage du nom est UTC. Entre les points de contrôle, la table `dictee_proposition` est passée de zéro à trois lignes. Les autres tables, toutes les lignes initiales et le schéma sont restés identiques. La comparaison n’identifie pas l’auteur des trois propositions. Aucune valeur métier n’apparaît dans ce rapport. L’intégrité et les clés étrangères ont été revérifiées sur les deux copies.

Conserver la base active avec ces ajouts. La restauration initiale reste le témoin d’avant fusion. Pour comparer à l’état concurrent observé avant promotion, exécuter `python .local/fusion2-protection/proteger.py verifier-concurrent 20261210T002246Z`. Après promotion du code, `verifier-prive-concurrent 20261210T002246Z` contrôle les ressources et bases privées. Une nouvelle évolution nécessite de conserver un point distinct et d’examiner ses différences.

## Répétition de promotion

Une répétition sur clone jetable a reconstitué exclusivement les 231 chemins de code et le statut initial de `main`. Les fichiers privés, bases et sessions sont restés dans le dossier principal. Une modification ajoutée après la capture a fait échouer le contrôle préalable alors que le HEAD et l’index du clone restaient dans leur état initial.

Après remise en place du seul fichier fictivement modifié, l’index temporaire de vérification a reconstitué exactement l’arbre de `2a4daee`. Deux avances rapides consécutives ont réussi avec `git merge --ff-only --no-overwrite-ignore`. La première a adopté le commit de la livraison DK, la seconde un commit QA fictif de répétition qui modifiait un fichier DK initialement sale et ajoutait une nouvelle destination. Le HEAD final correspondait au SHA attendu et le statut était propre. La preuve se trouve dans `.local/fusion2-protection/repetition-promotion.json`.

Le script local `.local/fusion2-outils/promotion.py` exige le SHA complet qualifié, l’identité de la branche, les références de récupération et d’intégration, l’index initial, les chemins et les empreintes des fichiers. Un premier passage sans `--appliquer` vérifie le code et son arbre Git. L’option `--appliquer` répète les contrôles avant l’avance. Chaque étape laisse ses fichiers lisibles en cas de divergence.
