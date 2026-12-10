---
name: karukera-saisie-progressive
description: Mettre en œuvre ou vérifier une création, une correction ou un archivage progressif dans Karukera Horses, y compris une dictée avec aperçu et confirmation.
---

# Saisie progressive au haras

Partir du type de fiche demandé, du rôle connecté, de la formulation ou des valeurs saisies, du fuseau du haras et, pour une modification, de l’identifiant et de la révision lus. Lire le point courant de `docs/reprise-v1.md`, les règles V1 de `docs/06-modele-donnees-et-regles-systeme.md` et les arbitrages du domaine dans `docs/07-incoherences-et-arbitrages.md`.

1. Suivre la route de `public/index.php` au service utilisé par le formulaire. L’animal appartient à `equide`, la personne de l’équipe à `collaborateur`, le dossier de rendez-vous à `reservation`, et le travail à préparer à `tache`. Le contact et ses versions sont distincts du nom déclaré dans une demande. Conserver l’identifiant métier de la fiche pour la compléter. Attribuer une nouvelle clé à une opération distincte. Un nouvel envoi de la même opération reprend sa clé et son contenu.
2. Pour une dictée, vérifier le profil actif et les capacités effectivement branchées dans `app/dictee-admin-outils.php`. Préparer une proposition avec les seules valeurs comprises. Montrer les dates complètes, les inconnues, les effets et les cibles possibles. Refaire l’aperçu si une valeur change. Accepter une écriture uniquement sur confirmation de la sélection et de la révision affichées. Vérifier de nouveau compte, cible et révision au moment de l’écriture.
3. Vérifier l’état métier séparément de la complétude. L’âge déclaré porte une référence temporelle. Le poids de la monture est exprimé en kg et celui du cavalier stocké en grammes. Une heure de rendez-vous sans date reste une déclaration. Une fiche de personnel ne crée aucun compte. Une tâche capturée reste en préparation jusqu’à l’action de planification.
4. Exercer l’opération sur copie fictive via HTTP, relire les identifiants en SQLite puis rouvrir dans une autre session. Rejouer une confirmation perdue et une correction sur ancienne révision. Après archivage, ouvrir la fiche et vérifier les relations du cas. Les reçus techniques ou la ligne d’aperçu, seuls, ne prouvent pas la création métier.

Une demande de rendez-vous et une séance interne utilisent deux registres. Si la personne demande de préparer une séance, retrouver le brouillon dans `seance` et compléter la même fiche. Vérifier avec `scripts/recette-seances.py` que l’ajout d’un horaire laisse le brouillon consultable et que le nombre de réservations et de places attribuées reste stable.

Choisir la recette du domaine dans `scripts/`. Pour une pièce, comparer les octets relus sur la route protégée aux octets envoyés. Pour la voix, distinguer la saisie texte, l’import d’un fichier synthétique et le microphone physique dans les résultats. Les décisions de capacité, d’habilitation et de commercialisation restent dans le registre métier.
