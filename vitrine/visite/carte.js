import * as THREE from "three";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";
import { createCameraRig, orbitTilt, panoramaTilt } from "./vue360.js";
import { detailMaterials, mapLandmarks, terrainSkirt } from "./detailCarte.js";
import { detailBuildings } from "./detailBatiments.js";
import { refineBuildings } from "./formesBatiments.js";
import { createDetailedVegetation } from "./vegetationDetail.js";
import { loadSandMaps } from "./sableDetail.js";
import { siteLighting } from "./lumiereDetail.js";
import { walkingCollision } from "./marche.js";
import { planDrawing } from "./dessinPlan.js";
import { createProjectOverlay } from "./suivi3D.js";
import { createReadings, readingData, readingFrames } from "./lectureCarte.js";
import { createReadingOverlays } from "./lecture3D.js";
import { facingGrade, heightAtGrid } from "./reliefSite.js";
import { accentuateTerrainRelief } from "./reliefTerrain.js";
import { createPhysicalStructures } from "./structures3D.js";
import { createSurfaceStudies } from "./sursol3D.js";
import { createScenePicker } from "./inspection3D.js";
import { createMapStatuses, createStatusOutlines, statusAltitude } from "./statutsCarte.js";

const byId = id => document.getElementById(id);
const svgNS = "http://www.w3.org/2000/svg";
const clamp = THREE.MathUtils.clamp;

function svg(tag, attributes = {}) {
  const el = document.createElementNS(svgNS, tag);
  for (const [key, val] of Object.entries(attributes)) el.setAttribute(key, val);
  return el;
}

export function createMap(survey, phases, stops, zones, publicSite, onStop, motion, projectActions, dressModel, {
  initialView = "three",
  initialStop = 0,
} = {}) {
  const surface = byId("surface");
  const markers = byId("markers");
  const statusMarkers = byId("map-status-markers");
  const status = byId("webgl-status");
  const toggle3d = byId("view-3d");
  const toggleGround = byId("view-ground");
  const legend = byId("zone-legend");
  const options = byId("map-options");
  const angleMenu = byId("angle-menu");
  const anglePad = byId("angle-pad");
  const angleReading = byId("angle-reading");
  const angleTilt = byId("angle-tilt");
  const angleElevation = byId("angle-elevation");
  const angleTour = byId("angle-tour");
  const inspectTarget = byId("inspect-target");
  const buildingsCheck = byId("option-buildings");
  const structuresCheck = byId("option-structures");
  const treesCheck = byId("option-trees");
  const walkToggle = byId("walk-toggle");
  const walkPad = byId("walk-pad");
  const groundReadout = byId("ground-readout");
  const inspectionLink = byId("map-inspection-link");
  const boundaryToggle = byId("boundary-toggle");
  const boundaryCheck = byId("option-boundary");
  const zoneCheck = byId("option-zones");
  let view = "plan";
  let preferredView = initialView;
  let visitView = initialView;
  let readingTarget;
  let phase = 0;
  let step = 0;
  let boundaryVisible = true;
  let walking = false;
  let projectRecords = [];
  let mapCenter = [0, 0];
  let mapScale = 1;
  let view3d;
  let featureStatuses;
  const planContacts = new Map();

  const details = mapLandmarks(survey.landmarks, stops[0], stops);
  details.push({ ...stops[2], title: "Piscine, entrée et scène", point: stops[2].focus, scale: .31, poolArea: true });
  details[4].readingId = "carriere";
  details.push({ title: "Bâtiment près de la piscine", readingId: "piscine", point: publicSite.building, eye: [20, 20, 29],
    ground: { from: [-1, 68], toward: publicSite.building }, scale: .16, poolArea: true });
  details.push({ title: "Bâtiment long de l’arrivée", readingId: "arrivee", point: [-41.5, 92.75], eye: [18, 19, 30],
    ground: { from: [-39, 114], toward: [-41.5, 92.75] }, scale: .16 });
  details.push({ title: "Toiture rouge à l’est du rond", readingId: "rond-est", point: [50.95, 60.95], eye: [18, 19, 30],
    ground: { from: [41, 79], toward: [50.95, 60.95] }, scale: .16 });
  for (const [index, detail] of details.entries()) {
    const option = document.createElement("option");
    option.value = index;
    option.textContent = detail.title;
    inspectTarget.append(option);
  }

  const directions = [
    ["N", "nord", 0], ["NE", "nord-est", 45], ["E", "est", 90], ["SE", "sud-est", 135],
    ["S", "sud", 180], ["SO", "sud-ouest", 225], ["O", "ouest", 270], ["NO", "nord-ouest", 315],
  ];
  const angleButtons = [7, 0, 1, 6, null, 2, 5, 4, 3].map(index => {
    const button = document.createElement("button");
    button.type = "button";
    if (index === null) {
      button.id = "angle-overhead";
      const symbol = svg("svg", { viewBox: "0 0 24 24", class: "ui-icon", "aria-hidden": "true" });
      symbol.append(svg("circle", { cx: 12, cy: 12, r: 7 }), svg("path", { d: "M12 2v5m0 10v5M2 12h5m10 0h5" }));
      button.append(symbol);
      button.addEventListener("click", () => view3d?.turn({ tilt: view === "ground" ? 0 : orbitTilt[1] }));
    } else {
      const [letter, name, heading] = directions[index];
      button.textContent = letter;
      button.dataset.heading = heading;
      button.dataset.direction = name;
      button.addEventListener("click", () => view3d?.turn({ heading }));
    }
    anglePad.append(button);
    return button;
  });

  const coordString = polygon => polygon.map(point => point.join(",")).join(" ");
  const planSvg = svg("svg", {
    role: "img", tabindex: 0,
    "aria-label": projectActions ? "Plan du village équestre et de ses abords" : "Plan du haras et de ses abords",
    "aria-describedby": "map-help",
    preserveAspectRatio: "xMidYMid meet", viewBox: "-230 -285 460 570",
  });
  const planImage = svg("image", {
    x: "-230", y: "-285", width: "460", height: "570", preserveAspectRatio: "none",
    href: byId("map-photo").textContent.trim(),
  });
  const planBoundary = svg("polygon", {
    points: coordString(survey.parcel), class: "plan-boundary",
  });
  const poolBoundary = svg("polygon", {
    points: coordString(survey.poolParcel), class: "plan-boundary-related",
  });
  const planZones = zones.map(zone => {
    const color = phases[zone.phase].color;
    const shape = svg("polygon", {
      points: coordString(zone.polygon), stroke: color,
      fill: zone.outline ? "none" : color, "fill-opacity": zone.height ? ".86" : ".38",
      "stroke-dasharray": zone.outline ? "4 3" : "none", class: "zone",
    });
    const title = svg("title");
    title.textContent = zone.title;
    shape.append(title);
    return shape;
  });
  const legendRows = zones.map(zone => {
    const item = document.createElement("li");
    const button = document.createElement("button");
    const swatch = document.createElement("span");
    const label = document.createElement("span");
    const version = phases[zone.phase];
    button.type = "button";
    swatch.className = zone.outline ? "zone-swatch outline-swatch" : "zone-swatch";
    swatch.style.color = version.color;
    swatch.setAttribute("aria-hidden", "true");
    label.textContent = version.label + " · " + zone.title;
    button.append(swatch, label);
    button.addEventListener("click", () => {
      const center = zone.polygon.reduce(([x,z], [east,south]) => [x + east, z + south], [0,0]);
      const point = center.map(coordinate => coordinate / zone.polygon.length);
      setPlan(point, .32);
      inspectTarget.value = "";
      if (view === "ground") setView("three");
      if (view === "three") view3d.focus(point, [67, 87, 95], motion.enabled());
      legend.open = false;
      legend.querySelector("summary").focus();
    });
    item.append(button);
    byId("zone-legend-list").append(item);
    return item;
  });
  planSvg.append(planImage, planBoundary, poolBoundary);
  const mapReadings = readingData(survey, publicSite);
  const readings = createReadings(mapReadings, {
    surface, plan: planSvg, bar: byId("map-readings"), guide: byId("guide"), panel: byId("reading-inspector"),
    scale: byId("plan-scale"),
  }, {
    onMode: changeReading,
    onTarget: focusReading,
    featureFollowup: projectActions?.featureFollowup,
    onLayers(state) {
      if (view !== "plan") view3d?.showReadings(state, view === "ground");
      updatePlanMarkers();
      updateInspectionLink(state);
    },
  }, motion);
  planSvg.append(...planZones);
  byId("map2d").append(planSvg);
  if (projectActions) {
    featureStatuses = createMapStatuses(planSvg, statusMarkers, byId("map-status-filters"), byId("map-status-version"),
      byId("map-status-summary"), mapReadings, entries => {
        updatePlanMarkers();
        view3d?.updateStatuses(entries);
      }, (item, keyboard) => {
        readings.inspectItem(item);
        if (keyboard) focusInspection();
      });
  }
  const drawing = projectActions
    ? planDrawing(planSvg, surface, byId("draw-toolbar"), projectActions.onDraw, projectActions.onEdit)
    : null;

  const poolSites = [
    { key: "pool", label: "≋", name: "Piscine", point: publicSite.pool, state: "observed" },
    { key: "building", label: "B", name: "Bâtiment", point: publicSite.building, state: "observed" },
    { key: "stage", label: "S", name: "Scène · provisoire", point: publicSite.stage, state: "check" },
  ];
  const pinSites = [...stops, ...poolSites];
  const markerButtons = pinSites.map((stop, index) => {
    if (!stop.point) return null;
    const pin = document.createElement("button");
    pin.className = "map-marker";
    pin.textContent = stop.label || index + 1;
    pin.type = "button";
    pin.dataset.state = stop.state;
    if (stop.key) pin.dataset.field = stop.key;
    else pin.dataset.stop = index + 1;
    pin.setAttribute("aria-label", stop.key ? stop.name : "Étape " + (index + 1) + " · " + stop.name);
    const name = document.createElement("span");
    name.className = "map-marker-name";
    name.textContent = stop.name;
    name.setAttribute("aria-hidden", "true");
    pin.append(name);
    pin.addEventListener("click", () => onStop(stop.key ? 2 : index));
    markers.append(pin);
    return pin;
  });

  function setMarkers(positions) {
    const width = surface.clientWidth;
    const height = surface.clientHeight;
    const reading = readings.mode;
    markerButtons.forEach((pin, index) => {
      if (!pin) return;
      const point = positions[index];
      const field = pin.dataset.field;
      const local = reading === "buildings" ||
        reading === "relief" || reading === "structures" ||
        (reading === "traffic" && index !== 1 && index !== 2 && field !== "pool") ||
        (reading === "land" && field !== "pool" && field !== "stage") ||
        (reading === "visit" && index >= stops.length && step !== 1 && step !== 2 && !details[inspectTarget.value]?.poolArea);
      pin.hidden = local || !point || point.x < 18 || point.y < 21 || point.x > width - 18 || point.y > height - 23;
      if (!pin.hidden) {
        pin.style.left = point.x + "px";
        pin.style.top = point.y + "px";
      }
    });
  }

  function updatePlanMarkers() {
    if (view !== "plan") return;
    const matrix = planSvg.getScreenCTM();
    if (!matrix) return;
    readings.scale(matrix.a);
    const bounds = surface.getBoundingClientRect();
    const projectPoint = position => {
      const point = new DOMPoint(...position).matrixTransform(matrix);
      return { x: point.x - bounds.left, y: point.y - bounds.top };
    };
    setMarkers(pinSites.map(stop => stop.point ? projectPoint(stop.point) : null));
    featureStatuses?.position(entry => projectPoint(entry.point), surface.clientWidth, surface.clientHeight);
  }

  function setPlan(center, scale) {
    mapScale = clamp(scale, .05, 1.12);
    const width = 460 * mapScale;
    const height = 570 * mapScale;
    mapCenter = [
      clamp(center[0], -230 + width * .30, 230 - width * .30),
      clamp(center[1], -285 + height * .30, 285 - height * .30),
    ];
    planSvg.setAttribute("viewBox", [mapCenter[0] - width / 2, mapCenter[1] - height / 2, width, height].join(" "));
    updatePlanMarkers();
  }

  function movePlan(from, to, scale) {
    const matrix = planSvg.getScreenCTM();
    if (!matrix) return;
    const inverse = matrix.inverse();
    const start = from.matrixTransform(inverse);
    const end = to.matrixTransform(inverse);
    const next = clamp(scale, .05, 1.12);
    const ratio = next / mapScale;
    setPlan([start.x + (mapCenter[0] - end.x) * ratio, start.y + (mapCenter[1] - end.y) * ratio], next);
  }
  planSvg.addEventListener("wheel", event => {
    if (view !== "plan" || !event.deltaY) return;
    event.preventDefault();
    const point = new DOMPoint(event.clientX, event.clientY);
    movePlan(point, point, mapScale * (event.deltaY < 0 ? .87 : 1.15));
  }, { passive: false });

  function planGesture() {
    const [a, b] = planContacts.values();
    if (!b) return { center: a, distance: 1 };
    return {
      center: new DOMPoint((a.x + b.x) / 2, (a.y + b.y) / 2),
      distance: Math.max(1, Math.hypot(a.x - b.x, a.y - b.y)),
    };
  }
  planSvg.addEventListener("pointerdown", event => {
    if (event.button !== 0 || planContacts.size >= 2 || surface.dataset.drawing === "true") return;
    planContacts.set(event.pointerId, new DOMPoint(event.clientX, event.clientY));
    planSvg.setPointerCapture(event.pointerId);
  });
  planSvg.addEventListener("pointermove", event => {
    if (!planContacts.has(event.pointerId)) return;
    const before = planGesture();
    planContacts.set(event.pointerId, new DOMPoint(event.clientX, event.clientY));
    const after = planGesture();
    movePlan(before.center, after.center, mapScale * before.distance / after.distance);
  });
  for (const event of ["pointerup", "pointercancel", "lostpointercapture"]) {
    planSvg.addEventListener(event, e => planContacts.delete(e.pointerId));
  }
  planSvg.addEventListener("keydown", event => {
    if (event.target !== planSvg || event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || surface.dataset.drawing === "true") return;
    const delta = mapScale * (event.shiftKey ? 60 : 20);
    const directions = { ArrowLeft: [-delta, 0], ArrowRight: [delta, 0], ArrowUp: [0, -delta], ArrowDown: [0, delta] };
    if (Object.hasOwn(directions, event.key)) {
      const [x, y] = directions[event.key];
      setPlan([mapCenter[0] + x, mapCenter[1] + y], mapScale);
    } else if (event.key === "+" || event.key === "=") setPlan(mapCenter, mapScale * .8);
    else if (event.key === "-" || event.key === "−") setPlan(mapCenter, mapScale * 1.25);
    else if (event.key === "Home") setPlan([0, 0], 1);
    else return;
    event.preventDefault();
  });

  function setView(next, remember = true) {
    if (remember) preferredView = next;
    if (next !== "plan" && !view3d?.ready) return;
    const previous = view;
    view = next;
    if (next !== "ground") setWalking(false);
    if (next !== "plan") drawing?.abort();
    walkToggle.hidden = next !== "ground";
    groundReadout.hidden = next !== "ground";
    surface.dataset.mode = next === "plan" ? "plan" : "three";
    surface.dataset.perspective = next;
    toggle3d.setAttribute("aria-pressed", (next === "three").toString());
    toggleGround.setAttribute("aria-pressed", (next === "ground").toString());
    byId("view-plan").setAttribute("aria-pressed", (next === "plan").toString());
    byId("stage3d").inert = next === "plan";
    byId("map2d").inert = next !== "plan";
    angleMenu.hidden = next === "plan";
    byId("plan-compass").hidden = next !== "plan";
    buildingsCheck.disabled = structuresCheck.disabled = treesCheck.disabled = next === "plan";
    updateHelp();
    updateInspectionLink();
    if (next !== "plan") view3d?.showReadings(readings.current(), next === "ground");
    if (next === "plan") {
      angleMenu.open = false;
      view3d?.cancel();
      updatePlanMarkers();
    } else {
      const [minimum, maximum] = next === "ground" ? panoramaTilt : orbitTilt;
      angleTilt.min = minimum;
      angleTilt.max = maximum;
      for (const button of angleButtons) {
        const label = button.dataset.direction ?
          (next === "ground" ? "Vers le " : "Côté ") + button.dataset.direction :
          next === "ground" ? "Regarder à l’horizon" : "Vue verticale";
        button.title = label;
        button.setAttribute("aria-label", label);
      }
      if (next !== previous) orient(false);
      view3d.drawSoon();
    }
  }

  function updateHelp() {
    const mapHelp = {
      plan: "Glisser ou utiliser les flèches · zoomer avec deux doigts, la molette ou +/−",
      three: projectActions ? "Glisser pour tourner · cliquer pour examiner" : "Glisser pour tourner",
      ground: walking ? "↑ ↓ ← → ou ZQSD · glisser pour regarder" : "Glisser pour regarder"
        + (projectActions ? " · cliquer pour examiner" : ""),
    };
    byId("map-help").textContent = mapHelp[view];
  }

  function updateInspectionLink(state = readings.current()) {
    const item = state.entry;
    inspectionLink.hidden = view === "plan" || !["building", "structure"].includes(item?.type);
    if (!inspectionLink.hidden) inspectionLink.textContent = "Fiche · " + item.label;
  }

  function focusInspection() {
    const title = byId("reading-inspector").querySelector(".reading-details h3");
    if (!title) return;
    title.tabIndex = -1;
    title.scrollIntoView({ block: "center", behavior: motion.enabled() ? "smooth" : "instant" });
    title.focus({ preventScroll: true });
  }
  inspectionLink.addEventListener("click", focusInspection);

  function setWalking(value) {
    if (walking !== value) view3d?.walking.setEnabled(value);
    walking = value;
    byId("viewer").dataset.walking = String(value);
    statusMarkers.inert = value;
    walkPad.hidden = !value;
    walkToggle.setAttribute("aria-pressed", String(value));
    walkToggle.querySelector("span").textContent = value ? "Arrêter la marche" : "Marcher";
    updateHelp();
  }

  walkToggle.addEventListener("click", () => {
    if (view !== "ground") return;
    setWalking(!walking);
    if (walking) byId("stage3d").querySelector("canvas").focus({ preventScroll: true });
  });
  byId("stage3d").addEventListener("keydown", event => {
    if (!walking || event.key !== "Escape") return;
    event.preventDefault();
    setWalking(false);
    walkToggle.focus({ preventScroll: true });
  });
  for (const button of walkPad.querySelectorAll("button")) {
    const direction = button.dataset.walk;
    button.addEventListener("pointerdown", event => {
      if (event.button !== 0 || !walking) return;
      button.setPointerCapture(event.pointerId);
      view3d.walking.hold(direction, "pointer:" + event.pointerId);
    });
    for (const type of ["pointerup", "pointercancel", "lostpointercapture"]) {
      button.addEventListener(type, event => view3d?.walking.release("pointer:" + event.pointerId));
    }
    button.addEventListener("click", event => { if (!event.detail) view3d?.walkStep(direction); });
  }

  function showAngles({ heading, tilt }, touring) {
    const rounded = Math.round(heading) % 360;
    const direction = directions[Math.round(heading / 45) % directions.length][0];
    angleReading.textContent = direction + " · " + rounded + "°";
    byId("compass-needle").setAttribute("transform", `rotate(${view === "ground" ? -rounded : 180 - rounded} 16 16)`);
    const degree = Math.round(tilt);
    angleTilt.value = degree;
    angleElevation.value = degree + "°";
    angleTilt.setAttribute("aria-valuetext", degree + " degrés");
    angleTour.setAttribute("aria-pressed", String(touring));
    angleTour.disabled = !motion.enabled();
    angleTour.title = motion.enabled() ? "" : "Les directions restent accessibles avec le mouvement réduit";
    angleTour.querySelector("span").textContent = touring ? "Arrêter le tour" : "Tour complet";
    for (const button of angleButtons) {
      const match = button.dataset.heading === undefined ?
        Math.abs(tilt - (view === "ground" ? 0 : orbitTilt[1])) < 2 :
        Math.abs(((Number(button.dataset.heading) - heading + 540) % 360) - 180) < 6;
      button.setAttribute("aria-pressed", String(match));
    }
  }

  function renderOverlays() {
    planBoundary.style.display = boundaryVisible ? "" : "none";
    poolBoundary.style.display = boundaryVisible ? "" : "none";
    const showZones = zoneCheck.checked;
    planZones.forEach((element, index) => {
      element.style.display = showZones && zones[index].phase <= phase ? "" : "none";
    });
    const hasZones = zones.some(zone => zone.phase <= phase);
    zoneCheck.disabled = !hasZones;
    legend.hidden = !hasZones || !showZones;
    legendRows.forEach((item, index) => { item.hidden = zones[index].phase > phase; });
    if (legend.hidden) legend.open = false;
    if (view3d) view3d.showLayers(showZones ? phase : 0, boundaryVisible);
  }

  function orient(animate) {
    if (!view3d || view === "plan") return;
    const stop = readingTarget || details[inspectTarget.value] || stops[step];
    const point = stop.aerialFocus ?? stop.focus ?? stop.point ?? [0, 0];
    if (view === "ground") view3d.lookFromGround(stop.ground || stops[0].ground);
    else view3d.focus(point, stop.eye, animate && motion.enabled());
  }

  function setStop(index, animate = true) {
    step = index;
    inspectTarget.value = "";
    if (readings.mode !== "visit") readings.selectMode("visit");
    const stop = stops[index];
    const point = stop.focus || stop.point || [0, 0];
    markerButtons.forEach((pin, i) => pin?.setAttribute("aria-current", (i === index).toString()));
    setPlan(point, stop.framing);
    orient(animate);
  }

  inspectTarget.addEventListener("change", () => {
    readingTarget = undefined;
    const landmark = details[inspectTarget.value];
    const stop = landmark || stops[step];
    setPlan(stop.focus || stop.point || [0, 0], stop.scale || stop.framing);
    orient(true);
  });

  function changeReading(mode, previous, keepView) {
    inspectTarget.value = "";
    if (previous === "visit") visitView = preferredView;
    if (keepView) return;
    readingTarget = readingFrames[mode];
    if (readingTarget) {
      setView("plan");
      setPlan(readingTarget.point, readingTarget.scale);
    } else {
      const current = stops[step];
      setPlan(current.focus || current.point || [0, 0], current.framing);
      setView(visitView);
    }
  }

  function focusReading(item, perspective, keepView) {
    const [x, z] = item.point;
    const distance = Math.max(19, item.extent * 1.22);
    const curated = details.find(detail => detail.readingId === item.id);
    readingTarget = {
      point: item.point, scale: clamp((item.extent * 2 + 38) / 370, .12, .84),
      eye: curated?.eye || [-distance * 1.15, distance, distance * 1.2],
      ground: item.ground || (item.profile ? { from: item.points[0], toward: item.points[1] } : curated?.ground || {
        from: [clamp(x - distance, -227, 227), clamp(z + distance, -282, 282)], toward: item.point,
      }),
    };
    inspectTarget.value = "";
    setPlan(readingTarget.point, readingTarget.scale);
    if (keepView) return;
    if (perspective && view3d?.ready && view !== perspective) setView(perspective);
    else orient(true);
  }
  angleTilt.addEventListener("input", () => view3d?.turn({ tilt: Number(angleTilt.value) }, false));
  angleTour.addEventListener("click", () => view3d?.tour());
  byId("option-motion").addEventListener("change", () => view3d?.drawSoon());
  matchMedia("(prefers-reduced-motion: reduce)").addEventListener("change", () => view3d?.drawSoon());
  document.addEventListener("visibilitychange", () => { if (document.hidden) view3d?.cancel(); });

  toggle3d.addEventListener("click", () => setView("three"));
  toggleGround.addEventListener("click", () => setView("ground"));
  byId("view-plan").addEventListener("click", () => setView("plan"));
  byId("reset-view").addEventListener("click", () => {
    if (readings.mode !== "visit") {
      readingTarget = readingFrames[readings.mode];
      inspectTarget.value = "";
      setPlan(readingTarget.point, readingTarget.scale);
      if (view === "ground") setView("three");
      else orient(true);
      return;
    }
    const returnToAerial = view === "ground";
    setStop(0, !returnToAerial);
    if (returnToAerial) setView("three");
  });
  byId("zoom-in").addEventListener("click", () => {
    if (view !== "plan") view3d.zoom(.80);
    else setPlan(mapCenter, mapScale * .80);
  });
  byId("zoom-out").addEventListener("click", () => {
    if (view !== "plan") view3d.zoom(1.25);
    else setPlan(mapCenter, mapScale * 1.25);
  });
  function showBoundary(show) {
    boundaryVisible = show;
    boundaryCheck.checked = show;
    boundaryToggle.setAttribute("aria-pressed", show.toString());
    renderOverlays();
  }

  boundaryToggle.addEventListener("click", () => showBoundary(!boundaryVisible));
  boundaryCheck.addEventListener("change", () => showBoundary(boundaryCheck.checked));
  zoneCheck.addEventListener("change", renderOverlays);
  byId("option-markers").addEventListener("change", event => { markers.hidden = !event.currentTarget.checked; });
  byId("option-statuses").addEventListener("change", event => featureStatuses?.setEnabled(event.currentTarget.checked));
  for (const [check, key] of [[buildingsCheck, "Batiments"], [treesCheck, "Arbres"], [structuresCheck, "Structures existantes"]]) {
    check.addEventListener("change", () => view3d?.setLayer(key, check.checked));
  }
  for (const [menu, panel] of [[options, byId("options-panel")], [angleMenu, angleMenu.querySelector(".angle-panel")]]) {
    menu.addEventListener("toggle", () => {
      if (menu.open) motion.lift(panel);
    });
    menu.addEventListener("keydown", event => {
      if (event.key !== "Escape" || !menu.open) return;
      event.preventDefault();
      menu.open = false;
      menu.querySelector("summary").focus();
    });
  }
  document.addEventListener("pointerdown", event => {
    for (const menu of [options, angleMenu]) {
      if (menu.open && !menu.contains(event.target)) menu.open = false;
    }
  });

  function onUnavailable() {
    byId("viewer").dataset.model = "unavailable";
    toggle3d.disabled = true;
    toggleGround.disabled = true;
    readings.set3dAvailable(false);
    setView("plan", false);
    status.hidden = false;
    status.textContent = "La vue 3D est indisponible. Explorez le plan interactif.";
  }

  toggle3d.disabled = true;
  toggleGround.disabled = true;
  try {
    view3d = create3d(survey, phases, pinSites, zones, mapReadings, surface, setMarkers, featureStatuses, showAngles,
      () => view !== "plan", onUnavailable, motion.enabled,
      projectActions ? item => readings.inspectItem(item) : undefined, dressModel);
    renderOverlays();
    status.hidden = false;
    status.textContent = "Chargement de la maquette 3D…";
    view3d.load().then(() => {
      toggle3d.disabled = false;
      toggleGround.disabled = false;
      readings.set3dAvailable(true);
      status.hidden = true;
      view3d.updateProject(projectRecords, phase);
      if (featureStatuses) view3d.updateStatuses(featureStatuses.entries);
      setView(preferredView, false);
    }).catch(onUnavailable);
  } catch {
    onUnavailable();
  }
  new ResizeObserver(() => {
    if (view3d) view3d.resize();
    updatePlanMarkers();
  }).observe(surface);
  setStop(initialStop, false);
  return {
    setStop,
    navigationState() {
      return { perspective: view, reading: readings.mode, ready: Boolean(view3d?.ready && !toggle3d.disabled), walking };
    },
    openView(action) {
      if ((action === "walk" || action === "ground") && view3d?.ready && !toggleGround.disabled) {
        setView("ground");
        const shouldWalk = action === "walk";
        setWalking(shouldWalk);
        return shouldWalk ? byId("stage3d").querySelector("canvas") : toggleGround;
      }
      if (action === "three" && view3d?.ready && !toggle3d.disabled) {
        setView("three");
        return toggle3d;
      }
      setView("plan");
      return byId("view-plan");
    },
    openReading(name) {
      readings.selectMode(name);
      return byId("map-readings").querySelector('[data-reading-mode="' + name + '"]');
    },
    setPhase(index) {
      phase = index;
      byId("viewer").dataset.phase = index;
      renderOverlays();
    },
    startDrawing(shape) {
      setView("plan");
      drawing.start(shape);
    },
    cancelDrawing() { drawing.stop(); },
    updateProject(records) {
      projectRecords = records.filter(record => !featureStatuses.hasTarget(record));
      drawing.update(projectRecords);
      view3d?.updateProject(projectRecords, phase);
      featureStatuses.update(records, phase);
    },
    focusRecord(record) {
      if (record.target) {
        const items = record.target.type === "building" ? mapReadings.buildings : mapReadings.structures;
        const item = items.find(item => item.id === record.target.id);
        if (item) {
          readings.inspectItem(item, false);
          const title = byId("reading-inspector").querySelector(".reading-details h3");
          title.tabIndex = -1;
          return title;
        }
      }
      readingTarget = undefined;
      const center = record.points.reduce(([x,z], [east,south]) => [x + east, z + south], [0,0])
        .map(value => value / record.points.length);
      const extent = record.radius || Math.max(...record.points.map(([x,z]) => Math.hypot(x - center[0], z - center[1])));
      setPlan(center, clamp((extent * 2 + 28) / 460, .08, .95));
      if (view === "three") {
        const distance = Math.max(19, extent * 1.15);
        view3d.focus(center, [-distance, distance * .85, distance * 1.15], motion.enabled());
      } else if (view === "ground") {
        const from = [clamp(center[0] - extent - 4, -228, 228), clamp(center[1] + extent + 6, -283, 283)];
        view3d.lookFromGround({ from, toward: center });
      }
    },
  };
}

function lineGeometry(poly, heightOffset, ground) {
  const closed = [...poly, poly[0]];
  const points = [];
  for (let i = 1; i < closed.length; i++) {
    const [x0, z0] = closed[i - 1];
    const [x1, z1] = closed[i];
    const length = Math.hypot(x1 - x0, z1 - z0);
    const divisions = Math.max(1, Math.ceil(length / 3));
    for (let j = 0; j < divisions; j++) {
      const x = THREE.MathUtils.lerp(x0, x1, j / divisions);
      const z = THREE.MathUtils.lerp(z0, z1, j / divisions);
      points.push(new THREE.Vector3(x, ground(x, z) + heightOffset, z));
    }
  }
  return new THREE.BufferGeometry().setFromPoints([...points, points[0]]);
}

function zoneMesh(zone, color, ground) {
  const group = new THREE.Group();
  const contour = zone.polygon.map(([x, z]) => new THREE.Vector2(x, z));
  const indexed = THREE.ShapeUtils.triangulateShape(contour, []);
  const level = zone.height || 0;
  if (!zone.outline) {
    const points = [];
    const vertex = (v, lift) => new THREE.Vector3(v.x, ground(v.x, v.y) + lift, v.y);
    const triangle = (a, b, c) => {
      if (Math.max(a.distanceTo(b), b.distanceTo(c), c.distanceTo(a)) <= 6) {
        points.push(vertex(a, level + .46), vertex(b, level + .46), vertex(c, level + .46));
        return;
      }
      const ab = a.clone().lerp(b, .5);
      const bc = b.clone().lerp(c, .5);
      const ca = c.clone().lerp(a, .5);
      triangle(a, ab, ca);
      triangle(ab, b, bc);
      triangle(ca, bc, c);
      triangle(ab, bc, ca);
    };
    for (const [a, b, c] of indexed) triangle(contour[a], contour[b], contour[c]);
    if (level) {
      for (let i = 0; i < contour.length; i++) {
        const a = contour[i], b = contour[(i + 1) % contour.length];
        const p = vertex(a, .44), q = vertex(b, .44), r = vertex(b, level + .46), s = vertex(a, level + .46);
        points.push(p, q, r, p, r, s);
      }
    }
    const geo = new THREE.BufferGeometry().setFromPoints(points);
    const fill = new THREE.MeshBasicMaterial({
      color, transparent: !level, opacity: level ? 1 : .40, side: THREE.DoubleSide,
      depthWrite: Boolean(level), polygonOffset: true, polygonOffsetFactor: -2,
    });
    group.add(new THREE.Mesh(geo, fill));
  }
  group.add(new THREE.Line(lineGeometry(zone.polygon, level + .6, ground), new THREE.LineBasicMaterial({ color })));
  return group;
}

function create3d(survey, phases, stops, zones, readings, surface, setMarkers, featureStatuses, showAngles, isActive, onUnavailable, allowMotion, onInspect, dressModel) {
  const target = byId("stage3d");
  const ground = (x, z) => heightAtGrid(survey.grid, x, z);
  const groundReadout = byId("ground-readout");
  const altitudeText = groundReadout.querySelector("[data-ground-altitude]");
  const slopeText = groundReadout.querySelector("[data-ground-slope]");
  const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: "low-power" });
  renderer.setClearColor(0xd8e4d8);
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.6));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.13;
  renderer.domElement.addEventListener("webglcontextlost", onUnavailable);
  target.append(renderer.domElement);
  const scene = new THREE.Scene();
  const { x, north } = survey.grid;
  const terrain = { height: ground, contains: (east, z) => east >= x[0] && east <= x.at(-1) && -z >= north[0] && -z <= north.at(-1) };
  const lighting = siteLighting(scene, renderer, terrain);
  const cadastre = new THREE.Line(lineGeometry(survey.parcel, 1, ground), new THREE.LineDashedMaterial({
    color: 0x2a713f, dashSize: 4, gapSize: 2.5,
  }));
  const poolCadastre = new THREE.Line(lineGeometry(survey.poolParcel, .42, ground), new THREE.LineDashedMaterial({
    color: 0x4a8594, dashSize: 2.3, gapSize: 1.8,
  }));
  cadastre.computeLineDistances();
  poolCadastre.computeLineDistances();
  const options = zones.map(zone => zoneMesh(zone, phases[zone.phase].color, ground));
  scene.add(terrainSkirt(survey.grid), cadastre, poolCadastre, ...options);
  const setReadingLayers = createReadingOverlays(scene, readings, ground);
  const setStatusOutlines = createStatusOutlines(scene, ground);
  const surfaceStudies = createSurfaceStudies(readings.structures, survey.structurePatches, ground);
  scene.add(surfaceStudies);
  let animation = 0;
  let ready = false;
  let model;
  let vegetation;
  let project;
  let buildingCollision;
  let fenceCollision;
  let structureReading = false;
  const layers = new Map();
  let statusEntries = [];
  let statusLocations = new Map();
  const statusProjection = new THREE.Vector3();
  const rig = createCameraRig(renderer.domElement, surface, terrain, drawSoon, allowMotion);
  const camera = rig.camera;
  const setInspectionTargets = createScenePicker(renderer.domElement, camera, readings,
    () => Boolean(onInspect) && ready && isActive() && byId("viewer").dataset.walking !== "true", onInspect);

  function drawSoon() {
    if (!animation && isActive()) animation = requestAnimationFrame(draw);
  }

  function draw(now) {
    animation = 0;
    if (!isActive()) return;
    const moving = rig.tick(now);
    const changed = vegetation?.update(camera);
    if (changed) project?.syncTargets();
    lighting.update(camera, changed);
    renderer.render(scene, camera);
    const projectPoint = p => {
      const v = p.project(camera);
      if (v.z < -1 || v.z > 1) return null;
      return { x: (v.x + 1) * surface.clientWidth / 2, y: (1 - v.y) * surface.clientHeight / 2 };
    };
    setMarkers(stops.map(stop => stop.point ?
      projectPoint(new THREE.Vector3(stop.point[0], ground(...stop.point) + 2.5, stop.point[1])) : null));
    featureStatuses?.position(entry => {
      const anchor = statusLocations.get(entry);
      return anchor ? projectPoint(statusProjection.copy(anchor)) : null;
    }, surface.clientWidth, surface.clientHeight);
    const angles = rig.getAngles();
    showAngles(angles, rig.touring);
    if (!groundReadout.hidden) {
      const { x, z } = camera.position;
      const report = facingGrade(ground, x, z, angles.heading);
      if (altitudeText.textContent !== report.altitude) altitudeText.textContent = report.altitude;
      if (slopeText.textContent !== report.slope) slopeText.textContent = report.slope;
    }
    if (moving) drawSoon();
  }

  function resize() {
    if (!surface.clientWidth || !surface.clientHeight) return;
    rig.resize();
    renderer.setSize(surface.clientWidth, surface.clientHeight, false);
    drawSoon();
  }

  function focus(point, offset, animate) {
    lighting.groundView(false);
    rig.focus(point, offset, animate);
  }

  function lookFromGround({ from, toward }) {
    lighting.groundView(true);
    rig.lookFromGround({ from, toward });
  }

  function showLayers(phaseIndex, showParcel) {
    cadastre.visible = showParcel;
    poolCadastre.visible = showParcel;
    options.forEach((item, index) => { item.visible = zones[index].phase <= phaseIndex; });
    drawSoon();
  }

  function showReadings(state, groundView) {
    setReadingLayers(state, groundView);
    structureReading = state.mode === "structures" && ["all", "volume-study"].includes(state.structureFilter);
    surfaceStudies.visible = structureReading && layers.get("Structures existantes") !== false;
    drawSoon();
  }

  function setLayer(name, visible) {
    layers.set(name, visible);
    const object = model?.getObjectByName(name);
    if (object) object.visible = visible;
    if (name === "Structures existantes") surfaceStudies.visible = structureReading && visible;
    if (name === "Batiments" || name === "Structures existantes") updateStatuses(statusEntries);
    lighting.invalidate();
    drawSoon();
  }

  function updateStatuses(entries) {
    statusEntries = entries;
    const visible = entries.filter(({ item }) => {
      const layer = item.type === "building" ? "Batiments" : "Structures existantes";
      return layers.get(layer) !== false && !project?.isCleared(...item.point);
    });
    statusLocations = new Map(visible.map(entry => {
      const [x, z] = entry.point;
      return [entry, new THREE.Vector3(x, statusAltitude(entry.item, entry.point, ground), z)];
    }));
    setStatusOutlines(visible);
    drawSoon();
  }

  function updateProject(records, version) {
    if (!project) return;
    project.update(records, version);
    const added = project.solids ? walkingCollision([project.solids]) : () => false;
    rig.walking.setCollision((east, z, floor, lastEast, lastZ) =>
      (!project.isCleared(east, z) && buildingCollision(east, z, floor, lastEast, lastZ)) ||
      fenceCollision(east, z, floor, lastEast, lastZ) ||
      added(east, z, floor, lastEast, lastZ));
    lighting.invalidate();
    drawSoon();
  }

  async function load() {
    const loader = new GLTFLoader();
    async function readScene(id) {
      const source = byId(id).textContent.trim();
      const bytes = Uint8Array.fromBase64 ? Uint8Array.fromBase64(source) : Uint8Array.from(atob(source), character => character.charCodeAt(0));
      return (await loader.parseAsync(bytes.buffer, "")).scene;
    }

    const [site, sand, gallery] = await Promise.all([
      readScene("site-geometry"),
      loadSandMaps(survey.sand, renderer, survey.grid),
      readScene("gallery-geometry").catch(error => {
        console.warn("Détail de la galerie indisponible.", error);
        return null;
      }),
    ]);
    model = site;
    const buildings = model.getObjectByName("Batiments");
    const trees = model.getObjectByName("Arbres");
    const fences = model.getObjectByName("Clotures");
    for (const root of model.children) {
      root.traverse(object => {
        if (!object.isMesh) return;
        object.receiveShadow = true;
        object.castShadow = root === buildings || root === trees || root === fences;
      });
    }
    refineBuildings(buildings, ground);
    detailMaterials(model, renderer, survey.grid, sand);
    accentuateTerrainRelief(model, survey.grid);
    detailBuildings(buildings, renderer);
    dressModel?.(model);
    if (gallery) {
      gallery.traverse(object => {
        if (!object.isMesh) return;
        object.castShadow = true;
        object.receiveShadow = true;
      });
      model.add(gallery);
    }
    vegetation = createDetailedVegetation(trees, renderer, ground, survey.crowns);
    const structures = createPhysicalStructures(ground);
    model.add(structures);
    scene.add(model);
    buildingCollision = walkingCollision([buildings]);
    const galleryRailings = gallery?.children.filter(object => object.name.startsWith("Garde-corps")) ?? [];
    fenceCollision = walkingCollision([fences, ...galleryRailings]);
    project = createProjectOverlay(scene, ground, [buildings, trees, structures, surfaceStudies]);
    setInspectionTargets([
      [buildings, "building"], [structures, "pool"], [surfaceStudies, "study"], [trees, "tree"],
      [model.getObjectByName("Terrain"), "fixed"], [fences, "fixed"], [project.solids, "fixed"],
    ], project.isCleared);
    for (const [name, visible] of layers) setLayer(name, visible);
    ready = true;
    byId("viewer").dataset.model = "ready";
  }

  resize();
  return {
    load, resize, focus, lookFromGround, drawSoon, showLayers, showReadings, setLayer,
    updateProject, updateStatuses, walking: rig.walking, walkStep: rig.walkStep,
    turn: rig.turn, zoom: rig.zoom, tour: rig.tour, cancel: rig.cancel,
    get ready() { return ready; },
  };
}
