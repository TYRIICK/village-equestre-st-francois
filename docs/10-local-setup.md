# Installation et démarrage local

Depuis la racine du dépôt, ouvrir PowerShell. Créer le compte une fois, puis lancer le serveur au premier plan.

```powershell
.\demarrer-local.ps1 -Action CreateAdmin
.\demarrer-local.ps1
```

Le mot de passe aléatoire du compte `admin.local` s’affiche à sa création. L’action `ResetAdmin` génère un nouveau mot de passe et invalide les sessions administrateur existantes. Aucun identifiant de connexion combiné à son mot de passe ne doit être enregistré dans Git.

Ouvrir http://127.0.0.1:8081/ et laisser le terminal ouvert. Pour arrêter le serveur, utiliser Ctrl+C. Si le port est occupé, préciser par exemple `-Port 8082`. Sur un autre poste Windows, passer `-PhpExecutable` avec le chemin du PHP local. Cette application utilise le serveur CLI PHP lié à `127.0.0.1`.

```powershell
curl.exe --fail -o NUL -w '%{http_code}' http://127.0.0.1:8081/admin/connexion
```

La commande doit renvoyer `200`. Le serveur affiche les requêtes et codes HTTP dans le même terminal.

PHP CLI 8.4.28, Apache 2.4.71 et les clients MariaDB 11.4.14 et MySQL 9.7.4 ont été trouvés dans WampServer. Le lanceur charge PDO SQLite depuis le dossier d’extensions de PHP. Le compte et les sessions résident dans `.local/`, hors du dépôt et de la racine web. Apache, MySQL et Composer sont superflus pour cette version du prototype.

Voir [l’espace administrateur](13-administration-locale.md) pour les routes, les permissions et la recette.
