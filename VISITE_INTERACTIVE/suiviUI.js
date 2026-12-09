import { areaFor, followupNoteLimit, kindLabels, statusLabels, targetLabels, terrainVersions, visibleRecords } from "./suiviDonnees.js";

const shapeLabels = {
  point: "Point", cross: "Croix", circle: "Cercle", polygon: "Polygone", line: "Trait",
};
const shapeHints = {
  point: "Placez le point sur le plan.",
  cross: "Placez la croix sur le plan.",
  circle: "Placez le centre, puis choisissez le rayon sur le plan.",
  polygon: "Placez les sommets, puis terminez le tracé sur le plan.",
  line: "Placez les points du trait, puis terminez le tracé sur le plan.",
};
const areaFormat = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 1 });
const hasArea = shape => shape === "circle" || shape === "polygon";
const textElement = (tag, text, className) => {
  const node = document.createElement(tag);
  node.textContent = text;
  if (className) node.className = className;
  return node;
};

function button(text, className, action, accessibleName) {
  const control = textElement("button", text, className);
  control.type = "button";
  if (accessibleName) control.setAttribute("aria-label", accessibleName);
  control.addEventListener("click", action);
  return control;
}

function addOptions(select, entries) {
  for (const [value, label] of entries) select.add(new Option(label, value));
}

function geometryLabel(record) {
  const area = areaFor(record);
  return area == null ? shapeLabels[record.shape] :
    `${shapeLabels[record.shape]} · ${areaFormat.format(area)} m²`;
}

function reveal(element) {
  element?.scrollIntoView?.({ block: "start" });
}

export function createFollowupPanel(container, store, map, { getVersion, selectVersion }) {
  container.setAttribute("aria-labelledby", "followup-title");
  container.innerHTML = `
    <header class="followup-header">
      <div>
        <h2 id="followup-title">Suivi des travaux</h2>
        <p>Retrouvez les repères dessinés et les notes ou statuts saisis dans les fiches du site.</p>
      </div>
      <div class="followup-actions followup-transfer">
        <button type="button" class="outline" data-action="import" title="Fusionner les repères d’un fichier JSON">Importer JSON</button>
        <button type="button" class="outline" data-action="export">Exporter JSON</button>
        <input type="file" accept=".json,application/json" hidden aria-label="Fichier de suivi à importer">
      </div>
    </header>
    <p class="followup-message" role="status" aria-atomic="true"></p>
    <p class="followup-storage" data-followup="storage" hidden></p>
    <div class="followup-layout">
      <form class="followup-editor" aria-labelledby="followup-editor-title">
        <h3 id="followup-editor-title">Nouveau repère</h3>
        <div class="followup-fields">
          <div class="followup-field"><label for="followup-version">Version</label><select id="followup-version" name="version"></select></div>
          <div class="followup-field"><label for="followup-kind">Type de repère</label><select id="followup-kind" name="kind"></select></div>
        </div>
        <p class="followup-hint" data-followup="version-hint" hidden></p>
        <div data-followup="geometry-controls">
          <div class="followup-field"><label for="followup-shape">Forme sur le plan</label><select id="followup-shape" name="shape"></select></div>
          <p class="followup-hint" data-followup="shape-hint"></p>
        </div>
        <p class="followup-drawing-message" data-followup="drawing" hidden></p>
        <div data-followup="metadata" hidden>
          <p class="followup-geometry" data-followup="geometry"></p>
          <div class="followup-field">
            <label for="followup-record-title">Intitulé</label>
            <input id="followup-record-title" name="title" type="text" maxlength="120" placeholder="Ex. Réparer la clôture du rond">
          </div>
          <div class="followup-fields">
            <div class="followup-field"><label for="followup-status">Statut</label><select id="followup-status" name="status"></select></div>
            <div class="followup-field" data-followup="height-label">
              <label for="followup-height">Hauteur indicative (m)</label>
              <input id="followup-height" name="height" type="number" min="0" max="30" step="any" inputmode="decimal" placeholder="0">
            </div>
          </div>
          <div class="followup-field">
            <label for="followup-notes">Notes</label><textarea id="followup-notes" name="notes" rows="3" maxlength="${followupNoteLimit}"></textarea>
          </div>
        </div>
        <div class="followup-actions followup-editor-actions">
          <button type="button" class="primary" data-action="draw">Dessiner sur le plan</button>
          <button type="submit" class="primary" hidden>Enregistrer le repère</button>
          <button type="button" class="outline" data-action="cancel" hidden>Annuler</button>
        </div>
      </form>
      <div class="followup-register">
        <div class="followup-register-heading">
          <h3 tabindex="-1">Repères et décisions</h3>
          <p data-followup="summary"></p>
        </div>
        <div class="followup-fields followup-filters">
          <div class="followup-field"><label for="followup-filter-kind">Filtrer par type</label><select id="followup-filter-kind" data-filter="kind"></select></div>
          <div class="followup-field"><label for="followup-filter-status">Filtrer par statut</label><select id="followup-filter-status" data-filter="status"></select></div>
        </div>
        <p class="followup-empty" data-followup="empty"></p>
        <ul class="followup-list" aria-label="Repères de la version active"></ul>
      </div>
    </div>
  `;

  const find = selector => container.querySelector(selector);
  const part = name => find(`[data-followup="${name}"]`);
  const action = name => find(`[data-action="${name}"]`);
  const form = find("form");
  const { version, kind, shape, title, status, height, notes } = form.elements;
  const kindFilter = find('[data-filter="kind"]');
  const statusFilter = find('[data-filter="status"]');
  const list = find(".followup-list");
  const listHeading = find(".followup-register h3");
  const editorHeading = find("#followup-editor-title");
  const message = find(".followup-message");
  const fileInput = find('input[type="file"]');
  const submit = find('[type="submit"]');
  addOptions(version, terrainVersions.map(({ name }, index) => [index, `V${index} · ${name}`]));
  addOptions(kind, Object.entries(kindLabels));
  addOptions(shape, Object.entries(shapeLabels));
  addOptions(status, Object.entries(statusLabels));
  addOptions(kindFilter, [["", "Tous les types"], ["feature", "Fiches du site"], ...Object.entries(kindLabels).map(([id, label]) =>
    [id, id === "activity" ? "Activités" : label])]);
  addOptions(statusFilter, [["", "Tous les statuts"], ...Object.entries(statusLabels)]);

  let activeVersion = Number(getVersion());
  let entry = null;
  let drawing = null;
  let pendingRemoval = null;
  let importing = false;
  const removeButtons = new Map();
  let cancelRemovalButton;

  function notify(text, error = false) {
    message.textContent = text;
    message.dataset.error = String(error);
  }

  function renderEditor() {
    const editing = entry !== null;
    const tracing = drawing !== null;
    const selectedShape = entry?.shape ?? shape.value;
    const canRaise = editing && hasArea(selectedShape) && kind.value !== "remove";
    const restrictShape = !editing && kind.value === "remove";
    for (const option of shape.options) option.disabled = restrictShape && !hasArea(option.value);
    if (restrictShape && !hasArea(shape.value)) shape.value = "polygon";
    kind.querySelector('option[value="remove"]').disabled = editing && !hasArea(selectedShape);

    version.disabled = kind.disabled = tracing || importing;
    shape.disabled = tracing || importing;
    title.required = editing;
    part("version-hint").hidden = Number(version.value) !== 0 || tracing;
    part("version-hint").textContent = kind.value === "note"
      ? "La V0 documente le site existant."
      : "Pour simuler un volume ou un retrait prévu, choisissez V1, V2 ou V3.";
    part("shape-hint").textContent = restrictShape ? "Un retrait simulé se dessine en cercle ou en polygone." : "";
    part("shape-hint").hidden = !restrictShape;
    part("geometry-controls").hidden = editing || tracing;
    part("drawing").hidden = !tracing;
    part("drawing").textContent = tracing ? shapeHints[drawing.shape] : "";
    part("metadata").hidden = !editing;
    part("geometry").textContent = editing ? geometryLabel(entry) : "";
    part("height-label").hidden = !canRaise;
    height.disabled = !canRaise;
    action("import").disabled = editing || tracing || importing;
    action("draw").hidden = editing || tracing;
    action("draw").disabled = importing;
    submit.hidden = !editing;
    action("cancel").hidden = !editing && !tracing;
    action("cancel").textContent = tracing ? "Annuler le tracé" : "Annuler la fiche";
    editorHeading.textContent = entry?.id ? "Modifier le repère" : tracing ? "Dessin en cours" : "Nouveau repère";
  }

  function resetEditor() {
    drawing = null;
    entry = null;
    form.reset();
    version.value = String(activeVersion);
    kind.value = activeVersion === 0 ? "note" : "work";
    shape.value = activeVersion === 0 ? "point" : "polygon";
    status.value = "todo";
    renderEditor();
  }

  function finishEditing(record) {
    entry = record;
    drawing = null;
    version.value = String(record.version);
    kind.value = record.kind;
    shape.value = record.shape;
    title.value = record.title;
    status.value = record.status;
    height.value = record.height || "";
    notes.value = record.notes;
    title.setCustomValidity("");
    renderEditor();
    reveal(container);
    title.focus({ preventScroll: true });
  }

  function cancelRemoval() {
    const id = pendingRemoval;
    pendingRemoval = null;
    renderList();
    removeButtons.get(id)?.focus();
  }

  function locateRecord(record) {
    if (drawing) {
      notify("Terminez ou annulez le tracé en cours avant de cadrer un repère.", true);
      return;
    }
    const heading = map.focusRecord(record);
    if (heading) {
      heading.scrollIntoView({ block: "nearest" });
      heading.focus({ preventScroll: true });
    } else reveal(document.getElementById("viewer"));
  }

  function renderRecord(record) {
    const item = document.createElement("li");
    item.className = "followup-record";
    item.dataset.recordId = record.id;
    const heading = document.createElement("div");
    heading.className = "followup-record-heading";
    const state = document.createElement("select");
    state.className = "followup-state";
    state.setAttribute("aria-label", `Statut · ${record.title}`);
    addOptions(state, Object.entries(statusLabels));
    state.value = record.status;
    state.dataset.status = record.status;
    state.dataset.recordId = record.id;
    state.disabled = Boolean(entry?.id === record.id);
    state.addEventListener("change", () => {
      try {
        const latest = store.getAll().find(item => item.id === record.id);
        if (!latest) return;
        const saved = latest.target ? store.saveForTarget(latest, activeVersion, { status: state.value }) :
          store.save({ ...latest, status: state.value });
        notify(`${record.title} · ${statusLabels[state.value]}`);
        const replacement = [...list.querySelectorAll("select[data-record-id]")]
          .find(control => control.dataset.recordId === saved.id);
        (replacement || listHeading).focus();
      } catch (error) {
        state.value = record.status;
        notify(error.message, true);
      }
    });
    heading.append(textElement("h4", record.title), state);
    const tags = record.target ? [`V${record.version}`, targetLabels[record.target.type], "Fiche du site"] :
      [`V${record.version}`, kindLabels[record.kind], geometryLabel(record)];
    if (record.height > 0) tags.push(`${areaFormat.format(record.height)} m de haut`);
    item.append(heading, textElement("p", tags.join(" · "), "followup-record-meta"));
    if (record.notes) item.append(textElement("p", record.notes, "followup-record-notes"));

    const controls = document.createElement("div");
    controls.className = "followup-actions followup-record-actions";
    controls.append(button(record.target ? "Ouvrir la fiche" : "Sur la carte", "outline", () => locateRecord(record),
      `${record.target ? "Ouvrir la fiche" : "Voir sur la carte"} · ${record.title}`));
    if (!record.target) controls.append(button("Modifier", "outline", () => edit(record.id), `Modifier · ${record.title}`));
    if (!record.target || record.version === activeVersion) {
      const remove = button("Supprimer", "quiet followup-remove", () => {
        pendingRemoval = record.id;
        renderList();
        cancelRemovalButton?.focus();
      }, `Supprimer · ${record.title}`);
      remove.disabled = record.id === entry?.id;
      removeButtons.set(record.id, remove);
      controls.append(remove);
    }
    item.append(controls);

    if (pendingRemoval === record.id && removeButtons.has(record.id)) {
      const request = document.createElement("div");
      request.className = "followup-confirm-removal";
      request.setAttribute("role", "group");
      request.setAttribute("aria-label", "Confirmer la suppression");
      request.append(textElement("p", `Supprimer « ${record.title} » ?`));
      const confirmActions = document.createElement("div");
      confirmActions.className = "followup-actions";
      cancelRemovalButton = button("Annuler", "outline", cancelRemoval);
      confirmActions.append(cancelRemovalButton, button("Supprimer le repère", "followup-danger", () => {
        pendingRemoval = null;
        try {
          if (!store.remove(record.id)) throw new Error("Ce repère a déjà été supprimé.");
          notify("Repère supprimé.");
        } catch (error) {
          notify(error.message, true);
        }
        renderList();
        listHeading.focus();
      }));
      request.append(confirmActions);
      item.append(request);
    }
    return item;
  }

  function renderList() {
    const records = visibleRecords(store.getAll(), activeVersion);
    const filter = kindFilter.value;
    const shown = records.filter(record => (!filter || (filter === "feature" ? Boolean(record.target) : record.kind === filter && !record.target))
      && (!statusFilter.value || record.status === statusFilter.value));
    const doneCount = records.filter(record => record.status === "done").length;
    const summary = `V${activeVersion} · ${records.length} repère${records.length > 1 ? "s" : ""}`;
    part("summary").textContent = doneCount ? `${summary} · ${doneCount} terminé${doneCount > 1 ? "s" : ""}` : summary;
    part("storage").hidden = store.persistent;
    part("storage").textContent = "Le stockage de ce navigateur est indisponible. Exportez vos repères pour les conserver.";
    part("empty").hidden = shown.length > 0;
    part("empty").textContent = records.length ? "Aucun repère ne correspond aux filtres." : "Aucun repère dans cette version.";
    removeButtons.clear();
    cancelRemovalButton = undefined;
    if (!shown.some(record => record.id === pendingRemoval)) pendingRemoval = null;
    list.replaceChildren(...shown.map(renderRecord));
  }

  function setVersion(next) {
    if (activeVersion !== Number(next)) {
      pendingRemoval = null;
      notify("");
    }
    activeVersion = Number(next);
    if (drawing && drawing.version !== activeVersion) {
      drawing = null;
      map.cancelDrawing();
      notify("Tracé annulé après le changement de version.");
    }
    if (!entry && !drawing) resetEditor();
    renderList();
  }

  function edit(id) {
    const record = store.getAll().find(item => item.id === id);
    if (!record) return;
    if (importing || drawing || (entry && entry.id !== id)) {
      notify("Terminez ou annulez la saisie en cours avant de modifier un autre repère.", true);
      return;
    }
    if (record.target) {
      locateRecord(record);
      return;
    }
    if (entry?.id === id) {
      title.focus();
      return;
    }
    if (Number(record.version) !== activeVersion) selectVersion(Number(record.version));
    pendingRemoval = null;
    finishEditing(record);
    renderList();
    notify("");
  }

  function acceptDrawing(draft) {
    if (!drawing) return false;
    if (draft == null) {
      resetEditor();
      notify("Tracé annulé.");
      return true;
    }
    if (draft.shape !== drawing.shape || !Array.isArray(draft.points) || !draft.points.length) {
      resetEditor();
      map.cancelDrawing();
      notify("Le tracé n’a pas pu être repris. Dessinez de nouveau sur le plan.", true);
      return false;
    }
    const record = {
      ...drawing,
      points: draft.points.map(point => [...point]),
      ...(draft.shape === "circle" ? { radius: draft.radius } : {}),
      title: "", status: "todo", height: 0, notes: "",
    };
    finishEditing(record);
    notify("Tracé prêt. Donnez-lui un intitulé pour l’enregistrer.");
    return true;
  }

  action("draw").addEventListener("click", () => {
    const settings = { version: Number(version.value), kind: kind.value, shape: shape.value };
    if (settings.version !== activeVersion) selectVersion(settings.version);
    drawing = settings;
    pendingRemoval = null;
    renderEditor();
    renderList();
    try {
      if (map.startDrawing(drawing.shape) === false) throw new Error("Le plan est indisponible pour le dessin.");
      notify("");
      reveal(document.getElementById("viewer"));
    } catch (error) {
      resetEditor();
      notify(error.message, true);
    }
  });
  action("cancel").addEventListener("click", () => {
    const wasDrawing = drawing !== null;
    const hasTemporaryShape = wasDrawing || (entry && !entry.id);
    resetEditor();
    if (hasTemporaryShape) map.cancelDrawing();
    renderList();
    notify(wasDrawing ? "Tracé annulé." : "Fiche fermée.");
    action("draw").focus();
  });

  form.addEventListener("submit", event => {
    event.preventDefault();
    if (!entry) return;
    if (kind.value === "remove" && !hasArea(entry.shape)) {
      notify("Un retrait simulé demande un cercle ou un polygone. Changez le type du repère.", true);
      kind.focus();
      return;
    }
    if (!title.value.trim()) {
      title.setCustomValidity("Saisissez un intitulé pour ce repère.");
      title.reportValidity();
      return;
    }
    const record = {
      ...entry, version: Number(version.value), kind: kind.value, status: status.value,
      title: title.value.trim(), notes: notes.value.trim(), height: height.disabled ? 0 : Number(height.value),
    };
    try {
      store.save(record);
    } catch (error) {
      notify(error.message, true);
      return;
    }
    resetEditor();
    map.cancelDrawing();
    if (record.version !== activeVersion) selectVersion(record.version);
    renderList();
    notify(`Repère enregistré en V${record.version}.`);
    listHeading.focus();
  });

  for (const field of [version, kind, shape]) field.addEventListener("change", renderEditor);
  title.addEventListener("input", () => title.setCustomValidity(""));
  for (const filter of [kindFilter, statusFilter]) filter.addEventListener("change", renderList);
  container.addEventListener("keydown", event => {
    if (event.key === "Escape" && pendingRemoval != null) {
      event.preventDefault();
      cancelRemoval();
    }
  });

  action("export").addEventListener("click", () => {
    try {
      const file = new Blob([store.exportProject()], { type: "application/json" });
      const url = URL.createObjectURL(file);
      const download = document.createElement("a");
      download.href = url;
      download.download = "village-equestre-suivi-V0-V3.json";
      container.append(download);
      download.click();
      download.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
      notify("Fichier JSON de suivi préparé pour téléchargement.");
    } catch (error) {
      notify(error.message, true);
    }
  });
  action("import").addEventListener("click", () => fileInput.click());
  fileInput.addEventListener("change", async () => {
    const file = fileInput.files?.[0];
    fileInput.value = "";
    if (!file) return;
    importing = true;
    renderEditor();
    try {
      const count = store.importProject(await file.text());
      notify(count ? `${count} repère${count > 1 ? "s intégrés" : " intégré"} au suivi.` : "Aucun nouveau repère à intégrer.");
    } catch (error) {
      notify(error.message, true);
    } finally {
      importing = false;
      renderEditor();
      renderList();
      action("import").focus();
    }
  });

  resetEditor();
  renderList();
  store.subscribe(renderList);
  return {
    setVersion, edit, acceptDrawing,
    showFeatureRecord(id) {
      kindFilter.value = "feature";
      statusFilter.value = "";
      notify("");
      renderList();
      const card = [...list.children].find(item => item.dataset.recordId === id);
      return card?.querySelector("h4") || listHeading;
    },
    showActivities() {
      kindFilter.value = "activity";
      statusFilter.value = "";
      renderList();
      return kindFilter;
    },
  };
}
