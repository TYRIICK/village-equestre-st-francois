import { createMap } from "./carte.js";
import { publicSite, stops } from "./parcours.js";
import { createMotion } from "./animations.js";
import { dressGallery } from "./habillage-public.js";

const byId = id => document.getElementById(id);
const survey = JSON.parse(byId("site-data").textContent);
const motion = createMotion(byId("option-motion"));
const grounds = [
  {
    id: "galerie",
    name: "Vers la galerie",
    from: [-44.5, 101],
    toward: [-23, 91],
    focus: [-41.1, 90.7],
  },
  {
    id: "carriere",
    name: "Vers la carrière",
    from: [-38, 101],
    toward: survey.landmarks[0].center,
    focus: survey.landmarks[0].center,
  },
  {
    id: "chemin",
    name: "Côté chemin",
    from: [-47.5, 102],
    toward: [-60, 118],
    focus: survey.landmarks[3].center,
  },
];

// La vue d'ouverture cadre l'arrivée et la carrière. Le plan conserve son étendue initiale.
const [arenaEast, arenaSouth] = survey.landmarks[0].center;
const [accessEast, accessSouth] = survey.landmarks[3].center;
const mainStops = [{
  ...stops[0],
  aerialFocus: [(arenaEast + accessEast) / 2, (arenaSouth + accessSouth) / 2],
  eye: [130, 152, 174],
}, ...stops.slice(1, 4)];
const viewpoints = grounds.map(({ id, name, from, toward, focus }) => ({
  id,
  name,
  focus,
  ground: { from, toward },
  framing: .26,
  eye: [-74, 70, 93],
}));
const viewCodes = { three: "3d", ground: "sol", plan: "plan" };
const params = new URLSearchParams(location.search);
const requestedPoint = viewpoints.findIndex(({ id }) => id === params.get("repere"));
let activeViewpoint = requestedPoint >= 0 ? requestedPoint : null;
const initialView = Object.keys(viewCodes).find(view => viewCodes[view] === params.get("vue"));
const fullPage = window.frameElement?.closest("[data-visite-cadre]")?.querySelector("[data-visite-pleine-page]");
const fullPageUrl = fullPage ? new URL(fullPage.href) : null;

const map = createMap(survey, [], [...mainStops, ...viewpoints], [], publicSite, index => {
  map.setStop(index);
  activeViewpoint = null;
  syncViewpoints();
}, motion, undefined, dressGallery, {
  initialView: initialView ?? (activeViewpoint === null ? "three" : "ground"),
  initialStop: activeViewpoint === null ? 0 : mainStops.length + activeViewpoint,
});
map.setPhase(0);

const viewer = byId("viewer");
const panel = byId("public-viewpoints");
const choices = panel.querySelector("[data-viewpoint-choices]");
const status = byId("viewpoint-status");
panel.querySelector(".public-viewpoint-notes").append(byId("webgl-status"));

const buttons = viewpoints.map(({ name }, index) => {
  const button = document.createElement("button");
  button.type = "button";
  button.textContent = name;
  button.addEventListener("click", () => {
    activeViewpoint = index;
    map.setStop(mainStops.length + index, false);
    map.openView("ground");
    syncViewpoints();
  });
  choices.append(button);
  return button;
});

function syncViewpoints() {
  buttons.forEach((button, index) => {
    button.disabled = !viewer.dataset.model;
    button.setAttribute("aria-pressed", String(index === activeViewpoint));
  });

  const { perspective } = map.navigationState();
  const viewLabel = { ground: "Vue au sol", plan: "Repère sur le plan", three: "Vue en relief" };
  const display = activeViewpoint === null ? "Choisissez un repère de la maquette."
    : viewLabel[perspective] + " · " + viewpoints[activeViewpoint].name;
  if (status.textContent !== display) status.textContent = display;

  if (fullPageUrl && viewer.dataset.model) {
    if (perspective === "three" && activeViewpoint === null) fullPageUrl.searchParams.delete("vue");
    else fullPageUrl.searchParams.set("vue", viewCodes[perspective]);

    if (activeViewpoint === null) fullPageUrl.searchParams.delete("repere");
    else fullPageUrl.searchParams.set("repere", viewpoints[activeViewpoint].id);

    fullPage.href = fullPageUrl.pathname + fullPageUrl.search + fullPageUrl.hash;
  }
}

byId("reset-view").addEventListener("click", () => {
  activeViewpoint = null;
  syncViewpoints();
});
const viewChanges = new MutationObserver(syncViewpoints);
viewChanges.observe(viewer, { attributes: true, attributeFilter: ["data-model"] });
viewChanges.observe(byId("surface"), { attributes: true, attributeFilter: ["data-perspective"] });

syncViewpoints();
panel.hidden = false;
