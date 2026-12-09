import { createMap } from "./carte.js";
import { publicSite, stops } from "./parcours.js";
import { createMotion } from "./animations.js";

const byId = id => document.getElementById(id);
const survey = JSON.parse(byId("site-data").textContent);
const motion = createMotion(byId("option-motion"));
const map = createMap(survey, [], stops.slice(0, 4), [], publicSite, index => map.setStop(index), motion);
map.setPhase(0);
