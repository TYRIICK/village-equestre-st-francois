import { icon } from "./icones.js";
import { formesBatiments } from "./formesBatiments.js";
import { siteFlows, siteWays } from "./reseauSite.js";
import { profileChart, profileMetric, terrainContours, terrainProfile } from "./reliefSite.js";
import { siteStructures } from "./inventaireStructures.js";

const svgNS = "http://www.w3.org/2000/svg";
const metres = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 1 });
const areas = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 });
const roadTypes = { road: "Route", track: "Accès empierré", path: "Allée à vérifier" };
const shortWays = { "acces-empierre": "Accès empierré", "allee-carriere": "Allée de la carrière" };
const shortRoofs = { piscine: "Bâtiment de la piscine", arrivee: "Bâtiment de l’arrivée", "rond-est": "Est du rond", carriere: "Nord de la carrière" };
const landNames = { carriere: "Carrière extérieure", rond_longe: "Rond de longe" };
const scaleMarks = [200, 100, 50, 20, 10, 5, 2, 1];
export const readingModes = [
  ["visit", "Visite", "map"],
  ["traffic", "Circulations", "flow"],
  ["buildings", "Bâtiments", "cabin"],
  ["structures", "Structures", "structure"],
  ["relief", "Relief", "relief"],
  ["land", "Zones", "lots"],
];
const filters = [
  ["all", "Tous", "flow"], ["public", "Public", "person"], ["equine", "Chevaux", "horse"],
  ["rescue", "Secours", "aid"], ["network", "Voies seules", "road"],
];
const purposeIcons = Object.fromEntries(filters.map(([key, , name]) => [key, name]));
const treatments = {
  surface: "Surface identifiée", terrain: "Forme du terrain", "volume-study": "Sursol à identifier",
  verify: "À relever sur place", existing: "Déjà représenté",
};
const structureGroups = [
  ["Surfaces", "Structures et surfaces visibles", ["surface", "existing"], "structure"],
  ["Terrain", "Formes du terrain", ["terrain"], "relief"],
  ["Sursol", "Sursol à identifier", ["volume-study"], "lots"],
  ["À relever", "Indices à relever", ["verify"], "locate"],
];
export const flowColors = { public: "#087b75", equine: "#b86718", rescue: "#a63651" };
export const wayColors = { road: "#3d4948", track: "#947149", path: "#b79154" };
export const readingFrames = {
  traffic: { point: [-15, 92], scale: .43, eye: [-105, 145, 118], ground: { from: [-63, 117], toward: [-62, 70] } },
  buildings: { point: [4, 80], scale: .40, eye: [108, 132, 125], ground: { from: [-39, 114], toward: [-41.5, 92.75] } },
  structures: { point: [20, 70], scale: .53, eye: [113, 142, 135], ground: { from: [-45, 70], toward: [-16, 64] } },
  relief: { point: [18, 60], scale: .50, eye: [110, 108, 143], ground: { from: [6.64, 68.90], toward: [7.64, 64.03] } },
  land: { point: [21, 65], scale: .67, eye: [160, 226, 225], ground: { from: [-32, 99], toward: [21, 129] } },
};

function node(tag, className, text) {
  const el = document.createElement(tag);
  if (className) el.className = className;
  if (text !== undefined) el.textContent = text;
  return el;
}

function svg(tag, attributes = {}) {
  const el = document.createElementNS(svgNS, tag);
  for (const [key, value] of Object.entries(attributes)) el.setAttribute(key, value);
  return el;
}

export function ringString(points) {
  return points.map(point => point.join(",")).join(" ");
}

function areaOf(ring) {
  return Math.abs(ring.reduce((sum, [x, z], index) => {
    const [nx, nz] = ring[(index + 1) % ring.length];
    return sum + x * nz - z * nx;
  }, 0)) / 2;
}

function polygonArea([outer, ...holes]) {
  return areaOf(outer) - holes.reduce((sum, hole) => sum + areaOf(hole), 0);
}

function contains([x, z], ring) {
  let inside = false;
  for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
    const [ax, az] = ring[i];
    const [bx, bz] = ring[j];
    if ((az > z) !== (bz > z) && x < (bx - ax) * (z - az) / (bz - az) + ax) inside = !inside;
  }
  return inside;
}

function nearRing([x, z], ring) {
  for (let i = 0; i < ring.length; i++) {
    const [ax, az] = ring[i], [bx, bz] = ring[(i + 1) % ring.length];
    const dx = bx - ax, dz = bz - az, lengthSquared = dx * dx + dz * dz;
    if (!lengthSquared) continue;
    const position = Math.max(0, Math.min(1, ((x - ax) * dx + (z - az) * dz) / lengthSquared));
    if (Math.hypot(ax + position * dx - x, az + position * dz - z) < .24) return true;
  }
  return false;
}

export function buildingAt(items, point) {
  return items.find(item => item.polygons.some(([outer, ...holes]) =>
    (contains(point, outer) || nearRing(point, outer)) && holes.every(hole => !contains(point, hole))));
}

function extent(points) {
  const east = points.map(([x]) => x);
  const south = points.map(([, z]) => z);
  const left = Math.min(...east), right = Math.max(...east);
  const top = Math.min(...south), bottom = Math.max(...south);
  return { point: [(left + right) / 2, (top + bottom) / 2], extent: Math.max(right - left, bottom - top) / 2 };
}

function lineLength(points) {
  return points.slice(1).reduce((sum, [x, z], index) =>
    sum + Math.hypot(x - points[index][0], z - points[index][1]), 0);
}

export function shiftLine(points, offset) {
  return points.map(([x, z], index) => {
    const before = points[Math.max(0, index - 1)];
    const after = points[Math.min(points.length - 1, index + 1)];
    const dx = after[0] - before[0], dz = after[1] - before[1];
    const length = Math.hypot(dx, dz) || 1;
    return [x - dz / length * offset, z + dx / length * offset];
  });
}

export function lineStations(points, spacing, start = spacing / 2) {
  const result = [];
  let remaining = start;
  for (let index = 1; index < points.length; index++) {
    const [x, z] = points[index - 1];
    const dx = points[index][0] - x, dz = points[index][1] - z;
    const length = Math.hypot(dx, dz);
    if (!length) continue;
    const direction = [dx / length, dz / length];
    while (remaining < length) {
      result.push({ x: x + direction[0] * remaining, z: z + direction[1] * remaining, direction });
      remaining += spacing;
    }
    remaining -= length;
  }
  return result;
}

export function readingData(survey, publicSite) {
  const included = new Set(formesBatiments.flatMap(item => item.sourceIds));
  const priority = formesBatiments.map(item => ({
    ...extent(item.outline), id: item.id, label: item.label, short: shortRoofs[item.id],
    polygons: [[item.outline]], area: item.area, type: "building", icon: "cabin",
    metric: item.form, note: item.confidence + (item.facadeProfile ? ". Rives et soubassement indicatifs." : "."),
    source: item.sourceIds[0].startsWith("photo.") ? "Orthophoto et sursol LiDAR IGN" : "Emprise BD TOPO® et sursol LiDAR IGN",
    priority: true, local: true, roofAltitude: item.top,
  }));
  const context = survey.buildings.filter(item => !included.has(item.id)).map(item => {
    const outline = item.polygons.flatMap(([ring]) => ring);
    const frame = extent(outline);
    const local = [survey.parcel, survey.poolParcel].some(parcel =>
      contains(frame.point, parcel) || outline.some(point => contains(point, parcel)));
    const height = Number.isFinite(item.height) ? "Hauteur IGN " + metres.format(item.height) + " m" : "Hauteur à relever";
    return {
      ...frame, id: item.id, label: local ? "Bâtiment à identifier" : "Bâtiment des abords",
      polygons: item.polygons, area: item.polygons.reduce((sum, polygon) => sum + polygonArea(polygon), 0),
      metric: height, type: "building", icon: "cabin", note: "Usage et façades à relever",
      source: "IGN BD TOPO® · " + item.id, local, height: item.height,
    };
  });
  const ways = siteWays.map(item => ({
    ...item, ...extent(item.kind === "road" ? item.points.filter(([, z]) => z > 0 && z < 168) : item.points),
    short: shortWays[item.id] || item.label, type: "way", icon: "road",
    metric: roadTypes[item.kind] + " · " + metres.format(item.width) + " m" + (item.traffic ? " · " + item.traffic.toLowerCase() : ""),
    note: item.traffic ? item.traffic + " indiqué dans la BD TOPO®." : "Largeur indicative",
  }));
  const flows = siteFlows.map(item => ({
    ...item, ...extent(item.points), type: "flow", icon: purposeIcons[item.kind],
    metric: "Trajet proposé · " + areas.format(lineLength(item.points)) + " m",
    line: item.kind === "public" ? shiftLine(item.points, 1.35) : item.points,
  }));
  const facilities = survey.facilities.map(item => ({
    ...item, ...extent(item.points), label: landNames[item.id], type: "land",
    icon: "horse", note: item.id === "carriere" ? "Surface visible du sable" : "Surface déclarée · contour indicatif",
    source: "Orthophoto IGN · Data ES",
  }));
  const parcels = [
    { id: "ai460", label: "Parcelle AI 460", points: survey.parcel, area: survey.parcelAreas["AI 460"] },
    { id: "ai459", label: "Parcelle AI 459", points: survey.poolParcel, area: survey.parcelAreas["AI 459"] },
  ].map(item => ({
    ...item, ...extent(item.points), type: "parcel", icon: "lots",
    note: "Contenance cadastrale", source: "Cadastre IGN",
  }));
  const places = [
    { id: "pool-reference", point: publicSite.pool, label: "Piscine", icon: "sun",
      metric: "Bassin visible", note: "Repère près de l’entrée publique.", source: "Orthophoto IGN" },
    { id: "stage-reference", point: publicSite.stage, label: "Scène", icon: "stage",
      metric: "Repère provisoire", note: "Derrière le bâtiment de la piscine. Dimensions et orientation à relever.",
      source: "Indication terrain · tracé de la visite" },
  ].map(item => ({ ...item, extent: 13, type: "place" }));
  const [arena, round] = survey.landmarks;
  const profiles = [
    { id: "profile-central", label: "Chemin central", points: survey.terrainPaths[0].points,
      ground: readingFrames.relief.ground,
      note: "Profil le long du chemin lu sur l’orthophoto." },
    { id: "profile-west", label: "Voie ouest", points: survey.terrainPaths[1].points,
      note: "Profil le long de la voie visible à l’ouest." },
    { id: "profile-arenas", label: "Carrière vers rond de longe", points: [arena.center, round.center],
      note: "Coupe entre les centres des deux surfaces équestres." },
    { id: "profile-hollow", label: "Décrochement au sud du rond", points: [[24, 106], [36, 106], [44, 106]],
      note: "Coupe transversale du relief visible au sud du rond. La fonction de cette forme reste à relever." },
  ].map(item => {
    const profile = terrainProfile(survey.grid, item.points);
    const metric = item.id === "profile-hollow" ?
      metres.format(profile.high - profile.low) + " m d’écart sur la coupe" : profileMetric(profile);
    return { ...item, ...extent(item.points), profile, type: "section", icon: "relief",
      source: "IGN LiDAR HD · altitudes du sol", metric };
  });
  const structures = siteStructures.map(item => ({
    ...item, ...extent(item.points), type: "structure", icon: item.treatment === "terrain" ? "relief" : "structure",
    metric: item.metric || treatments[item.treatment],
  }));
  let contours;
  return {
    ways, flows, buildings: [...priority, ...context], facilities, parcels, places, profiles, structures,
    contours: () => (contours ??= terrainContours(survey.grid)),
  };
}

function textAt(point, text, classes = "reading-map-name", rotate = 0) {
  const [x, z] = point;
  const label = svg("text", { x, y: z, class: classes, "text-anchor": "middle" });
  if (rotate) label.setAttribute("transform", "rotate(" + rotate + " " + x + " " + z + ")");
  label.textContent = text;
  return label;
}

function pathFor(polygons) {
  return polygons.map(polygon => polygon.map(ring => "M" + ringString(ring) + "Z").join("")).join("");
}

export function featureShape(item) {
  if (item.type === "building") return svg("path", { d: pathFor(item.polygons), "fill-rule": "evenodd" });
  if (item.geometry !== "point") return svg(item.geometry, { points: ringString(item.points) });
  const [x, z] = item.point;
  return svg("circle", { cx: x, cy: z, r: 2.4 });
}

function structureShown(structure, filter) {
  return filter === "all" || structure.treatment === filter ||
    (filter === "surface" && structure.treatment === "existing");
}

function mapOverlays(plan, data, select) {
  const traffic = svg("g", { class: "reading-overlay reading-network", "aria-hidden": "true" });
  const built = svg("g", { class: "reading-overlay reading-footprints", "aria-hidden": "true" });
  const land = svg("g", { class: "reading-overlay reading-land", "aria-hidden": "true" });
  const relief = svg("g", { class: "reading-overlay reading-relief", "aria-hidden": "true" });
  const structures = svg("g", { class: "reading-overlay reading-structures", "aria-hidden": "true" });
  const contours = svg("g", { class: "reading-contours", "pointer-events": "none" });
  relief.append(contours);
  let mappedContours = false;
  const interactive = new Map();
  function target(layer, entry, className) {
    const g = svg("g", { class: className, "data-map-entry": entry.id, "data-kind": entry.kind || entry.type });
    const title = svg("title");
    title.textContent = entry.label;
    g.append(title);
    g.addEventListener("pointerdown", event => event.stopPropagation());
    g.addEventListener("click", () => select(entry));
    layer.append(g);
    interactive.set(entry.id, g);
    return g;
  }
  for (const way of data.ways) {
    const g = target(traffic, way, "reading-way");
    const points = ringString(way.points);
    g.append(
      svg("polyline", { class: "reading-way-edge", points, "stroke-width": way.width + 1.4 }),
      svg("polyline", { class: "reading-way-surface", points, "stroke-width": way.width }),
    );
    if (way.kind === "road") g.append(textAt([-85, 23], way.short, "reading-map-name", 79));
    else if (way.kind === "track") g.append(textAt([-13, 84], way.short, "reading-map-name", -29));
    else g.append(textAt([17, 81], way.short, "reading-map-name reading-small-label"));
  }
  for (const flow of data.flows) {
    const g = target(traffic, flow, "reading-flow");
    g.style.setProperty("--flow-ink", flowColors[flow.kind]);
    g.dataset.direction = flow.direction || "";
    g.append(svg("polyline", { points: ringString(flow.line), class: "reading-flow-line" }));
    for (const { x, z, direction: [dx, dz] } of lineStations(flow.line, 10, flow.direction === "retour" ? 7 : 4)) {
      const degrees = Math.atan2(dz, dx) * 180 / Math.PI;
      g.append(svg("path", { d: "M-2.1,-1.15L1.7,0L-2.1,1.15L-.85,0Z", class: "reading-flow-arrow",
        transform: "translate(" + x + " " + z + ") rotate(" + degrees + ")" }));
    }
  }
  for (const building of data.buildings) {
    const g = target(built, building, "reading-building");
    g.dataset.priority = String(Boolean(building.priority));
    g.dataset.local = String(building.local);
    const shape = featureShape(building);
    shape.classList.add("reading-footprint");
    g.append(shape);
    if (building.short) {
      g.append(textAt([building.point[0], building.point[1] - building.extent - 2], building.short, "reading-map-name reading-building-label"));
    }
  }
  for (const use of [...data.facilities, ...data.parcels]) {
    const g = target(land, use, "reading-use");
    g.append(svg("polygon", { points: ringString(use.points), class: "reading-use-shape" }));
    if (use.type === "land") g.append(textAt(use.point, use.label));
  }
  for (const section of data.profiles) {
    const g = target(relief, section, "reading-section");
    g.append(svg("polyline", { points: ringString(section.points), class: "reading-section-path" }));
    for (const [x, z] of [section.points[0], section.points.at(-1)]) {
      g.append(svg("circle", { cx: x, cy: z, r: 1.65, class: "reading-section-point" }));
    }
  }
  for (const structure of data.structures) {
    const g = target(structures, structure, "reading-structure");
    g.dataset.treatment = structure.treatment;
    g.dataset.state = structure.state;
    const [x, z] = structure.point;
    const shape = featureShape(structure);
    shape.classList.add("reading-structure-shape");
    g.append(shape);
    g.append(textAt([x, z - structure.extent - 1.8], structure.label, "reading-map-name reading-structure-label"));
  }
  // Les parcelles et leurs remplissages passent derrière les équipements.
  for (const parcel of data.parcels) land.prepend(interactive.get(parcel.id));
  plan.append(traffic, built, land, relief, structures);

  function showContours() {
    const placed = [];
    for (const [height, segments] of data.contours()) {
      const major = Number.isInteger(height);
      const tone = height >= 43 ? "upper" : height >= 40 ? "mid" : "lower";
      const d = segments.map(([a, b]) => "M" + a.map(value => value.toFixed(2)).join(",") +
        "L" + b.map(value => value.toFixed(2)).join(",")).join("");
      contours.append(svg("path", { d, class: "reading-contour", "data-level": height, "data-major": major, "data-tone": tone }));
      if (!major) continue;
      const visible = segments.find(([[x, z]]) => x > -68 && x < 111 && z > -12 && z < 150 &&
        placed.every(([east, south]) => Math.hypot(east - x, south - z) > 24));
      if (visible) {
        placed.push(visible[0]);
        const label = textAt(visible[0], height + " m", "reading-map-name reading-contour-label");
        label.dataset.tone = tone;
        contours.append(label);
      }
    }
    mappedContours = true;
  }
  return {
    render({ mode, filter, structureFilter, entry }) {
      traffic.style.display = mode === "traffic" ? "" : "none";
      built.style.display = mode === "buildings" ? "" : "none";
      land.style.display = mode === "land" ? "" : "none";
      relief.style.display = mode === "relief" ? "" : "none";
      structures.style.display = mode === "structures" ? "" : "none";
      if (mode === "relief" && !mappedContours) showContours();
      for (const flow of data.flows) interactive.get(flow.id).style.display = flowShown(flow, filter) ? "" : "none";
      if (mode === "structures") {
        for (const item of data.structures) interactive.get(item.id).style.display = structureShown(item, structureFilter) ? "" : "none";
      }
      for (const [id, g] of interactive) g.dataset.selected = String(id === entry?.id);
    },
    scale(ratio) {
      if (ratio > 0) plan.style.setProperty("--reading-label-size", 12 / ratio + "px");
      plan.dataset.close = String(ratio > 3.5);
    },
  };
}

export const flowShown = (flow, filter) => filter === "all" || filter === flow.kind;
const areaLabel = entry => areas.format(entry.area) + " m²";

export function createReadings(data, elements, actions, motion) {
  const { surface, plan, bar, guide, panel, scale } = elements;
  const scaleNumber = scale.querySelector("span");
  let mode = "visit", filter = "all", structureFilter = "all", entry, available3d = false;
  const planLayers = mapOverlays(plan, data, selectEntry);
  const title = node("h2");
  title.id = "reading-title";
  const header = node("div", "reading-header");
  const contents = node("div", "reading-content");
  const details = node("div", "reading-details");
  details.setAttribute("aria-live", "polite");
  panel.append(header, contents, details);
  const current = () => ({ mode, filter, structureFilter, entry });

  const buttons = readingModes.map(([key, name, symbol]) => {
    const button = node("button", "reading-mode");
    button.type = "button";
    button.dataset.readingMode = key;
    button.setAttribute("aria-pressed", String(key === mode));
    button.append(icon(symbol), node("span", null, name));
    button.addEventListener("click", () => selectMode(key));
    bar.append(button);
    return button;
  });
  const filterBar = node("div", "reading-filters");
  filterBar.setAttribute("role", "group");
  filterBar.setAttribute("aria-label", "Sens affichés");
  const filterButtons = filters.map(([key, name, symbol]) => {
    const button = node("button");
    button.type = "button";
    button.dataset.flowFilter = key;
    button.append(icon(symbol), node("span", null, name));
    button.addEventListener("click", () => {
      filter = key;
      if (entry?.type === "flow" && !flowShown(entry, filter)) entry = undefined;
      detailsForEntry();
      refresh();
    });
    filterBar.append(button);
    return button;
  });
  const structureFilters = node("div", "reading-filters structure-filters");
  structureFilters.setAttribute("role", "group");
  structureFilters.setAttribute("aria-label", "Repères affichés");
  const structureButtons = [["Tout", ["all"], "map"], ...structureGroups.map(([name, , kinds, symbol]) => [name, kinds, symbol])]
    .map(([name, [filterKey], symbol]) => {
      const button = node("button");
      button.type = "button";
      button.dataset.structureFilter = filterKey;
      button.append(icon(symbol), node("span", null, name));
      button.addEventListener("click", () => {
        structureFilter = filterKey;
        if (entry && !structureShown(entry, structureFilter)) entry = undefined;
        detailsForEntry();
        refresh();
      });
      structureFilters.append(button);
      return button;
    });
  const structureCount = node("p", "structure-count");
  let structureLists = [];
  const rows = new Map();

  function row(item) {
    const button = node("button", "reading-row");
    button.type = "button";
    button.dataset.readingEntry = item.id;
    if (item.kind) button.dataset.kind = item.kind;
    if (item.type === "building") button.dataset.priority = String(Boolean(item.priority));
    if (item.type === "structure") button.dataset.treatment = item.treatment;
    const symbol = node("span", "reading-row-icon");
    symbol.append(icon(item.icon));
    const info = node("span", "reading-row-info");
    info.append(node("strong", null, item.label), node("small", null, item.area === undefined ? item.metric : areaLabel(item) + " · " + (item.metric || item.note)));
    button.append(symbol, info, icon("locate", "ui-icon reading-locate"));
    button.addEventListener("click", () => selectEntry(item));
    rows.set(item.id, button);
    return button;
  }

  function group(label, entries) {
    const list = node("div", "reading-list");
    list.append(node("h3", null, label), ...entries.map(row));
    return list;
  }

  function detailsForEntry() {
    const tracking = actions.featureFollowup?.mount(entry);
    details.replaceChildren();
    details.hidden = !entry;
    if (!entry) return;
    const selected = entry;
    const summary = selected.area === undefined ? selected.metric :
      [areaLabel(selected), selected.metric].filter(Boolean).join(" · ");
    const glyph = node("span", "reading-detail-glyph");
    glyph.append(icon(selected.icon));
    const description = node("div", "reading-detail-title");
    description.append(node("h3", null, selected.label), node("span", null, summary));
    const top = node("div", "reading-detail-top");
    top.append(glyph, description);
    const actionsRow = node("div", "reading-detail-actions");
    const views = [["three", "Voir en 3D", "cube"]];
    if (selected.profile || selected.type === "structure") views.push(["ground", "Voir au sol", "person"]);
    for (const [view, name, symbol] of views) {
      const zoom = node("button", "outline");
      zoom.type = "button";
      zoom.disabled = !available3d;
      if (view === "three") zoom.dataset.readingAerial = selected.id;
      zoom.dataset.readingPerspective = view;
      zoom.append(icon(symbol), node("span", null, name));
      zoom.addEventListener("click", () => actions.onTarget(selected, view));
      actionsRow.append(zoom);
    }
    details.append(top);
    if (selected.profile) details.append(profileChart(selected.profile));
    details.append(node("p", null, selected.note), node("small", null, selected.source), actionsRow);
    if (tracking) details.append(tracking);
  }

  function refresh() {
    const state = current();
    surface.dataset.reading = mode;
    planLayers.render(state);
    for (const button of buttons) button.setAttribute("aria-pressed", String(button.dataset.readingMode === mode));
    for (const button of filterButtons) button.setAttribute("aria-pressed", String(button.dataset.flowFilter === filter));
    if (mode === "structures") {
      for (const button of structureButtons) {
        button.setAttribute("aria-pressed", String(button.dataset.structureFilter === structureFilter));
      }
      for (const [treatments, list] of structureLists) list.hidden = structureFilter !== "all" && !treatments.includes(structureFilter);
      const count = data.structures.filter(item => structureShown(item, structureFilter)).length;
      structureCount.textContent = count + (count === 1 ? " repère affiché" : " repères affichés");
    }
    for (const [id, button] of rows) button.setAttribute("aria-pressed", String(id === entry?.id));
    actions.onLayers(state);
  }

  function selectEntry(item, keepView = false) {
    entry = item;
    if (item.type === "flow" && !flowShown(item, filter)) filter = item.kind;
    if (item.type === "structure" && !structureShown(item, structureFilter)) {
      structureFilter = item.treatment === "existing" ? "surface" : item.treatment;
    }
    detailsForEntry();
    refresh();
    actions.onTarget(item, undefined, keepView);
  }

  function selectMode(next, keepView = false) {
    if (next === mode) return;
    const previous = mode;
    mode = next;
    entry = undefined;
    rows.clear();
    guide.hidden = mode !== "visit";
    panel.hidden = mode === "visit";
    if (!panel.hidden) {
      const view = readingModes.find(([key]) => key === mode);
      title.textContent = view[1];
      header.replaceChildren(title, icon(view[2], "ui-icon reading-header-icon"));
      if (mode === "traffic") {
        contents.replaceChildren(filterBar,
          group("Voies du site", data.ways), group("Sens proposés · à vérifier", data.flows));
      } else if (mode === "buildings") {
        const local = data.buildings.filter(item => item.local && !item.priority);
        contents.replaceChildren(group("Toitures étudiées", data.buildings.filter(item => item.priority)),
          group("Autres emprises du secteur", local));
      } else if (mode === "relief") {
        const scaleInfo = node("div", "relief-legend");
        scaleInfo.append(icon("relief"), node("span", null, "Courbes tous les 0,5 m · Sol LiDAR HD"));
        contents.replaceChildren(scaleInfo, group("Profils de terrain", data.profiles));
      } else if (mode === "structures") {
        structureLists = [];
        for (const [, label, types] of structureGroups) {
          const items = data.structures.filter(item => types.includes(item.treatment));
          if (items.length) structureLists.push([types, group(label, items)]);
        }
        contents.replaceChildren(structureFilters, structureCount, ...structureLists.map(([, list]) => list));
      } else {
        contents.replaceChildren(group("Équipements équestres", data.facilities),
          group("Secteur de la piscine", data.places), group("Parcelles cadastrales", data.parcels));
      }
      contents.scrollTop = 0;
      motion.lift(panel);
    }
    detailsForEntry();
    refresh();
    actions.onMode(mode, previous, keepView);
  }

  // La première vue photo sert aussi de repli quand WebGL est indisponible.
  planLayers.render(current());
  surface.dataset.reading = mode;
  return {
    get mode() { return mode; }, current, selectMode,
    inspectItem(item, keepView = true) {
      selectMode(item.type === "building" ? "buildings" : "structures", true);
      selectEntry(item, keepView);
      const row = rows.get(item.id)?.getBoundingClientRect();
      const bounds = contents.getBoundingClientRect();
      if (row?.bottom > bounds.bottom) contents.scrollTop += row.bottom - bounds.bottom + 5;
      else if (row?.top < bounds.top) contents.scrollTop -= bounds.top - row.top + 5;
    },
    scale(ratio) {
      if (!ratio) return;
      planLayers.scale(ratio);
      const metresShown = scaleMarks.find(mark => mark * ratio <= 83) || 1;
      scaleNumber.textContent = metresShown + " m";
      scale.style.setProperty("--scale-width", metresShown * ratio + "px");
    },
    set3dAvailable(available) {
      available3d = available;
      for (const zoom of details.querySelectorAll("[data-reading-perspective]")) zoom.disabled = !available;
    },
  };
}
