# Dépendances des parcours locaux

| API/service | Category | Configured | Auth/RLS | Controlled real test | Functional status | Missing or blocked |
|---|---|---:|---|---|---|---|
| Catalogue et formulaires PHP | INTERNAL_API | Oui | Session et protection de formulaire | Requêtes de la recette sur copie jetable | Les brouillons restent en session | Confirmation commerciale et envoi réel hors démonstration |
| Registres et coordination SQLite | DATABASE | Oui | Droits des comptes locaux | Fixtures des recettes montures, coordination, plan et consolidation | Voir résultats par parcours | Aucune base de production sollicitée |
| Rendus AURUM et ressources de la visite | STORAGE | Oui | Rendu public distinct du suivi interne | Build local et navigateur WebGL | Voir résultats de la carte | Données et droits de diffusion de production hors de cette recette |
| Exploitation, guichet et caisse de démonstration | STORAGE | Oui | Administration et session navigateur | Navigation sur fixtures | Simulations locales | Pas de caisse ou de paiement réel |
| Serveur PHP de prévisualisation | HOSTING | Oui | Boucle locale | GET, HEAD et formulaires de test | CONNECTED_AND_WORKING en local | Déploiement distant hors périmètre |
| Courriel, paiement, disponibilité réelle | EXTERNAL | Non | Sans objet dans la maquette | Aucun envoi ni transaction | NOT_IMPLEMENTED dans la démonstration | Nécessite une intégration distincte |
