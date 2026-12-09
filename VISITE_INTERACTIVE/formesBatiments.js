import { BufferGeometry, Float32BufferAttribute, Group, Mesh } from "three";
import replacements from "./formesBatiments.data.json" with { type: "json" };

export const formesBatiments = replacements.buildings.map(({ parts, ...description }) => description);

const treated = new WeakSet();

function signature(geometry) {
  let hash = 2166136261;
  for (const { array } of [geometry.getAttribute("position"), geometry.index]) {
    const bytes = new Uint8Array(array.buffer, array.byteOffset, array.byteLength);
    for (const byte of bytes) hash = Math.imul(hash ^ byte, 16777619) >>> 0;
  }
  return hash.toString(16).padStart(8, "0");
}

function trimmedGeometry(geometry, skippedFaces) {
  const removed = new Set(skippedFaces);
  const oldIndices = geometry.index.array;
  const retained = new oldIndices.constructor(oldIndices.length - removed.size * 3);
  let next = 0;
  for (let i = 0; i < oldIndices.length; i += 3) {
    if (removed.has(i / 3)) continue;
    retained.set(oldIndices.subarray(i, i + 3), next);
    next += 3;
  }
  const result = geometry.clone();
  result.setIndex(Array.from(retained));
  return result;
}

function makePart(part, original) {
  const geometry = new BufferGeometry();
  const positions = part.positions;
  const uv = new Float32Array(positions.length * 2 / 3);
  for (let i = 0, j = 0; i < positions.length; i += 3, j += 2) {
    uv[j] = (positions[i] + 230) / 460;
    uv[j + 1] = (positions[i + 2] + 285) / 570;
  }
  geometry.setAttribute("position", new Float32BufferAttribute(positions, 3));
  geometry.setAttribute("uv", new Float32BufferAttribute(uv, 2));
  if (part.finishes) {
    const finishes = new Float32Array(positions.length / 3);
    for (let triangle = 0; triangle < part.finishes.length; triangle++) {
      finishes.fill(part.finishes[triangle], triangle * 3, triangle * 3 + 3);
    }
    geometry.setAttribute("buildingFinish", new Float32BufferAttribute(finishes, 1));
  }
  geometry.computeVertexNormals();
  const mesh = new Mesh(geometry, original.material);
  mesh.castShadow = original.castShadow;
  mesh.receiveShadow = original.receiveShadow;
  mesh.name = part.material;
  return mesh;
}

// Les bases et les altitudes sont déjà dans le même repère que le GLB.
// Les indices du proxy sont remplacés avant l’ajout de la géométrie dérivée.
export function refineBuildings(group, _groundAt, data = replacements) {
  if (!group || treated.has(group)) return [];
  const sources = new Map();
  group.traverse(mesh => {
    if (mesh.isMesh && mesh.geometry.index && mesh.geometry.hasAttribute("position")) {
      sources.set(mesh.material.name, mesh);
    }
  });
  if (!data.originals.every(original => sources.has(original.material)
      && signature(sources.get(original.material).geometry) === original.signature)) return [];

  for (const original of data.originals) {
    if (original.remove.length) {
      const mesh = sources.get(original.material);
      mesh.geometry = trimmedGeometry(mesh.geometry, original.remove);
    }
  }
  const inserted = data.buildings.map(({ id, label, form, confidence, sourceIds, facadeProfile, parts }) => {
    const building = new Group();
    building.name = label;
    building.userData = { id, form, confidence, sourceIds, facadeProfile };
    for (const part of parts) building.add(makePart(part, sources.get(part.material)));
    group.add(building);
    return building;
  });
  treated.add(group);
  return inserted;
}
