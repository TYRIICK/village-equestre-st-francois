import { followupNoteLimit, recordForTarget, statusLabels, targetLabels } from "./suiviDonnees.js";

export function createFeatureFollowup(store, openInFollowup) {
  const form = document.createElement("form");
  form.className = "feature-followup";
  form.setAttribute("aria-labelledby", "feature-followup-title");
  form.innerHTML = `
    <div class="feature-followup-heading">
      <h4 id="feature-followup-title">Suivi de la fiche</h4>
      <span class="feature-followup-version"></span>
    </div>
    <p class="feature-followup-inherited" hidden></p>
    <div class="feature-followup-fields">
      <label for="feature-followup-status">Statut</label>
      <select id="feature-followup-status" name="status" class="followup-state"></select>
      <label for="feature-followup-notes">Note de suivi</label>
      <textarea id="feature-followup-notes" name="notes" rows="2" placeholder="Ajouter une observation ou une décision"></textarea>
    </div>
    <div class="feature-followup-actions">
      <button type="submit" class="primary">Enregistrer la note</button>
      <button type="button" class="text-button" data-open-followup hidden>Voir dans le suivi</button>
    </div>
    <p class="feature-followup-message" role="status" hidden></p>
  `;
  const { status, notes } = form.elements;
  const badge = form.querySelector(".feature-followup-version");
  const inherited = form.querySelector(".feature-followup-inherited");
  const save = form.querySelector("[type=submit]");
  const open = form.querySelector("[data-open-followup]");
  const message = form.querySelector("[role=status]");
  notes.maxLength = followupNoteLimit;
  const prompt = new Option("Choisir un statut", "");
  prompt.disabled = true;
  status.add(prompt);
  for (const [value, label] of Object.entries(statusLabels)) status.add(new Option(label, value));

  const drafts = new Map();
  let version = 0;
  let feature;
  let record;
  const key = () => `${feature.type}:${feature.id}:${version}`;

  function feedback(text, error = false) {
    message.textContent = text;
    message.hidden = !text;
    message.dataset.error = String(error);
  }

  function sync(records) {
    if (!feature) return;
    record = recordForTarget(records, { type: feature.type, id: feature.id }, version);
    const savedNotes = record?.notes ?? "";
    if (drafts.get(key())?.trim() === savedNotes) drafts.delete(key());
    const draft = drafts.get(key()) ?? savedNotes;
    if (notes.value !== draft) notes.value = draft;
    status.value = record?.status ?? "";
    status.dataset.status = status.value;
    badge.textContent = "V" + version;
    inherited.hidden = !record || record.version === version;
    inherited.textContent = inherited.hidden ? "" : `Repris de V${record.version}. Les modifications s’enregistrent en V${version}.`;
    open.hidden = !record;
    save.disabled = !drafts.has(key());
  }

  function write(changes, label) {
    if (!feature) return;
    try {
      store.saveForTarget({
        target: { type: feature.type, id: feature.id }, title: feature.label, points: [feature.point],
      }, version, changes);
      if (Object.hasOwn(changes, "notes")) drafts.delete(key());
      sync(store.getAll());
      feedback(store.persistent ? `${label} en V${version}.` : "Gardé pour cette session. Exportez le suivi pour le conserver.");
    } catch (error) {
      sync(store.getAll());
      feedback(error.message, true);
    }
  }

  notes.addEventListener("input", () => {
    if (!feature) return;
    if (notes.value.trim() === (record?.notes ?? "")) drafts.delete(key());
    else drafts.set(key(), notes.value);
    feedback("");
    save.disabled = !drafts.has(key());
  });
  status.addEventListener("change", () => write({ status: status.value }, "Statut enregistré"));
  form.addEventListener("submit", event => {
    event.preventDefault();
    if (feature && drafts.has(key())) write({ notes: notes.value }, "Note enregistrée");
  });
  open.addEventListener("click", () => { if (record) openInFollowup(record.id); });
  store.subscribe(sync);

  return {
    mount(item) {
      if (item !== feature) feedback("");
      feature = item && Object.hasOwn(targetLabels, item.type) ? item : undefined;
      if (!feature) return null;
      form.dataset.feature = feature.id;
      sync(store.getAll());
      return form;
    },
    setVersion(next) {
      if (version === next) return;
      version = next;
      feedback("");
      if (feature) sync(store.getAll());
    },
  };
}
