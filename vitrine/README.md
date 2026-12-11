# Vitrine du Haras de Saint-François

Ce dossier contient l’accueil, les cinq rubriques publiques, les fiches et les demandes fictives. La visite publique reprend le terrain et le maillage de `VISITE_INTERACTIVE`.

## Ouvrir la vitrine en local

Depuis `vitrine/`, avec le PHP 8.4 utilisé pour la recette et l’extension `pdo_sqlite` activée.

```powershell
$env:KARUKERA_ENV = 'local'
php -S 127.0.0.1:8086 -t public public/index.php
```

[Accueil local](http://127.0.0.1:8086/) · [La rencontre](http://127.0.0.1:8086/la-rencontre#preparer-la-visite) · [Plan et accès](http://127.0.0.1:8086/plan-et-acces)

## Compiler la visite et les animations

Depuis `vitrine/`, installer les dépendances épinglées du module d’origine, puis construire les deux fichiers publics.

```powershell
npm --prefix ../VISITE_INTERACTIVE install --no-package-lock
node visite/build.mjs
```

La compilation écrit `visite-public.html` et `front-titres.js` dans `.local/aurum/`. La vue de démonstration et la lecture sans animation sont disponibles dès le premier démarrage.

## Essayer la réservation

```powershell
php scripts/preparer-agenda-essai.php
```

[Choisir un créneau fictif](http://127.0.0.1:8086/client-reservation.html?produit=balad&simulation=agenda). Les créneaux et demandes sont isolés dans `.local/agenda-essai.sqlite`. Les avis d’essai sont des fichiers `.eml` dans `.local/notifications-essai/`. Le reçu affiche « À valider » et le règlement est prévu sur place.

Les prestations annoncées sont chargées depuis `app/catalogue-annonce.json`. Pour renseigner les coordonnées dans l’aperçu, copier `catalogue-public.exemple.json` vers `.local/catalogue-public.json` et renseigner les champs. Pour remplacer la liste annoncée, ajouter un tableau `prestations`. Chaque ligne peut contenir `nom`, `minutes`, `centimes` et `statut` (`a_venir`, `ouverte` ou `a_confirmer`).

## Domaine et réservation

La vitrine est accessible sur [leharasadventures.com](https://leharasadventures.com). La page « Demander une réservation » remet une référence de demande au visiteur. La décision et l’inscription dans Google Agenda appartiennent à l’équipe du Haras.

Pour voir ce formulaire sur la boucle locale, lancer la vitrine avec `KARUKERA_ENV=local` et `HARAS_GOOGLE_RESERVATION_PREVIEW=1`. Le formulaire publié et sa fonction sont décrits dans [Demandes de réservation et agenda](docs/reservations-google.md).

La recette privée de Noël charge son programme depuis `.local/programme-noel.php` quand `HARAS_FRONT02_PREVIEW=1`. En l’absence du fichier de recette, les deux routes de Noël répondent 404.

[Passation de la vitrine à Nikita](docs/passation-vitrine-20261211.md)
