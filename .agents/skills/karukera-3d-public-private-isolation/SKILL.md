---
name: karukera-3d-public-private-isolation
description: Examiner la séparation entre le suivi interne et les rendus visiteurs d’AURUM lors d’une modification des cartes, des scripts de construction ou des routes Karukera.
---

# Examiner les deux rendus de visite

Suivre `public/index.php`, `app/views/visite-aurum.php`, les deux entrées JavaScript et `build.mjs`. Identifier le profil utilisé, le répertoire local des ressources, l’utilisateur autorisé et le stockage navigateur de la copie. Le navigateur distingue les origines de stockage par port. Les cookies peuvent être partagés entre les ports d’un même hôte.

Le contrôleur interne transmet les actions de suivi à `createMap`. L’entrée publique utilise le moteur de rendu sans fournisseur d’édition. Le constructeur examine le graphe esbuild public et projette les champs cartographiques des quatre étapes visiteurs. Une ancienne version effectuait la sélection après inclusion du tableau complet dans le JavaScript. Les notes des étapes suivantes restaient lisibles dans le fichier téléchargé.

1. Construire en profil d’étude puis exécuter `python scripts/recette-aurum-rendu.py .local/aurum`. Examiner séparément le script exécutable, le JSON, les images, les polices et les textures binaires du GLB. Du CSS partagé peut contenir un sélecteur d’interface interne.
2. Rejouer le parcours avec un administrateur fictif sur une base jetable. Dans le même contexte navigateur, ouvrir la visite publique. Vérifier les appels au stockage, la présence du marqueur fictif interne, les zones d’édition, les méthodes HTTP et le retour contextuel. Contrôler aussi les refus serveur anonymes et des rôles concernés. Un profil de navigateur neuf convient à la comparaison visuelle.
3. Vérifier la clé de suivi par compte et par instance. Pour une évolution de son format, identifier les annotations antérieures et conserver le mécanisme de reprise volontaire par export et import.
4. Couper WebGL et vérifier le déplacement au clavier du plan ainsi que le retour. Avec JavaScript désactivé, vérifier le chargement effectif de l’illustration et son texte alternatif. La route de démonstration ordinaire doit conserver sa géographie fictive. La diffusion externe de l’étude dépend des droits du projet.

Si une observation privée atteint le paquet visiteur, corriger la sélection au point de compilation, reconstruire et relire le fichier distribué. Un test sur la visibilité du formulaire ne couvre pas ce cas. Réserver les captures du terrain réel aux preuves locales.
