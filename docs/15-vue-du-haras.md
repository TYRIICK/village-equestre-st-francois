# Vue du haras

## Accès et usage

Le compte super-administrateur local peut ouvrir `/admin/vue-haras` depuis le tableau de bord ou **Aujourd’hui**. Le fond est servi sur `/admin/vue-haras/fond` avec la même autorisation. Le collaborateur traite une tâche affectée à sa fiche depuis **Mon travail**, comme pour les autres tâches de coordination.

- Les boutons, la molette et le pincement agrandissent le fond. Le glisser et les flèches déplacent la vue agrandie. La liste donne accès à toutes les zones, y compris sans JavaScript ou sans fond local.
- Depuis une zone, **Tracer le contour** permet de saisir entre trois et soixante-quatre sommets. Terminer le tracé puis enregistrer l’installation. Le champ permet également une saisie de coordonnées normalisées entre 0 et 1. Le laisser vide remet le lieu dans **À positionner**.
- La fiche d’une zone regroupe les montures et équipements associés manuellement, leurs signalements et leurs tâches. Les liens ne décrivent ni une occupation en temps réel ni une décision de disponibilité.
- **Créer une tâche depuis cette zone** enregistre la zone comme origine, sans créer un faux signalement. Après attribution, le collaborateur peut traiter la tâche dans **Mon travail**. Le statut, le motif de blocage et le compte rendu apparaissent depuis la zone. La tâche et les événements gardent leur historique de coordination.

## Sources et données locales

Le fichier fourni `fond-aerien-detail.jpg` mesure 1600 × 1234. Il est conservé à l’identique sous `.local/plan-haras/`, hors de Git et de la racine publique. Pour le rendre disponible sur un autre poste, déposer le JPEG d’origine au même emplacement. Les contours sont attachés à ce fond précis et doivent être revus avant de remplacer ou de recadrer l’image.

Le localisateur **7PJF+2P Saint-François, Guadeloupe** figure en texte. L’archive annoncée et ses fichiers `README.md`, `PROMPT-CODEX-PLAN-HARAS.md` et `plan-reference.json` n’étaient pas disponibles dans les emplacements vérifiés. Le JPEG n’inclut pas de géoréférencement. Les coordonnées enregistrées sont donc relatives à l’image, sans conversion géographique.

La liste initiale reprend les installations citées dans [le glossaire](01-entreprise-et-glossaire.md), [le planning](03-planning-et-ressources.md) et [le parcours](04-parcours-client-et-reservations.md). Les treize entrées démarrent sans contour ni lien : grande et petite carrières, rond de longe, grande serre, sellerie, box de soins, silo, billetterie, buvette / Bar Saloon, boutique, deux groupes de paddocks de visite et prés et paddocks d’hébergement.

## Schéma et migration

La migration [004](../migrations/004-plan-haras.sql) crée `zone_plan` et les deux tables de liens vers les montures et équipements. Le contour JSON est validé avant écriture. Une révision évite les écrasements silencieux lors de la configuration. Les créations de lieux et tâches sont protégées contre les répétitions d’une même requête.

La migration ajoute une origine zone à `tache`, avec une contrainte imposant une seule origine entre signalement et zone. La reconstruction transactionnelle conserve les identifiants et les événements existants, ainsi que l’intégrité des clés étrangères. Sur le poste, une copie SQLite intègre du schéma 3 a été déposée dans `.local/backups/` avant l’activation. Les données, l’image et les sauvegardes restent hors de Git. Se référer à la [procédure de retour arrière](14-coordination.md#données-conservation-et-retour-arrière) en utilisant la sauvegarde du schéma 3 et le code correspondant.

[Recette de la vue du haras](11-testing.md#vue-du-haras)
