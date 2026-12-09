import * as THREE from "three";
import { detailSand } from "./sableDetail.js";

const groundGrain = [["chemins", .22], ["terrain bd ortho", .23]];

export function terrainSkirt({ x, north, height }) {
  const lastColumn = x.length - 1;
  const lastRow = north.length - 1;
  const elevations = (i, j) => height[j * x.length + i];
  const bottom = height.reduce((low, value) => Math.min(low, value), Infinity) - 2;
  const rim = [
    ...x.map((east, i) => [east, elevations(i, 0), -north[0]]),
    ...north.slice(1).map((value, j) => [x[lastColumn], elevations(lastColumn, j + 1), -value]),
    ...x.slice(0, -1).reverse().map((east, i) => [east, elevations(lastColumn - 1 - i, lastRow), -north[lastRow]]),
    ...north.slice(1, -1).reverse().map((value, j) => [x[0], elevations(0, lastRow - 1 - j), -value]),
  ];
  const vertices = [];
  for (let i = 0; i < rim.length; i++) {
    const a = rim[i];
    const b = rim[(i + 1) % rim.length];
    const c = [b[0], bottom, b[2]];
    const d = [a[0], bottom, a[2]];
    vertices.push(...a, ...b, ...c, ...a, ...c, ...d);
  }
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute("position", new THREE.Float32BufferAttribute(vertices, 3));
  geometry.computeVertexNormals();
  return new THREE.Mesh(geometry, new THREE.MeshStandardMaterial({ color: 0x7d8b76, roughness: .96, side: THREE.DoubleSide }));
}

function grainTexture(renderer, width, length) {
  const size = 128;
  const bytes = new Uint8Array(size * size * 4);
  let state = 0x4602029;
  const heights = Float32Array.from({ length: size * size }, () => {
    state = (Math.imul(state, 1664525) + 1013904223) >>> 0;
    return state / 4294967296;
  });
  const sample = (x, y) => heights[((y + size) % size) * size + (x + size) % size];
  const gradient = (x, y) => .70 * (sample(x + 1, y) - sample(x - 1, y)) +
    .30 * (sample(x + 3, y) - sample(x - 3, y));
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      const dx = gradient(x, y);
      const dy = .70 * (sample(x, y + 1) - sample(x, y - 1)) + .30 * (sample(x, y + 3) - sample(x, y - 3));
      const scale = 127.5 / Math.hypot(dx, dy, 1);
      const index = (y * size + x) * 4;
      bytes[index] = Math.round(127.5 - dx * scale);
      bytes[index + 1] = Math.round(127.5 - dy * scale);
      bytes[index + 2] = Math.round(127.5 + scale);
      bytes[index + 3] = 255;
    }
  }
  const normal = new THREE.DataTexture(bytes, size, size, THREE.RGBAFormat);
  normal.wrapS = normal.wrapT = THREE.RepeatWrapping;
  // Les UV de l’orthophoto couvrent toute l’emprise. Le motif se répète tous les 2,4 m.
  normal.repeat.set(width / 2.4, length / 2.4);
  normal.minFilter = THREE.LinearMipmapLinearFilter;
  normal.magFilter = THREE.LinearFilter;
  normal.generateMipmaps = true;
  normal.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  normal.needsUpdate = true;
  return normal;
}

export function detailMaterials(model, renderer, grid, sand) {
  const anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const normal = grainTexture(renderer, grid.x.at(-1) - grid.x[0], grid.north.at(-1) - grid.north[0]);
  const shadedMaterials = new Set();
  model.traverse(object => {
    if (!object.isMesh) return;
    const materials = Array.isArray(object.material) ? object.material : [object.material];
    for (const material of materials) {
      if (!material || shadedMaterials.has(material)) continue;
      shadedMaterials.add(material);
      const name = material.name.toLowerCase();
      // Teinte de la clôture claire visible sur les photos de la carrière.
      if (name.startsWith("lisses")) {
        material.color.setRGB(.63, .60, .54);
        material.roughness = .94;
      }
      if (!material.map) continue;
      material.map.anisotropy = anisotropy;
      material.map.needsUpdate = true;
      // L’albédo reste celui de l’orthophoto. Le grain ajoute un relief de présentation à courte distance.
      if (name.includes("sable")) {
        detailSand(material, sand);
        continue;
      }
      const addedGrain = groundGrain.find(([surface]) => name.includes(surface))?.[1];
      if (addedGrain && object.geometry.hasAttribute("uv")) {
        material.normalMap = normal;
        material.normalScale.setScalar(addedGrain);
        material.needsUpdate = true;
      }
    }
  });
}

export function mapLandmarks(trace, home, stops) {
  const [{ center: arena }, { center: ring }, { center: building }, { center: access }] = trace;
  return [
    { title: "Site et abords", point: [0, 0], eye: home.eye, ground: home.ground, scale: 1 },
    { title: "Carrière en sable", point: arena, eye: [75, 58, 95], ground: stops[3].ground, scale: .35 },
    { title: "Rond de longe", point: ring, eye: [30, 25, 32], ground: { from: [ring[0] - 16, ring[1] + 6], toward: ring }, scale: .23 },
    { title: "Accès ouest", point: access, eye: [-51, 42, 52], ground: stops[1].ground, scale: .32 },
    { title: "Bâti près de la carrière", point: building, eye: [28, 26, 39], ground: { from: [building[0] - 17, building[1] - 9], toward: building }, scale: .23 },
  ];
}
