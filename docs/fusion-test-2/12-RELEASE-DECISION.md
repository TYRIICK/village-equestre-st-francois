# Décision de livraison · 9 décembre 2026

**GO pour l’intégration locale du candidat AURUM × DK.** Les sept revues se sont prononcées sur le code et les deux profils de démonstration. La décision porte sur le poste Windows et la boucle locale. La mise en vente, la confirmation automatique, la publication des contenus géographiques et le déploiement distant ne faisaient pas partie de cette recette.

| État | Référence |
|---|---|
| Départ de la copie principale | `main` à `dea64cff07eccea9fd80c325b12353d210b77f31`, avec 33 fichiers suivis modifiés et 119 non suivis |
| Référence métier intégrée | `livraison-adm01-20261209` à `2a4daeecdd121e905b081cfadde877f00bf9a447`, vérifiée contre le code du poste |
| Source artistique | `AURUM-navigation-20261209` à `c7f7dd7df255c4d638f35acf51eff20f3fc7e24f`, sur `fusion-test-1` à `0894688` |
| Candidat retenu | `fusion-test-2-aurum-dk`, issu du socle métier par intégration sélective. `git rev-parse fusion-test-2-aurum-dk` donne le SHA de livraison. |
| Récupération | `backup/pre-aurum-fusion-20261209`, bundle et sauvegardes transactionnelles privées vérifiées |

L’application ordinaire conserve le compte historique et la visite fictive sur le [port 8081](http://127.0.0.1:8081/). Le [profil d’étude sur le port 8085](http://127.0.0.1:8085/visite-aurum?depuis=pratique) utilise une base fictive dédiée. Les identifiants générés pour cette seule copie sont disponibles localement dans `.local/fusion2-candidat/.local/acces-recette.txt` du dossier principal. Les comptes d’administration du poste n’ont pas été réinitialisés.

Par rapport au socle métier `2a4daee`, la livraison touche 148 fichiers, dont 120 ajouts et 28 modifications. La photographie embarquée, les relevés et les sources mesurées du terrain ont été écartés du nouveau commit. Les cinq produits du build d’étude se reconstruisent localement. Les brouillons publics, le suivi interne de démonstration et les dossiers persistants DK conservent leurs usages et leurs contrôles d’accès respectifs. Trois propositions de dictée apparues dans la base principale pendant la mission ont été incluses dans un second point de récupération.

## Vérification de la bascule

La promotion utilise deux avances rapides, d’abord vers le socle métier vérifié, puis vers le SHA approuvé. Le journal de fin d’opération est conservé dans `.local/fusion2-preuves/livraison.json` du poste principal. Il consigne le HEAD servi, les réponses HTTP finales et l’état du dépôt. Le serveur PHP de développement lit les fichiers du projet à chaque requête. Le [retour arrière](10-ROLLBACK-PROCEDURE.md) conserve les données actives et les deux points de récupération.
