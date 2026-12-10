/* Données documentaires des dix fichiers. Les options des audits restent isolées des calculs de vente. */
window.HARAS = {
  "produits": [
    {
      "id": "chimen",
      "nom": "Chimen a Chouval",
      "nature": "Parcours découverte",
      "public": "Famille",
      "image": "famille",
      "alt": "Un enfant et un adulte brossent un poney à l’ombre.",
      "desc": "Approcher, brosser, puis monter. Un adulte mène le poney pendant que le moniteur accompagne la mise en selle.",
      "repere": "Dès 3 ans",
      "duree": "1 h 30 documentée",
      "capacite": "8 cavaliers au maximum documentaire",
      "prix": "45 € / cavalier",
      "centimes": 4500,
      "unite": "cavalier",
      "details": "Visite guidée, kit cavalier conservé, tour en main et adulte meneur inclus. Casque et équipement fournis.",
      "p": [
        1,
        2,
        8,
        10,
        11
      ],
      "a": [
        4,
        7,
        8
      ]
    },
    {
      "id": "ti",
      "nom": "Ti Cavalier",
      "nature": "Anniversaire privé",
      "public": "Groupe",
      "image": "anniversaire",
      "alt": "Un gâteau d’anniversaire sur une table en bois près du paddock.",
      "desc": "Les enfants découvrent les poneys, les brossent et se retrouvent autour du goûter. La famille apporte le gâteau et les bougies.",
      "repere": "4 à 12 ans",
      "duree": "Durée à arbitrer",
      "capacite": "Effectif à instruire",
      "prix": "Formule à arbitrer",
      "centimes": null,
      "unite": "forfait",
      "details": "L’enfant fêté est inclus dans le groupe. La fiche prévoit un moniteur et un agent dédiés, un espace réservé et un kit par enfant.",
      "p": [
        2,
        3,
        12,
        26
      ],
      "a": [
        2,
        7
      ]
    },
    {
      "id": "balad",
      "nom": "Balad a Chouval",
      "nature": "Promenade en bord de mer",
      "public": "Cavalier",
      "image": "balade",
      "alt": "Deux cavaliers casqués sur un chemin côtier bordé de végétation.",
      "desc": "Du Haras au bord de mer, une promenade en boucle au pas et au trot selon le niveau du groupe.",
      "repere": "Dès 10 ans",
      "duree": "Durée à arbitrer",
      "capacite": "6 cavaliers sur la fiche",
      "prix": "85 € / cavalier",
      "centimes": 8500,
      "unite": "cavalier",
      "details": "Aisance au pas nécessaire. Cheval équipé et casque fournis. La fiche prévoit une réservation 48 heures à l’avance.",
      "p": [
        4,
        12,
        26,
        27
      ],
      "a": [
        3,
        12
      ]
    },
    {
      "id": "lekol",
      "nom": "Lékòl a Chouval",
      "nature": "Sortie pédagogique",
      "public": "Groupe",
      "image": "ecole",
      "alt": "Un groupe d’enfants observe les poneys depuis la clôture.",
      "desc": "Deux groupes alternent pour découvrir les soins, l’alimentation et la monte. Un document pédagogique accompagne la visite.",
      "repere": "15 à 30 enfants",
      "duree": "2 heures",
      "capacite": "15 à 30 enfants",
      "prix": "22 € / enfant",
      "centimes": 2200,
      "unite": "enfant",
      "details": "Mercredi et jeudi hors vacances scolaires. Un mois d’anticipation, devis et convention. Les accompagnateurs de l’établissement bénéficient de la gratuité.",
      "p": [
        3,
        12
      ],
      "a": [
        7,
        11,
        16
      ]
    },
    {
      "id": "seminaire",
      "nom": "La journée séminaire",
      "nature": "Entreprises et associations",
      "public": "Groupe",
      "image": "seminaire",
      "alt": "Des adultes réunis autour d’une table ouverte sur le domaine.",
      "desc": "Une journée construite après entretien, autour de l’équitation, de la cohésion et de la restauration sur place.",
      "repere": "10 à 20 participants",
      "duree": "Journée complète",
      "capacite": "10 à 20 participants",
      "prix": "245 € TTC / participant",
      "centimes": 24500,
      "unite": "participant",
      "details": "Petit-déjeuner, déjeuner, matériel et encadrement sont inclus. Le programme s’adapte aux personnes qui ne montent pas.",
      "p": [
        4,
        5,
        12
      ],
      "a": [
        7
      ]
    }
  ],
  "audits": [
    {
      "id": 1,
      "titre": "Identité commerciale et tarif faisant foi",
      "constat": "Les fiches et la note nomment Le Haras de Saint-François et réservent l’adoption des tarifs à l’exploitant [p. 1] [p. 5] [p. 6]. L’affiche et la feuille de caisse portent le nom du Haras [p. 24] [p. 25]. La grille est au nom de Karukera Horses pour l’année 2026/2027 [p. 26]. Le dossier ne rattache pas explicitement les deux noms à une même entité facturante et ne date pas le passage d’une grille à l’autre.",
      "impact": "Identité figurant sur devis, vente et justificatif, version de prix distribuable et reprise des réservations déjà prises. Garder les pièces d’origine et leur libellé.",
      "question": "Quel nom et quelle entité doivent figurer sur chaque pièce, quelle grille fait foi pour chaque activité, à partir de quelle date et à quelles conditions pour les réservations déjà enregistrées ?",
      "pages": [
        1,
        5,
        6,
        24,
        25,
        26
      ],
      "options": [
        {
          "label": "Supports du Haras",
          "headline": "Le Haras de Saint-François",
          "detail": "Appellation des fiches, de l’affiche et de la feuille de caisse. [p. 1] [p. 24] [p. 25]",
          "meter": null,
          "reperes": [
            "Fiches produits",
            "Affiche du Haras",
            "Feuille de caisse"
          ]
        },
        {
          "label": "Grille du club",
          "headline": "Karukera Horses",
          "detail": "Nom imprimé sur la grille 2026/2027. L’entité facturante reste à préciser. [p. 26]",
          "meter": null,
          "reperes": [
            "Grille 2026/2027",
            "Karukera Horses"
          ]
        }
      ]
    },
    {
      "id": 2,
      "titre": "Anniversaire",
      "constat": "La fiche Ti Cavalier annonce 2 h pour dix enfants de 4 à 12 ans, enfant fêté inclus, 450 € le groupe, 35 € par enfant supplémentaire après consultation, réservation au moins quinze jours avant et acompte de 150 € [p. 2] [p. 3]. La synthèse reprend le forfait et le supplément [p. 12]. La grille propose une demi-journée, dix enfants au forfait, un maximum de dix enfants « à poneys », 250 € adhérent ou 300 € non-adhérent, puis 30 € par enfant supplémentaire [p. 26]. Elle ne décrit pas l’acompte.",
      "impact": "Empêche d’activer un forfait unique, de déduire une capacité de monte de l’effectif invité, d’imposer un acompte ou de confirmer automatiquement une date.",
      "question": "S’agit-il d’une ou de plusieurs offres et, pour chacune, quels durée, public adhérent ou non, prix, nombre d’invités et de cavaliers, délai, acompte et conditions pour les enfants supplémentaires faut-il appliquer ?",
      "pages": [
        2,
        3,
        12,
        26
      ],
      "options": [
        {
          "label": "Fiche Ti Cavalier",
          "headline": "450 €",
          "detail": "Forfait de 10 enfants, 2 h. 35 € par enfant supplémentaire sur consultation. Réservation au moins quinze jours avant, avec 150 € d’acompte à la réservation. [p. 2] [p. 3]",
          "meter": [
            [
              "Forfait",
              450
            ],
            [
              "Supplément",
              35
            ],
            [
              "Acompte",
              150
            ]
          ],
          "reperes": [
            "Forfait groupe",
            "Supplément par enfant",
            "Acompte à la réservation"
          ],
          "calcul": {
            "forfait": 45000,
            "supplement": 3500,
            "inclus": 10,
            "acompte": 15000
          }
        },
        {
          "label": "Grille du club",
          "headline": "250 € / 300 €",
          "detail": "Demi-journée pour 10 enfants. 250 € adhérent ou 300 € non-adhérent, puis 30 € par enfant supplémentaire. Aucun acompte précisé ici. [p. 26]",
          "meter": [
            [
              "Adhérent",
              250
            ],
            [
              "Non-adhérent",
              300
            ],
            [
              "Supplément",
              30
            ]
          ],
          "reperes": [
            "Adhérent",
            "Non-adhérent",
            "Demi-journée"
          ],
          "calcul": {
            "adherent": 25000,
            "nonAdherent": 30000,
            "supplement": 3000,
            "inclus": 10,
            "acompte": null
          }
        }
      ]
    },
    {
      "id": 3,
      "titre": "Tour en main et balades",
      "constat": "Le tour en main est compris dans Chimen [p. 1] [p. 2]. La grille le vend aussi 20 € pour 30 minutes [p. 26]. La promenade mer est à 85 € dans les deux supports, avec une durée de 2 h à 2 h 30 sur la fiche [p. 4] [p. 12] et de 2 h 30 sur la grille [p. 26]. La grille distingue également une balade campagne de 1 h 30 à 60 €. Le trajet de Balad traverse la campagne sans définir cette dernière comme produit indépendant [p. 4].",
      "impact": "Touche aux identifiants de produit, à la durée bloquée au planning, aux lignes de caisse et au risque de revendre un composant déjà inclus.",
      "question": "Quels tours et quelles balades restent vendus séparément, avec quels noms, durées et prix, et comment doit-on distinguer le tour autonome du tour compris dans Chimen ?",
      "pages": [
        1,
        2,
        4,
        12,
        26
      ],
      "options": [
        {
          "label": "Fiches du parc",
          "headline": "Tour compris",
          "detail": "Dans Chimen, le tour en main est inclus. La promenade mer dure 2 h à 2 h 30, pour 85 € par cavalier. [p. 1] [p. 2] [p. 4]",
          "meter": null,
          "reperes": [
            "Visite guidée",
            "Mise en selle",
            "Tour inclus"
          ]
        },
        {
          "label": "Grille du club",
          "headline": "Tour seul · 20 €",
          "detail": "La grille distingue le tour en main de 30 min, la campagne de 1 h 30 à 60 € et la mer de 2 h 30 à 85 €. [p. 26]",
          "meter": null,
          "reperes": [
            "Tour autonome",
            "Balade campagne",
            "Balade mer"
          ]
        }
      ]
    },
    {
      "id": 4,
      "titre": "Durées, horaires et admission sans réservation",
      "constat": "L’accroche familiale annonce une heure, la description un total de 1 h 30 en trois séquences [p. 1] [p. 8] [p. 10] [p. 19]. La fiche indique à la fois « sur réservation » et une réservation conseillée le week-end [p. 2]. La grille fixe quatre départs [p. 9], le lancement prévoit des visites sur réservation [p. 17] et l’affiche donne une ouverture du mercredi au dimanche de 8 h à 19 h [p. 24]. Ces horaires peuvent désigner des services différents. La fiche scolaire emploie aussi « journée » et « matinée » pour une séance de deux heures, matin ou après-midi [p. 3].",
      "impact": "Distinguer heure d’ouverture du site, horaire de départ, durée vendue, durée des phases et droit de se présenter spontanément. Ne pas proposer une séance à chaque heure d’ouverture.",
      "question": "Quelle durée et quels horaires publier par prestation, quelle amplitude concerne seulement l’accueil et dans quels cas un visiteur sans réservation peut-il rejoindre un départ ?",
      "pages": [
        1,
        2,
        3,
        8,
        9,
        10,
        17,
        19,
        24
      ],
      "options": [
        {
          "label": "Grille des départs",
          "headline": "4 départs",
          "detail": "09 h 30, 11 h 15, 14 h et 15 h 45. La fiche contient à la fois « sur réservation » et « conseillée » le week-end. [p. 2] [p. 9]",
          "meter": null,
          "reperes": [
            "09 h 30",
            "11 h 15",
            "14 h 00",
            "15 h 45"
          ]
        },
        {
          "label": "Affiche d’accueil",
          "headline": "08 h à 19 h",
          "detail": "Amplitude affichée du mercredi au dimanche. L’accroche « Une heure » et la description en trois séquences de 1 h 30 demandent aussi une décision. [p. 1] [p. 19] [p. 24]",
          "meter": null,
          "reperes": [
            "Ouverture 08 h",
            "Accueil du site",
            "Fermeture 19 h"
          ]
        }
      ]
    },
    {
      "id": 5,
      "titre": "Repos des poneys",
      "constat": "Le tableau des départs et la répartition des séquences [p. 8] [p. 9] permettent de calculer, pour un même poney qui monte aux quatre séances, des périodes montées de 10 h 30 à 11 h, 12 h 15 à 12 h 45, 15 h à 15 h 30 et 16 h 45 à 17 h 15. Les intervalles de fin de monte à début de monte sont donc 1 h 15, 2 h 15 et 1 h 15. La note annonce 1 h 30 à 3 h de repos et quatre fois trente minutes de monte [p. 10]. Les intervalles calculés n’attestent pas un repos effectif.",
      "impact": "L’unité à mesurer, ses bornes et le minimum autorisé déterminent l’affectation suivante. Une hypothèse de repos peut rendre un planning irréalisable.",
      "question": "Quelle définition du repos, quel intervalle minimal et quelle grille l’exploitation retient-elle pour un même poney, en tenant compte de la préparation et de ses autres activités ?",
      "pages": [
        8,
        9,
        10
      ],
      "options": [
        {
          "label": "Repos annoncé",
          "headline": "1 h 30 à 3 h",
          "detail": "Intervalle annoncé pour les poneys dans la note. [p. 10]",
          "meter": null,
          "reperes": [
            "Minimum annoncé 90 min",
            "Maximum annoncé 180 min"
          ]
        },
        {
          "label": "Intervalle calculé",
          "headline": "1 h 15 · 2 h 15 · 1 h 15",
          "detail": "Écarts entre fin de monte et début de monte pour le même poney aux quatre départs. Ce calcul ne mesure pas son repos réel. [p. 8] [p. 9]",
          "meter": null,
          "reperes": [
            "75 min",
            "135 min",
            "75 min"
          ]
        }
      ]
    },
    {
      "id": 6,
      "titre": "Animaux et fonctionnement les jours de fermeture",
      "constat": "Le circuit décrit quinze équidés présentés [p. 8]. La note parle aussi de seize animaux « à demeure » dans l’hypothèse antérieure qu’elle écarte [p. 9], et de huit poneys nécessaires pour la monte [p. 10]. Elle prévoit sortie, douche et retour quotidiens, avec repos lundi et mardi des deux salariés de parcours [p. 9] [p. 10] [p. 21]. Le dossier ne fournit ni inventaire nominatif, ni recoupement des groupes, ni permanence.",
      "impact": "Empêche de calculer un cheptel total en additionnant les effectifs, de créer deux pools disjoints ou d’affecter automatiquement soins et remplacements.",
      "question": "Quels équidés sont réellement présents, lesquels peuvent être présentés, montés ou remplaçants, où sont-ils affectés et qui assure les soins et le mouvement des animaux les jours fermés ?",
      "pages": [
        8,
        9,
        10,
        21
      ],
      "options": [
        {
          "label": "Présentation",
          "headline": "15 emplacements",
          "detail": "Deux animaux dans chacun des six premiers paddocks et un dans chacun des trois derniers. [p. 8] [p. 21]",
          "meter": null,
          "reperes": [
            "6 × 2 places",
            "3 × 1 place",
            "15 présentations"
          ]
        },
        {
          "label": "Monte",
          "headline": "8 montures",
          "detail": "Huit poneys envisagés pour la monte. L’inventaire, les recoupements, les remplacements et les permanences restent ouverts. [p. 9] [p. 10]",
          "meter": null,
          "reperes": [
            "8 places montées",
            "Recoupement inconnu"
          ]
        }
      ]
    },
    {
      "id": 7,
      "titre": "Encadrement, simultanéité et jauges",
      "constat": "La note confie la visite au moniteur [p. 10] tandis que l’agent peut guider [p. 15] [p. 21]. Les textes réservent la mise en selle au moniteur et renvoient à l’assureur le ratio d’un moniteur pour huit poneys [p. 2] [p. 15]. L’anniversaire mobilise deux salariés, le scolaire deux groupes alternés, la balade un encadrant, le séminaire des renforts [p. 2] [p. 3] [p. 4] [p. 5]. Le récit place un photographe sur le circuit sans désigner son affectation [p. 22]. La jauge « volontairement basse » au lancement n’est pas chiffrée [p. 17]. La note valorise un moindre recours au moniteur pour le modèle commercial [p. 6], mais reconnaît que son absence bloque le tour en main [p. 10] [p. 18].",
      "impact": "Bloque la génération de départs simultanés, les remplacements, le dimensionnement du scolaire et la publication de places. Ne jamais traduire trente enfants scolaires en trente montures simultanées.",
      "question": "Qui peut guider, assurer la monte et prendre la photo, avec quels remplaçants, quels renforts et quels ratios validés par l’assureur, et quelles jauges faut-il appliquer au lancement puis à chaque produit en cas de chevauchement ?",
      "pages": [
        2,
        3,
        4,
        5,
        6,
        10,
        15,
        17,
        18,
        21,
        22
      ],
      "options": [
        {
          "label": "Conduite de la visite",
          "headline": "Moniteur guide",
          "detail": "La note attribue la conduite de la visite au moniteur. Le ratio évoqué doit être confirmé par l’assureur. [p. 10] [p. 15]",
          "meter": null,
          "reperes": [
            "Moniteur · guide",
            "Agent · second adulte"
          ]
        },
        {
          "label": "Répartition du récit",
          "headline": "Agent ou moniteur guide",
          "detail": "L’un des deux peut guider. La mise en selle reste réservée au moniteur. Les jauges de lancement et cumuls de fonctions restent ouverts. [p. 17] [p. 21]",
          "meter": null,
          "reperes": [
            "Guide · l’un des deux",
            "Mise en selle · moniteur"
          ]
        }
      ]
    },
    {
      "id": 8,
      "titre": "Tarifs familiaux et droits restants",
      "constat": "La fiche familiale liste cavalier, deuxième enfant et adulte supplémentaire [p. 1] [p. 2]. La note ajoute un pass à 80 € pour deux cavaliers, deux meneurs et un adulte supplémentaire, une visite gratuite à pied ou dans les bras pour les moins de trois ans [p. 11], et une carte nominative de cinq parcours à 180 €, valable douze mois, meneur inclus [p. 12]. Les deux enfants plus leurs deux seuls meneurs donnent déjà 80 € au détail [p. 12]. Le sachet figure à 2 € [p. 2] [p. 11] et dans une fourchette de 1 à 2 € [p. 9]. Le dossier ne fixe ni troisième enfant, ni cumul, ni événement de débit, ni traitement des entrées inutilisées.",
      "impact": "Affecte calcul du panier, droits individuels, gratuité, péremption, annulation et prix du supplément. Suspendre le moteur de remise et le débit de droits pour ces opérations.",
      "question": "Quels pass, gratuités et prix du sachet sont adoptés, comment traiter un troisième enfant et les cumuls, et quand doit-on attribuer, débiter, restituer ou laisser expirer les droits d’une carte ?",
      "pages": [
        1,
        2,
        9,
        11,
        12
      ],
      "options": [
        {
          "label": "Fiche familiale",
          "headline": "45 € + 35 €",
          "detail": "Premier cavalier, second enfant de la même famille. Adulte meneur compris. Sachet à 2 € sur la fiche. [p. 2]",
          "meter": null,
          "reperes": [
            "Premier cavalier",
            "Deuxième enfant",
            "Adulte meneur inclus"
          ]
        },
        {
          "label": "Note d’orientation",
          "headline": "Pass 80 € · Carte 180 €",
          "detail": "Pass pour deux cavaliers, deux meneurs et un adulte supplémentaire. Carte nominative de cinq entrées sur douze mois. Le sachet apparaît aussi entre 1 et 2 €. [p. 9] [p. 11] [p. 12]",
          "meter": null,
          "reperes": [
            "Pass groupé",
            "Carte nominative",
            "Droits à arbitrer"
          ]
        }
      ]
    },
    {
      "id": 9,
      "titre": "Parcours, adresse et identité visuelle",
      "constat": "La note et les fiches situent le site « chemin de Princesse » à Demeuille [p. 1] [p. 6]. L’affiche indique « Chemin de la Princesse » et utilise notamment « La piste des Petits Cowboys » et « Chemin à cheval » [p. 24]. La note préfère un univers créole, le madras et le bakoua, et traduit le nom par « le chemin du cheval » [p. 7]. La description de l’arrivée y est rayée et annotée à la main. Les autres textes situent l’arrivée devant l’accueil, la boutique ou la buvette [p. 8] [p. 22]. L’annotation seule ne permet pas de fixer une nouvelle destination.",
      "impact": "Adresse et libellés communiqués, repères de parcours et lieu de descente. Ne pas géocoder ou publier une variante comme référence officielle.",
      "question": "Quelle adresse faut-il publier, quel nom et quel univers l’équipe retient-elle pour le public, et où précisément les visiteurs descendent-ils et terminent-ils le parcours ?",
      "pages": [
        1,
        6,
        7,
        8,
        22,
        24
      ],
      "options": [
        {
          "label": "Note d’orientation",
          "headline": "Chemin de Princesse",
          "detail": "Demeuille, identité créole proposée avec madras et bakoua. L’annotation manuscrite sur l’arrivée est à confirmer. [p. 6] [p. 7]",
          "meter": null,
          "reperes": [
            "Madras",
            "Bakoua",
            "Chemin de Princesse"
          ]
        },
        {
          "label": "Affiche publique",
          "headline": "Chemin de la Princesse",
          "detail": "L’affiche indique « La piste des Petits Cowboys ». Le récit situe l’arrivée devant l’accueil, la boutique ou la buvette. [p. 8] [p. 22] [p. 24]",
          "meter": null,
          "reperes": [
            "Petits Cowboys",
            "Chemin de la Princesse"
          ]
        }
      ]
    },
    {
      "id": 10,
      "titre": "Supports proposés et validation effective",
      "constat": "Les fiches sont annoncées à raison d’une page par produit, complétées d’une photo réelle, d’un mot du guide et de labels une fois obtenus [p. 1] [p. 2] [p. 3] [p. 4] [p. 5]. Le manuscrit livré fait courir certaines fiches sur deux pages. « Aménagements et positionnements » est cité [p. 6] [p. 14] sans constituer une pièce distincte des deux PDF. Les noms créoles demandent relecture [p. 7], les canaux et images sont proposés [p. 13] [p. 14], le récit et sa mention manuscrite ne portent pas de décision d’adoption établie [p. 19] [p. 23]. La validation historique est recommandée [p. 20], les plaquettes et le mot du guide comportent des exemples [p. 20] [p. 21] [p. 22].",
      "impact": "Touche aux champs publiables et à la fiabilité des données d’exemple. Éviter d’initialiser animaux, salariés, labels ou contenus publics à partir de maquettes.",
      "question": "Quelles versions des fiches, photographies, témoignages, labels et noms ont été validées, qui a relu le créole et le récit historique, et pouvez-vous fournir le plan d’aménagement et les supports définitivement adoptés ?",
      "pages": [
        1,
        2,
        3,
        4,
        5,
        6,
        7,
        13,
        14,
        19,
        20,
        21,
        22,
        23
      ],
      "options": [
        {
          "label": "Gabarit recommandé",
          "headline": "Une page par offre",
          "detail": "Photographie réelle, mot du guide signé, labels après obtention. [p. 1] [p. 5]",
          "meter": null,
          "reperes": [
            "Photographie",
            "Mot du guide",
            "Validation"
          ]
        },
        {
          "label": "Pièces remises",
          "headline": "Projets à valider",
          "detail": "Certaines fiches courent sur deux pages. Plaquettes et signature du guide contiennent des exemples. La note d’aménagement distincte est citée. [p. 6] [p. 14] [p. 20] [p. 22] [p. 23]",
          "meter": null,
          "reperes": [
            "Projet remis",
            "Relecture",
            "Décision à recueillir"
          ]
        }
      ]
    },
    {
      "id": 11,
      "titre": "Activités du club et saisonnalité",
      "constat": "La note évoque l’arrêt envisagé des cours [p. 6] mais les cite parmi les demandes possibles à la sortie [p. 13]. La feuille conserve cours, stages et pensions [p. 25]. La grille détaille pensions, demi-pensions et concours [p. 26]. Pour la reprise historique, elle indique 600 €/mois pour la pension cheval, 450 €/mois pour le poney et 310 €/mois pour la pension collective parc. Elle indique aussi 60 €/mois pour la sortie paddock les jours ouvrables et 35 €/séance pour le travail de l’équidé. Deux barèmes de demi-pension sont imprimés, 325 €/245 € par mois pour cheval/poney utilisé par le club et 230 €/200 € par mois pour deux heures de cours par semaine avec une monte libre. Une note mentionne les frais vétérinaires, de maréchalerie et de supplément de ration à la charge du propriétaire. Le concours interne est à 20 €/passage, l’externe dépend du lieu et des conditions [p. 26]. La note présente les scolaires comme soutien de l’été [p. 18] tandis que la fiche les réserve au mercredi et jeudi hors vacances scolaires, y compris sa présentation des centres de loisirs [p. 3] [p. 12]. La continuité de vente et les périodes applicables restent à établir.",
      "impact": "Empêche de publier toutes les rubriques historiques comme produits V1 et d’ouvrir automatiquement des séances scolaires ou centres de loisirs pendant les vacances.",
      "question": "Quelles prestations historiques restent ouvertes, pour quels publics et à quelles périodes, et quelles offres pour écoles ou centres de loisirs s’appliquent en vacances et pendant l’été ?",
      "pages": [
        3,
        6,
        12,
        13,
        18,
        25,
        26
      ],
      "options": [
        {
          "label": "Orientation du parc",
          "headline": "Cours en discussion",
          "detail": "La note envisage l’arrêt des cours et cite aussi des demandes possibles en fin de visite. Scolaires hors vacances sur la fiche. [p. 3] [p. 6] [p. 13]",
          "meter": null,
          "reperes": [
            "Cours envisagés à l’arrêt",
            "Demandes possibles à la sortie"
          ]
        },
        {
          "label": "Supports du club",
          "headline": "Cours, stages, pensions",
          "detail": "La feuille conserve les rubriques historiques. La grille porte également les demi-pensions et concours. Leur vente actuelle reste à confirmer. [p. 25] [p. 26]",
          "meter": null,
          "reperes": [
            "Cours",
            "Stages",
            "Pensions",
            "Concours"
          ]
        }
      ]
    },
    {
      "id": 12,
      "titre": "Réservation de balade et traitement des exceptions",
      "constat": "La fiche Balad fixe six cavaliers au maximum, un âge, l’aisance au pas et une réservation obligatoire 48 h avant [p. 4]. Le formulaire a trois blocs « Cavalier / Partenaire » et recueille âge, poids, taille, niveau et téléphone, sans préciser unités, obligations, seuils ni signification de « Partenaire » [p. 27]. La météo et l’absence du moniteur figurent comme risques [p. 18], sans procédure de confirmation, retard, annulation, report, remboursement ou affectation des montures.",
      "impact": "Affecte la saisie multi-cavaliers, le contrôle des champs, l’affectation d’un équidé et les transitions commerciales. La taille du papier ne vaut pas jauge logicielle.",
      "question": "Comment compléter la fiche pour chaque cavalier, que signifie « Partenaire », quels champs et unités sont nécessaires, quand la réservation et la monture sont-elles confirmées, et comment traiter délais, retard, absence, météo, report, annulation et remboursement ?",
      "pages": [
        4,
        18,
        27
      ],
      "options": [
        {
          "label": "Fiche produit",
          "headline": "6 cavaliers",
          "detail": "Maximum de la sortie, à partir de 10 ans, aisance au pas, réservation 48 h avant. [p. 4]",
          "meter": null,
          "reperes": [
            "Cavalier 1",
            "2",
            "3",
            "4",
            "5",
            "6"
          ]
        },
        {
          "label": "Fiche papier",
          "headline": "3 blocs imprimés",
          "detail": "Chaque bloc mentionne « Partenaire ». Sa signification, les unités et le traitement des exceptions restent à préciser. [p. 18] [p. 27]",
          "meter": null,
          "reperes": [
            "Bloc Cavalier 1",
            "Bloc Cavalier 2",
            "Bloc Cavalier 3"
          ]
        }
      ]
    },
    {
      "id": 13,
      "titre": "Caisse et bilan par produit",
      "constat": "Une personne concentre les encaissements et la note demande une procédure d’ouverture, comptage et remise [p. 10] [p. 16]. Des recettes variées et un bilan par produit sont attendus [p. 13] [p. 17]. La feuille papier a six rubriques, quatre modes, des dépenses et des signatures, sans clé de réservation ou de produit ni procédure de correction [p. 25]. L’anniversaire évoque un acompte [p. 3]. La procédure signée et la correspondance au catalogue ne sont pas jointes.",
      "impact": "Bloque la ventilation automatique d’une vente multi-produits, la répartition d’un règlement mixte, les écarts sans justificatif, la procédure de correction et le verrouillage par signataire.",
      "question": "Comment relier réservation, acompte et solde aux tickets et aux six rubriques, comment ventiler les ventes et règlements mixtes, et qui peut compter, corriger, signer et remettre la caisse avec quelle trace ?",
      "pages": [
        3,
        10,
        13,
        16,
        17,
        25
      ],
      "options": [
        {
          "label": "Feuille papier",
          "headline": "6 rubriques × 4 modes",
          "detail": "Ventilation historique des perceptions. La feuille vierge ne précise aucun rattachement produit. [p. 25]",
          "meter": null,
          "reperes": [
            "Tours en main",
            "Balades",
            "Cours",
            "Stages",
            "Pensions",
            "Autres"
          ]
        },
        {
          "label": "Bilan attendu",
          "headline": "Par produit",
          "detail": "Le bilan et les versements doivent rester traçables. La correspondance et les signataires attendent une procédure adoptée. [p. 10] [p. 13] [p. 16] [p. 17]",
          "meter": null,
          "reperes": [
            "Vente",
            "Produit",
            "Versements"
          ]
        }
      ]
    },
    {
      "id": 14,
      "titre": "Calendrier de lancement et projets futurs",
      "constat": "La note annonce campagne le 15 novembre et ouverture le 2 décembre 2026 [p. 6]. Le plan prévoit l’ouverture de la réservation en ligne fin octobre [p. 16] puis celle au public le 15 novembre, un rodage du 17 au 28 novembre et une jauge réduite à l’ouverture [p. 17]. Le reportage devrait montrer de vrais visiteurs [p. 13] [p. 14]. La synthèse évoque un spectacle de 40 minutes à l’horizon 2027, au prix à définir [p. 12]. La feuille de route distingue démonstration incluse de quinze minutes, écriture à partir d’avril 2027 et spectacle payant du soir à un horizon indicatif de dix-huit mois [p. 17]. Les labels, contrôles et extension foncière ont leurs propres préalables [p. 14] [p. 15] [p. 16] [p. 17] [p. 18]. Aucune date prévue ne prouve la réalisation.",
      "impact": "Empêche la publication automatique d’un créneau ou billet sur une date prévisionnelle. Le spectacle et le foncier restent hors V1, même si une date ultérieure est communiquée.",
      "question": "Quelles dates correspondent à des essais, à l’ouverture effective du canal et du parc, au tournage et au rodage, et quels jalons, décision de zonage, première et tarification sont effectivement retenus pour la suite ?",
      "pages": [
        6,
        12,
        13,
        14,
        15,
        16,
        17,
        18
      ],
      "options": [
        {
          "label": "Préparation du canal",
          "headline": "Fin octobre 2026",
          "detail": "Le plan prévoit l’ouverture en ligne et la préparation des visuels. [p. 16]",
          "meter": null,
          "reperes": [
            "Canal en ligne",
            "Fin octobre"
          ]
        },
        {
          "label": "Ouverture au public",
          "headline": "15 novembre / 2 décembre",
          "detail": "Réservation au public et campagne le 15 novembre, rodage du 17 au 28, ouverture du parc envisagée le 2 décembre. Le spectacle et le foncier restent hors V1. [p. 6] [p. 12] [p. 17] [p. 18]",
          "meter": null,
          "reperes": [
            "Campagne",
            "Rodage",
            "Ouverture envisagée"
          ]
        }
      ]
    },
    {
      "id": 15,
      "titre": "Pouvoir d’autoriser, de signer et de diffuser",
      "constat": "Les projets de fiches réservent à l’exploitant la décision de les diffuser [p. 5]. La note attribue à la direction la diffusion des supports mais réserve les engagements contractuels envers des tiers à l’exploitant [p. 15]. Le plan d’action conduit par la direction lui associe « contractualiser avec l’afficheur » après avoir rappelé l’exception des actes réservés [p. 16]. Décision, préparation, signature et exécution peuvent désigner quatre actions distinctes.",
      "impact": "Bloque l’attribution automatique d’un droit de signer à la personne qui prépare ou diffuse. Le logiciel ne peut déduire un mandat de la seule fiche de poste.",
      "question": "Qui prépare, qui autorise, qui signe l’engagement avec le prestataire et qui exécute la diffusion, et quelles délégations écrites permettent de le distinguer ?",
      "pages": [
        5,
        15,
        16
      ],
      "options": [
        {
          "label": "Engagement",
          "headline": "Exploitant",
          "detail": "Décide de diffuser et signe les engagements envers les tiers. [p. 5] [p. 15]",
          "meter": null,
          "reperes": [
            "Préparer",
            "Soumettre à signature"
          ]
        },
        {
          "label": "Exécution",
          "headline": "Direction",
          "detail": "La diffusion des supports et l’action « contractualiser avec l’afficheur » figurent au plan. Le pouvoir de signer ne s’en déduit pas. [p. 15] [p. 16]",
          "meter": null,
          "reperes": [
            "Organiser",
            "Diffuser"
          ]
        }
      ]
    },
    {
      "id": 16,
      "titre": "Simulation du vendredi et tarif scolaire",
      "constat": "La simulation hebdomadaire totalise 12 départs remplis, 96 cavaliers et 4 320 € de billetterie. Elle comprend un vendredi de huit cavaliers à 360 € au tarif de référence et attribue aux scolaires et centres de loisirs le remplissage des jours de semaine [p. 11]. La fiche scolaire fixe mercredi et jeudi hors vacances, 15 à 30 enfants et 22 € par enfant avec minimum de facturation de 15 [p. 3]. Le lancement scolaire est prévu en janvier [p. 12] [p. 17]. Le scénario pourrait illustrer Chimen plutôt qu’une séance Lékòl, mais son public n’est pas explicité.",
      "impact": "Ne pas injecter les chiffres de la simulation dans le planning, le prévisionnel par produit ou le chiffre d’affaires réalisé. Deux produits et deux unités tarifaires pourraient être confondus.",
      "question": "À quel produit, à quel public et à quelle période correspond le vendredi du tableau, et comment faut-il traiter les groupes en semaine dans le prévisionnel par produit ?",
      "pages": [
        3,
        11,
        12,
        17
      ],
      "options": [
        {
          "label": "Simulation du vendredi",
          "headline": "8 cavaliers · 360 €",
          "detail": "Une ligne du scénario de fréquentation. Aucun versement n’est attesté. [p. 11]",
          "meter": null,
          "reperes": [
            "8 cavaliers",
            "360 € simulés"
          ]
        },
        {
          "label": "Fiche scolaire",
          "headline": "15 à 30 enfants",
          "detail": "22 € par enfant, mercredi et jeudi hors vacances, lancement scolaire envisagé en janvier. [p. 3] [p. 12] [p. 17]",
          "meter": null,
          "reperes": [
            "15 à 30 enfants",
            "22 € / enfant"
          ]
        }
      ]
    },
    {
      "id": 17,
      "titre": "Lieu de vente et moment de remise du sachet",
      "constat": "La note situe la vente à l’entrée [p. 9], puis le tableau tarifaire dit « vendu au départ du parcours » [p. 11]. Le récit indique des sachets achetés à l’accueil puis remis au départ [p. 21]. L’étape de départ comprend déjà une remise [p. 8]. Les formulations peuvent décrire une seule vente et un second geste de distribution. Le conflit de prix a son entrée propre, [À ARBITRER - Audit #8].",
      "impact": "Bloque le choix automatique du point de caisse et le déclenchement d’un second ticket à la remise. La trace d’un article remis ne prouve pas un nouveau règlement.",
      "question": "Où le sachet est-il vendu et encaissé, où et par qui est-il remis, et comment l’équipe relie-t-elle la remise à l’achat déjà enregistré ?",
      "pages": [
        8,
        9,
        11,
        21
      ],
      "options": [
        {
          "label": "Tableau tarifaire",
          "headline": "Au départ",
          "detail": "Le tableau situe la vente au départ. La note parle aussi d’une vente à l’entrée. [p. 9] [p. 11]",
          "meter": null,
          "reperes": [
            "Vente mentionnée",
            "Départ du parcours"
          ]
        },
        {
          "label": "Récit de visite",
          "headline": "Accueil puis remise",
          "detail": "Les sachets achetés à l’accueil sont remis au départ. Une remise ne crée pas un second règlement. [p. 8] [p. 21]",
          "meter": null,
          "reperes": [
            "Achat à l’accueil",
            "Remise au départ"
          ]
        }
      ]
    }
  ],
  "departs": [
    {
      "heure": "09:30",
      "mise": "10:15",
      "monte": "10:30",
      "fin": "11:00"
    },
    {
      "heure": "11:15",
      "mise": "12:00",
      "monte": "12:15",
      "fin": "12:45"
    },
    {
      "heure": "14:00",
      "mise": "14:45",
      "monte": "15:00",
      "fin": "15:30"
    },
    {
      "heure": "15:45",
      "mise": "16:30",
      "monte": "16:45",
      "fin": "17:15"
    }
  ],
  "phases": [
    [
      "À pied",
      45
    ],
    [
      "Préparation",
      15
    ],
    [
      "À poney",
      30
    ]
  ],
  "stations": [
    "Le départ",
    "Le terrain de travail",
    "Les six premiers paddocks",
    "L’infirmerie",
    "La montée",
    "Les trois derniers paddocks",
    "Le garde-manger",
    "L’arrivée"
  ],
  "rubriques": [
    "Tours en main",
    "Balades",
    "Cours",
    "Stages",
    "Pensions",
    "Autres"
  ],
  "modes": [
    "CB",
    "Espèces",
    "Chèques",
    "Virements"
  ],
  "natures": [
    "Comptant",
    "Acompte",
    "Solde"
  ],
  "montures": 8,
  "paddocks": [
    2,
    2,
    2,
    2,
    2,
    2,
    1,
    1,
    1
  ],
  "prix": {
    "second": 3500,
    "adulte": 1500,
    "photo": 1200
  },
  "references": [
    {
      "fichier": "00-INDEX.md",
      "statut": "Index de référence",
      "sha256": "aafa688b4b854db6325b13d7e82d2c3b6e6030e277f858de34f5cfbb43d18620",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        6,
        7,
        8,
        9,
        10,
        11,
        12,
        13,
        14,
        15,
        16,
        17,
        18,
        19,
        20,
        21,
        22,
        23,
        24,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "01-entreprise-et-glossaire.md",
      "statut": "Référence documentaire",
      "sha256": "5fb9dbcfa040f7dd3120b446797f927907cba836876ff3600be779e37217a6f0",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        6,
        7,
        8,
        9,
        10,
        11,
        12,
        13,
        14,
        15,
        16,
        17,
        18,
        19,
        20,
        21,
        22,
        23,
        24,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "02-offres-et-billetterie.md",
      "statut": "Catalogue documenté, activation conditionnelle",
      "sha256": "ab06b10fbbef24dae62d914b5f215eb61790bf5baac6adf9f116112597d9835e",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        6,
        9,
        10,
        11,
        12,
        13,
        17,
        21,
        22,
        23,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "03-planning-et-ressources.md",
      "statut": "Planning V1, paramètres conditionnels",
      "sha256": "13a9a51d0856be5f231664e396f294708395f33fa328d1c81ddfc75eb678b7d5",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        7,
        8,
        9,
        10,
        11,
        12,
        14,
        15,
        16,
        17,
        18,
        20,
        21,
        24,
        26,
        27
      ]
    },
    {
      "fichier": "04-parcours-client-et-reservations.md",
      "statut": "Parcours V1, exceptions ouvertes",
      "sha256": "255540470525396627986d080e39758e8eb996fd62cd5a41bcabeec784ab2654",
      "sha256_origine_v1": "24ec074fc49f4398f9c2de8e8475dec6c21b912b0975f41769a6730a2a01ca83",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        7,
        8,
        9,
        10,
        11,
        12,
        13,
        16,
        17,
        18,
        19,
        20,
        21,
        22,
        23,
        24,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "05-caisse-et-comptabilite.md",
      "statut": "Caisse V1, ventilation à arbitrer",
      "sha256": "b2cb0c76896f4a52c817e183862960f6b07b4940febeddc545cc8aef43c9a1c0",
      "pages_sources": [
        3,
        5,
        10,
        11,
        12,
        13,
        16,
        17,
        21,
        22,
        25,
        26
      ]
    },
    {
      "fichier": "06-modele-donnees-et-regles-systeme.md",
      "statut": "Conception V1 implémentable sous les conditions citées",
      "sha256": "91c3add0c5ad15ff743357370e0e81e899978c8998d412df2e448e6d11af610c",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        6,
        8,
        9,
        10,
        11,
        12,
        13,
        15,
        17,
        18,
        20,
        21,
        22,
        23,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "07-incoherences-et-arbitrages.md",
      "statut": "Quarantaine ouverte",
      "sha256": "73c6f5f193c566907563c8674b5937ffee4415aff03501e5f7dfe27ec5ee19a8",
      "sha256_origine_v1": "84663478138e5a33e9ef052119ab0bec4d5c96799dd730f65114a39d00f41cd7",
      "pages_sources": [
        1,
        2,
        3,
        4,
        5,
        6,
        7,
        8,
        9,
        10,
        11,
        12,
        13,
        14,
        15,
        16,
        17,
        18,
        19,
        20,
        21,
        22,
        23,
        24,
        25,
        26,
        27
      ]
    },
    {
      "fichier": "08-hors-perimetre-et-evolutions-v2.md",
      "statut": "Hors V1",
      "sha256": "562973955aee386ef59858943e20e677fe1030dfe0fa52541237bc040d40a2ee",
      "pages_sources": [
        1,
        2,
        5,
        6,
        7,
        8,
        9,
        10,
        12,
        13,
        14,
        15,
        16,
        17,
        18,
        19,
        20,
        21,
        22,
        23,
        24,
        25,
        26
      ]
    },
    {
      "fichier": "09-ai-context.md",
      "statut": "Consignes actives",
      "sha256": "85e9bef6e9548cfc8472ae63a0e59c2a2a9f44fa85c6b7aadc986f2ff9ee9a6b",
      "pages_sources": [
        1,
        2,
        3,
        5,
        6,
        7,
        8,
        9,
        10,
        11,
        12,
        13,
        14,
        15,
        16,
        17,
        18,
        19,
        21,
        22,
        23,
        24,
        25,
        26,
        27
      ]
    }
  ],
  "formules": [
    [
      "Pass famille",
      "Une visite groupée pour la famille."
    ],
    [
      "Carte cinq entrées",
      "Plusieurs parcours pour un titulaire nommé."
    ]
  ],
  "faq": [
    [
      "Faut-il déjà savoir monter ?",
      "Chimen accueille les débutants à partir de 3 ans. Pour la promenade Balad, il faut avoir 10 ans au minimum et être à l’aise au pas. [p. 1] [p. 4]"
    ],
    [
      "Qui mène le poney pendant Chimen ?",
      "Un adulte mène le poney de l’enfant à pied. Cet adulte est inclus dans la prestation du cavalier. Le moniteur équipe l’enfant et le met en selle. [p. 1] [p. 2]"
    ],
    [
      "Comment organiser une sortie scolaire ?",
      "L’établissement précise la date souhaitée et son effectif. La fiche prévoit un mois d’anticipation, un devis et une convention. [p. 3]"
    ],
    [
      "La carte souvenir donne-t-elle une nouvelle entrée ?",
      "La carte de cavalier est signée par le guide à l’arrivée. Les droits de la carte cinq entrées relèvent d’une autre formule. [p. 12] [p. 22]"
    ]
  ]
};
