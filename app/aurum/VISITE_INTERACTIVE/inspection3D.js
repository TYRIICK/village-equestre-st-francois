import { Raycaster, Vector2 } from "three";
import { buildingAt } from "./lectureCarte.js";

export function createScenePicker(canvas, camera, readings, canPick, onPick) {
  const ray = new Raycaster();
  const screen = new Vector2();
  let targets = [];
  let isCleared;
  let press;

  function pick(event) {
    const box = canvas.getBoundingClientRect();
    screen.set(
      (event.clientX - box.left) / box.width * 2 - 1,
      1 - (event.clientY - box.top) / box.height * 2,
    );
    if (Math.abs(screen.x) > 1 || Math.abs(screen.y) > 1) return;
    ray.setFromCamera(screen, camera);
    const meshes = [];
    const kinds = new Map();
    for (const [root, kind] of targets) root?.traverseVisible(mesh => {
      if (!mesh.isMesh) return;
      meshes.push(mesh);
      kinds.set(mesh, kind);
    });
    for (const hit of ray.intersectObjects(meshes, false)) {
      const kind = kinds.get(hit.object);
      const { x, z } = hit.point;
      if (kind !== "fixed" && isCleared?.(x, z)) continue;
      if (kind === "building") {
        const id = hit.object.parent?.userData.id;
        const item = readings.buildings.find(building => building.id === id) || buildingAt(readings.buildings, [x, z]);
        if (item) onPick(item);
      } else if (kind === "pool" || kind === "study") {
        const id = kind === "pool" ? "piscine-bassin" : hit.object.userData.structureId;
        const item = readings.structures.find(structure => structure.id === id);
        if (item) onPick(item);
      }
      return;
    }
  }

  canvas.addEventListener("pointerdown", event => {
    if (!canPick() || !event.isPrimary || event.button !== 0) return;
    press = { id: event.pointerId, x: event.clientX, y: event.clientY };
  });
  canvas.addEventListener("pointermove", event => {
    if (press?.id === event.pointerId && Math.hypot(event.clientX - press.x, event.clientY - press.y) > 6) press = undefined;
  });
  canvas.addEventListener("pointerup", event => {
    if (press?.id !== event.pointerId) return;
    const moved = Math.hypot(event.clientX - press.x, event.clientY - press.y);
    press = undefined;
    if (moved <= 6 && canPick()) pick(event);
  });
  canvas.addEventListener("pointercancel", () => { press = undefined; });
  return (objects, cleared) => { targets = objects; isCleared = cleared; };
}
