# Administration locale

Sous Windows, `ouvrir-admin.cmd` ouvre la connexion sur le port 8081 après avoir vérifié que Karukera répond. Voir [le guide de démarrage](10-local-setup.md).

| Route | Accès |
| --- | --- |
| `/admin/connexion` | Formulaire public local, puis connexion par POST avec jeton CSRF |
| `/admin` | Tableau de bord réservé au super-administrateur de développement |
| `/admin/coordination/aujourd-hui` | Pilotage des tâches et signalements pour le super-administrateur |
| `/admin/coordination/equipe` et `/admin/coordination/equipements` | Ressources persistantes et comptes collaborateurs |
| `/admin/coordination/collaborateur?id={id}` et `/admin/coordination/equipement?id={id}` | Fiches individuelles avec tâches et historique |
| `/admin/coordination/mon-travail` et `/admin/coordination/agenda` | Travail et échéances, limités aux affectations propres pour le collaborateur |
| `/admin/montures` | Registre des montures en base locale |
| `/admin/montures/nouvelle` | Création d’une monture |
| `/admin/montures/{id}` | Consultation d’une fiche |
| `/admin/montures/{id}/modifier` | Modification d’une fiche |
| `/admin/vue-haras` | Plan, lieux et tâches |
| `/admin-exploitation.html` | Démonstration du planning, des affectations et des paddocks |
| `/admin-guichet-groupes.html` | Démonstration du guichet, du panier et des estimations de groupe |
| `/admin-caisse.html` | Démonstration des versements, dépenses et clôtures |
| `/admin/deconnexion` | POST authentifié avec jeton CSRF |
| `/admin-guichet-groupes.html?profil=organisateur` | Démonstration publique du formulaire de groupe, avec option `produit` parmi les trois offres de groupe |

Le point d’entrée PHP dans `public/` vérifie la session et le rôle sur chaque page interne. Il sert le CSS, le JavaScript et les médias du prototype. Les documents, les fichiers de test, la base et les sessions restent en dehors des routes publiques. Sur le serveur de développement, seules les requêtes sur la boucle IPv4 locale avec l’hôte `127.0.0.1` sont acceptées.

Le rôle `super_admin_dev` ouvre les postes internes, dont le registre des montures, sur ce poste. Les rôles métier et leurs délégations figurent dans [le glossaire](01-entreprise-et-glossaire.md) et [le registre des arbitrages](07-incoherences-et-arbitrages.md). Leur traduction en permissions de production reste à faire.

Les comptes `collaborateur_dev` sont créés depuis Équipe et ouvrent Mon travail à la connexion. Voir [le parcours de coordination et la matrice des permissions locales](14-coordination.md).

Le stockage PDO SQLite contient un compte local, son mot de passe haché, le compteur des échecs et les fiches du registre. La connexion change l’identifiant de session, les pages sensibles portent `Cache-Control: no-store`, et la session expire après 30 minutes sans accès interne. Cinq échecs consécutifs limitent temporairement les tentatives. Chaque session administrateur utilise un espace de simulation distinct de l’espace public dans le navigateur. Les opérations de planning, de guichet et de caisse restent simulées.

## Recette sur Windows 11

- Connexion et déconnexion testées via HTTP et Chromium.
- Quatre routes internes protégées, anciens identifiants de session refusés et requêtes de connexion et déconnexion sans jeton valable rejetées.
- Un formulaire de connexion expiré est refusé avec un nouveau formulaire utilisable immédiatement.
- Connexion PDO vérifiée par la lecture du compte et la mise à jour des tentatives. La base est inaccessible par HTTP.
- Navigation vérifiée entre tableau de bord, exploitation, guichet et caisse. Le transfert d’un billet simulé de 45 € vers la caisse fonctionne.
- Variante publique organisateur conservée avec état de démonstration isolé. CSS, scripts, marque, visuel et police répondent HTTP 200. La navigation automatisée a relevé zéro erreur JavaScript ou réseau.
