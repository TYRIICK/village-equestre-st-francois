---
id: "09"
statut: "Consignes actives"
pages_sources: [1, 2, 3, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 24, 25, 26, 27]
dependances: ["00-INDEX.md", "01-entreprise-et-glossaire.md", "02-offres-et-billetterie.md", "03-planning-et-ressources.md", "04-parcours-client-et-reservations.md", "05-caisse-et-comptabilite.md", "06-modele-donnees-et-regles-systeme.md", "07-incoherences-et-arbitrages.md", "08-hors-perimetre-et-evolutions-v2.md"]
---

# Contexte de reprise pour l’assistant de code

[Sommaire](00-INDEX.md) · [Registre des arbitrages](07-incoherences-et-arbitrages.md)

Ces instructions s’appliquent à toute session sur la mémoire **Le Haras de Saint-François / Karukera Horses**. Les pages indiquées sont celles du dossier recomposé de 27 pages. Le cabinet intervient en conseil, l’exploitant décide des actes qui engagent l’établissement et la direction organise le quotidien. Un prix visible sur un support ou une date dans un plan d’action ne sont pas une validation de mise en vente. [p. 1] [p. 5] [p. 6] [p. 15] [p. 17] [p. 18] [p. 19] [p. 23] [À ARBITRER - Audit #1] [À ARBITRER - Audit #14] [À ARBITRER - Audit #15]

## Ordre de lecture d’une session

1. Ouvrir [l’index](00-INDEX.md) pour vérifier pagination, maturité et périmètre de la demande.
2. Lire [le registre des arbitrages](07-incoherences-et-arbitrages.md). Rechercher l’identifiant d’audit, le sujet, les unités et les produits touchés. Un point avec une zone de réponse vide reste ouvert.
3. Vérifier les mots du domaine dans [le glossaire](01-entreprise-et-glossaire.md). Distinguer notamment adulte meneur, accompagnateur scolaire et accompagnateur supplémentaire. [p. 1] [p. 2] [p. 3]
4. Lire selon la tâche [les offres](02-offres-et-billetterie.md), [le planning](03-planning-et-ressources.md), [le parcours client](04-parcours-client-et-reservations.md) ou [la caisse](05-caisse-et-comptabilite.md). Revenir à la page physique indiquée en cas de doute.
5. Vérifier [le modèle et les validations](06-modele-donnees-et-regles-systeme.md). Un choix technique peut préserver un fait sans trancher la politique commerciale qui lui manque. [p. 9] [p. 10] [p. 25] [p. 27]
6. Consulter [le hors-périmètre](08-hors-perimetre-et-evolutions-v2.md) avant d’ajouter une fonctionnalité tirée d’un calendrier, d’un affichage, du spectacle ou du terrain agricole. [p. 6] [p. 13] [p. 14] [p. 17] [p. 18] [À ARBITRER - Audit #14]

## Consignes de mise en œuvre

| Situation rencontrée | Comportement requis |
|---|---|
| Une règle est en quarantaine | Interdiction de l’inventer, de la coder, de l’inscrire comme valeur par défaut ou de l’introduire par un jeu de données, une migration, un test, une interface ou une tâche planifiée. Conserver son renvoi exact au registre. Seule l’action dépendante est suspendue. [p. 5] [p. 23] |
| Une demande peut être enregistrée malgré le litige | Conserver la demande brute et sa source. Une réservation de balade peut être saisie même si « Partenaire » reste indéfini. Une vente historique peut être reprise aux conditions imprimées. [p. 26] [p. 27] [À ARBITRER - Audit #1] [À ARBITRER - Audit #12] |
| Un support propose un chiffre | Qualifier le chiffre comme valeur documentaire, hypothèse, exemple ou montant réellement convenu. Un projet d’affiche, une cellule de simulation et une perception de caisse sont trois données distinctes. [p. 5] [p. 11] [p. 17] [p. 24] [p. 25] [À ARBITRER - Audit #10] [À ARBITRER - Audit #16] |
| Un support comporte une case vide ou une annotation | Conserver l’absence ou la transcription brute. Ne pas inférer un zéro, une autorisation, une date fictive, une identité, une unité ou une validation. [p. 7] [p. 19] [p. 25] [p. 27] [À ARBITRER - Audit #9] [À ARBITRER - Audit #10] [À ARBITRER - Audit #12] |
| De nouvelles pièces se contredisent | Comparer les termes et les pages dans `07`. Rattacher le constat à l’audit existant s’il s’agit du même point. Pour une contradiction distincte, ajouter le prochain identifiant libre, sans renuméroter les précédents. Placer dans les autres documents le renvoi seul pour les variantes en conflit. |
| Une décision du client arrive | Inscrire dans l’entrée de `07` la réponse reçue, son auteur, sa date et sa pièce de référence. Identifier les produits, dates d’effet et réservations concernés. Si la réponse est partielle, maintenir ouvertes les seules opérations non couvertes. Reporter ensuite la règle retenue dans les fichiers métier et techniques, poser sa référence et tester le cas. |
| Une demande concerne `08` | Conserver le contexte et solliciter une décision explicite de changement de périmètre avant la mise en œuvre. Une date sur le calendrier d’un PDF ne suffit pas. [p. 12] [p. 16] [p. 17] [À ARBITRER - Audit #14] |

## Conventions de nommage

Conventions techniques choisies pour la V1. Utiliser les termes français de `01`. Pour le stockage, employer le singulier, le `snake_case` et des caractères ASCII. Conserver accents, pluriels imprimés et graphies créoles dans les libellés affichés. Employer `id` comme clé primaire et `<entite>_id` pour une relation. Un identifiant technique reste stable lorsqu’un libellé commercial change. [p. 1] [p. 7] [p. 12] [p. 24] [p. 25] [À ARBITRER - Audit #1] [À ARBITRER - Audit #9]

| Concept du glossaire | Exemple pour le code | Point à préserver |
|---|---|---|
| Produit et séance | `produit_id`, `seance_id` | Une activité et sa réalisation datée sont distinctes. [p. 2] [p. 9] |
| Demande et personne accueillie | `reservation`, `participation`, `meneur_id` | Chaque relation porte son rôle défini dans le glossaire. [p. 1] [p. 2] [p. 27] |
| Équidé, monture affectée et paddock | `equide`, `affectation_equide`, `occupation_paddock` | L’identité de l’animal survit au changement d’emplacement. [p. 8] [p. 9] [p. 21] [À ARBITRER - Audit #6] |
| Droit d’entrée et souvenir | `carte_entrees`, libellé « carte de cavalier » | La remise du souvenir n’appelle jamais la fonction de débit de droits. [p. 11] [p. 12] [p. 22] [À ARBITRER - Audit #8] |
| Montant et mode réellement reçu | `montant_centimes`, `mode_reglement`, `feuille_caisse_id` | Un montant s’exprime en centimes. Les libellés imprimés restent affichables à l’identique. [p. 25] |
| Partenaire et mesures de la fiche balade | `partenaire_brut`, `poids_brut`, `taille_brute` | Documenter les unités disponibles. Interdiction de créer un champ `cheval_partenaire_id` à partir de ce libellé. [p. 27] [À ARBITRER - Audit #12] |

## Vérification avant livraison d’une fonctionnalité

Associer chaque règle métier à une page `[p. X]` ou à une décision datée, et chaque règle technique à son identifiant `V01` à `V16` dans le modèle lorsque celui-ci la définit. Vérifier le comportement sur les données incomplètes, la reprise d’une opération et la concurrence sur une place ou une affectation. Vérifier que la fonctionnalité n’introduit aucun tarif, statut, libellé officiel ou remboursement décidé par déduction. [p. 5] [p. 9] [p. 10] [p. 25] [p. 27] [À ARBITRER - Audit #1] [À ARBITRER - Audit #7] [À ARBITRER - Audit #12] [À ARBITRER - Audit #13]

## 🔒 Règles de frontière (Ce que ce fichier ne couvre pas)

Ces consignes pilotent la lecture et le développement. Les valeurs en conflit, les questions à la direction et leurs réponses appartiennent à `07`. Les choix de pile, d’hébergeur et de prestataire de paiement ne sont pas spécifiés dans ces PDF. La décision d’adopter un contenu commercial revient à l’établissement. [p. 1] [p. 5] [p. 18] [p. 23] [À ARBITRER - Audit #1] [À ARBITRER - Audit #10]
