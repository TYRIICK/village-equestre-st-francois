# Carnet du Haras de Saint-François

## Composition publique

- [Accueil](http://127.0.0.1:8081/). Le titre « L’île, au rythme du cheval. » et le portrait de l’alezan forment une ouverture asymétrique. Sur téléphone, le titre et les actions précèdent l’image recadrée. L’exploration mène à une scène sur les gestes de pansage, puis aux informations pratiques et au code de localisation.
- [Activités](http://127.0.0.1:8081/client-vitrine.html). Une liste donne accès aux cinq aperçus documentaires. Le choix, son résumé, son illustration et le lien vers la fiche changent ensemble. Les filtres et les choix sont conservés dans l’URL. Les flèches déplacent le focus et Entrée ouvre l’aperçu. Les liens ordinaires rendent le même choix en PHP quand JavaScript est indisponible.
- [Chimen a Chouval](http://127.0.0.1:8081/client-vitrine.html?activite=chimen). La fiche reprend l’image du sommaire, puis présente la rencontre avec les poneys, le pansage et le tour en main. Elle donne accès à l’aide sur les rôles et à la démarche de visite. Les autres fiches adoptent la même ouverture et conservent leurs informations propres.

La direction éditoriale reprend la composition et quelques mouvements de la maquette interactive fournie dans les gabarits PHP actifs. Le trait de promenade est un décor. Les visuels locaux restent signalés comme illustrations générées. Les coordonnées de contact, les horaires à publier et la photographie documentaire du site restent à confirmer ou à fournir. Les offres et règles documentaires sont reprises de [la mémoire métier](00-INDEX.md).

## Intégration et repli

`app/client-catalogue.php` et `app/views/client-catalogue.php` portent les données et le rendu public. `app/views/client-shell.php` charge les ressources par surface. `prototype/assets/carnet-haras.css` applique le carnet à l’accueil, au catalogue et aux fiches. `prototype/js/carnet-haras.js` synchronise l’aperçu et l’historique.

Le choix répond immédiatement. Sa présentation accompagne le changement sur environ 320 ms. Le cadre de l’image garde ses dimensions pendant le chargement. En cas d’échec, il affiche un message et laisse le résumé et l’action utilisables. Le trait apparaît en 600 ms sur grand écran. La transition entre documents utilise la prise en charge native du navigateur, avec les liens PHP comme repli et les effets retirés lorsque le mouvement réduit est demandé. Voir [View Transitions entre documents](https://developer.chrome.com/docs/web-platform/view-transitions/cross-document).

Les mêmes formulaires PHP produisent un récapitulatif temporaire. La demande transmise au haras, le devis émis, la réservation confirmée et le paiement restent des étapes distinctes à mettre en service. Les coordonnées privées, le plan interne et les tâches restent dans l’administration.

## Reproduire les captures et mesures

Les captures fixes utilisent Chrome à 1440 × 1000 et 390 × 844, au même emplacement sur chaque page et en mouvement réduit. Le GIF de l’explorateur enregistre deux sélections réelles dans Chromium. L’option `--demo` utilise Pillow. Les résultats restent dans `.local/carnet-haras/`.

```powershell
python scripts/captures-carnet-haras.py --revision 04a5ce1 --dossier .local/carnet-haras/avant
python scripts/captures-carnet-haras.py --dossier .local/carnet-haras/apres --demo
python scripts/mesures-experience-client.py --revision 04a5ce1 --pages accueil activites activite --rapport .local/carnet-haras/mesures-avant.json
python scripts/mesures-experience-client.py --pages accueil activites activite --rapport .local/carnet-haras/mesures-apres.json
```

Consulter [la recette locale](11-testing.md#carnet-du-haras) pour les parcours et les limites de vérification.

## Mesures comparables

Médianes de trois essais en cache froid avec Chrome 158.0.8127.108, à 390 × 844 et DPR 1. Le profil utilise un processeur ralenti ×4, une latence de 40 ms et un débit de 1,6 Mbit/s descendant et 750 kbit/s montant. Les poids sont en Ko décimaux et comptent les corps HTTP de la page et de ses ressources locales.

| Page | FCP avant → après (ms) | LCP avant → après (ms) | CLS avant → après | Poids avant → après (Ko) | Requêtes avant → après |
| --- | ---: | ---: | ---: | ---: | ---: |
| Accueil | 724 → 800 | 724 → 800 | 0 → 0 | 339 → 343 | 9 → 12 |
| Activités | 548 → 800 | 1 864 → 800 | 0 → 0 | 482 → 305 | 12 → 11 |
| Chimen | 748 → 820 | 748 → 820 | 0,012 → 0,012 | 345 → 300 | 9 → 11 |

Le catalogue reçoit un seul aperçu prioritaire au lieu des visuels de cinq cartes. Les variantes Fraunces en WOFF2 gardent l’axe optique et la déclinaison italique du carnet utilise une graisse 500. Le temps de premier affichage augmente sur les trois pages. Le LCP reste inférieur à une seconde sur ce profil et le gain le plus marqué concerne le catalogue. Le profil de laboratoire ne mesure pas l’INP ni les temps vécus sur des appareils réels.
