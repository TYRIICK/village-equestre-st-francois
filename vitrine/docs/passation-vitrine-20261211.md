# Le Haras · Passation de la vitrine

11 décembre 2026 · Branche `AURUM-vitrine-20261211`, issue de `AURUM` au commit `a142a12`.

Le domaine public sert la vitrine. Cette branche rassemble les sources de l’accueil, du catalogue, de Plan et accès, de la galerie 3D et du formulaire Netlify, avec les liens de contact du Haras. [Vitrine du Haras](https://leharasadventures.com)

## Demandes et espace interne

La vitrine renvoie une référence et affiche « À valider ». La fonction Netlify conserve la demande avant l’envoi de l’avis à l’équipe. Le lien ouvre l’écran de décision. La confirmation explicite ajoute ou retrouve l’événement dans Google Agenda. L’équipe gère l’horaire et la capacité réels. [Code et recette du formulaire](reservations-google.md)

Le point d’entrée de l’espace de gestion dans `fusion-test-1` est `/admin/connexion`. La branche `correction/audit-smoon-20261209` propose une file `/admin/demandes`. Pour raccorder le site, utiliser la demande web persistée comme source de la file et conserver son identifiant pour retrouver la validation et éviter les doublons. Définir avec l’équipe les droits de traitement avant un essai d’intégration. [Connexion dans la branche fusion](https://github.com/TYRIICK/village-equestre-st-francois/blob/0894688dd09f03e30d9e8f9b9d6ca1ad349dc5b4/public/index.php#L101) · [File des demandes](https://github.com/TYRIICK/village-equestre-st-francois/blob/30f2894d4609831d40c5c1ec28a488c55baec6e9/app/demandes-controller.php#L190)

## Carte et recette

L’accueil et « Plan et accès » partagent les itinéraires dans `clientPublicDirections()`. Le lien de la fiche « Le Haras » peut être ajouté à ces deux emplacements dès que son URL publique est vérifiée.

Le programme de Noël et les photos de repérage restent dans les sources locales. Le dépôt contient les visuels de vitrine et les exports de la maquette. La recette de demande utilise des coordonnées fictives et un agenda d’essai. [Démarrage local de la vitrine](../README.md)

## Vérifications du lot

Compilation de la visite 3D, export statique local avec le domaine canonique et vérification de onze routes. L’accueil, Plan et accès et le formulaire ont été contrôlés à 390 et 1440 px. La fonction de réservation a été testée avec un stockage, un canal de notification et un agenda fictifs. Une demande répétée conserve la même référence. L’ouverture du lien crée zéro événement. La décision et sa répétition laissent un seul événement.