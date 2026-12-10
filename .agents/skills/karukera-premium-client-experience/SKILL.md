---
name: karukera-premium-client-experience
description: Préserver la composition, le mouvement et les retours contextuels AURUM lors d’une évolution du carnet client ou de ses démarches.
---

# Expérience client du haras

Partir du commit artistique audité et des parcours de `docs/17-experience-client.md`. Ouvrir la même route, le même filtre et le même mode de visite dans deux profils jetables. Une capture de la page Plan et accès avec le modèle disponible montre un contenu différent de celle prise avec le village fictif.

Suivre les origines accueil, catalogue, activités, groupes et rencontre dans `app/client-catalogue.php` et `app/client-demarches.php`. Depuis une fiche, ouvrir le formulaire, revenir après rechargement, modifier le récapitulatif puis retrouver la bonne offre et son ancre. Le récapitulatif en session décrit un projet. Les décisions de confirmation commerciale figurent dans le registre métier.

Vérifier ensemble l’emblème, les polices résolues, le contraste du titre sur son image, les libellés, le focus et le comportement tactile. Le bundle des titres est servi à l’accueil par `app/views/client-shell.php`. Rejouer le parcours avec mouvement réduit, avec le bundle reconstruit, puis sans JavaScript. Garder les liens PHP utilisables sur chaque variante.

Utiliser `scripts/recette-experience-client.py` et `scripts/recette-client-chromium.py --axe <axe.min.js> --captures <dossier>`. En cas de retour manqué, relever le chemin, la cible réellement pointée et le défilement après rendu. Comparer les images du même navigateur et consulter le journal réseau avant de modifier la composition.
