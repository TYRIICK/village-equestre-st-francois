---
id: "06"
statut: "Conception V1 implémentable sous les conditions citées"
pages_sources: [1, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 15, 17, 18, 20, 21, 22, 23, 25, 26, 27]
dependances: ["01-entreprise-et-glossaire.md", "02-offres-et-billetterie.md", "03-planning-et-ressources.md", "04-parcours-client-et-reservations.md", "05-caisse-et-comptabilite.md", "07-incoherences-et-arbitrages.md"]
---

# Modèle de données et règles système V1

[Sommaire](00-INDEX.md) · [Registre des arbitrages](07-incoherences-et-arbitrages.md)

## Périmètre implémentable

Le dossier fournit des fiches d’offres, un planning, une feuille de caisse et une fiche de balade. Il ne fournit ni schéma de base de données ni liste officielle de statuts. Les noms techniques, clés, relations, états et contrôles ci-dessous sont des **choix de conception V1** pour conserver les faits décrits. Les références `[p. X]` indiquent le besoin qui motive la conception, sans attribuer les choix de modélisation au cabinet. L’application peut enregistrer une demande, une pièce papier ou un mouvement réellement observé alors qu’une politique commerciale reste en attente. Accorder un avantage, publier un prix ou promettre une place exige les décisions applicables. [p. 1] [p. 5] [p. 9] [p. 10] [p. 25] [p. 27] [À ARBITRER - Audit #1] [À ARBITRER - Audit #7] [À ARBITRER - Audit #12] [À ARBITRER - Audit #13]

## Dictionnaire des entités

`id` est la clé primaire technique de chaque entité. `…_id` désigne une référence. `?` indique une valeur potentiellement absente. Les champs listés sont les clés fonctionnelles pour construire la V1. Les unités sont explicites et les montants en euros sont conservés en centimes entiers. Un champ inconnu conserve son état inconnu. [p. 3] [p. 5] [p. 25] [p. 27]

| Entité | Attributs clés proposés | Sens, portée et source |
|---|---|---|
| `produit` | `code`, `libelle`, `unite_jauge`, `page_source` | Offre de référence. Le code stable survit au changement d’appellation publique. La jauge est exprimée en cavaliers, en enfants ou en participants selon l’offre. [p. 1] [p. 3] [p. 4] [p. 5] [p. 12] [À ARBITRER - Audit #1] [À ARBITRER - Audit #9] |
| `tarif` | `produit_id`, `code_formule`, `unite_vente`, `montant_centimes`, `devise`, `mention_fiscale?`, `page_source`, `debut_effet?`, `fin_effet?`, `reference_decision?` | Version du prix d’un produit et d’une formule. La vente peut se faire par cavalier, enfant, participant, forfait de groupe ou article. Une référence non adoptée peut être archivée. [p. 2] [p. 3] [p. 5] [p. 11] [p. 26] [À ARBITRER - Audit #1] [À ARBITRER - Audit #2] [À ARBITRER - Audit #8] |
| `seance` | `produit_id`, `debut_prevu`, `fin_prevue`, `debut_mise_a_cheval?`, `debut_reel?`, `fin_reelle?`, `jauge_adoptee?`, `reference_jauge?`, `statut` | Occurrence datée. La jauge s’exprime dans `produit.unite_jauge`. Les phases montées peuvent être plus courtes que la séance. [p. 3] [p. 8] [p. 9] [p. 10] [p. 17] [À ARBITRER - Audit #4] [À ARBITRER - Audit #7] |
| `reservation` | `produit_id`, `seance_id?`, `canal?`, `contact_organisateur?`, `date_souhaitee?`, `effectif_demande?`, `effectif_confirme?`, `arrivee_prevue?`, `date_demande?`, `statut`, `reference_confirmation?` | Dossier pour un produit. Un groupe peut demander un devis avant qu’une séance soit attribuée. Les effectifs servant au calcul de places sont exprimés dans l’unité de jauge. [p. 2] [p. 3] [p. 4] [p. 5] [p. 27] [À ARBITRER - Audit #12] |
| `participation` | `reservation_id`, `role`, `nom?`, `age_ans?`, `niveau?`, `telephone?`, `meneur_id?`, `poids_brut?`, `unite_poids?`, `taille_brute?`, `unite_taille?`, `partenaire_brut?`, `ordre_bloc?` | Une personne dans le contexte de la réservation. Le rôle indique cavalier, adulte meneur, accompagnateur supplémentaire ou accompagnateur scolaire selon le produit. Les données brutes conservent la fiche balade. Un groupe peut être dénombré avant de connaître les noms. [p. 1] [p. 2] [p. 3] [p. 27] [À ARBITRER - Audit #12] |
| `piece_reservation` | `reservation_id`, `type_piece`, `reference`, `date_envoi?`, `date_accord?` | Devis, convention ou trace d’accord disponible. Envoi et accord sont deux faits distincts. [p. 3] [p. 5] |
| `personnel` / `affectation_personnel` | `personnel(nom, qualification_documentee?)`. `affectation_personnel(seance_id, personnel_id, fonction, debut, fin)` | Une personne peut exercer différentes fonctions selon le créneau. La qualification se vérifie indépendamment du titre « guide ». [p. 4] [p. 10] [p. 15] [p. 21] [À ARBITRER - Audit #7] |
| `equide` / `affectation_equide` | `equide(nom, type_equide?, reference_identification?)`. `affectation_equide(seance_id, equide_id, debut, fin, participation_id?)` | Animal identifié et période d’affectation comme monture. Le lien facultatif à une participation consigne une attribution constatée. Il ne provient pas du champ Partenaire. [p. 9] [p. 10] [p. 15] [p. 20] [p. 27] [À ARBITRER - Audit #6] [À ARBITRER - Audit #12] |
| `paddock` / `occupation_paddock` | `paddock(libelle, usage)`. `occupation_paddock(paddock_id, equide_id, debut, fin?)` | Emplacement de visite ou d’hébergement, occupation datée par animal. Plusieurs animaux peuvent partager un paddock. [p. 8] [p. 9] [p. 21] |
| `vente` / `ligne_vente` | `vente(reservation_id?, date_vente, devise, reference_piece?, historique_complet)`. `ligne_vente(vente_id, produit_id?, tarif_id?, libelle_fige, unite_vente_figee, quantite, prix_unitaire_centimes)` | La vente conserve les lignes aux conditions convenues. Le produit peut être inconnu lors d’une reprise ancienne. Une vente de boutique peut exister sans réservation. [p. 2] [p. 3] [p. 10] [p. 13] [p. 25] [À ARBITRER - Audit #1] [À ARBITRER - Audit #13] |
| `feuille_caisse` | `date_exploitation`, `reference_piece?`, `fond_ouverture_centimes?`, `comptage_especes_centimes?`, `instant_comptage?`, `remise_centimes?`, `instant_remise?`, `remarques?`, `signatures_relevees?` | Feuille papier ou relevé journalier. Les montants manquants restent inconnus. L’identité du ou des signataires est une donnée observée. [p. 10] [p. 25] [À ARBITRER - Audit #13] |
| `encaissement` | `vente_id?`, `feuille_caisse_id`, `date_perception?`, `montant_centimes`, `mode_reglement?`, `rubrique_caisse?`, `nature?`, `granularite`, `reference_source`, `cle_operation`, `statut` | Versement ou somme attestée sur la feuille à l’échelle du détail (`detail`) ou d’un total source (`agregat_papier`). Acompte, solde ou comptant si connus. Un total historique peut rester sans vente reconstruite. [p. 3] [p. 10] [p. 25] [À ARBITRER - Audit #13] |
| `depense` | `feuille_caisse_id`, `libelle`, `montant_centimes`, `mode_reglement?`, `reference_source?` | Sortie consignée sur la feuille. Le mode manque parfois dans le modèle papier. [p. 25] |
| `carte_entrees` / `utilisation_carte` | `carte_entrees(reference, titulaire, reference_formule?)`. `utilisation_carte(carte_entrees_id, reservation_id, cle_operation)` | Modèle réservé au futur traitement des droits. La V1 peut conserver une référence documentaire. La création de droits et leur débit attendent l’arbitrage. Le souvenir signé à l’arrivée n’entre pas dans ces entités. [p. 11] [p. 12] [p. 22] [À ARBITRER - Audit #8] |

## Relations métier (ERD Mermaid)

Chaque vue décrit une partie du même modèle. Une entité présente dans plusieurs vues conserve le même identifiant. Le zéro du côté parent d’un lien facultatif autorise les ventes au comptoir, les demandes non planifiées et les reprises papier documentées. [p. 2] [p. 3] [p. 5] [p. 10] [p. 25] [p. 27]

**Offre, séance et dossier.** Une réservation porte sur un seul produit. Si une séance est attribuée, elle porte le même produit. Le lien réflexif entre participations représente le meneur de l’enfant. La carte et son usage sont représentés pour identifier la frontière contractuelle. [p. 2] [p. 3] [p. 12] [p. 27] [À ARBITRER - Audit #8]

```mermaid
erDiagram
    produit ||--o{ tarif : tarifie
    produit ||--o{ seance : programme
    produit ||--o{ reservation : concerne
    seance |o--o{ reservation : accueille
    reservation ||--o{ participation : reunit
    participation |o--o{ participation : accompagne
    reservation ||--o{ piece_reservation : documente
    carte_entrees ||--o{ utilisation_carte : consigne
    reservation ||--o{ utilisation_carte : reference
```

**Ressources et lieux.** Chaque affectation porte ses bornes propres. La participation liée à une monture doit dépendre d’une réservation de la séance concernée. [p. 8] [p. 9] [p. 10] [p. 15] [p. 21]

```mermaid
erDiagram
    personnel ||--o{ affectation_personnel : assure
    seance ||--o{ affectation_personnel : mobilise
    equide ||--o{ affectation_equide : assure
    seance ||--o{ affectation_equide : mobilise
    participation |o--o{ affectation_equide : recoit
    equide ||--o{ occupation_paddock : occupe
    paddock ||--o{ occupation_paddock : heberge
```

**Vente et perception.** Une feuille peut contenir plusieurs encaissements et dépenses. Une vente peut recevoir plusieurs versements sur des jours différents. Un total papier ne crée pas artificiellement des ventes par produit. [p. 3] [p. 10] [p. 13] [p. 25] [À ARBITRER - Audit #13]

```mermaid
erDiagram
    reservation |o--o{ vente : motive
    vente ||--o{ ligne_vente : detaille
    produit |o--o{ ligne_vente : identifie
    tarif |o--o{ ligne_vente : valorise
    vente |o--o{ encaissement : recoit
    feuille_caisse ||--o{ encaissement : consigne
    feuille_caisse ||--o{ depense : consigne
```

## Trois machines à états indépendantes

Les états sont des **conventions techniques**. Chaque passage conserve l’instant, l’auteur ou la source et une clé d’opération. Une transition rejouée avec la même clé et le même contenu renvoie le premier résultat. Une même clé portant un contenu différent signale un conflit. Les exceptions commerciales incomprises peuvent être consignées comme observation sans changer d’état ni déclencher un mouvement financier. [p. 3] [p. 4] [p. 10] [p. 18] [p. 25] [p. 27] [À ARBITRER - Audit #12] [À ARBITRER - Audit #13]

**Réservation.** La demande enregistre le besoin. La confirmation consigne un accord réel sur un créneau disponible dont les conditions sont établies. La réalisation exige un constat de prestation. Les conditions d’annulation ou de no-show restent dans le registre. [p. 2] [p. 3] [p. 5] [p. 18] [p. 27] [À ARBITRER - Audit #12]

```mermaid
stateDiagram-v2
    [*] --> brouillon
    brouillon --> demandee : demande recueillie
    demandee --> confirmee : accord et places verifies
    confirmee --> realisee : prestation constatee
    realisee --> [*]
```

**Séance.** Une séance planifiée est inscrite au planning interne. La publication est une action distincte. Le démarrage et la fin se constatent sur le terrain. Une absence d’encadrant ou une interruption météo peut être signalée sans décider d’un report commercial. [p. 9] [p. 10] [p. 15] [p. 17] [p. 18] [À ARBITRER - Audit #7] [À ARBITRER - Audit #12]

```mermaid
stateDiagram-v2
    [*] --> brouillon
    brouillon --> planifiee : horaire defini
    planifiee --> en_cours : debut constate
    en_cours --> terminee : fin constatee
    terminee --> [*]
```

**Encaissement.** « Saisi » signifie que la ligne est préparée. « Constaté » signifie que le versement ou le montant historique est attesté. Le comptage et la clôture concernent la feuille. Le rapprochement d’un paiement à une réservation est indépendant. [p. 3] [p. 10] [p. 25] [À ARBITRER - Audit #13]

```mermaid
stateDiagram-v2
    [*] --> saisi
    saisi --> constate : perception attestee
    constate --> [*]
```

## Règles de validation strictes

« Bloquer » vise uniquement l’action indiquée. Le brouillon, l’archivage de source et la prise de demande restent possibles. Les règles de cohérence sont implémentables. Les variantes non tranchées restent dans le registre. [p. 1] [p. 5] [p. 23]

| ID | Règle SI … ALORS … |
|---|---|
| V01 | **SI** une vente utilise un tarif de catalogue **ALORS** exiger une seule version adoptée, valable à la date de référence actée pour cette vente, dans la bonne devise et pour la bonne formule. En cas d’absence, de concurrence ou d’arbitrage applicable, bloquer le chiffrage automatique. L’import d’une pièce déjà chiffrée conserve son montant. [p. 2] [p. 5] [p. 11] [p. 26] [À ARBITRER - Audit #1] |
| V02 | **SI** une ligne est conclue **ALORS** figer quantité, unité, libellé et prix unitaire en centimes. Calculer le total de ligne par multiplication et celui de vente par addition. Un changement du catalogue garde intacte la vente existante. [p. 2] [p. 3] [p. 5] [p. 26] |
| V03 | **SI** une séance est planifiée **ALORS** vérifier début strictement antérieur à fin et cohérence du produit avec les réservations rattachées. Les heures sont interprétées dans le fuseau du site, proposé techniquement comme `America/Guadeloupe`. Une date papier seule reste une date. [p. 6] [p. 9] [p. 27] |
| V04 | **SI** une confirmation consomme des places **ALORS** verrouiller la séance, exiger une jauge adoptée dans l’unité du produit et un effectif positif, puis vérifier `places_deja_confirmees_ou_realisees + effectif_a_confirmer ≤ jauge_adoptee`. Enregistrer accord, places et état dans la même transaction. Deux demandes pour la dernière place ne peuvent pas toutes deux réussir. [p. 1] [p. 3] [p. 4] [p. 5] [p. 17] [À ARBITRER - Audit #7] [À ARBITRER - Audit #12] |
| V05 | **SI** une activité familiale compte des places montées **ALORS** compter les cavaliers. Avant la séquence montée, vérifier pour chaque enfant un meneur présent de la même réservation et disponible pour ce seul poney à cet instant. Ne pas imposer de liste nominative des enfants à une simple demande scolaire. [p. 1] [p. 2] [p. 3] [p. 9] |
| V06 | **SI** un départ Chimen doit entrer en service **ALORS** vérifier qu’un moniteur qualifié est affecté à la préparation et à la partie montée et qu’une organisation de parcours applicable est attestée. Une qualification inconnue ou un ratio en attente n’autorise aucune mise en service automatique. [p. 2] [p. 10] [p. 15] [p. 21] [À ARBITRER - Audit #7] |
| V07 | **SI** deux affectations exclusives du même salarié ou de la même monture se chevauchent **ALORS** refuser la seconde affectation. Employer des intervalles `[début, fin[` et vérifier la concurrence dans la même transaction. Une fin égale au début suivant règle le chevauchement technique uniquement. Le repos exigible reste à arbitrer. [p. 8] [p. 9] [p. 10] [À ARBITRER - Audit #5] [À ARBITRER - Audit #7] |
| V08 | **SI** un déplacement d’équidé est constaté **ALORS** terminer son occupation précédente à l’instant connu et ouvrir l’occupation constatée. Un même animal ne peut occuper deux lieux au même instant. Ne pas additionner les rôles « présenté » et « monté » pour constituer un inventaire. [p. 8] [p. 9] [p. 10] [p. 21] [À ARBITRER - Audit #6] |
| V09 | **SI** la fiche Lékòl adoptée est applicable, que l’effectif est entre 15 et 30 enfants et que le tarif applicable est déterminé **ALORS** chiffrer les enfants au tarif enfant, avec plancher de facturation de 15, et les accompagnateurs de l’établissement à zéro. Une demande hors intervalle reste à instruire. [p. 3] [p. 12] |
| V10 | **SI** une balade est reprise d’un formulaire **ALORS** préserver chaque bloc renseigné et ses champs bruts, autoriser d’autres blocs pour la même demande et conserver les unités inconnues. Une limite d’âge ou de capacité doit venir du produit adopté. Aucune conversion de `partenaire_brut` en monture. [p. 4] [p. 27] [À ARBITRER - Audit #12] |
| V11 | **SI** l’on prépare un devis groupe **ALORS** conserver son produit, son unité et l’effectif concerné. Pour Lékòl, distinguer devis et convention. Pour le séminaire, rattacher le programme convenu après entretien. L’envoi de pièces laisse la réservation dans son état observé. [p. 3] [p. 4] [p. 5] |
| V12 | **SI** un versement est attesté **ALORS** l’horodater ou le dater selon sa source, exiger une référence et un montant strictement positif, et rendre `cle_operation` unique. Avec un total papier, utiliser une identité de feuille et de cellule stable. Une opération inconnue n’acquiert pas un mode de règlement inventé. [p. 3] [p. 10] [p. 25] [À ARBITRER - Audit #13] |
| V13 | **SI** on calcule un reste à régler **ALORS** soustraire uniquement les perceptions constatées rattachées à la vente, dans la même devise, de son total convenu. Si l’historique est incomplet, indiquer « indéterminé ». Si le reste est négatif, signaler l’écart sans générer de remboursement. [p. 3] [p. 25] [À ARBITRER - Audit #2] [À ARBITRER - Audit #12] [À ARBITRER - Audit #13] |
| V14 | **SI** on totalise une feuille **ALORS** agréger les recettes par mode et rubrique source, les dépenses séparément et le fond à l’ouverture. Une ligne sans rubrique reste à ventiler. Lorsque détail et total papier décrivent les mêmes montants, utiliser un seul niveau pour les recettes et l’autre pour leur contrôle. [p. 10] [p. 25] [À ARBITRER - Audit #13] |
| V15 | **SI** l’équipe remet un sachet, une carte souvenir ou un kit déjà compris **ALORS** ne créer ni recette ni débit de droits à partir de cette seule remise. Le prix, l’événement de débit d’une carte et le point d’encaissement d’un sachet nécessitent leurs décisions. [p. 2] [p. 11] [p. 12] [p. 21] [p. 22] [À ARBITRER - Audit #8] [À ARBITRER - Audit #17] |
| V16 | **SI** une demande concerne un vendredi simulé, une date de rodage ou une activité future **ALORS** ne générer ni séance vendable, ni recette, ni droit à partir du scénario. [p. 3] [p. 11] [p. 12] [p. 17] [À ARBITRER - Audit #14] [À ARBITRER - Audit #16] |

## Contrôles de recette du futur logiciel

| Cas | Résultat attendu de la mécanique V1 |
|---|---|
| Une famille inscrit deux cavaliers et deux meneurs sur une séance paramétrée. | Deux places montées et quatre personnes accueillies. Le prix d’un pass reste hors calcul automatique. [p. 1] [p. 11] [p. 12] [À ARBITRER - Audit #8] |
| Deux canaux confirment simultanément la dernière place autorisée d’un même départ. | Une seule confirmation aboutit, l’autre demande peut rester à instruire. Aucune vente ni pénalité automatique pour la demande restante. [p. 2] [p. 9] [À ARBITRER - Audit #12] |
| On reprend une feuille vierge ou son total après en avoir saisi le détail. | La feuille vierge n’atteste aucun encaissement. Le total fourni sert de contrôle du détail déjà couvert. [p. 25] |
| Une réception d’acompte est rejouée après une interruption réseau. | Un seul mouvement constaté et un seul impact sur le solde calculable. La confirmation de réservation n’est pas déclenchée par cette opération. [p. 3] [p. 25] [À ARBITRER - Audit #2] [À ARBITRER - Audit #13] |
| Une saisie mentionne le quatrième cavalier d’une balade ou une monture déjà affectée. | Le quatrième participant peut être saisi. L’occupation simultanée de la même monture est refusée. Le champ Partenaire reste indépendant de ces contrôles. [p. 4] [p. 9] [p. 27] [À ARBITRER - Audit #12] |

## 🔒 Règles de frontière (Ce que ce fichier ne couvre pas)

Les transitions de report, d’annulation, de remboursement, de débit ou de restitution de carte, la politique des jours fermés et les droits de signature ne sont pas spécifiés. Une exception observée reste documentable sans automatiser sa conséquence. Aucune table opérationnelle du spectacle, du foncier ou d’une campagne ne fait partie de ce modèle. [p. 11] [p. 12] [p. 15] [p. 17] [p. 18] [p. 25] [À ARBITRER - Audit #6] [À ARBITRER - Audit #8] [À ARBITRER - Audit #12] [À ARBITRER - Audit #13] [À ARBITRER - Audit #14] [À ARBITRER - Audit #15]
