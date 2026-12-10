import { createMap } from "./carte.js";
import { planDrawing } from "./dessinPlan.js";
import { createProjectOverlay } from "./suivi3D.js";
import { createMapStatuses, createStatusOutlines, statusAltitude } from "./statutsCarte.js";
import { phases, stops, zones, pages, publicSite } from "./parcours.js";
import { createMotion } from "./animations.js";
import { createComparison } from "./comparatif.js";
import { icon } from "./icones.js";
import { createProjectStore, statusColors, terrainVersions, visibleRecords } from "./suiviDonnees.js";
import { createFollowupPanel } from "./suiviUI.js";
import { createSiteMenu } from "./navigationSite.js";
import { createFeatureFollowup } from "./ficheSuivi.js";

const byId = id => document.getElementById(id);
for (const [status, color] of Object.entries(statusColors)) {
  document.documentElement.style.setProperty(`--status-${status}`, color);
}
const survey = JSON.parse(byId("site-data").textContent);
const motion = createMotion(byId("option-motion"));
const money = new Intl.NumberFormat("fr-FR", {
  style: "currency", currency: "EUR", maximumFractionDigits: 0,
});
let phase = 0;
let step = 0;
let lastForecast = 0;
let followup;
const scope = document.body.dataset.karukeraScope;
const store = createProjectStore({
  key: `karukera.aurum.demo.${scope}`,
  seed: [
    { id: "demo-chemin", title: "Contrôle du cheminement", notes: "Exemple fictif à modifier pendant la recette.", shape: "point", points: [[-25, 16]], version: 0 },
    { id: "demo-balisage", title: "Balisage de la visite", notes: "Repère de démonstration.", shape: "point", points: [[22, -18]], version: 0 },
  ],
});
const featureFollowup = createFeatureFollowup(store, openFeatureRecord);
const phaseIcons = ["map", "sprout", "tools", "expand"];
const stopIcons = ["map", "entry", "stage", "horse", "cabin", "aid", "calendar"];

function make(tag, classes, text) {
  const el = document.createElement(tag);
  if (classes) el.className = classes;
  if (text !== undefined) el.textContent = text;
  return el;
}

const map = createMap(survey, phases, stops, zones, publicSite, index => selectStop(index), motion, {
  planDrawing, createProjectOverlay, createMapStatuses, createStatusOutlines, statusAltitude,
  onDraw: result => followup.acceptDrawing(result),
  onEdit: id => followup.edit(id),
  featureFollowup,
});
const comparison = createComparison(byId("phase-chart"), phases, selectForecast, motion.bars);

const phaseTabs = terrainVersions.map((item, index) => {
  const button = make("button", "phase-tab");
  button.type = "button";
  button.id = "phase-" + index;
  button.setAttribute("role", "tab");
  button.setAttribute("aria-controls", "phase-panel");
  button.dataset.phase = phases[index].id;
  const symbol = make("span", "phase-symbol");
  symbol.append(icon(phaseIcons[index]));
  const label = make("span", "phase-label");
  label.append(make("strong", null, "V" + index + " · " + item.name), make("small", null, item.detail));
  button.append(symbol, label);
  button.addEventListener("click", () => selectPhase(index));
  button.addEventListener("keydown", event => {
    const directions = { ArrowRight: 1, ArrowLeft: -1 };
    let dest = event.key === "Home" ? 0 : event.key === "End" ? phases.length - 1 : null;
    if (event.key in directions) dest = (index + directions[event.key] + phases.length) % phases.length;
    if (dest !== null) {
      event.preventDefault();
      selectPhase(dest);
      phaseTabs[dest].focus();
    }
  });
  byId("phase-tabs").append(button);
  return button;
});

const stepButtons = stops.map((stop, index) => {
  const button = make("button");
  button.type = "button";
  const arrow = make("span", "step-chevron", "↗");
  arrow.setAttribute("aria-hidden", "true");
  button.append(make("span", "list-number", index + 1), icon(stopIcons[index], "ui-icon step-row-icon"),
    make("span", null, stop.name), arrow);
  button.addEventListener("click", () => selectStop(index));
  const item = make("li");
  item.append(button);
  byId("step-list").append(item);
  return button;
});
const meter = stops.map(() => {
  const bar = make("span");
  byId("step-meter").append(bar);
  return bar;
});

function list(id, items) {
  byId(id).replaceChildren(...items.map(text => make("li", null, text)));
}

function showEconomics(item, previous) {
  const container = byId("phase-economics");
  const entries = [];
  if (!item.finance) {
    const area = make("div", "site-area");
    const labels = make("div");
    labels.append(make("strong", null, "54 150 m²"), make("small", null, "AI 460 · contenance cadastrale"));
    area.append(icon("map"), labels);
    container.replaceChildren(
      area, make("h3", "comparison-title", "Hypothèses fictives · démonstration"),
    );
    motion.numbers(entries, container, money.format);
    return;
  }
  const values = make("dl", "metrics");
  item.finance.forEach((amount, index) => {
    const row = make("div");
    const data = make("dd");
    const counter = make("span", "ticker-value", money.format(amount));
    counter.setAttribute("aria-hidden", "true");
    data.append(make("span", "sr-only", money.format(amount)), counter);
    row.append(make("dt", null, ["Recettes","Coûts","Solde"][index]), data);
    values.append(row);
    entries.push([counter, previous?.[index] ?? 0, amount]);
  });
  const counts = make("div", "economics-counts");
  const events = [["soirées", "stage"], ["ateliers", "sun"], ["locations", "key"]];
  events.forEach(([word, symbol], index) => {
    const row = make("span");
    row.append(icon(symbol), make("b", null, item.events[index]), document.createTextNode(" " + word));
    counts.append(row);
  });
  container.replaceChildren(
    make("h3", null, "Hypothèse annuelle du dossier"), values, counts,
    make("p", null, "Page 32 · hors investissement, direction permanente et fiscalité."),
  );
  motion.numbers(entries, values, money.format);
}

function selectForecast(index) {
  const item = phases[index];
  byId("phase-date").textContent = index ? item.date : "Dossier initial";
  byId("phase-title").textContent = item.name;
  byId("phase-intro").textContent = item.intro;
  byId("phase-pages").textContent = "Dossier · " + item.pages;
  byId("phase-program-title").textContent = index ? "Programme envisagé" : "Repères à visiter";
  list("phase-program", item.program);
  list("phase-gates", item.gates);
  showEconomics(item, phases[lastForecast].finance);
  comparison.setPhase(index);
  lastForecast = index;
}

function refreshProject() {
  map.updateProject(visibleRecords(store.getAll(), phase));
}

function selectPhase(index) {
  const previous = phase;
  phase = index;
  phaseTabs.forEach((tab, i) => {
    tab.setAttribute("aria-selected", (i === phase).toString());
    tab.tabIndex = i === phase ? 0 : -1;
  });
  byId("phase-panel").setAttribute("aria-labelledby", "phase-" + index);
  byId("map-stage").textContent = "V" + index + " · " + terrainVersions[index].name;
  byId("map-stage-dot").style.background = phases[index].color || "#437c5f";
  map.setPhase(index);
  followup.setVersion(index);
  featureFollowup.setVersion(index);
  refreshProject();
  renderStop();
  if (previous !== index) {
    motion.phase(phaseTabs[index].querySelector(".phase-symbol .ui-icon"));
  }
}

function renderStop() {
  const item = stops[step];
  const title = make("div", "stop-title-row");
  const tag = make("span", "stop-tag", item.type);
  tag.dataset.state = item.state;
  const heading = make("div", "stop-heading");
  heading.append(icon(stopIcons[step]), make("h3", null, item.name));
  title.append(heading, tag);
  const check = make("p", "check-note");
  check.append(make("strong", null, "À vérifier "), document.createTextNode(item.check));
  const tags = make("div", "stop-tags");
  const ref = make("button", "text-button", "Dossier · " + item.pages);
  ref.type = "button";
  ref.addEventListener("click", () => openSources(item.pages));
  tags.append(ref);
  if (item.phase && phase < item.phase) {
    const button = make("button", "text-button", "Afficher V" + item.phase + " sur la carte");
    button.type = "button";
    button.addEventListener("click", () => {
      selectPhase(item.phase);
      phaseTabs[item.phase].focus();
    });
    tags.append(button);
  }
  const detail = byId("stop-detail");
  detail.replaceChildren(title, make("p", null, item.text), check, tags);
  if (item.photo) {
    const image = byId("photo-template").content.firstElementChild.cloneNode(true);
    image.className = "stop-photo";
    detail.append(image);
  }
  byId("step-progress").textContent = "Étape " + (step + 1) + " sur " + stops.length;
  byId("previous-step").disabled = step === 0;
  const arrow = make("span", null, step === stops.length - 1 ? "↺" : "→");
  arrow.setAttribute("aria-hidden", "true");
  byId("next-step").replaceChildren(
    document.createTextNode(step === stops.length - 1 ? "Retour au site " : "Suivant "), arrow,
  );
  stepButtons.forEach((button, index) => button.setAttribute("aria-current", index === step ? "step" : "false"));
  meter.forEach((bar, index) => { bar.className = index === step ? "current" : index < step ? "done" : ""; });
}

function selectStop(index, animate = true) {
  step = index;
  renderStop();
  if (animate) motion.text(byId("stop-detail").querySelector("h3"));
  map.setStop(index, animate);
  const listElement = byId("step-list");
  const bounds = listElement.getBoundingClientRect();
  const row = stepButtons[step].getBoundingClientRect();
  if (row.bottom > bounds.bottom) listElement.scrollTop += row.bottom - bounds.bottom + 5;
  else if (row.top < bounds.top) listElement.scrollTop -= bounds.top - row.top + 5;
}

function scrollTo(element, focus, block = "start") {
  element.scrollIntoView({ block, behavior: motion.enabled() ? "smooth" : "instant" });
  if (!focus) return;
  if (focus.tabIndex < 0 && !focus.hasAttribute("tabindex")) focus.tabIndex = -1;
  focus.focus({ preventScroll: true });
}

function startTour() {
  selectStop(0);
  scrollTo(byId("guide"), byId("next-step"), "nearest");
}

function openFollowup() {
  scrollTo(byId("project-followup"), byId("followup-title"));
}

function openFeatureRecord(id) {
  const heading = followup.showFeatureRecord(id);
  scrollTo(heading, heading, "center");
}

byId("start-tour").addEventListener("click", startTour);
byId("previous-step").addEventListener("click", () => { if (step > 0) selectStop(step - 1); });
byId("next-step").addEventListener("click", () => selectStop((step + 1) % stops.length));
byId("jump-plan").addEventListener("click", openFollowup);

const dialog = byId("source-dialog");
const sourceList = byId("source-list");
for (const [title, ref, description] of pages) {
  const name = make("dt", null, title);
  name.append(make("small", null, ref));
  sourceList.append(name, make("dd", null, description));
}
function openSources(reference = "") {
  const note = byId("dialog-reference");
  note.hidden = !reference;
  note.textContent = reference ? "Pages associées au repère sélectionné · " + reference : "";
  dialog.showModal();
  motion.lift(dialog.querySelector(".dialog-body"));
}
byId("sources-bottom").addEventListener("click", () => openSources());
byId("phase-pages").addEventListener("click", () => openSources(phases[lastForecast].pages));
byId("close-dialog").addEventListener("click", () => dialog.close());
dialog.addEventListener("click", event => {
  if (event.target !== dialog) return;
  const card = dialog.getBoundingClientRect();
  if (event.clientX < card.left || event.clientX > card.right || event.clientY < card.top || event.clientY > card.bottom) dialog.close();
});

followup = createFollowupPanel(byId("project-followup"), store, map, { getVersion: () => phase, selectVersion: selectPhase });
const menuTrigger = byId("site-menu-toggle");
createSiteMenu(menuTrigger, byId("site-menu-panel"), byId("viewer"), {
  motion,
  readState: () => ({ ...map.navigationState(), stage: byId("map-stage").textContent }),
  onAction(action) {
    if (action.startsWith("layer-")) {
      const control = map.openReading(action.slice(6));
      scrollTo(byId("phase-panel"), control);
    } else if (action === "three" || action === "plan" || action === "walk") {
      const control = map.openView(action);
      scrollTo(byId("phase-panel"), control);
    } else if (action === "tour") startTour();
    else if (action === "followup") openFollowup();
    else if (action === "activities") {
      const filter = followup.showActivities();
      scrollTo(filter, filter, "center");
    } else if (action === "forecast") {
      const dossier = byId("plan-affaires");
      dossier.open = true;
      scrollTo(dossier, dossier.querySelector("summary"));
    } else if (action === "sources") {
      menuTrigger.focus({ preventScroll: true });
      openSources();
    }
  },
});
store.subscribe(refreshProject);
selectPhase(0);
selectForecast(0);
motion.text(byId("titre"), true);
