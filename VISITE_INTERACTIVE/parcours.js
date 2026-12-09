// Repères provisoires dans le repère du modèle, X vers l’est et Z vers le sud.
export const publicSite = {
  entrance: [-62, 70],
  pool: [-17, 64],
  building: [-14, 46],
  stage: [-12, 32],
};

export const stops = [
  {
    name: "Vue du site", type: "Repère cadastral", state: "observed", point: [-24, 23], focus: [0, 0],
    eye: [412, 544, 567], ground: { from: [-16, 95], toward: [24, 45] }, framing: 1.0, pages: "p. 6 et 14",
    text: "Situez la parcelle AI 460, les équipements équestres et le chemin de la Princesse. Les 5,415 ha indiquent la contenance cadastrale.",
    check: "Relever l’emprise réellement utilisée et confirmer les limites avec l’exploitant.",
  },
  {
    name: "Arrivée et accès", type: "Repère à relever", state: "check", point: [-56.3, 110.1],
    eye: [-90, 112, 115], ground: { from: [-71, 103], toward: [-37, 115] }, framing: .47, pages: "p. 6–7 et 18",
    text: "Le raccord du chemin ouest sert de repère d’arrivée. L’entrée publique suivante se situe à hauteur de la piscine.",
    check: "Identifier le stationnement et parcourir à pied la liaison vers l’entrée publique.",
  },
  {
    name: "Entrée publique et piscine", type: "Repères provisoires", state: "check", point: publicSite.entrance,
    focus: [-34, 52], eye: [-83, 96, 120],
    ground: { from: publicSite.entrance, toward: publicSite.pool }, framing: .45,
    pages: "p. 6–7, 17, 19 et 24",
    text: "L’entrée publique suit le repère d’arrivée, au niveau de la piscine. La scène en cours se situe un peu derrière le bâtiment associé à la piscine. Les repères sont calés provisoirement sur l’orthophoto.",
    check: "Relever le portail et le cheminement exacts, puis confirmer l’emplacement, les dimensions et l’orientation de la scène sur les photos du terrain.",
  },
  {
    name: "Carrière et rond de longe", type: "Équipements existants", state: "observed", point: [28, 90],
    eye: [135, 120, 162], ground: { from: [-32, 99], toward: [21, 129] }, framing: .51, pages: "p. 8 et 18",
    text: "La carrière et le rond restent affectés aux chevaux dans les trois scénarios. Le dossier prévoit un repli équin calme, un référent et un essai sonore hors public.",
    check: "Confirmer les clôtures et les itinéraires d’évacuation des chevaux avant le pilote.",
  },
  {
    name: "Saloon et petite restauration", type: "Emplacement à relever", state: "check", photo: true,
    point: null, eye: [275, 300, 380], framing: 1.0, pages: "p. 11 et 20",
    text: "La façade est documentée par une photo. Pour la première date, le dossier propose un service court et envisage eau et préemballé. En V2, les services peuvent se structurer selon l’usage observé.",
    check: "Situer le Saloon et vérifier eau, sanitaires, chaîne du froid et conditions d’exploitation.",
  },
  {
    name: "Secours et repli", type: "Dispositif à dimensionner", state: "check", point: null,
    eye: [-90, 125, 145], focus: [-38, 90], ground: { from: [-57, 134], toward: [-52, 94] }, framing: .61, pages: "p. 9–12 et 19",
    text: "Laisser un passage secours disponible, prévoir les sorties et décider d’un repli selon la météo et la présence d’animaux.",
    check: "Faire confirmer la circulation des secours et le point de rassemblement après visite.",
  },
  {
    name: "Formats récurrents et location", type: "Évolution sous conditions", state: "proposal", point: [24, -45],
    eye: [130, 130, 165], ground: { from: [35, -1], toward: [9, -38] }, framing: .53, pages: "p. 27–29 et 32",
    text: "Les rendez-vous récurrents permettent de tester la demande. Les mises à disposition à des tiers et un rendez-vous signature arrivent si l’exploitation sait protéger ses créneaux, ses animaux et son budget.",
    check: "Définir l’emprise louable, les services, les responsabilités et les critères de passage à l’étape suivante.",
    phase: 3,
  },
];

export const phases = [
  {
    id: "existant", label: "Existant", name: "Repérer le site", date: "État des lieux",
    intro: "Parcourir le terrain et repérer les éléments documentés. Les emprises du projet, la jauge et les accès se vérifient sur place.",
    program: ["Carrière et rond de longe", "Arrivée ouest et entrée publique côté piscine", "Façade du Saloon"],
    gates: ["Relever les largeurs et différences de niveau.", "Identifier les limites utilisées et les zones réservées aux chevaux."],
    pages: "p. 6–8 et 14",
  },
  {
    id: "v1", label: "V1", name: "Prouver", date: "2027", color: "#b86f23",
    intro: "Tester une première date avec un format simple. Emprunter ou louer le matériel utile et décider du pilote après une répétition à blanc.",
    program: ["Atelier familial de jour ou scène locale courte", "Accueil et comptage à tester", "Sonorisation et logistique mobiles"],
    gates: ["Faire valider la séparation public–chevaux, les accès et les secours.", "Arrêter la jauge, les conditions météo et le budget avant l’ouverture."],
    events: [6,4,2], finance: [8000,6820,1180], pages: "p. 24, 26, 29 et 32",
  },
  {
    id: "v2", label: "V2", name: "Stabiliser", date: "2028", color: "#3d7564",
    intro: "Installer les rendez-vous qui se sont révélés viables. Formaliser les procédures et ouvrir des privatisations choisies.",
    program: ["Théâtre léger et ateliers", "Photo, vidéo ou journée famille", "Services mutualisés et premières locations cadrées"],
    gates: ["Suivre la fréquentation, la contribution et les incidents des formats récurrents.", "Garder des créneaux compatibles avec l’exploitation équestre."],
    events: [10,8,5], finance: [17812,13930,3882], pages: "p. 17, 27–29 et 32",
  },
  {
    id: "v3", label: "V3", name: "Élargir", date: "2029", color: "#406d85",
    intro: "Tester un rendez-vous signature ou une offre de location élargie si les résultats, la sécurité et la trésorerie le permettent.",
    program: ["Projection plein air ou mini-week-end à étudier", "Périmètre locatif et services à définir", "Accueil d’organisateurs avec responsabilités fixées"],
    gates: ["Justifier deux événements comparables sans incident grave, selon le dossier.", "Valider droits, capacité, secours, météo et trésorerie."],
    events: [14,12,8], finance: [30872,23420,7452], pages: "p. 17, 27–29 et 32",
  },
];

export const zones = [
  {
    phase: 2, title: "Services visiteurs à étudier", polygon: [[26,-47],[46,-46],[46,-31],[25,-32]],
  },
  {
    phase: 2, title: "Espace technique mobile", polygon: [[32,-44],[41,-44],[41,-37],[32,-37]], height: 1.7,
  },
  {
    phase: 3, title: "Périmètre locatif à définir", polygon: [[-28,-59],[52,-54],[52,-9],[15,-4],[-28,-7]], outline: true,
  },
];

export const pages = [
  ["Plan et préparation", "p. 6–7, 14", "Plan du site, flux, implantation de principe, conditions de préparation et de validation."],
  ["Chevaux et nuisances", "p. 8, 18", "Exploitation équestre, zone calme, référent équin, séparation des flux et contrôle du son."],
  ["Secours et repli", "p. 9–12, 19", "Météo, accès des secours, sorties, capacité et décision d’ouverture."],
  ["Saloon et restauration", "p. 11, 20", "Formule courte au pilote, eau ou préemballé, hygiène et fonctionnement des prestataires."],
  ["Programmation et locations", "p. 17, 24, 26–29", "Choix du pilote, rendez-vous récurrents, offre d’accueil d’organisateurs et évolution sous conditions."],
  ["Hypothèses économiques", "p. 31–33", "Fréquentation, coûts et recettes indicatifs. Le solde p. 32 est présenté hors investissement, direction permanente et fiscalité."],
];
