# Installation et démarrage local

Sous Windows, double-cliquer sur `ouvrir-admin.cmd`. Le lanceur réutilise le serveur Karukera s’il répond déjà. Sinon, il démarre PHP et ouvre le navigateur Windows après avoir reçu la réponse du formulaire. Il fonctionne sur ce poste avec la politique d’exécution PowerShell en vigueur.

Sur une nouvelle copie du projet, créer le compte une fois depuis l’invite de commandes.

```cmd
ouvrir-admin.cmd --create-admin
```

Le mot de passe aléatoire du compte `admin.local` s’affiche à sa création. `ouvrir-admin.cmd --reset-admin` génère un nouveau mot de passe et invalide les sessions administrateur existantes. Aucun identifiant de connexion combiné à son mot de passe ne doit être enregistré dans Git.

Le domaine est accessible sur http://127.0.0.1:8081/. Le lanceur utilise WampServer à son emplacement vérifié sur ce poste et journalise les erreurs PHP dans `.local/php-8081.log`. Pour arrêter le serveur lancé par ce raccourci, fermer sa console minimisée « Karukera Horses - PHP local ». Pour travailler au premier plan dans un PowerShell configuré pour autoriser les scripts locaux, lancer `.\demarrer-local.ps1` pendant que le port est libre. Les paramètres `-Port` et `-PhpExecutable` de ce script permettent d’adapter le démarrage à un autre poste.

```powershell
curl.exe --fail -o NUL -w '%{http_code}' http://127.0.0.1:8081/admin/connexion
```

La commande doit renvoyer `200`. Le serveur PHP reste lié à `127.0.0.1`.

PHP CLI 8.4.28, Apache 2.4.71 et les clients MariaDB 11.4.14 et MySQL 9.7.4 ont été trouvés dans WampServer. Le lanceur charge PDO SQLite depuis le dossier d’extensions de PHP. Le compte et les sessions résident dans `.local/`, hors du dépôt et de la racine web. Apache, MySQL et Composer sont superflus pour cette version du prototype.

Le premier accès authentifié au [registre Montures](http://127.0.0.1:8081/admin/montures) applique la migration SQLite. Les fiches sont conservées dans `.local/admin-auth.sqlite` lors des redémarrages.

La coordination applique les migrations suivantes depuis la connexion ou une route de coordination authentifiée. Avant de mettre à jour une autre copie ayant une base existante, préparer et vérifier sa sauvegarde SQLite. Voir [le schéma et la procédure de retour arrière](14-coordination.md#données-conservation-et-retour-arrière).

La [vue du haras](15-vue-du-haras.md) utilise le JPEG d’origine placé dans `.local/plan-haras/fond-aerien-detail.jpg`. La liste des lieux reste accessible depuis la page si le fichier manque.

Voir [l’espace administrateur](13-administration-locale.md) pour les routes, les permissions et la recette.
