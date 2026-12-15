# Raccordement du Haras à un back-end o2switch

## Mise à jour du 15 décembre · miroir des demandes

Le tableau de bord répond en HTTPS sur `admin.leharasadventures.com`. Le point de réception `/api/netlify/demandes` retourne HTTP 405 pour un GET. Ce contrôle confirme que la route répond et ne valide aucune écriture MySQL.

Le [patch de fusion](patches/raccordement-reservations-miroir.patch) s’applique depuis la racine de la vitrine actuelle avec `git apply --check chemin-du-patch`, puis `git apply chemin-du-patch`. Il conserve Blobs, la validation Google Agenda, les courriels et le parcours de Noël. Il ajoute un miroir des cinq offres déjà prises en charge dans le paquet reçu. Les demandes de Noël restent dans Blobs jusqu’à validation de leur format par l’administration. Une copie échouée peut être reprise par référence avec l’export paginé. La recette locale a vérifié la persistance avant envoi, le reçu malgré la panne du miroir, le rejeu, la signature et la pagination.

L’activation exige `KH_MODE=mirror`, un `KH_MIRROR_SECRET` partagé avec o2switch et un `KH_EXPORT_SECRET` distinct. Prévoir des valeurs de recette dans un environnement isolé. Le rattrapage doit utiliser le point `/.netlify/functions/kh-export` avec son jeton et doit commencer en simulation. Vérifier l’accusé de réception de la requête signée, une seule fiche après rejeu et les compteurs d’import avant toute activation en production. Les secrets restent dans les configurations serveur. L’archive o2switch `01-o2switch.zip` et le code du récepteur n’étaient pas fournis dans cet échange.

## Architecture cible

| Adresse | Destination | Usage |
|---|---|---|
| `leharasadventures.com` | Netlify | Vitrine publique, visite 3D et parcours de réservation actuel |
| `api.leharasadventures.com` | o2switch | API PHP de Nikita et stockage MySQL côté serveur |
| `admin.leharasadventures.com` | o2switch | Espace d’administration de Nikita, avec sa propre session |

Le 14 décembre 2026, Netlify affiche **Current repository → Not linked** sur le projet de la vitrine. Un push sur le dépôt GitHub actuel sert à partager le code. Pour vérifier le front dans cet état, utiliser un déploiement de prévisualisation explicite à partir de l’export de la vitrine. [Paramètres du projet](https://app.netlify.com/projects/leharasguadeloupe/configuration/developer-settings#repository)

Les deux sous-domaines ont été publiés en **A → 109.234.166.148**, avec un **TTL de 3 600 secondes**. La zone autoritative, Cloudflare et Google ont renvoyé la même adresse le 14 décembre. Le domaine principal a répondu en HTTPS 200. [Zone DNS Netlify](https://app.netlify.com/teams/tyriick/dns/leharasadventures.com)

Le 14 décembre, un résolveur système renvoyait encore `NXDOMAIN` pour `admin`, tandis que les quatre serveurs autoritatifs, Google et Cloudflare répondaient avec l’IPv4 correcte. Ce décalage est compatible avec un cache négatif en amont. Purger le cache Windows ne purge pas le cache du résolveur réseau. Vérifier le DNS directement contre `8.8.8.8` ou `1.1.1.1` et conserver les enregistrements existants. [RFC 2308, caches DNS négatifs](https://www.rfc-editor.org/info/rfc2308/)

## Remettre les hôtes o2switch en service

| Vérification du 14 décembre | Résultat |
|---|---|
| `http://admin.leharasadventures.com/` | HTTP 200, index de répertoire Apache `Index of /` |
| `http://admin.leharasadventures.com/admin` et `/admin/connexion` | HTTP 404 |
| `http://api.leharasadventures.com/api/health` | HTTP 404 |
| HTTPS sur les deux hôtes | Certificat autosigné rejeté, y compris en contactant directement l’IPv4 |

1. Dans **cPanel → Domaines**, vérifier les deux racines de documents et les associer aux répertoires publics des applications PHP de Nikita. Désactiver l’indexation de répertoire sur ces racines via l’outil **Indexes** de cPanel ou `Options -Indexes` dans le `.htaccess` si l’hébergement autorise cette directive. Conserver la configuration et le stockage privés hors de ces racines.
2. Dans **Sécurité → Let's Encrypt SSL**, émettre un certificat couvrant les deux noms avec la validation **HTTP-01**, puisque la zone DNS reste chez Netlify. Les deux hôtes doivent répondre sur le port 80 et laisser Apache servir `/.well-known/acme-challenge/` depuis leur racine publique. Une fois le certificat et sa chaîne vérifiés, rediriger le trafic HTTP vers HTTPS, en préservant le chemin de validation ACME. [Documentation o2switch sur HTTP-01](https://faq.o2switch.fr/cpanel/securite/lets-encrypt-ssl-gratuit/)
3. Raccorder le routeur de l’application PHP de Nikita et servir le formulaire de connexion en HTTPS sur `/admin/connexion`, chemin de recette repris du code historique. Publier `GET /api/health` qui retourne directement HTTP 200, `Content-Type: application/json` et `{"ok":true}`. Utiliser une base de test et un compte dédié pour la recette métier. Faire converger les routes avec Nikita si son back-end suit une convention différente.
4. Depuis la racine du dépôt, exécuter `python scripts/verifier-o2switch.py`. Le script vérifie d’abord le DNS système, puis contacte directement l’IPv4 o2switch même si le DNS système échoue. La connexion présente le nom public au serveur TLS et valide le certificat contre ce nom. Le script vérifie ensuite le JSON de l’API et le formulaire POST de l’admin. Le code de sortie est 1 si un contrôle échoue. La recette de connexion réelle et de persistance MySQL se fait ensuite sur des données fictives. L’URL publique de recette est `https://admin.leharasadventures.com/admin/connexion`.

## Reprendre le code

- Le socle PHP de reprise est sur [correction/audit-smoon-20261209 au commit 30f2894](https://github.com/TYRIICK/village-equestre-st-francois/tree/30f2894d4609831d40c5c1ec28a488c55baec6e9). Il contient la connexion `/admin/connexion`, la file `/admin/demandes`, le stockage PDO SQLite et ses migrations. [Procédure locale](reprise-v1.md)
- [fusion-test-1 au commit 0894688](https://github.com/TYRIICK/village-equestre-st-francois/tree/0894688dd09f03e30d9e8f9b9d6ca1ad349dc5b4) conserve la première fusion avec la visite. [AURUM-vitrine-20261211](https://github.com/TYRIICK/village-equestre-st-francois/tree/007d3ee80f4174e8e79ea85785276f158d0b6f05/vitrine) documente la vitrine Netlify. Ces références permettent de reprendre le code. Toute restauration de données exige de retrouver et vérifier une sauvegarde séparée.
- Le routeur PHP de reprise répond 404 hors du serveur PHP CLI sur `127.0.0.1`. Le code d’administration local nécessite une adaptation et une revue avant exposition sur un hébergement HTTP. Pour le premier essai, utiliser une route de test indépendante sur o2switch. [Contrôle d'entrée du routeur](../public/index.php)
- La [recette des demandes](../scripts/recette-demandes.py) a réussi le 14 décembre sur PHP 8.4 et une base SQLite fictive, y compris la relecture après redémarrage. Le passage de SQLite à MySQL constitue une migration distincte. Préparer d’abord le schéma MySQL et les correspondances sur des données synthétiques.
- Le parcours public de réservation passe par `/api/reservations/*`. Le code Netlify utilise Blobs pour stocker les demandes, le courriel pour les notifier et Google Agenda après validation. La visite publique est compilée par `node visite/build.mjs` côté vitrine. Le premier essai utilise un préfixe distinct des réservations.

## Préparer le premier essai

Nikita fournit **les deux cibles DNS**, **l’origine HTTPS de prévisualisation** et **le contrat de son API de réservation** dès qu’il est disponible (méthode et route, exemple de JSON fictif, codes de réponse et authentification prévue). Pour le premier essai, un `GET /api/health` qui retourne HTTP 200 avec un objet JSON `{"ok":true}` suffit. Cette route vérifie la disponibilité HTTP. Placer les données et fichiers privés hors de la racine publique. [Sélecteur PHP o2switch](https://faq.o2switch.fr/cpanel/logiciels/hebergement-php-multi-version/)

Côté Netlify, appliquer la règle suivante **dans une prévisualisation isolée**, avant toute règle générique du fichier de routage. Remplacer le domaine fictif par l’origine fournie. La règle redirige uniquement le chemin de test et peut être retirée en une ligne.

```text
/api/o2switch/health https://apercu-backend.example.invalid/api/health 200
```

Le chemin `/api/o2switch/health` ne doit contenir ni identifiant ni donnée personnelle. L’accès administratif et ses sessions restent sur une origine prévue à cet effet pendant cet essai. [Règles proxy Netlify](https://docs.netlify.com/manage/routing/redirects/rewrites-proxies/)

```powershell
$backend = 'https://apercu-backend.example.invalid'
$apercu = 'https://apercu-vitrine.example.invalid'
foreach ($url in "$backend/api/health", "$apercu/api/o2switch/health") {
    $reponse = Invoke-WebRequest -Uri $url -TimeoutSec 10 -MaximumRedirection 0
    if ($reponse.StatusCode -ne 200 -or
        $reponse.Headers['Content-Type'] -notmatch 'application/json' -or
        ($reponse.Content | ConvertFrom-Json).ok -ne $true) {
        throw "Réponse inattendue sur $url"
    }
    Write-Output "OK $url"
}
```

Ouvrir ensuite la visite 3D de la prévisualisation et vérifier le chargement de la carte et du formulaire en largeurs mobile et ordinateur. Confirmer que le formulaire continue d’appeler le parcours Netlify existant. Une fois la liaison prouvée, tester l’enregistrement d’une demande fictive dans MySQL, sa remontée dans l’administration et le rejeu de la même référence. Tester ensuite la notification et la validation vers un agenda d’essai selon le contrat convenu.

## Configuration à partager entre développeurs

Partager les noms de variables, leur rôle et des valeurs fictives dans un `.env.example`. La fonction Netlify lit `HARAS_RESEND_API_KEY` et `HARAS_RESERVATION_FROM` pour l’envoi, `HARAS_GOOGLE_CALENDAR_ID` et `HARAS_GOOGLE_SERVICE_ACCOUNT` pour l’agenda, et `HARAS_APPROVAL_SECRET` pour la validation des demandes. Le routeur PHP local utilise `KARUKERA_ENV=local`. Configurer chaque valeur réelle dans l’environnement serveur qui l’utilise. [Variables des fonctions Netlify](https://docs.netlify.com/build/functions/environment-variables/)
