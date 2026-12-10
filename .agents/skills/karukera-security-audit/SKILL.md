---
name: karukera-security-audit
description: Vérifier les protections PHP, les sessions et les entrées de ressources d’une évolution publique ou administrative de Karukera Horses.
---

# Contrats de sécurité du serveur local

Identifier le rôle, la méthode HTTP et l’état attendu pour chaque chemin ajouté à `public/index.php`. Examiner les contrôles effectivement exécutés avant les vues et les accès PDO. La visite publique et les démarches clients doivent rester accessibles dans leur périmètre lors d’une connexion administrative dans le même navigateur.

Suivre le chemin de la valeur. Les offres et destinations de retour utilisent des valeurs autorisées, les requêtes PDO des paramètres liés, et les vues du texte ou des attributs échappés dans leur contexte. Les CSRF public et interne sont associés à leurs sessions respectives. Vérifier la réaction normale à un formulaire expiré et à une session déconnectée. Les routes internes et les objets d’un collaborateur exigent un contrôle serveur de l’habilitation et du périmètre.

Sur des copies fictives avec leurs propres `.local`, comparer GET et HEAD, le corps vide pour HEAD, les méthodes admises indiquées dans Allow, la redirection de l’anonyme et le refus au rôle collaborateur sur le suivi administrateur. Lire Cache-Control sur les réponses internes et les brouillons, Content-Type sur les ressources, et le nonce de la CSP pour chaque rendu compilé. Vérifier qu’un fichier privé présent sur disque est hors des chemins servis. Conserver les diagnostics de recette sous `.local`.

Les cookies de deux ports de 127.0.0.1 peuvent se rencontrer. Observer dans un même profil les noms des sessions d’étude et du parcours normal, leurs attributs HttpOnly et SameSite et leurs répertoires. Comparer les documents publics reçus par visiteur et administrateur en neutralisant uniquement le nonce, puis comparer l’état de la base fictive avant et après lecture.

Utiliser `scripts/recette-visite-village.py` pour le rendu absent ou incomplet et les rôles, puis la recette navigateur avec le rendu effectivement construit pour le cas nominal. La présence d’un marqueur dans un gabarit ne suffit pas à vérifier le HTML servi. En cas d’écart, conserver le statut observé et la révision, corriger la route ou la vue qui porte le contrôle et rejouer les mêmes cas sur copie neuve. Les traces restent dépourvues de mots de passe, cookies et valeurs CSRF.
