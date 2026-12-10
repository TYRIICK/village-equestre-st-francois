---
name: karukera-voice-action-workflow
description: Vérifier le contrat entre transcription, proposition, confirmation et écriture dans Karukera Horses après un changement de route, de profil vocal ou d’interface.
---

# Rejouer une action dictée

Retrouver le profil actif sous `config/`, le point d’entrée historique `/admin/demandes/dictee`, le panneau `/admin/dictee` et son contrôleur `app/dictee-admin-http.php`. Lire les résultats du lot dans `docs/26-recette-adm01.md`. Pour les règles applicables aux fiches une fois créées, consulter le [skill de saisie progressive](../karukera-saisie-progressive/SKILL.md).

1. Depuis un compte de recette habilité, demander deux actions fictives, par exemple créer la monture Tango et enregistrer Paul dans l’équipe. Relire le texte, les cibles et les inconnues. Mesurer les écritures des tables métier avant la confirmation. Le stockage de la proposition possède son propre cycle. Décocher la seconde action, corriger la première, refaire l’aperçu puis confirmer la révision affichée. Relire la fiche identifiée dans le résultat et les effectifs en base.
2. Exécuter `python scripts/recette-dictee-contextes.py`, `python scripts/recette-dictee-progressive.py` et `python scripts/recette-dictee-connexion.py` sur la copie jetable. Vérifier l’ancienne révision, la reprise après perte de réponse, les deux confirmations concurrentes, la portée du compte et la destination après connexion. En cas de réponse interrompue, relire le reçu avant de considérer une nouvelle opération.
3. Exécuter `python scripts/recette-panneau-adm01.py --axe .local/axe-client/package/axe.min.js` pour le refus du micro, le fichier vide, l’annulation et le complément de la fiche. Pour l’audio de bout en bout, suivre `docs/23-dictee-ubuntu.md` avec une voix de synthèse, le transport installé et une base fictive. Reporter séparément la saisie texte, l’import transcrit, la capture synthétique et le micro physique effectivement utilisé.

Une heure déclarée à 18 h sans jour et un nom mal transcrit sont deux cas de reprise concrets. Conserver l’heure comme telle dans l’aperçu et proposer la correction du nom avant confirmation. Comparer le résultat à `app/dictee-admin-outils.php` et au registre `reservation`, `seance`, `equide` ou `collaborateur` concerné. Si la couche audio est indisponible, rejouer la voie texte pour isoler l’interprétation et la persistance, puis consigner la dernière étape audio effectivement observée.
