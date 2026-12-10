# Dictée opérateur · transcription Ubuntu et évaluation CPU

## Parcours en service depuis ADM-01 · 9 décembre 2026

Le profil **0.3.0** utilise un audio par préparation. Dans la dictée de l’Agenda des demandes, **Transcrire cet audio** remplit le champ de texte. **Préparer les modifications** affiche les opérations à relire. **Confirmer et enregistrer** applique la sélection affichée et donne accès aux fiches enregistrées. Le panneau de l’en-tête enchaîne transcription et aperçu avant la même confirmation humaine. [Parcours ADM-01](25-lot-adm01.md) · [Recette du lot](26-recette-adm01.md)

Le profil historique 0.2.0 proposait une écriture immédiate après un ordre vocal et des compléments successifs. La décision ADM-D03 a remplacé cette règle le 9 décembre. Les mesures de modèles, de transport et de formats ci-dessous restent datées de leurs campagnes respectives. [Historique KH-005](22-dictee-operateur.md)

Depuis la dictée de l’Agenda des demandes, l’opérateur habilité peut enregistrer au microphone ou joindre un fichier audio, demander la transcription, puis relire et corriger le texte français. Un deuxième envoi explicite transmet le texte au parcours de préparation. Le microphone du navigateur produit du WAV à 16 kHz. Pour les fichiers importés, le serveur Ubuntu reconnaît le contenu et convertit la piste audio en mono à 16 kHz. Le plafond est de 30 secondes de son et de 16 Mio par fichier. Les lanceurs PHP acceptent 16 Mio par fichier et 18 Mio pour l’ensemble du formulaire.

Le parcours a fonctionné sur la boucle locale Windows avec le **vrai service Faster-Whisper** sur Ubuntu, une voix fictive et une base SQLite jetable. Le matériel audio d’un opérateur, les accents et le bruit du haras restent à éprouver sur place. L’évaluation de compréhension générative a échoué sur les exigences de sens et d’attribution. Le parcours livré utilise la compréhension bornée du backend PHP.

**Rejeu ADM-01 dans Chrome.** La recette a activé le microphone synthétique au clavier, puis relu la transcription et l’aperçu avec zéro demande créée. Les imports WAV stéréo 96 kHz / 32 bits et M4A ont pris respectivement 2,72 s et 1,97 s sur ce passage. Le brouillon a survécu aux refus du fichier illisible, de la vidéo muette et de l’extrait trop long. Les envois de 17 et 19 Mio ont reçu HTTP 422 et 413. Après confirmation, SQLite a conservé la demande fictive n° 1. Un cycle ouvert depuis sa fiche a proposé 72 kg pour la cavalière, puis une nouvelle confirmation a enregistré ce poids sur la même participation. La même instruction prononcée et saisie au clavier a produit les mêmes valeurs dans les demandes n° 2 et n° 3 après deux confirmations distinctes. [Recette audio sur copie jetable](../services/dictee/recette-navigateur.py)

## Inventaire vérifié

| Portée | Constat |
|---|---|
| Poste Ubuntu | Ubuntu 24.04.5 LTS x86-64, Intel Core i3-10100T, 4 cœurs et 8 fils, 15 GiB de RAM dont 14 GiB disponibles au relevé initial, 4 GiB de swap avec 0 B utilisés, 206 GiB libres sur le volume racine. Circuit graphique Intel UHD 630 identifié. Calculs réalisés sur CPU. |
| Existant | Environnement `/home/smoon/smoon-voice/.venv`, Python 3.12.3, `faster-whisper==1.2.1`, `ctranslate2==4.9.2`, `av==18.1.1`, `numpy==2.5.5`, `onnxruntime==1.32.0`. Aucun service d’ASR ou de compréhension identifié à l’inventaire initial. Le fichier préexistant `test-audio` a été laissé sur place. |
| Modèle ASR réutilisé | `Systran/faster-whisper-small`, instantané `536b0662742c02347bc0e980a01041f333bce120` dans le cache Hugging Face de smoon. SHA-256 du fichier de poids `3e305921506d8872816023e4c273e75d2419fb89b24da97b4fe7bce14170d671`. Le modèle et l’environnement existants sont montés en lecture seule. La cible du second lien symbolique du cache a son propre montage en lecture seule. |
| Service installé | `karukera-dictee.service`, actif et activé au dernier contrôle. Compte système `karukera-dictee` sans sudo. Socket privé `/run/karukera-dictee/asr.sock`. Réseau du service limité à AF_UNIX. Après installation, les seuls sockets TCP en écoute inventoriés restent ceux du SSH et de la résolution DNS locale. |
| Transport | PHP lance OpenSSH Windows avec un fichier de configuration applicatif, vérification obligatoire de la clé hôte connue et identité dédiée au projet. La clé publique autorise uniquement la passerelle imposée et désactive shell libre, terminal et redirections. Le projet et son jeton sont vérifiés par le serveur pour chaque audio. La clé privée dédiée et le jeton du poste restent protégés par ACL. |
| Réglages | Français, CPU INT8, quatre threads, beam size 3. Un fichier traité à la fois et quatre autres requêtes admises. Attente en file de 30 s, décodage de 8 s, inférence de 30 s et délai global client de 90 s incluant SSH. Le modèle reste chargé entre requêtes. Sortie de 2 000 caractères maximum. |

Le connecteur PHP lit le fichier temporaire reçu et l’encode par blocs pour le transport SSH. Il ferme les fichiers temporaires en fin de requête. Ubuntu décode le son en mémoire avec PyAV. Le journal du service utilise des codes techniques. La voix et le texte intégral ne sont pas journalisés. Aucun dossier, nom de client issu du métier ou historique de contact n’est envoyé dans la requête ASR. Le connecteur fixe le projet côté PHP. Le serveur Ubuntu ne reçoit aucun accès à la base métier.

Le champ de transport `audio` porte le contenu du fichier. Le champ historique `wav` reste accepté pour les anciens clients. Le décodeur reconnaît la signature et traite la première piste audio. Les essais de conversion sur Ubuntu ont couvert MP3, M4A, AAC brut, Ogg/Opus, WebM, FLAC, WAV stéréo, AIFF, 3GP/AAC, WMA et AMR. Les références à des fichiers externes et les listes de lecture sont refusées. Pour le M4A, les essais à 44,1 et 48 kHz ont vérifié que le dernier bloc AAC est ramené à la durée effective de la piste. Un extrait de 30 secondes est accepté et un extrait dépassant 30 secondes d’environ une milliseconde est refusé.

La configuration Windows réside dans `.local/dictee-dev`, hors Git et hors racine web. Pour une copie jetable, `KARUKERA_DICTEE_SERVICE_DIR` désigne ce répertoire depuis le processus PHP. En l’absence des trois fichiers techniques, l’interface propose la saisie texte. Une panne ultérieure du transport est signalée après l’envoi.

## Campagne initiale du service Ubuntu et de l’interface KH-005

Les trois fichiers de performance et une quatrième phrase réservée à l’intégration ont été synthétisés sur Windows avec la voix française Hortense. Les essais n’incluent ni prise de son réelle ni temps humain. Le total est chronométré pour chaque appel depuis la construction de la commande SSH cliente jusqu’à la réponse du service. Le CPU est le temps de calcul cumulé des threads du processus du modèle. La mémoire est son pic RSS. Percentiles au rang supérieur `ceil(p × N)` de la série triée.

| Série | N | Attente p50 / p95 | Chargement p50 / p95 | Inférence p50 / p95 | Total p50 / p95 | CPU p50 / p95 | RSS p50 / p95 |
|---|---:|---|---|---|---|---|---|
| Moteur chaud, trois phrases répétées trois fois | 9 | 0 / 0 ms | 0 / 0 ms | 1 465 / 1 581 ms | **1 848 / 2 044 ms** | 5 738 / 6 178 ms | 821 464 / 821 464 KiB |
| Premier appel après redémarrage de l’unité | 10 | 0 / 0 ms | 699 / 717 ms | 1 478 / 1 696 ms | **2 733 / 2 947 ms** | 5 844 / 6 710 ms | 757 644 / 757 844 KiB |
| Deux clients simultanés sur une phrase | 2 | 0 / 1 562 ms | 0 / 0 ms | 1 564 / 1 566 ms | 1 975 / 3 539 ms | 6 192 / 6 230 ms | 821 184 / 821 244 KiB |

Le démarrage froid est celui du modèle après redémarrage de l’unité. Le total inclut son chargement au premier appel et exclut le temps de la commande administrative `systemctl restart`. Le cache disque du noyau reste disponible. Sur dix valeurs, le p95 correspond au maximum observé. Les deux appels simultanés sont une observation de la sérialisation.

| Vérification | État observé |
|---|---|
| Voix 1, balade en mer demain, arrivée 8 h 30 et départ 9 h | Les deux horaires ont été restitués. « Lina Exemple » est devenu « l’INAA-exemple ». |
| Voix 2, demain, arrivée à dix heures et départ à onze heures | Les deux heures et la date relative sont restituées. Le participe « Arrivé » remplace le substantif « Arrivée ». |
| Voix 3, samedi, un cavalier et un accompagnateur | Jour et deux rôles restitués. |
| Jeton erroné, autre projet, WAV invalide, champ de protocole supplémentaire | 4/4 refusés. Les deux premiers ont donné `forbidden`, les deux suivants `audio_invalid`. |
| Chrome, compte d’accueil habilité, microphone de test alimenté par la voix 3 | Réussi. Démarrage et arrêt volontaires, WAV joint, envoi sur clic, texte modifiable, deuxième clic pour la préparation. État de clarification dans le parcours réel. Requête SQL de la recette sur la copie jetable, 0 contact et 0 demande créés. |
| Chrome, voix 4 importée, copie explicitement fictive | Réussi. Whisper a rendu « Prépare une balade en main de main à 11h pour accès l'exemple. » La relecture simulée a rétabli « demain » et « Axel Exemple », puis l’opérateur a préparé la proposition. SQLite contenait encore 0 réservation avant son clic de confirmation. Après clic, l’unique ligne avait l’ID 1, le canal `dictee_operateur`, le statut `demande` et l’heure 11:00. Cet ID a ouvert la fiche canonique contenant « Axel Exemple ». Les deux noms propres prononcés dans les quatre fixtures ont demandé correction. |
| Texte déjà saisi avant un WAV invalide puis une transcription valide | Réussi sur la même page dans Chrome. Au refus 422, la saisie est toujours présente. Au succès, la transcription est ajoutée au texte. |
| POST audio avec compte lecteur et avec jeton CSRF invalide | 2/2 refusés par PHP (403). |
| Appareil du haras, bruit sur site, qualité sur des noms plus variés | Non exécuté. Les quatre phrases emploient la même voix synthétique. |
| Hébergement distant | Non vérifié. Le transport démontré dépend du poste Windows et de son accès SSH privé. Pour un hébergement hors du LAN, vérifier les sorties et les identités avant de choisir un lien privé autorisé ou une relève de travaux par Ubuntu sur HTTPS sortant. |

### Import multiformat du 9 décembre 2026

Sur le service déployé, huit versions de la même phrase fictive ont restitué « balade en main » et l’heure de 11 h. Les fichiers étaient encodés en MP3, M4A, AAC brut, MP4 avec vidéo et voix, Ogg/Opus, WebM/Opus, FLAC et WAV stéréo. Les appels ont pris de 1,79 à 2,29 s, transport SSH compris. Le décodage a pris de 9 à 57 ms. Les extraits de 30,00 s ont abouti en 14,93 s pour le WAV et 14,23 s pour le M4A. Le service a distingué un FLAC de 30,10 s, une vidéo muette, un format inconnu et un WAV tronqué. L’ancien champ `wav` a également produit la transcription attendue. [Génération des fichiers fictifs](../services/dictee/fixtures-formats.py) · [Contrôles du service](../services/dictee/recette.py)

Dans Chrome, le mémo M4A a fourni un texte modifiable en 1,94 s et le WAV stéréo 96 kHz / 32 bits de 3 420 582 octets en 2,65 s. La relecture a conservé le brouillon lors des refus de format, de durée et de piste absente. La base fictive comptait zéro contact et zéro demande après transcription. Le clic de confirmation a ensuite créé une seule demande à 11 h. Le navigateur a bloqué 16 Mio plus un octet avant l’envoi. Les envois directs de 17 et 19 Mio ont été refusés par PHP avec les statuts 422 et 413. Le démarrage du microphone au clavier, le repli sans microphone et les contrôles d’habilitation et de jeton CSRF ont également réussi. [Recette dans Chrome](../services/dictee/recette-navigateur.py)

## Évaluation d’un seul candidat de compréhension

L’inventaire initial sous `/home/smoon`, `/opt`, `/srv`, `/usr/local` et `/var/lib` n’a identifié ni GGUF, ni modèle génératif disponible, ni lanceur llama/Ollama. Pour mesurer une option concrète, le binaire CPU officiel llama.cpp b13129 (commit `79fb30779`) et Qwen2.5-1.5B-Instruct Q4_K_M ont été téléchargés par Ubuntu. Les téléchargements portent exclusivement sur des artefacts publics. Le paquet Ubuntu `libgomp1` 14.2.0-4ubuntu2~24.04.1 a été extrait dans le répertoire d’essai. [Publication llama.cpp](https://github.com/ggml-org/llama.cpp/releases/tag/b13129) · [Modèle de l’éditeur](https://huggingface.co/Qwen/Qwen2.5-1.5B-Instruct-GGUF/tree/91cad51170dc346986eccefdc2dd33a9da36ead9)

| Artefact | Emplacement Ubuntu et empreinte SHA-256 vérifiée |
|---|---|
| Archive CPU, 23 863 305 octets | `/home/smoon/.cache/llama.cpp/eval-b13129/llama.tar.gz.part`, `dc7b82c2d85f795192f2c38d14bc7a9f821ccc76605a87572d1cfc82391dc0a6` |
| Poids GGUF, 1 117 320 736 octets | `/home/smoon/.cache/llama.cpp/models/Qwen2.5-1.5B-Instruct-Q4_K_M.gguf`, `6a1a2eb6d15622bf3c96857206351ba97e1af16c30d7a74ee38970e434e9407e` |

Le premier essai CLI de collecte a rendu une sortie standard vide sur six appels. La mesure de qualité utilise l’API locale du même moteur et des mêmes poids sur un socket Unix temporaire. Elle emploie le schéma versionné réel en `response_format`, une température de 0, un seed de 1, 4 threads, 4 096 tokens de contexte et une limite de sortie de 768. Une unité transitoire, sous le compte technique sans réseau IP, a été terminée après mesure. Le cache partagé de prompts était désactivé. Les poids sont conservés dans le cache local pour reproduire le résultat.

Une phrase de calage et cinq formulations réservées à l’évaluation ont été jouées. Une répétition a passé les sorties dans le validateur PHP réel. Sur ce dernier passage, **6/6 JSON ont été décodés et 6/6 refusés par le backend**. Parmi les cinq variantes, l’intention primaire est correcte 4 fois. Aucune des cinq ne restitue à la fois la portée, les champs et les demandes secondaires attendus avec leurs extraits. Sur la correction vendredi → samedi, le modèle conserve vendredi. Sur « prépare une balade et envoie un SMS », il perd la demande de SMS. Sur le discours rapporté concernant une annulation, il propose de modifier le dossier.

Le temps par appel au moteur chaud, du POST local à la réception du JSON, est de **8 149 ms au p50 et 10 373 ms au p95, N = 5**. Le pic RSS observé atteint 1 943 904 KiB. Les réponses aux cinq variantes utilisent 118 à 217 tokens de sortie, avec 0 token de prompt repris du cache. Les échecs de portée sur cet échantillon ont arrêté l’évaluation avant toute activation ou campagne de 120 répétitions du candidat. Aucun port de service de compréhension ni processus llama ne demeure à l’issue de la recette.

## Exploitation et reprise

Le déploiement des imports multiformats du 9 décembre a sauvegardé la version précédente du service dans `/var/backups/karukera-dictee.CQssuxSR`. L’ancienne version accepte uniquement le champ `wav`. Pour revenir à ce fonctionnement, rétablir ensemble le service, le connecteur PHP et le formulaire correspondants. La copie Windows de ces sources se trouve sous `.local/backups/dictee-formats-20261209-184130/`. Les lanceurs précédents sont conservés dans `.local/backups/dictee-lanceurs-20261209-184224/`.

Les sources du service se trouvent dans [services/dictee](../services/dictee). Le [connecteur PHP](../app/dictee-service.php) et la [capture volontaire](../prototype/js/dictee-audio.js) appartiennent à l’application. Les matériels et accès du poste et du LAN doivent correspondre à ceux de cet inventaire avant de réutiliser l’installateur. Celui-ci réemploie le modèle existant, utilise l’identité administrative uniquement pour le déploiement, et sauvegarde une installation précédente reconnue avant remplacement. Les secrets ne figurent pas dans les commandes de démarrage.

```powershell
# Depuis la racine du dépôt. Python désigne le Python 3 du poste.
python services/dictee/installer.py
ssh ubuntu-serveur 'sudo -n systemctl start karukera-dictee.service'
ssh ubuntu-serveur 'sudo -n systemctl stop karukera-dictee.service'
ssh ubuntu-serveur 'sudo -n systemctl restart karukera-dictee.service'
ssh ubuntu-serveur 'systemctl is-active karukera-dictee.service'
./services/dictee/fixtures-audio.ps1
python services/dictee/fixtures-formats.py
python services/dictee/recette.py --formats
python services/dictee/recette.py --cold
$env:PYTHONPATH = (Resolve-Path .local/qa).Path
$env:CHROME_EXECUTABLE = 'C:/Program Files/Google/Chrome/Application/chrome.exe'
python services/dictee/recette-navigateur.py
./services/dictee/evaluer-comprehension.ps1
```

Les commandes Python des vérifications sur ce poste ont utilisé le binaire fourni par le runtime Codex, sous `dependencies/python/python.exe`. Le sélecteur Windows `python.exe` du Microsoft Store ne suffit pas sur toutes les machines. Générer d’abord les WAV fictifs dans `.local/dictee-dev`, puis exécuter `fixtures-formats.py` pour encoder la même voix dans les différents formats avec PyAV sur Ubuntu. Le script de compréhension utilise les chemins Ubuntu et les empreintes ci-dessus.

L’audit a exécuté via `ssh -o BatchMode=yes -o ConnectTimeout=5 ubuntu-serveur` les lectures `cat /etc/os-release`, `LC_ALL=C lscpu`, `free -h`, `df -h /`, `id -un`, `ss -ltn`, `systemctl list-units --type=service --all`, `systemctl list-unit-files`, `ps -eo comm=`, les recherches ciblées `find`, `pip list --format=freeze` de l’environnement existant, `sha256sum`, `namei -l` sur le poids, `sudo -n -l -U karukera-dictee` et `systemctl show karukera-dictee.service`. Le service a été vérifié avec `systemd-analyze verify`. La recette a redémarré uniquement l’unité ASR nouvellement créée. Le système de transcription d’origine n’a fait l’objet d’aucune réinstallation.

Une sauvegarde de la configuration **fonctionnelle** existe sous `/var/backups/karukera-dictee-valide.FBJPFCHL`, accessible à root. Elle contient `application/`, `configuration/` et l’unité. Une copie de cette sauvegarde vers un répertoire temporaire a été vérifiée par comparaison du serveur, de la passerelle, de la clé publique autorisée et du jeton, puis par validation de l’unité. Pour restaurer après incident, arrêter l’unité, conserver la configuration en défaut dans une nouvelle sauvegarde privée, remettre le contenu de ces deux répertoires respectivement dans `/opt/karukera-dictee/` et `/etc/karukera-dictee/` avec `cp -a`, puis l’unité dans `/etc/systemd/system/`. Recharger systemd, redémarrer et vérifier sur un WAV fictif. La sauvegarde antérieure `/var/backups/karukera-dictee.AWumjaFy` précède la correction du montage du poids. Le modèle et les clés privées du poste sont indépendants de ces sauvegardes. Une perte de l’identité locale requiert son reprovisionnement.

Après interruption d’une transcription, l’opérateur peut reprendre le texte disponible ou renvoyer son fichier audio. Toute création d’une demande dépend de l’étape applicative de proposition et de sa propre procédure de reprise. Aucun changement de base ni de migration n’a été nécessaire sur Ubuntu.
