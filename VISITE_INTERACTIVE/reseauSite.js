import { publicSite } from "./parcours.js";

// Repère de la maquette : X = E − 684270, Z = 1800740 − N, en mètres.
const arrival = [-56.3, 110.1];
const roadByPublicEntrance = [-64.4, 69.9];
const southernApproach = [[-45.1, 166.3], [-54.7, 118.2], arrival];
const centralJunction = [7.7, 68];
const towardRound = [centralJunction, [6.8, 58.2], [3.7, 45.2], [6, 37.9], [9.6, 35.9], [13, 35.6], [15.8, 35.6]];
const arenaPath = [[1.25, 94], [3, 82.5], [4.75, 74], centralJunction];

export const siteWays = [
  {
    id: "chemin-princesse",
    label: "Chemin de la Princesse",
    kind: "road",
    // Voirie_BD_TOPO.geojson : 20207843, 20208026, 20269183, 20208046, 20208063.
    points: [
      [-118.9, -209], [-113.4, -182.6], [-106.2, -144.9], [-98.6, -105.9],
      [-90.8, -68.4], [-88.1, -54.8], [-85.9, -43.1], [-83.5, -30.7],
      [-75.6, 11.6], roadByPublicEntrance, ...southernApproach.slice().reverse(),
      [-39.5, 196.4], [-35, 226.6], [-29.8, 258], [-28.1, 269.6], [-27.3, 277.9],
      [-30.9, 280.1], [-42.7, 283.2], [-55.7, 284.6], [-66, 285],
    ],
    width: 5,
    traffic: "Double sens",
    source: "IGN BD TOPO® · axe et largeur de chaussée déclarés",
    state: "observed",
  },
  {
    id: "acces-empierre",
    label: "Accès empierré depuis l’arrivée",
    kind: "track",
    points: [arrival, [-24.4, 91.1], [0.4, 77.9], [4.9, 72.5], ...towardRound],
    width: 3.2,
    source: "IGN BD TOPO® · TRONROUT0000002478483850 · largeur estimée dans la V0",
    state: "observed",
  },
  {
    id: "allee-carriere",
    label: "Allée centrale au nord de la carrière",
    kind: "path",
    points: arenaPath,
    width: 3,
    source: "Orthophoto IGN · Trace_equestre.json · axe et largeur estimés",
    state: "check",
  },
];

const publicRoute = [arrival, roadByPublicEntrance, publicSite.entrance];
const publicSource = "IGN BD TOPO® · repères 2 et 3 de la visite";
const publicNote = "Le trait suit le corridor de la route. Le cheminement piéton protégé, le portail et le court raccord côté piscine restent à relever.";

// Ces orientations indiquent les déplacements proposés à l’étude.
export const siteFlows = [
  {
    id: "public-aller",
    label: "Public · arrivée 2 vers entrée 3",
    kind: "public",
    direction: "aller",
    points: publicRoute,
    source: publicSource,
    note: publicNote,
  },
  {
    id: "public-retour",
    label: "Public · entrée 3 vers arrivée 2",
    kind: "public",
    direction: "retour",
    points: publicRoute.slice().reverse(),
    source: publicSource,
    note: publicNote,
  },
  {
    id: "equine-liaison",
    label: "Chevaux · de l’allée de la carrière aux abords du rond",
    kind: "equine",
    points: [...arenaPath.slice(0, -1), ...towardRound],
    source: "Orthophoto IGN et accès empierré BD TOPO® · dossier p. 8 et 18",
    note: "La liaison longe les enceintes. Vérifier les portillons, la continuité de l’allée et la séparation avec les autres usages.",
  },
  {
    id: "secours-arrivee",
    label: "Secours · approche sud jusqu’à l’arrivée",
    kind: "rescue",
    points: [...southernApproach, [-40.35, 100.6]],
    source: "IGN BD TOPO® · dossier p. 9–12 et 19",
    note: "L’approche rejoint l’aire claire près de l’arrivée. Faire relever la largeur et le gabarit utiles, le franchissement et l’espace de demi-tour.",
  },
];
