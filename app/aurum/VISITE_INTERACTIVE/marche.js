import * as THREE from "three";

const radius = .32;
const cellSize = 4;
const cell = value => Math.floor(value / cellSize);
const key = (x, z) => `${x}/${z}`;

function squaredDistance(x, z, { x0, z0, dx, dz, lengthSquared }) {
  const t = THREE.MathUtils.clamp(((x - x0) * dx + (z - z0) * dz) / lengthSquared, 0, 1);
  return (x - x0 - dx * t) ** 2 + (z - z0 - dz * t) ** 2;
}

export function walkingCollision(groups) {
  const grid = new Map();
  const a = new THREE.Vector3();
  const b = new THREE.Vector3();
  const c = new THREE.Vector3();
  const ab = new THREE.Vector3();
  const ac = new THREE.Vector3();
  const normal = new THREE.Vector3();

  for (const root of groups) {
    root.updateWorldMatrix(true, true);
    root.traverse(object => {
      if (!object.isMesh) return;
      const positions = object.geometry.getAttribute("position");
      const indices = object.geometry.getIndex();
      const count = indices ? indices.count : positions.count;
      const vertex = i => indices ? indices.getX(i) : i;
      for (let i = 0; i + 2 < count; i += 3) {
        a.fromBufferAttribute(positions, vertex(i)).applyMatrix4(object.matrixWorld);
        b.fromBufferAttribute(positions, vertex(i + 1)).applyMatrix4(object.matrixWorld);
        c.fromBufferAttribute(positions, vertex(i + 2)).applyMatrix4(object.matrixWorld);
        ab.subVectors(b, a);
        ac.subVectors(c, a);
        normal.crossVectors(ab, ac);
        const area = normal.length();
        if (area < .004 || Math.abs(normal.y) > area * .30) continue;
        const minY = Math.min(a.y, b.y, c.y);
        const maxY = Math.max(a.y, b.y, c.y);
        if (maxY - minY < .035) continue;
        const pairs = [[a, b], [a, c], [b, c]];
        const [from, to] = pairs.reduce((longest, pair) =>
          Math.hypot(pair[0].x - pair[1].x, pair[0].z - pair[1].z) >
          Math.hypot(longest[0].x - longest[1].x, longest[0].z - longest[1].z) ? pair : longest);
        const dx = to.x - from.x;
        const dz = to.z - from.z;
        const lengthSquared = dx * dx + dz * dz;
        if (lengthSquared < .003) continue;
        const segment = { x0: from.x, z0: from.z, dx, dz, lengthSquared, minY, maxY };
        const xEnd = cell(Math.max(from.x, to.x) + radius);
        const zEnd = cell(Math.max(from.z, to.z) + radius);
        for (let x = cell(Math.min(from.x, to.x) - radius); x <= xEnd; x++) {
          for (let z = cell(Math.min(from.z, to.z) - radius); z <= zEnd; z++) {
            const id = key(x, z);
            if (!grid.has(id)) grid.set(id, []);
            grid.get(id).push(segment);
          }
        }
      }
    });
  }
  return (x, z, floor, previousX, previousZ) => {
    const walls = grid.get(key(cell(x), cell(z)));
    return walls?.some(wall => {
      if (wall.minY > floor + 1.64 || wall.maxY < floor + .20) return false;
      const distance = squaredDistance(x, z, wall);
      return distance < radius * radius && distance <= squaredDistance(previousX, previousZ, wall) + 1e-8;
    }) ?? false;
  };
}

const directions = {
  advance: [0, 1], retreat: [0, -1], left: [-1, 0], right: [1, 0],
};
const keys = {
  w: "advance", z: "advance", s: "retreat", q: "left", a: "left", d: "right",
  arrowup: "advance", arrowdown: "retreat", arrowleft: "left", arrowright: "right",
};
const maxStepSeconds = .065;

export function createWalking(element, terrain, invalidate, cancelCameraMotion) {
  const orientLabel = element.getAttribute("aria-label");
  const activeInputs = new Map();
  const pendingInputs = new Map();
  let enabled = false;
  let collision = () => false;
  let lastFrame;

  function hold(direction, source) {
    if (!enabled || !Object.hasOwn(directions, direction) || activeInputs.has(source)) return;
    if (!activeInputs.size) lastFrame = undefined;
    activeInputs.set(source, direction);
    pendingInputs.set(source, direction);
    cancelCameraMotion();
    invalidate();
  }

  function release(source) {
    if (activeInputs.delete(source)) invalidate();
  }

  function clear() {
    activeInputs.clear();
    pendingInputs.clear();
    lastFrame = undefined;
  }

  function keyboardSource(event) {
    return "key:" + event.code;
  }

  element.addEventListener("keydown", event => {
    const direction = keys[event.key.toLowerCase()];
    if (event.defaultPrevented || !enabled || !direction || event.metaKey || event.ctrlKey || event.altKey) return;
    event.preventDefault();
    hold(direction, keyboardSource(event));
  });
  element.addEventListener("keyup", event => release(keyboardSource(event)));
  element.addEventListener("blur", () => {
    for (const source of activeInputs.keys()) if (source.startsWith("key:")) release(source);
    for (const source of pendingInputs.keys()) if (source.startsWith("key:")) pendingInputs.delete(source);
  });
  window.addEventListener("blur", clear);
  document.addEventListener("visibilitychange", () => { if (document.hidden) clear(); });

  function translate(station, heading, side, forward, distance) {
    const norm = Math.hypot(side, forward);
    if (norm === 0) return false;
    const angle = THREE.MathUtils.degToRad(heading);
    const dx = (side * Math.cos(angle) + forward * Math.sin(angle)) * distance / norm;
    const dz = (side * Math.sin(angle) - forward * Math.cos(angle)) * distance / norm;
    function advance(x, z) {
      if (!terrain.contains(x - radius, z - radius) || !terrain.contains(x + radius, z + radius)) return false;
      const floor = terrain.height(x, z);
      if (collision(x, z, floor, station.x, station.z)) return false;
      station.set(x, floor + 1.65, z);
      return true;
    }
    if (advance(station.x + dx, station.z + dz)) return true;
    const movedX = dx !== 0 && advance(station.x + dx, station.z);
    const movedZ = dz !== 0 && advance(station.x, station.z + dz);
    return movedX || movedZ;
  }

  function tick(station, heading, now) {
    const held = activeInputs.size > 0;
    const inputs = held ? activeInputs : pendingInputs;
    if (!enabled || !inputs.size) return false;
    const elapsed = held ? THREE.MathUtils.clamp((now - (lastFrame ?? now - 16)) / 1000, 0, .25) : maxStepSeconds;
    lastFrame = now;
    let side = 0;
    let forward = 0;
    for (const direction of inputs.values()) {
      side += directions[direction][0];
      forward += directions[direction][1];
    }
    pendingInputs.clear();
    // Garder des contacts courts même quand une image prend du temps à s’afficher.
    const steps = Math.max(1, Math.ceil(elapsed / maxStepSeconds));
    for (let step = 0; step < steps; step++) {
      if (!translate(station, heading, side, forward, elapsed * 1.85 / steps)) break;
    }
    return true;
  }

  function step(station, heading, direction) {
    if (!enabled || !Object.hasOwn(directions, direction)) return false;
    cancelCameraMotion();
    return translate(station, heading, ...directions[direction], .27);
  }

  return {
    hold, release, clear, tick, step,
    setEnabled(value) {
      enabled = value;
      clear();
      if (orientLabel) element.setAttribute("aria-label", enabled ?
        "Marche active. Flèches ou ZQSD pour se déplacer, glisser pour regarder, Échap pour arrêter." : orientLabel);
    },
    setCollision(test) { collision = test; },
  };
}
