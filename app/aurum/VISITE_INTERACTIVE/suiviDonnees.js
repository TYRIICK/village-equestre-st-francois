export const statusLabels = Object.freeze({
  todo: "À faire", doing: "En cours", approved: "Validé", done: "Terminé",
});
export const statusColors = Object.freeze({
  todo: "#bf751f", doing: "#267caf", approved: "#865bb8", done: "#338652",
});
export const terrainVersions = [
  { name: "Terrain actuel", detail: "État de référence" },
  { name: "Premiers travaux", detail: "Premières implantations" },
  { name: "Travaux suivants", detail: "Deuxième étape" },
  { name: "Évolutions futures", detail: "Troisième étape" },
];
export const kindLabels = Object.freeze({
  note: "Repère", work: "Aménagement", activity: "Activité", remove: "Retrait",
});
export const targetLabels = Object.freeze({ building: "Bâtiment", structure: "Structure" });
export const followupNoteLimit = 2400;

const FORMAT = "village-equestre.suivi";
const SCHEMA_VERSION = 1;
const STORAGE_KEY = `${FORMAT}.v${SCHEMA_VERSION}`;
const X_LIMIT = 230;
const Z_LIMIT = 285;
const MAX_POINTS = 128;
const MAX_RECORDS = 500;
const MAX_TEXT_SIZE = 2000000;
const SHAPES = new Set(["point", "cross", "circle", "polygon", "line"]);
const EPSILON = 1e-8;

const isObject = value => value !== null && typeof value === "object" && !Array.isArray(value);
const hasLabel = (labels, key) => typeof key === "string" && Object.prototype.hasOwnProperty.call(labels, key);
const samePoint = (a, b) => a[0] === b[0] && a[1] === b[1];
const copyRecord = record => ({
  ...record, points: record.points.map(([x, z]) => [x, z]),
  ...(record.target && { target: { ...record.target } }),
});

function polygonArea(points) {
  let twiceArea = 0;
  for (let i = 0; i < points.length; i++) {
    const [x, z] = points[i];
    const [nextX, nextZ] = points[(i + 1) % points.length];
    twiceArea += x * nextZ - z * nextX;
  }
  return Math.abs(twiceArea) / 2;
}

function orientation(a, b, c) {
  const determinant = (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]);
  return Math.abs(determinant) <= EPSILON ? 0 : Math.sign(determinant);
}

function between(point, a, b) {
  return point.every((value, i) => value >= Math.min(a[i], b[i]) - EPSILON &&
    value <= Math.max(a[i], b[i]) + EPSILON);
}

function intersects(a, b, c, d) {
  const ac = orientation(a, b, c);
  const ad = orientation(a, b, d);
  const ca = orientation(c, d, a);
  const cb = orientation(c, d, b);
  return (ac * ad < 0 && ca * cb < 0) ||
    (ac === 0 && between(c, a, b)) || (ad === 0 && between(d, a, b)) ||
    (ca === 0 && between(a, c, d)) || (cb === 0 && between(b, c, d));
}

function validatePolygon(points) {
  const length = points.length;
  for (let i = 0; i < length - 2; i++) {
    for (let j = i + 2; j < length; j++) {
      if (i === 0 && j === length - 1) continue;
      if (intersects(points[i], points[i + 1], points[j], points[(j + 1) % length])) {
        throw new Error("Les côtés du polygone se croisent ou se touchent.");
      }
    }
  }
  if (polygonArea(points) <= EPSILON) throw new Error("Le polygone doit délimiter une surface.");
}

function geometryOf(record) {
  const { shape, points: input, radius } = record;
  if (!SHAPES.has(shape)) throw new Error("La forme de l’annotation est inconnue.");
  if (!Array.isArray(input) || input.length === 0 || input.length > MAX_POINTS) {
    throw new Error(`La forme doit contenir de 1 à ${MAX_POINTS} points.`);
  }
  const points = [];
  for (const point of input) {
    if (!Array.isArray(point) || point.length !== 2 ||
        !Number.isFinite(point[0]) || !Number.isFinite(point[1]) ||
        Math.abs(point[0]) > X_LIMIT || Math.abs(point[1]) > Z_LIMIT) {
      throw new Error("Chaque point doit rester sur le terrain de 460 × 570 m.");
    }
    if (!points.length || !samePoint(point, points[points.length - 1])) points.push([...point]);
  }
  if (shape === "polygon") {
    if (points.length > 1 && samePoint(points[0], points[points.length - 1])) points.pop();
    if (points.length < 3) throw new Error("Le polygone doit comporter au moins trois sommets.");
    validatePolygon(points);
  } else if (shape === "line") {
    if (points.length < 2) throw new Error("La ligne doit comporter au moins deux points distincts.");
  } else if (input.length !== 1) {
    throw new Error("Cette forme se place à partir d’un seul point.");
  }
  if (shape === "circle") {
    const [x, z] = points[0];
    const limit = Math.min(X_LIMIT - Math.abs(x), Z_LIMIT - Math.abs(z));
    if (!Number.isFinite(radius) || radius <= 0 || radius > limit) {
      throw new Error("Le cercle doit avoir un rayon positif et rester entièrement sur le terrain.");
    }
    return { shape, points, radius };
  }
  return { shape, points };
}

function textValue(value, label, maximum) {
  if (typeof value !== "string" || value.length > maximum) {
    throw new Error(`${label} doit contenir au maximum ${maximum} caractères.`);
  }
  return value.trim();
}

function versionOf(value) {
  const version = typeof value === "string" && /^[0-3]$/.test(value) ? Number(value) : value;
  if (!Number.isInteger(version) || version < 0 || version > 3) {
    throw new Error("La version doit être comprise entre V0 et V3.");
  }
  return version;
}

function targetOf(value) {
  if (!isObject(value) || !hasLabel(targetLabels, value.type) ||
      typeof value.id !== "string" || !/^[a-z0-9][a-z0-9_.-]{0,71}$/i.test(value.id)) {
    throw new Error("L’élément associé à la fiche est inconnu.");
  }
  return { type: value.type, id: value.id };
}

const targetKey = target => `${target.type}:${target.id}`;
const targetVersionId = (target, version) => `fiche:${targetKey(target)}:v${version}`;

function targetAnchor(points) {
  const [point] = Array.isArray(points) ? points : [];
  if (points?.length !== 1 || !Array.isArray(point) || point.length !== 2 || !point.every(Number.isFinite)) return points;
  const [x, z] = point;
  // Le centre d’une emprise coupée peut tomber au-delà du bord du modèle.
  return [[Math.max(-X_LIMIT, Math.min(X_LIMIT, x)), Math.max(-Z_LIMIT, Math.min(Z_LIMIT, z))]];
}

function normalize(record, requireId = false) {
  if (!isObject(record)) throw new Error("Une annotation est mal formée.");
  const { id, status = "todo", kind = "note", height = 0, notes = "", title = "" } = record;
  if ((requireId || id !== undefined) &&
      (typeof id !== "string" || !/^[a-z0-9][a-z0-9_.:-]{0,95}$/i.test(id))) {
    throw new Error("L’identifiant de l’annotation est invalide.");
  }
  if (!hasLabel(statusLabels, status)) throw new Error("Le statut de l’annotation est inconnu.");
  if (!hasLabel(kindLabels, kind)) throw new Error("Le type de l’annotation est inconnu.");
  if (!Number.isFinite(height) || height < 0 || height > 30) {
    throw new Error("La hauteur doit être comprise entre 0 et 30 m.");
  }
  const result = {
    id,
    ...geometryOf(record),
    title: textValue(title, "Le titre", 120) || kindLabels[kind],
    status,
    version: versionOf(record.version ?? 0),
    kind,
    height,
    notes: textValue(notes, "La note", followupNoteLimit),
  };
  if (record.target !== undefined) {
    result.target = targetOf(record.target);
    if (kind !== "note" || result.shape !== "point" || height !== 0 ||
        result.id !== targetVersionId(result.target, result.version)) {
      throw new Error("La fiche associée au site doit être un repère ponctuel de sa version.");
    }
  }
  return result;
}

function encode(records) {
  if (records.size > MAX_RECORDS) throw new Error(`Le suivi est limité à ${MAX_RECORDS} annotations.`);
  const text = JSON.stringify({
    format: FORMAT,
    schemaVersion: SCHEMA_VERSION,
    records: Array.from(records.values()),
  }, null, 2);
  if (text.length > MAX_TEXT_SIZE) throw new Error("Le document de suivi est trop volumineux.");
  return text;
}

function decode(text) {
  if (typeof text !== "string" || text.length > MAX_TEXT_SIZE) {
    throw new Error("Le fichier de suivi est absent ou trop volumineux.");
  }
  let data;
  try {
    data = JSON.parse(text);
  } catch {
    throw new Error("Le fichier de suivi contient un JSON invalide.");
  }
  if (!isObject(data) || data.format !== FORMAT || data.schemaVersion !== SCHEMA_VERSION ||
      !Array.isArray(data.records) || data.records.length > MAX_RECORDS) {
    throw new Error("Le format ou la version du fichier de suivi est incompatible.");
  }
  const records = new Map();
  for (const value of data.records) {
    const record = normalize(value, true);
    if (records.has(record.id)) throw new Error("Le fichier contient plusieurs annotations de même identifiant.");
    records.set(record.id, record);
  }
  return records;
}

function newId(records) {
  let id;
  do {
    id = globalThis.crypto?.randomUUID?.() ??
      `annotation-${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
  } while (records.has(id));
  return id;
}

export function visibleRecords(records, version) {
  const limit = versionOf(version);
  const matching = records.filter(record => record.version <= limit);
  const latest = new Map();
  for (const record of matching) {
    if (!record.target) continue;
    const key = targetKey(record.target);
    if (!latest.has(key) || latest.get(key).version < record.version) latest.set(key, record);
  }
  return matching.filter(record => !record.target || latest.get(targetKey(record.target)) === record);
}

export function recordForTarget(records, target, version) {
  let latest;
  for (const record of records) {
    if (record.target?.type !== target.type || record.target.id !== target.id || record.version > version) continue;
    if (!latest || record.version > latest.version) latest = record;
  }
  return latest;
}

export function areaFor(record) {
  if (record?.shape !== "polygon" && record?.shape !== "circle") return null;
  try {
    const geometry = geometryOf(record);
    return geometry.shape === "circle" ? Math.PI * geometry.radius ** 2 : polygonArea(geometry.points);
  } catch {
    return null;
  }
}

export function createProjectStore({ key = STORAGE_KEY, seed = [] } = {}) {
  const host = typeof window === "undefined" ? globalThis : window;
  const listeners = new Set();
  let storage = null;
  let storedText = null;
  let records = new Map();
  let canonical = encode(records);

  function snapshot() {
    return Array.from(records.values(), copyRecord);
  }

  function notify() {
    for (const listener of listeners) {
      try {
        listener(snapshot());
      } catch (error) {
        console.error("Erreur pendant l’actualisation du suivi.", error);
      }
    }
  }

  function refresh() {
    if (!storage) return;
    try {
      const text = storage.getItem(key);
      if (text === storedText) return;
      const next = text === null ? new Map() : decode(text);
      const encoded = encode(next);
      storedText = text;
      if (encoded === canonical) return;
      canonical = encoded;
      records = next;
    } catch {
      storage = null;
    }
    notify();
  }

  function commit(next) {
    const encoded = encode(next);
    if (encoded === canonical) return;
    if (storage) {
      try {
        storage.setItem(key, encoded);
        storedText = encoded;
      } catch {
        storage = null;
      }
    }
    canonical = encoded;
    records = next;
    notify();
  }

  function saveRecord(record) {
    record.id ??= newId(records);
    checkLink(records, record);
    const next = new Map(records);
    next.set(record.id, record);
    commit(next);
    return copyRecord(record);
  }

  try {
    storage = host.localStorage ?? null;
    refresh();
  } catch {
    storage = null;
  }
  if (storedText === null && seed.length) {
    const initial = new Map(seed.map(value => {
      const record = normalize(value, true);
      return [record.id, record];
    }));
    commit(initial);
  }
  host.addEventListener?.("storage", event => {
    if (event.key === key || event.key === null) refresh();
  });

  return {
    get persistent() { return storage !== null; },
    getAll() {
      refresh();
      return snapshot();
    },
    save(value) {
      const record = normalize(value);
      refresh();
      return saveRecord(record);
    },
    saveForTarget({ target: input, title, points }, version, { status, notes }) {
      const target = targetOf(input);
      const activeVersion = versionOf(version);
      const id = targetVersionId(target, activeVersion);
      refresh();
      const prior = recordForTarget(records.values(), target, activeVersion);
      return saveRecord(normalize({
        id, target, title, points: targetAnchor(points), shape: "point", kind: "note", version: activeVersion,
        status: status ?? prior?.status, notes: notes ?? prior?.notes,
      }));
    },
    remove(id) {
      refresh();
      const next = new Map(records);
      if (!next.delete(id)) return false;
      commit(next);
      return true;
    },
    subscribe(listener) {
      if (typeof listener !== "function") throw new TypeError("Une fonction de suivi est attendue.");
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    exportProject() {
      refresh();
      return canonical;
    },
    importProject(text) {
      const imported = decode(text);
      refresh();
      const next = new Map(records);
      for (const [id, record] of imported) {
        checkLink(next, record);
        next.set(id, record);
      }
      commit(next);
      return imported.size;
    },
  };
}

function checkLink(records, record) {
  const prior = records.get(record.id);
  if (prior && Boolean(prior.target) !== Boolean(record.target)) {
    throw new Error("Un repère et une fiche utilisent le même identifiant.");
  }
}
