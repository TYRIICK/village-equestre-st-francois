import { icon } from "./icones.js";
import { readingModes } from "./lectureCarte.js";

const explore = [
  ["three", "Vue 3D", "cube"],
  ["plan", "Plan", "map"],
  ["walk", "Marcher", "person"],
  ["tour", "Visite guidée", "play"],
];
const project = [
  ["followup", "Suivi du terrain", "tools"],
  ["activities", "Activités", "calendar"],
  ["forecast", "Dossier 2027–2029", "document"],
  ["sources", "Sources", "info"],
];

function node(tag, className, value) {
  const element = document.createElement(tag);
  if (className) element.className = className;
  if (value) element.textContent = value;
  return element;
}

export function createSiteMenu(trigger, panel, viewer, { readState, onAction, motion }) {
  const controls = new Map();
  const version = node("span", "site-menu-version");
  const header = node("div", "site-menu-header");
  header.append(node("strong", null, "Village équestre"), version);

  function group(label, entries, compact = false) {
    const section = node("section", "site-menu-group");
    const choices = node("div", compact ? "site-menu-layers" : "site-menu-grid");
    for (const [action, name, symbol] of entries) {
      const button = node("button", "site-menu-action");
      button.type = "button";
      button.dataset.menuAction = action;
      button.append(icon(symbol), node("span", null, name));
      button.addEventListener("click", () => {
        close();
        onAction(action);
      });
      controls.set(action, button);
      choices.append(button);
    }
    section.append(node("h2", null, label), choices);
    return section;
  }

  panel.append(header, group("Explorer", explore),
    group("Couches de la carte", readingModes.map(([key, name, symbol]) => ["layer-" + key, name, symbol]), true),
    group("Projet et documentation", project));

  function renderState() {
    const { stage, perspective, reading, ready, walking } = readState();
    version.textContent = stage;
    for (const key of ["three", "walk"]) controls.get(key).disabled = !ready;
    const active = new Set([perspective, "layer-" + reading]);
    if (walking) active.add("walk");
    for (const [key, button] of controls) {
      if (active.has(key)) button.setAttribute("aria-current", "true");
      else button.removeAttribute("aria-current");
    }
  }

  function close(restoreFocus = false) {
    panel.hidden = true;
    trigger.setAttribute("aria-expanded", "false");
    if (restoreFocus) trigger.focus({ preventScroll: true });
  }

  function open() {
    renderState();
    panel.hidden = false;
    trigger.setAttribute("aria-expanded", "true");
    motion.lift(panel);
    panel.querySelector("button:not(:disabled)").focus({ preventScroll: true });
  }

  trigger.addEventListener("click", () => { if (panel.hidden) open(); else close(); });
  trigger.addEventListener("keydown", event => {
    if (event.key !== "ArrowDown" || !panel.hidden) return;
    event.preventDefault();
    open();
  });
  panel.parentElement.addEventListener("keydown", event => {
    if (panel.hidden) return;
    if (event.key === "Escape") {
      event.preventDefault();
      close(true);
    } else if (["ArrowUp", "ArrowDown", "Home", "End"].includes(event.key)) {
      const buttons = [...controls.values()].filter(button => !button.disabled);
      const current = buttons.indexOf(document.activeElement);
      const next = event.key === "Home" ? 0 : event.key === "End" ? buttons.length - 1 :
        (current + (event.key === "ArrowDown" ? 1 : -1) + buttons.length) % buttons.length;
      event.preventDefault();
      buttons[next].focus();
    }
  });
  document.addEventListener("pointerdown", event => {
    if (!panel.hidden && !panel.parentElement.contains(event.target)) close();
  });
  panel.parentElement.addEventListener("focusout", event => {
    if (!panel.hidden && event.relatedTarget && !panel.parentElement.contains(event.relatedTarget)) close();
  });
  new MutationObserver(() => { if (!panel.hidden) renderState(); }).observe(viewer, { attributeFilter: ["data-model"] });
}
