---
name: karukera-cross-browser-qa
description: Rejouer sur Chrome et Edge les parcours publics et les contrôles de largeur Karukera avec des profils Windows isolés, des captures comparables et des mesures de laboratoire.
---

# Recette navigateur

Choisir un projet et des comptes fictifs isolés. Noter le commit ou l’empreinte des fichiers, le mode ordinaire ou étude, la présence du rendu et le navigateur exact. Un cookie peut circuler entre deux ports. Utiliser un profil temporaire distinct pour chaque navigateur.

Avec Python et les dépendances de `prototype/controle_qualite.py`, lancer `scripts/recette-fusion-responsive.py --projet <copie> --preuves <sortie> --navigateur <exécutable>` une fois par navigateur. La recette vérifie sept pages à 320, 390, 768, 834, 1024, 1440 et 1920 pixels et conserve les captures mobile et bureau. Comparer les titres, le débordement, les erreurs réseau et la navigation au clavier. Un test de largeur seule ne vérifie pas une interaction tactile.

Compléter avec `scripts/recette-client-chromium.py` pour les interactions et axe, puis `scripts/recette-visite-navigateur.py --rendu-aurum <dossier> --axe <axe.min.js>` pour les rendus compilés. Pour la performance, choisir un profil constant et utiliser `scripts/mesures-experience-client.py --rapport <fichier> --titres <bundle>`. Conserver les répétitions et la version du navigateur avec les résultats.

Si un profil Windows reste verrouillé après la dernière capture, fermer le navigateur par son protocole puis attendre sa sortie. À la reprise, utiliser un nouveau profil. Distinguer une assertion d’écran échouée d’une erreur de nettoyage, et une mesure de laboratoire d’une observation sur appareil réel.
