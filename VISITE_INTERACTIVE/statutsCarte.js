import { Group } from "three";
import { featureShape } from "./lectureCarte.js";
import { band } from "./lecture3D.js";
import { statusColors, statusLabels } from "./suiviDonnees.js";

const svgNS = "http://www.w3.org/2000/svg";
const targetKey = ({ type, id }) => `${type}:${id}`;
const statusNames = Object.keys(statusLabels);

function badgePoint(item) {
  // Le milieu de l’emprise d’un tracé courbe peut tomber loin du tracé lui-même.
  return item.geometry === "polyline" ? item.points[Math.floor(item.points.length / 2)] : item.point;
}

export function createMapStatuses(plan, markers, filterBar, versionLabel, summary, readings, onChange, onInspect) {
  const targets = new Map([...readings.buildings, ...readings.structures].map(item => [targetKey(item), item]));
  const layer = document.createElementNS(svgNS, "g");
  layer.classList.add("map-status-shapes");
  layer.setAttribute("aria-hidden", "true");
  plan.append(layer);
  const elements = new WeakMap();
  let version = 0;
  let filter = "all";
  let enabled = true;
  let records = [];
  let entries = [];

  const filters = ["all", ...statusNames].map(key => {
    const button = document.createElement("button");
    const total = document.createElement("small");
    button.type = "button";
    button.dataset.statusFilter = key;
    if (key !== "all") button.dataset.status = key;
    button.append(key === "all" ? "Tous" : statusLabels[key], total);
    button.addEventListener("click", () => {
      filter = key;
      refresh();
    });
    filterBar.append(button);
    return { key, button, total };
  });

  function displayFor(item) {
    if (elements.has(item)) return elements.get(item);
    const shape = featureShape(item);
    shape.classList.add("map-status-shape");
    shape.dataset.feature = item.id;
    const title = document.createElementNS(svgNS, "title");
    shape.append(title);
    shape.addEventListener("pointerdown", event => event.stopPropagation());
    shape.addEventListener("click", () => onInspect(item));

    const badge = document.createElement("button");
    badge.type = "button";
    badge.className = "map-status-badge";
    badge.dataset.feature = item.id;
    badge.hidden = true;
    badge.addEventListener("click", event => onInspect(item, event.detail === 0));
    const display = { item, point: badgePoint(item), shape, title, badge };
    elements.set(item, display);
    return display;
  }

  function refresh() {
    const counts = Object.fromEntries(statusNames.map(status => [status, 0]));
    entries = [];
    for (const { item, record } of records) {
      counts[record.status] += 1;
      if (!enabled || (filter !== "all" && filter !== record.status)) continue;
      const display = displayFor(item);
      const label = statusLabels[record.status];
      const description = `${item.label} · ${label} · Fiche V${record.version}`;
      display.shape.dataset.status = display.badge.dataset.status = record.status;
      display.title.textContent = display.badge.title = description;
      display.badge.setAttribute("aria-label", `Ouvrir la fiche · ${description}`);
      display.badge.textContent = label;
      entries.push({ ...display, status: record.status });
    }
    layer.replaceChildren(...entries.map(entry => entry.shape));
    const activeBadges = new Set(entries.map(entry => entry.badge));
    for (const badge of [...markers.children]) {
      if (!activeBadges.has(badge)) {
        if (badge === document.activeElement) filters.find(item => item.key === filter).button.focus();
        badge.remove();
      }
    }
    for (const { badge } of entries) if (!badge.parentNode) markers.append(badge);
    for (const { key, button, total } of filters) {
      const count = key === "all" ? records.length : counts[key];
      button.setAttribute("aria-pressed", String(key === filter));
      button.disabled = !enabled;
      total.textContent = String(count);
    }
    versionLabel.textContent = `V${version}`;
    const shown = entries.length;
    summary.textContent = !enabled ? "Statuts masqués" :
      !records.length ? "Aucune fiche suivie" :
      !shown ? "Aucune fiche à ce statut" : `${shown} fiche${shown > 1 ? "s" : ""} sur la carte`;
    onChange(entries);
  }

  return {
    hasTarget: record => Boolean(record.target && targets.has(targetKey(record.target))),
    update(effectiveRecords, activeVersion) {
      version = activeVersion;
      records = effectiveRecords.flatMap(record => {
        const item = record.target && targets.get(targetKey(record.target));
        return item ? [{ item, record }] : [];
      });
      refresh();
    },
    setEnabled(value) {
      enabled = value;
      refresh();
    },
    get entries() { return entries; },
    position(projected, width, height) {
      const placed = [];
      for (const entry of entries) {
        const point = projected(entry);
        const visible = point && point.x >= 40 && point.x <= width - 40 &&
          point.y >= 88 && point.y <= height - 23;
        const free = visible && !placed.some(other => Math.abs(other.x - point.x) < 70 && Math.abs(other.y - point.y) < 25);
        entry.badge.hidden = !free;
        if (!free) continue;
        entry.badge.style.left = `${Math.round(point.x)}px`;
        entry.badge.style.top = `${Math.round(point.y)}px`;
        placed.push(point);
      }
    },
  };
}

export function statusAltitude(item, [x, z], ground) {
  if (Number.isFinite(item.roofAltitude)) return item.roofAltitude + .65;
  const height = item.type === "building" ? item.height || 2.5 :
    item.treatment === "volume-study" ? item.lidar?.mnhP90M || 1 : .3;
  return ground(x, z) + height + .8;
}

function outlines(item) {
  if (item.type === "building") return item.polygons.flatMap(polygon => polygon.map(ring => [...ring, ring[0]]));
  if (item.geometry === "polygon") return [[...item.points, item.points[0]]];
  if (item.geometry === "polyline") return [item.points];
  const [x, z] = item.point;
  const circle = Array.from({ length: 20 }, (_, i) => {
    const angle = i * Math.PI / 10;
    return [x + 2.4 * Math.cos(angle), z + 2.4 * Math.sin(angle)];
  });
  return [[...circle, circle[0]]];
}

export function createStatusOutlines(scene, ground) {
  const group = new Group();
  group.name = "Statuts des bâtiments et structures";
  scene.add(group);
  const saved = new WeakMap();
  return entries => {
    group.clear();
    for (const { item, status } of entries) {
      const color = statusColors[status];
      if (!saved.has(item)) {
        const width = item.geometry === "polyline" ? 1.15 : .85;
        saved.set(item, outlines(item).map(points => band(points, width, .48, ground, color, .96, 17)));
      }
      for (const mesh of saved.get(item)) {
        mesh.material.color.set(color);
        group.add(mesh);
      }
    }
  };
}
