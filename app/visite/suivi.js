import { createProjectStore, maxFileSize, placeLabels, statusLabels } from "./suiviDonnees.js";

const panel = document.querySelector("#visite-suivi");
const village = document.querySelector("#visite-village");
const fields = panel.querySelector("#suivi-champs");
const form = panel.querySelector("#suivi-formulaire");
const status = panel.querySelector("#suivi-statut");
const note = panel.querySelector("#suivi-note");
const message = panel.querySelector("#suivi-message");
const fileInput = panel.querySelector("#suivi-import");
const exportButton = panel.querySelector("#suivi-export");

function feedback(error) {
  message.textContent = error instanceof DOMException
    ? "Le navigateur ne permet pas cette opération de stockage local."
    : error.message;
}

function init() {
  const store = createProjectStore(panel.dataset.scope, window.localStorage, navigator.locks);
  const drafts = new Map();
  let activeKey, place, version, previous;
  for (const [value, label] of Object.entries(statusLabels)) status.add(new Option(label, value));

  function showSelection() {
    place = village.dataset.lieu;
    version = Number(village.dataset.version);
    if (!Object.hasOwn(placeLabels, place) || !/^[0-3]$/.test(village.dataset.version)) {
      activeKey = null;
      fields.disabled = true;
      return;
    }
    activeKey = `${place}:v${version}`;
    fields.disabled = true;
    try {
      const saved = store.getForTarget(place, version);
      const draft = drafts.get(activeKey);
      previous = draft ? draft.previous : (saved?.version === version ? saved : null);
      status.value = draft?.status ?? saved?.status ?? "todo";
      note.value = draft?.notes ?? saved?.notes ?? "";
      panel.querySelector("#suivi-selection").textContent = `${placeLabels[place]} · V${version}`;
      message.textContent = "";
      if (draft) message.textContent = "Saisie en cours.";
      else if (saved && saved.version < version) {
        message.textContent = `Fiche héritée de V${saved.version}. Enregistrer créera la fiche de V${version}.`;
      }
      fields.disabled = false;
    } catch (error) {
      feedback(error);
    }
  }

  form.addEventListener("input", () => {
    drafts.set(activeKey, { previous, status: status.value, notes: note.value });
  });
  form.addEventListener("submit", async event => {
    event.preventDefault();
    const key = activeKey;
    const input = { place, version, status: status.value, notes: note.value };
    fields.disabled = true;
    try {
      await store.saveForTarget(input, previous);
      drafts.delete(key);
      if (key === activeKey) {
        showSelection();
        message.textContent = "Fiche enregistrée dans ce navigateur.";
      }
    } catch (error) {
      feedback(error);
    } finally {
      if (key === activeKey) fields.disabled = false;
    }
  });
  document.addEventListener("village:selection", showSelection);
  window.addEventListener("storage", event => {
    if (event.key === store.storageKey || event.key === null) showSelection();
  });
  fileInput.addEventListener("change", async () => {
    const [file] = fileInput.files;
    if (!file) return;
    try {
      if (file.size > maxFileSize) throw new Error("Le fichier de suivi est trop volumineux.");
      const count = await store.importProject(await file.text());
      showSelection();
      message.textContent = `Import terminé. Fiches importées : ${count}.`;
    } catch (error) {
      feedback(error);
    } finally {
      fileInput.value = "";
    }
  });
  exportButton.addEventListener("click", () => {
    try {
      const blob = new Blob([store.exportProject()], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = "suivi-visite-fictive.json";
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
      feedback(error);
    }
  });
  fileInput.disabled = false;
  exportButton.disabled = false;
  showSelection();
}

try {
  init();
} catch (error) {
  feedback(error);
}
