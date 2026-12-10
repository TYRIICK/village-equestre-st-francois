# Recette du candidat

Les bases de recette, les profils de navigateur et les identifiants sont propres aux copies jetables. Le serveur usuel du poste se trouve sur le port 8081. L’étude de fusion écoute sur le port 8085. Le détail des essais métier se trouve dans la [comparaison avec DK](05-BUSINESS-REGRESSION.md).

| Exécution | Résultat et preuve |
|---|---|
| Référence DK avant intégration | 31 suites ou variantes. 399 contrôles du prototype, dix empreintes de mémoire et 66 contrôles navigateur des demandes. Voir la [référence](02-LOCAL-BASELINE.md). |
| Administration et voix après intégration | 28 suites ou variantes métier. 192 observations HTTP sur quatre rôles. Pour l’appel synthétique, proposition modifiable puis une écriture confirmée relue en base. Nouveau passage après intégration du menu. |
| Expérience client | Cinq démarches HTTP, création et reprise des récapitulatifs en session. 158 contrôles Chromium. Neuf états axe sans violation signalée dans `.local/fusion2-preuves/front-final/axe.json`. |
| Sites locaux et accessibilité | Le parcours de liens d’étude couvre 79 documents ou variantes, 1 031 liens contextualisés, 152 ancres et 48 ressources. Zéro anomalie. Le [rapport visuel](06-UX-UI-AUDIT.md) couvre les dimensions et les mesures. |
| Visite sans build ou document tronqué | L’étude répond 503 avec un retour contextuel et un lien vers la visite fictive. Le mode ordinaire conserve sa visite en lecture seule. La recette HTTP compare aussi les données métier avant et après. |
| Visite avec build | 26 contrôles Chromium sur le village fictif et son suivi, puis 18 sur les deux cartes compilées. Le contrôle des ressources décode GLB, images et polices et vérifie les marqueurs. |
| Séparation PHP et bundles | 180 assertions sur les profils ordinaire et étude. Inspection des données et des dépendances publiques. Voir le [rapport de sécurité](07-SECURITY-AUDIT.md). |
| Reprise | Restauration complète du code, de l’index et des données, contrôle SQLite et répétition de promotion sur clone jetable. Voir la [procédure](10-ROLLBACK-PROCEDURE.md). |

## Échecs rencontrés et reprises

- Le clone de recette Windows avait converti huit documents métier en CRLF. Leurs octets ont été rétablis depuis les blobs de référence. Les dix empreintes du prototype concordent.
- Le test tactile AURUM cliquait parfois pendant la restauration du défilement. L’échec a été observé sur le commit artistique puis le candidat. Le test attend désormais un point visible et stable et conserve les assertions de retour.
- Axe a signalé le contraste du pied de page et une cible masquée dans le catalogue. Le correctif a passé les neuf états, dont le catalogue filtré.
- La carte interne demandait une icône inexistante. Le gabarit pointe désormais vers l’emblème servi. Le nouveau build passe les 18 contrôles de rendu.
- Certains premiers lancements de Chrome et le nettoyage d’un profil Windows ont échoué. Les essais ont été rejoués dans des profils jetables. Le contrôle responsive ferme désormais Chrome via son protocole avant le nettoyage.
- Une attente du test S01 pouvait observer le formulaire avant le rétablissement du focus. La recette corrigée repasse ses 66 contrôles et les cinq états axe.

Le microphone et le GPU physiques, l’utilisation d’un lecteur d’écran par une personne et les mesures de terrain n’ont pas été exercés. Les conditions commerciales ouvertes dans le [registre des arbitrages](../07-incoherences-et-arbitrages.md) conservent leur état.
