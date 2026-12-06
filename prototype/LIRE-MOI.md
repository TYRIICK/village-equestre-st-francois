# Le Haras de Saint-François · Démonstration interactive

Décompressez l’archive dans un dossier et ouvrez **index.html**. Les six écrans, polices, illustrations et photographies d’ambiance fonctionnent hors connexion. Aucun compte n’est nécessaire.

## Parcourir la démonstration

| Profil | Point d’entrée | Parcours à essayer |
|---|---|---|
| Famille ou voyageur | `client-vitrine.html` | Comparer Chimen et Balad, préparer un créneau, renseigner des cavaliers fictifs et consulter le récapitulatif de la demande. |
| École, association ou entreprise | `admin-guichet-groupes.html?profil=organisateur#devis` | Composer une demande scolaire pour 18 enfants, comparer l’estimation de 396 € avec la journée séminaire, puis imprimer un aperçu. L’entrée « Groupes & écoles » du hub ouvre directement ce mode. |
| Agent d’accueil et de caisse | `admin-guichet-groupes.html` puis `admin-caisse.html` | Transférer un panier vers la feuille, consigner un acompte puis son solde, saisir une dépense et préparer le comptage. Le panier accepte des montants de démonstration. |
| Moniteur et direction | `admin-exploitation.html` | Sélectionner un départ, déplacer ou animer l’heure, consigner une fin de monte et examiner les emplacements des neuf paddocks. |

Dans chaque écran, **Registre métier** ouvre les 14 sujets de l’audit d’origine et les trois constats complémentaires. Chaque entrée reprend le constat, les pages, l’impact et la question du fichier `07-incoherences-et-arbitrages.md`. Les deux vues comparent des passages ou des situations du dossier. Les questions restent ouvertes. Le simulateur anniversaire permet de faire varier le forfait de référence et les enfants supplémentaires, avec distinction entre un acompte décrit et un acompte inconnu.

## Lecture des données

Les dix fichiers de la mémoire projet, leurs pages et leurs empreintes SHA-256 sont identifiés dans `mock-data.js`. Les références `[p. X]` conservent la pagination continue des deux PDF. Le nom affiché, les couleurs et les illustrations constituent une proposition de direction artistique pour cette démonstration.

- Les tarifs concordants servent aux **estimations**. Les arbitrages ne sont ni appliqués au panier ni convertis en règles de confirmation. Une demande de groupe hors de la plage documentée se conserve comme demande à instruire.
- Le planning affiche un jour simulé. Les jauges concernent les cavaliers, les enfants ou les participants selon l’offre. Les huit montures et les quinze places de présentation sont des rôles et emplacements anonymes. Une correspondance entre les deux se saisit explicitement. Les cadrans indiquent le temps écoulé depuis une observation, sans certifier une aptitude à remonter.
- La caisse montre quatre modes de règlement. Acompte et solde décrivent la nature du versement. Les six rubriques historiques, les perceptions à ventiler et les lignes de vente par produit sont consultables séparément. Préparer l’aperçu de clôture ne certifie pas les signatures.
- Les saisies sont locales à la séance de démonstration du navigateur. Les profils fictifs des cavaliers et les tracés de signature restent en mémoire sur leur écran. Le logiciel n’envoie pas de devis, de paiement, de réservation ni de données personnelles à un serveur. Utilisez des repères fictifs pour la présentation.

## Fichiers et identité visuelle

Les six pages HTML utilisent `styles.css`, le socle Tailwind local, `tailwind.config.js` et les scripts du dossier `js/`. Le design associe le fond sable, le vert canopée, le cuir et le laiton. Les filets du tissage, l’emblème, les cartes de profils et le plan des huit stations sont des illustrations SVG sur mesure. Le plan est un schéma de visite sans valeur topographique.

Les six images WebP du dossier `assets/` ont été créées pour illustrer l’ambiance du projet. Elles ne constituent pas des photographies documentaires du Haras, de sa clientèle ou de ses salariés. Fraunces et Plus Jakarta Sans proviennent du dépôt public Google Fonts et sont embarquées avec leurs licences dans `assets/fonts/`. Le socle Tailwind CSS 3.4.17 utilise la licence MIT fournie dans `assets/`. La configuration et le fichier `assets/tailwind-source.css` permettent de régénérer les utilitaires lors d’une reprise du design.

## Rejouer les contrôles

Le fichier `controle_qualite.py` vérifie la structure HTML, les ressources et les liens, analyse la syntaxe CSS et JavaScript, puis parcourt les six pages dans Chromium. Il exerce les tiroirs, filtres, formulaires, montants, affectations, transferts et signatures sur trois formats. Le bilan de la version livrée figure dans `controle-qualite.json`.

Sur un poste avec Python 3.10 ou supérieur, Node.js et Chromium ou Chrome, installez les deux dépendances du contrôle. Ces outils servent uniquement à rejouer la vérification.

```sh
python -m pip install "tinycss2>=1.4,<2" "websockets>=14,<17"
python controle_qualite.py --rapport controle-qualite.json
```

Si Chrome est installé hors du chemin standard, définissez `CHROME_EXECUTABLE` avec son chemin. L’option `--cdp` accepte aussi une instance locale de Chromium déjà ouverte pour le contrôle. L’option `--memoire dossier` compare le jeu de données aux dix fichiers Markdown originaux. L’option `--captures dossier` enregistre les vues de contrôle sur ce poste.
