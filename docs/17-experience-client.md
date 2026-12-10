# Expérience client du Haras de Saint-François

## Parcours et résultat

| Surface | Objectif | État précédent et friction | Correction livrée | Critère de recette |
| --- | --- | --- | --- | --- |
| Accueil et informations pratiques | S’orienter et préparer une visite | Page de présentation du prototype, parcours et entrées d’exploitation mélangés | Navigation publique et informations publiques confirmées, repère de localisation textuel | Accueil et liens utiles disponibles sans script |
| Catalogue et fiche | Comprendre l’offre et choisir | Cartes filtrées en JavaScript, montants documentaires et renvois aux arbitrages internes | Fiches navigables, filtre dans l’URL, actions nommées selon le résultat disponible | Retour au filtre et à sa carte, liens directs valides |
| Famille et balade | Exprimer une date et des choix | Simulation de places et d’estimation en navigateur | Formulaire PHP, rôles distincts et date souhaitée, relecture et modification | Les valeurs sont reprises et aucun créneau n’est pris |
| Groupe | Préparer un projet d’anniversaire, d’école ou de séminaire | Formulaire organisateur dans une URL d’administration, estimation simulée | Page publique, champs par offre, préparation imprimable | Enfants et accompagnateurs séparés, récapitulatif temporaire identifiable |
| Résultat et erreurs | Comprendre l’effet de son action | État local d’une simulation, avec formulaires dépendants du JavaScript | Validation serveur, récapitulatif par redirection, réessai idempotent et erreurs reliées aux champs | Actualiser ne relance pas le POST, un autre navigateur ne peut pas lire le récapitulatif |

Le parcours public décrit les cinq expériences issues de la mémoire métier. Les tarifs, jauges, acomptes, horaires et conditions d’admission conservent leurs arbitrages dans `07-incoherences-et-arbitrages.md`. Les coordonnées de contact restent à confirmer. Le Plus Code localise le site sans désigner une entrée. Les visuels du prototype sont signalés comme illustrations générées. Les variantes WebP de 600 px gardent les visuels d’origine et leur composition.

## États et confidentialité

La validation prépare un **récapitulatif temporaire** dans une session publique isolée. La session conserve les dix dernières références pendant trente minutes au maximum. La onzième création évince la plus ancienne. Tant que la référence est conservée, une répétition avec la même clé et les mêmes choix donne le même résultat. Un contenu différent avec une clé déjà utilisée doit être validé de nouveau. La page affiche le résultat local et propose de le modifier ou de l’imprimer.

Les demandes reçues par le haras, devis émis, confirmations, disponibilités et paiements restent à mettre en service. Les pages publiques n’écrivent pas dans SQLite. Le plan aérien et les données de coordination restent réservés aux rôles de l’administration. Le nouveau parcours n’exige aucun compte client.

Le navigateur peut reprendre la date et les choix structurés de l’onglet pendant 30 minutes. Le texte libre reste exclu de ce stockage navigateur. Sans JavaScript, la navigation, la validation et la reprise d’un récapitulatif fonctionnent par les liens et formulaires natifs.

## Composants

L’expérience publique reprend les couleurs et polices locales avec une feuille de styles dédiée. Les actions réagissent en 120 ms, les changements locaux en 180 ms et le dialogue peut s’ouvrir en 240 ms. Le mode de mouvement réduit retire les déplacements décoratifs. Une demande de récapitulatif lancée reçoit un état local d’attente. Le retour navigateur libère cet état et la validation serveur empêche les répétitions. La boîte d’aide Chimen utilise le dialogue natif avec un article cible pour le repli sans JavaScript.

Les données, pages et règles métiers historiques restent référencées dans la [mémoire du projet](00-INDEX.md). Voir aussi [Web Vitals](https://web.dev/articles/vitals), le [guide WAI des dialogues](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/) et les [indications W3C sur les animations d’interaction](https://www.w3.org/WAI/WCAG22/Understanding/animation-from-interactions.html).

## Mesures de laboratoire avant et après

Chaque valeur est la médiane de trois essais en cache froid, sur Chrome 158.0.8127.108 sous Windows. Profil mobile à 390 × 844 CSS, DPR 1, processeur ralenti ×4, latence 40 ms et réseau simulé à 1,6 Mbit/s descendant et 750 kbit/s montant. Avant désigne le commit `1a633c8`. Les deux mesures utilisent le serveur PHP de développement et le même protocole CDP. La route « Activité » ouvrait auparavant le catalogue complet en ignorant le paramètre de détail. Elle sert maintenant une fiche dédiée. Le formulaire de groupe a été mesuré sur l’ancien lien organisateur, encore pris en charge.

| Page | FCP avant → après (ms) | LCP avant → après (ms) | CLS avant → après | Poids des corps HTTP avant → après (Ko décimaux) | Requêtes avant → après |
| --- | ---: | ---: | ---: | ---: | ---: |
| Accueil | 1 028 → 728 | 4 364 → 728 | 0 → 0 | 847 → 335 | 10 → 9 |
| Chimen | 1 040 → 720 | 4 232 → 740 | 0 → 0,012 | 1 175 → 341 | 14 → 9 |
| Démarche famille | 788 → 536 | 852 → 536 | 0,003 → 0 | 580 → 299 | 10 → 8 |
| Démarche Lékòl | 776 → 504 | 3 572 → 504 | 0 → 0 | 742 → 300 | 11 → 8 |

| Page | Images (Ko décimaux) | CSS (Ko décimaux) | JavaScript (Ko décimaux) |
| --- | ---: | ---: | ---: |
| Accueil | 270,4 → 36,6 | 49,0 → 59,6 | 58,2 → 5,4 |
| Chimen | 589,2 → 42,7 | 49,0 → 59,6 | 60,0 → 5,4 |
| Démarche famille | 0,4 → 0,9 | 49,0 → 59,6 | 71,6 → 5,4 |
| Démarche Lékòl | 166,0 → 0,9 | 49,0 → 59,6 | 67,0 → 5,4 |

Les variantes d’image, les fiches rendues directement en HTML et le retrait des scripts de simulation des pages publiques expliquent les principaux écarts. Ces chiffres sont des observations locales. L’INP des visiteurs, les 75es percentiles en production et les performances d’un futur hébergement restent à mesurer.

Les scripts et paramètres de reprise figurent dans [la recette locale](11-testing.md#expérience-client).
