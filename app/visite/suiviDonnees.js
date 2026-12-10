// Adaptation du suivi AURUM (f57770e, VISITE_INTERACTIVE/suiviDonnees.js).
export const statusLabels = Object.freeze({
  todo: "À faire", doing: "En cours", approved: "Validé", done: "Terminé",
});
export const placeLabels = Object.freeze({ prairie: "Prairie", carriere: "Carrière", abri: "Abri" });
export const followupNoteLimit = 2400;
const FORMAT = "karukera.visite-fictive.suivi";
const SCHEMA_VERSION = 1;
const MAX_RECORDS = 12;
export const maxFileSize = 256 * 1024;
const keyOf = (place, version) => `${place}:v${version}`;

function normalize(record) {
  if (!record || typeof record !== "object" || Array.isArray(record)) {
    throw new Error("Une fiche est mal formée.");
  }
  const { place, version, status, notes } = record;
  if (typeof place !== "string" || !Object.hasOwn(placeLabels, place)) {
    throw new Error("Lieu de démonstration inconnu.");
  }
  if (!Number.isInteger(version) || version < 0 || version > 3) {
    throw new Error("La version doit être comprise entre V0 et V3.");
  }
  if (typeof status !== "string" || !Object.hasOwn(statusLabels, status)) {
    throw new Error("Le statut de la fiche est inconnu.");
  }
  if (typeof notes !== "string" || notes.length > followupNoteLimit) {
    throw new Error(`La note est limitée à ${followupNoteLimit} caractères.`);
  }
  return { place, version, status, notes: notes.trim() };
}

function encode(records) {
  return JSON.stringify({
    format: FORMAT,
    schemaVersion: SCHEMA_VERSION,
    records: Array.from(records.values()),
  }, null, 2);
}

function decode(text) {
  if (typeof text !== "string" || text.length > maxFileSize) {
    throw new Error("Le fichier de suivi est absent ou trop volumineux.");
  }
  let data;
  try {
    data = JSON.parse(text);
  } catch {
    throw new Error("Le fichier doit contenir du JSON valide.");
  }
  if (data?.format !== FORMAT || data.schemaVersion !== SCHEMA_VERSION ||
      !Array.isArray(data.records) || data.records.length > MAX_RECORDS) {
    throw new Error("Le format ou la version du suivi est incompatible.");
  }
  const records = new Map();
  for (const value of data.records) {
    const record = normalize(value);
    const key = keyOf(record.place, record.version);
    if (records.has(key)) throw new Error("Une fiche apparaît plusieurs fois.");
    records.set(key, record);
  }
  return records;
}

export function createProjectStore(scope, storage, locks) {
  if (!/^[a-f0-9]{64}$/.test(scope)) throw new Error("Le compte du suivi est indisponible.");
  const storageKey = `${FORMAT}.v${SCHEMA_VERSION}.${scope}`;

  function read() {
    const text = storage.getItem(storageKey);
    return text === null ? new Map() : decode(text);
  }

  function update(apply) {
    const commit = () => {
      const records = read();
      const result = apply(records);
      storage.setItem(storageKey, encode(records));
      return result;
    };
    return locks ? locks.request(storageKey, commit) : Promise.resolve().then(commit);
  }

  return {
    storageKey,
    getForTarget(place, version) {
      const records = read();
      for (let candidate = version; candidate >= 0; candidate--) {
        const record = records.get(keyOf(place, candidate));
        if (record) return record;
      }
      return null;
    },
    saveForTarget(input, previous) {
      const record = normalize(input);
      const key = keyOf(record.place, record.version);
      return update(records => {
        const current = records.get(key) ?? null;
        if (JSON.stringify(current) !== JSON.stringify(previous)) {
          throw new Error("Cette fiche a changé dans un autre onglet. Copiez votre saisie puis rechargez la page.");
        }
        records.set(key, record);
        return record;
      });
    },
    exportProject() {
      return encode(read());
    },
    importProject(text) {
      const imported = decode(text);
      return update(records => {
        for (const [key, record] of imported) records.set(key, record);
        return imported.size;
      });
    },
  };
}
