# Référence fonctionnelle DK avant fusion

Le 9 décembre 2026, le dossier principal était sur `main` à `dea64cff07eccea9fd80c325b12353d210b77f31`. Son index représentait ce commit. Les 33 chemins suivis modifiés et 119 non suivis contenaient notamment le sprint des demandes, le pilotage et la dictée ADM-01. Une copie de recette de 231 fichiers suivis et non suivis, prélevés sur le disque, conserve leurs empreintes SHA-256. Les données, sessions et accès du poste ont une sauvegarde privée indépendante. La matrice de référence utilise uniquement des bases et des comptes fictifs, des profils Chrome isolés et des ports éphémères sur 127.0.0.1.

| Groupe | Référence exécutée | Résultat observé |
|---|---|---|
| Registres et HTTP | 12 suites sur montures, coordination, plan, consolidation, vitrine, demandes, fiches, tâches, séances, pilotage et tableau de bord | Les 12 passent, y compris les relectures après redémarrage prévues par les suites. |
| Contrats et dictée | 8 suites sur la migration des dossiers, le moteur, le corpus, les confirmations et les routes PHP | Les 8 passent. Le parcours du profil courant compte 38 contrôles directs ADM-01. |
| Chrome | 9 variantes sur le front client, les demandes, le panneau, le pilotage et les fiches | Les 9 passent. Les demandes et le front public comptent chacun 66 contrôles. |
| Prototype | Six pages et dix-sept entrées du registre d’audit, aux formats 1440 × 960, 834 × 1112 et 390 × 844 | 399 contrôles, dix empreintes documentaires concordantes et zéro erreur JavaScript. |
| Performance | Chrome 159.0.8154.58, 390 × 844, CPU ×4, 40 ms, 1,6 Mbit/s / 750 kbit/s, cache froid | Trois essais par page. Accueil médian à 860 ms LCP, CLS 0, 12 requêtes et 347 581 octets. |

Deux commandes sur les 31 ont requis une reprise. Le front Chromium et la mesure de performance attendaient le port de débogage d’un navigateur que le bac à sable empêchait de démarrer. Les deux commandes, rejouées sur le poste, ont produit leur rapport et terminé avec le code 0. Axe a relevé des contrastes demandant une vérification complémentaire dans certains écrans. Les temps de frappe, de lecture et les mesures de terrain des visiteurs restent inconnus.

La référence indépendante observe 192 réponses pour quatre rôles. La fixture a 26 tables en SQLite v23. Le contrôle d’intégrité renvoie `ok` et le contrôle de clés étrangères est vide. Le schéma et les données de chaque base restent inchangés après les GET/HEAD publics, les lectures internes et le redémarrage. Les flux publics produisent des brouillons en session. Le guichet habilité écrit des demandes dans le registre `reservation`, avec identifiants, révisions et reprise.

Les preuves locales se trouvent sous `.local/fusion2-baseline/`, notamment `local-source-sha256.json`, `avant/resultats-*.json`, `avant/contrats-schema/`, `avant/mesures.json` et `avant/captures-client-chromium/axe.json`. Le lot DK a évolué entre la prise de cette copie fonctionnelle et sa capture Git. Douze chemins étaient différents en octets. Dix suppriment une ou deux lignes blanches finales. Les deux autres précisent le journal du pilotage et la reprise de son schéma. Les douze blobs de l’état plus récent figurent dans `2a4daeecdd121e905b081cfadde877f00bf9a447` puis dans le candidat. Les deux états ont été conservés dans le manifeste `etat-concurrent/delta.json`.
