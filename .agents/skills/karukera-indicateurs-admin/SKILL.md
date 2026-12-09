---
name: karukera-indicateurs-admin
description: Concevoir ou vérifier un indicateur, un filtre ou une action commune du tableau de bord et d’Aujourd’hui dans le dépôt Karukera Horses.
---

# Indicateurs et actions de l’administration

Demander au besoin la population, l’unité et la période que la direction veut suivre. Partir d’un registre, d’une date de référence en Guadeloupe et de quelques objets fictifs dont on connaît l’état. Consulter `docs/reprise-v1.md`, `docs/14-coordination.md`, puis le domaine concerné dans `docs/00-INDEX.md`.

1. Identifier la requête et le lien de détail dans `app/dashboard.php` et `app/views/dashboard.php`. Distinguer une mesure à date (cheptel actif) d’un flux sur période (demandes reçues). Le numérateur, le dénominateur, le statut compté et le fuseau doivent permettre de recalculer la valeur depuis SQLite. Pour le cheptel, une disponibilité dont la date de déclaration est absente, antérieure ou future relève de « À renseigner » à la date observée. Réserver zéro aux populations réellement dénombrées.
2. Pour un élément à traiter, suivre `app/admin-travail.php` jusqu’à la fiche persistante. L’accueil et Aujourd’hui utilisent la même source. Examiner séparément échéance dépassée, priorité déclarée et état bloqué. Une tâche en préparation reste hors du total des tâches planifiées.
3. Sur une copie locale fictive, ouvrir le détail de l’indicateur, modifier une fiche autorisée et recharger les deux vues. Vérifier les identifiants, les archives, le passage de jour local, une période vide et un filtre personnalisé. Un chevauchement de critères peut faire apparaître une fiche dans deux filtres, une seule fois dans la liste générale.
4. Vérifier au clavier puis dans une fenêtre étroite les libellés, le focus et la lisibilité des nombres. La recette scripts/recette-dashboard.py --axe .local/axe-client/package/axe.min.js ouvre le détail des fiches et refait le calcul dans SQLite. Mesurer séparément le chargement, le filtre et l’ouverture de la fiche en indiquant navigateur, nombre de répétitions et taille de l’échantillon. Relier une anomalie aux données, à la requête, à son lien ou à la vue avant de la corriger.

Le résultat attendu est un chiffre expliqué par les fiches qui s’ouvrent et une même action observable dans les deux écrans. Les démonstrations de caisse et de planning emploient des ressources locales fictives. Elles ne constituent pas une source de chiffre d’affaires, de disponibilité sur un créneau ou de capacité commerciale.
