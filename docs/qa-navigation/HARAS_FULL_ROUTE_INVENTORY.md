# Routes du Haras de Saint-François

Inventaire du routeur PHP local, le 9 décembre 2026. Le serveur écoute sur la boucle locale. « Lecture » couvre GET et HEAD. Les résultats d’exécution figurent dans les rapports de recette du même dossier.

| Route | Type | Auth | Role/plan minimum | Navigation source | Data/API dependency | Current status |
|---|---|---|---|---|---|---|
| `/`, `/index.html` | Lecture | Publique | Visiteur | Marque, accueil, anciennes ancres | HTML PHP, images, GSAP local | Accueil et sélecteur |
| `/activites`, `/la-rencontre`, `/groupes`, `/plan-et-acces` | Lecture | Publique | Visiteur | Menu et liens éditoriaux | Cinq offres PHP, photos, vignette relief | Quatre pages autonomes |
| `/client-vitrine.html` | Lecture | Publique | Visiteur | Menu Catalogue, filtres, fiches | Offres PHP, paramètres public/apercu/activite/depuis | Liste, cinq fiches, états vides/invalides |
| `/client-reservation.html`, `/client-groupes.html` | Lecture et POST | Session visiteur | Visiteur | Fiches, La rencontre, Groupes | Session PHP isolée | Cinq formulaires, correction, récapitulatif temporaire |
| `/admin-guichet-groupes.html?profil=organisateur` avec produit de groupe facultatif | Lecture | Publique | Visiteur | Ancien lien organisateur | Formulaire public de groupe | Alias historique |
| `/visite-aurum`, `/visite-village` | Lecture | Publique | Visiteur | Accueil, plan, catalogue | Modèle AURUM compilé ou village fictif | 3D, plan, sol, lien de retour |
| `/admin/connexion`, `/admin/deconnexion` | Connexion lecture et POST, déconnexion POST | Session locale | Compte de démonstration | Accès espace de travail, menu interne | Session PHP et SQLite | Deux rôles |
| `/admin` | Lecture | Oui | Administration | Menu interne | SQLite | Tableau de bord |
| `/admin/coordination/mon-travail`, `/admin/coordination/agenda` | Lecture | Oui | Équipe, selon affectation | Menu travail | SQLite | Liste, filtres, détail de tâche |
| `/admin/coordination/aujourd-hui` | Lecture | Oui | Administration | Tableau, menu travail | SQLite | Coordination du jour |
| `/admin/coordination/equipe`, `/admin/coordination/equipements` | Lecture et POST | Oui | Administration | Menu ressources | SQLite | Listes et formulaires |
| `/admin/coordination/collaborateur?id=…`, `/admin/coordination/equipement?id=…`, `/admin/coordination/historique?ressource=…` | Lecture | Oui | Administration | Fiche équipe, équipement ou monture | SQLite | Détails et historique |
| `/admin/coordination/signalement`, `/admin/coordination/tache` | Lecture et POST | Oui | Selon rôle et affectation | Menu travail, signalement, agenda | SQLite | Création et suivi autorisés |
| `/admin/montures`, `/admin/montures/{id}` | Lecture | Oui | Administration | Ressources, registre | SQLite | Liste et fiche |
| `/admin/montures/nouvelle`, `/admin/montures/{id}/modifier` | Lecture et POST | Oui | Administration | Registre et fiche | SQLite | Saisie et correction |
| `/admin/vue-haras`, `/admin/vue-haras/fond` | Lecture et POST sur la vue, lecture sur le fond | Oui | Administration | Tableau, lieux et ressources | SQLite, fond protégé | Carte d’exploitation |
| `/admin/visite-aurum`, `/admin/visite-village` | Lecture | Oui | Administration | Vue du haras, navigation interne | Modèle local, stockage navigateur | Suivi de démonstration |
| `/admin/visite/suivi.js`, `/admin/visite/suiviDonnees.js` | Ressources en lecture | Oui | Administration | Module de suivi | Fichiers JS locaux | Modules protégés |
| `/admin-exploitation.html`, `/admin-guichet-groupes.html`, `/admin-caisse.html` | Lecture | Oui | Administration | Menu Démonstrations | Prototype HTML/JS, stockage de session | Opérations simulées |
| `/assets/…`, `/assets/fonts/…`, `/js/…`, `/styles.css`, `/mock-data.js` | Ressources en lecture | Selon route | Visiteur pour les ressources publiques | Documents, feuilles, scripts | Fichiers autorisés par le routeur | CSS, polices, visuels, scripts |
| Chemin inconnu, identifiant absent ou invalide, méthode interdite | Erreur HTTP | Selon route | Selon route | URL directe ou ancienne adresse | Routeur et contrôleurs | 404, 405, ou réponse d’accès attendue |
