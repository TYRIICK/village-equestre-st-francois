# Demandes de réservation · Le Haras

Le formulaire enregistre la demande dans Netlify Blobs et en informe `contact.leharas@gmail.com`. Le site affiche une référence et le statut « À valider ». La date et le moment demandés restent des préférences.

L’équipe ouvre le lien de l’e-mail, vérifie la disponibilité, renseigne le jour ainsi que l’heure de début et de fin, puis clique sur **Confirmer et ajouter à Google Agenda**. Les heures sont saisies en heure locale de Guadeloupe. Ce bouton crée un événement confirmé et occupé dans le calendrier privé du Haras, avec l’activité, l’effectif et le contact de retour. Un double clic ne crée qu’un seul événement. Aucune invitation automatique n’est envoyée au client.

Le lien signé est confidentiel et expire après 30 jours. L’ouverture du lien ne confirme rien. Les anciennes demandes déjà inscrites dans l’agenda restent consultables et peuvent être traitées par l’équipe comme auparavant.

## Recette

Lancer la vitrine PHP sur `127.0.0.1:8099` avec `KARUKERA_ENV=local`, `HARAS_FRONT02_PREVIEW=0` et `HARAS_GOOGLE_RESERVATION_PREVIEW=1`. Depuis `vitrine/`, installer les dépendances avec `npm ci`, puis exporter dans un nouveau dossier.

```powershell
node scripts/export-netlify.mjs .local/netlify-recette-reservations --reservation-google
```

Le dossier statique et `netlify/functions/` sont déployés séparément. La fonction répond à `POST /api/reservations/demandes`, `POST /api/reservations/verifier` et `GET` et `POST /api/reservations/confirmer`. Le formulaire réutilise la même clé de demande quand le résultat est incertain. Le navigateur conserve uniquement cette clé jusqu’au reçu.

## Messagerie

Configurer dans Netlify, avec la portée **Functions** :

- `HARAS_RESEND_API_KEY` pour l’envoi de l’e-mail via Resend.
- `HARAS_RESERVATION_FROM` pour l’expéditeur autorisé sur un domaine vérifié dans Resend.
- `HARAS_APPROVAL_SECRET` pour signer les liens de validation. Utiliser une valeur aléatoire d’au moins 32 caractères et la conserver entre les déploiements.

Vérifier la réception d’un e-mail d’essai, l’absence d’événement avant validation et l’apparition d’un seul événement après confirmation. Employer des coordonnées fictives et un calendrier de test pour cette recette.

## Connexion Google Agenda

- Dans le projet Google Cloud `le-haras-adventures`, utiliser le compte de service `reservations-netlify` sans délégation de domaine et sans rôle IAM générique.
- Autoriser cette identité à modifier les événements du calendrier choisi dans Google Agenda. Confirmer que le calendrier et les groupes qui y ont accès correspondent à l’équipe habilitée à traiter les demandes.
- Configurer `HARAS_GOOGLE_CALENDAR_ID` et `HARAS_GOOGLE_SERVICE_ACCOUNT` dans les variables d’environnement du projet Netlify `leharasguadeloupe`. Marquer les deux valeurs comme secrets et choisir le contexte Production. Le code utilise la portée OAuth `calendar.events`.
- En aperçu, vérifier une demande fictive jusqu’à son apparition dans le calendrier configuré. Contrôler le reçu, la référence, l’absence d’invités et de doublon après reprise.

## Mettre le site public à jour

Une fois les deux secrets permanents configurés, lancer la vitrine locale avec les paramètres de la recette, puis exécuter cette commande depuis `vitrine/` dans PowerShell 7 avec une CLI Netlify authentifiée.

```powershell
pwsh -File scripts/publier-netlify.ps1
```

Le script vérifie les secrets de production, exporte le site avec son formulaire, puis publie le site et sa fonction de réservation ensemble. La fonction retrouve les variables du projet à chaque publication. Le script contrôle ensuite la présence du formulaire public et la lecture dans Google Agenda avec une référence fictive, sans créer de demande. La recette d’une première connexion ou d’une rotation inclut aussi le dépôt d’une demande fictive et la vérification de son statut « À valider » dans l’agenda.
