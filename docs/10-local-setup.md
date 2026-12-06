# Installation et démarrage local

Depuis la racine du dépôt, ouvrir PowerShell et lancer le serveur au premier plan.

```powershell
.\demarrer-local.ps1
```

Ouvrir http://127.0.0.1:8080/ et laisser le terminal ouvert. Pour arrêter le serveur, utiliser Ctrl+C. Si le port est occupé, préciser par exemple `-Port 8081` et ouvrir l’adresse correspondante. Sur un autre poste, passer `-PhpExecutable` avec le chemin du PHP local.

```powershell
curl.exe --fail -o NUL -w '%{http_code}' http://127.0.0.1:8080/
```

La commande doit renvoyer `200`. Le serveur affiche les requêtes et codes HTTP dans le même terminal. Le prototype charge son CSS, ses scripts, ses polices et ses illustrations depuis `prototype/`. Il peut également s’ouvrir avec `prototype/index.html`.

PHP CLI 8.4.28, Apache 2.4.71 et les clients MariaDB 11.4.14 et MySQL 9.7.4 ont été trouvés dans WampServer. La configuration PHP habituelle expose PDO MySQL et SQLite. Le lanceur utilise `-n` pour servir la démonstration sans le fichier de configuration WampServer. L’application statique ne requiert ni Apache, ni connexion SQL, ni Composer. Git 2.56 et Node.js 24.22 ont servi à la reprise.
