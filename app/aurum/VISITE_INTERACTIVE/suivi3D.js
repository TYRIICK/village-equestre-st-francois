import * as THREE from "three";
import { statusColors } from "./suiviDonnees.js";

const X_LIMIT = 230;
const Z_LIMIT = 285;
const MASK_STEP = .5;
const MASK_WIDTH = 2 * X_LIMIT / MASK_STEP;
const MASK_HEIGHT = 2 * Z_LIMIT / MASK_STEP;
const DRAPE_STEP = 1.5;

function circle([x, z], radius, segments) {
  return Array.from({ length: segments }, (_, i) => {
    const angle = 2 * Math.PI * i / segments;
    return [x + radius * Math.cos(angle), z + radius * Math.sin(angle)];
  });
}

function footprint(record) {
  if (record.shape === "circle") {
    const segments = THREE.MathUtils.clamp(Math.ceil(7 * Math.sqrt(record.radius)), 24, 112);
    return circle(record.points[0], record.radius, segments);
  }
  if (record.shape !== "polygon") return null;
  const ring = record.points.slice();
  const twiceArea = ring.reduce((area, [x, z], index) => {
    const [nextX, nextZ] = ring[(index + 1) % ring.length];
    return area + x * nextZ - nextX * z;
  }, 0);
  return twiceArea < 0 ? ring.reverse() : ring;
}

function pathsFor(record, ring) {
  if (ring) return [[...ring, ring[0]]];
  if (record.shape === "line") return [record.points];
  const [x, z] = record.points[0];
  if (record.shape === "cross") return [
    [[x - 1.25, z - 1.25], [x + 1.25, z + 1.25]],
    [[x - 1.25, z + 1.25], [x + 1.25, z - 1.25]],
  ];
  const halo = circle([x, z], 1.23, 24);
  return [[...halo, halo[0]], [[x - .22, z], [x + .22, z]]];
}

function addStrokes(positions, paths, heightAt, lift, dashed) {
  const width = .34;
  const push = (x, z) => positions.push(x, heightAt(x, z) + lift, z);
  for (const path of paths) {
    const segments = path.slice(1).map(([x, z], i) => {
      const [x0, z0] = path[i];
      return { x0, z0, dx: x - x0, dz: z - z0, length: Math.hypot(x - x0, z - z0) };
    });
    const limit = Math.max(DRAPE_STEP, segments.reduce((sum, segment) => sum + segment.length, 0) / 2000);
    let travelled = 0;
    for (const { x0, z0, dx, dz, length } of segments) {
      if (!length) continue;
      const nx = width * dz / length;
      const nz = -width * dx / length;
      const count = Math.ceil(length / limit);
      for (let i = 0; i < count; i++) {
        if (dashed && Math.floor((travelled + (i + .5) * length / count) / limit) % 3 === 2) continue;
        const x1 = x0 + dx * i / count, z1 = z0 + dz * i / count;
        const x2 = x0 + dx * (i + 1) / count, z2 = z0 + dz * (i + 1) / count;
        push(x1 - nx, z1 - nz);
        push(x1 + nx, z1 + nz);
        push(x2 - nx, z2 - nz);
        push(x2 - nx, z2 - nz);
        push(x1 + nx, z1 + nz);
        push(x2 + nx, z2 + nz);
      }
      travelled += length;
    }
  }
}

function volumePositions(outline, heightAt, height) {
  // Earcut can skip collinear vertices. Use the same edges for the top and the walls.
  const ring = outline.filter(([x, z], i) => {
    const [ax, az] = outline[(i + outline.length - 1) % outline.length];
    const [bx, bz] = outline[(i + 1) % outline.length];
    return Math.abs((x - ax) * (bz - z) - (z - az) * (bx - x)) >
      1e-10 * Math.hypot(x - ax, z - az) * Math.hypot(bx - x, bz - z);
  });
  const faces = THREE.ShapeUtils.triangulateShape(ring.map(([x, z]) => new THREE.Vector2(x, z)), []);
  if (!faces.length) return [];
  const xs = ring.map(point => point[0]);
  const zs = ring.map(point => point[1]);
  const span = Math.hypot(Math.max(...xs) - Math.min(...xs), Math.max(...zs) - Math.min(...zs));
  const depth = Math.max(0, Math.min(5, Math.ceil(Math.log2(span / DRAPE_STEP)),
    Math.floor(Math.log(4096 / faces.length) / Math.log(4))));
  const positions = [];
  const middle = (a, b) => [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
  const push = ([x, z], lift) => positions.push(x, heightAt(x, z) + lift, z);

  // All triangles share a subdivision depth so adjacent surface edges meet on the relief.
  function top(a, b, c, level) {
    if (level === 0) {
      push(a, height);
      push(b, height);
      push(c, height);
      return;
    }
    const ab = middle(a, b), bc = middle(b, c), ca = middle(c, a);
    top(a, ab, ca, level - 1);
    top(ab, b, bc, level - 1);
    top(ca, bc, c, level - 1);
    top(ab, bc, ca, level - 1);
  }

  for (const [a, b, c] of faces) top(ring[a], ring[c], ring[b], depth);
  const steps = 2 ** depth;
  for (let i = 0; i < ring.length; i++) {
    const [x, z] = ring[i];
    const [endX, endZ] = ring[(i + 1) % ring.length];
    const point = step => [x + (endX - x) * step / steps, z + (endZ - z) * step / steps];
    for (let j = 0; j < steps; j++) {
      const a = point(j), b = point(j + 1);
      push(a, -.12);
      push(a, height);
      push(b, -.12);
      push(b, -.12);
      push(a, height);
      push(b, height);
    }
  }
  return positions;
}

function fillMask(pixels, removals) {
  pixels.fill(0);
  const column = x => Math.ceil((x + X_LIMIT) / MASK_STEP - .5);
  const row = z => Math.ceil((z + Z_LIMIT) / MASK_STEP - .5);
  function paint(y, x0, x1) {
    const first = Math.max(0, column(x0));
    const last = Math.min(MASK_WIDTH, column(x1));
    if (last > first) pixels.fill(255, y * MASK_WIDTH + first, y * MASK_WIDTH + last);
  }
  for (const { shape, points, radius } of removals) {
    const [cx, cz] = points[0];
    const zs = points.map(point => point[1]);
    const low = shape === "circle" ? cz - radius : Math.min(...zs);
    const high = shape === "circle" ? cz + radius : Math.max(...zs);
    for (let y = Math.max(0, row(low)); y < Math.min(MASK_HEIGHT, row(high)); y++) {
      const z = (y + .5) * MASK_STEP - Z_LIMIT;
      if (shape === "circle") {
        const dx = Math.sqrt(Math.max(0, radius ** 2 - (z - cz) ** 2));
        paint(y, cx - dx, cx + dx);
        continue;
      }
      const crossings = [];
      for (let i = 0; i < points.length; i++) {
        const [ax, az] = points[i];
        const [bx, bz] = points[(i + 1) % points.length];
        if ((az > z) !== (bz > z)) crossings.push(ax + (bx - ax) * (z - az) / (bz - az));
      }
      crossings.sort((a, b) => a - b);
      for (let i = 0; i + 1 < crossings.length; i += 2) paint(y, crossings[i], crossings[i + 1]);
    }
  }
}

function maskOriginals(targets) {
  const pixels = new Uint8Array(MASK_WIDTH * MASK_HEIGHT);
  const texture = new THREE.DataTexture(pixels, MASK_WIDTH, MASK_HEIGHT, THREE.RedFormat);
  const mask = { value: texture };
  const showing = { value: false };
  const clones = new WeakMap();
  const wrapped = new WeakSet();
  let lastMask;

  function clipped(source) {
    if (wrapped.has(source)) return source;
    if (clones.has(source)) return clones.get(source);
    const material = source.clone();
    material.onBeforeCompile = (shader, renderer) => {
      source.onBeforeCompile(shader, renderer);
      shader.uniforms.followupMask = mask;
      shader.uniforms.followupVisible = showing;
      if (shader.vertexShader.includes("vFollowupXZ")) return;
      shader.vertexShader = shader.vertexShader
        .replace("#include <common>", "#include <common>\nvarying vec2 vFollowupXZ;")
        .replace("#include <project_vertex>", `#include <project_vertex>
          vec4 followupPosition = vec4(transformed, 1.0);
          #ifdef USE_INSTANCING
            followupPosition = instanceMatrix * followupPosition;
          #endif
          vFollowupXZ = (modelMatrix * followupPosition).xz;
        `);
      shader.fragmentShader = shader.fragmentShader
        .replace("#include <common>", `#include <common>
          varying vec2 vFollowupXZ;
          uniform sampler2D followupMask;
          uniform bool followupVisible;
        `)
        .replace("#include <clipping_planes_fragment>", `#include <clipping_planes_fragment>
          if (followupVisible) {
            vec2 followupUV = (vFollowupXZ + vec2(${X_LIMIT}.0, ${Z_LIMIT}.0)) /
                vec2(${2 * X_LIMIT}.0, ${2 * Z_LIMIT}.0);
            if (all(greaterThanEqual(followupUV, vec2(0.0))) && all(lessThan(followupUV, vec2(1.0))) &&
                texture2D(followupMask, followupUV).r > 0.5) discard;
          }
        `);
    };
    material.customProgramCacheKey = () => source.customProgramCacheKey() + "|suivi-retraits";
    clones.set(source, material);
    wrapped.add(material);
    return material;
  }

  function sync() {
    if (!showing.value) return;
    for (const root of targets) root?.traverse(object => {
      if (!object.isMesh) return;
      if (Array.isArray(object.material)) {
        if (object.material.some(material => !wrapped.has(material))) object.material = object.material.map(clipped);
      } else {
        object.material = clipped(object.material);
      }
      object.customDepthMaterial = clipped(object.customDepthMaterial ?? new THREE.MeshDepthMaterial());
      object.customDistanceMaterial = clipped(object.customDistanceMaterial ?? new THREE.MeshDistanceMaterial());
    });
  }

  return {
    sync,
    set(removals) {
      const key = JSON.stringify(removals.map(({ shape, points, radius }) => [shape, points, radius]));
      if (key === lastMask) return;
      lastMask = key;
      showing.value = removals.length > 0;
      if (showing.value) {
        fillMask(pixels, removals);
        texture.needsUpdate = true;
        sync();
      }
    },
    covers(x, z) {
      if (!showing.value || x < -X_LIMIT || x >= X_LIMIT || z < -Z_LIMIT || z >= Z_LIMIT) return false;
      const col = Math.floor((x + X_LIMIT) / MASK_STEP);
      const row = Math.floor((z + Z_LIMIT) / MASK_STEP);
      return pixels[row * MASK_WIDTH + col] === 255;
    },
  };
}

export function createProjectOverlay(scene, heightAt, targets) {
  const marks = new THREE.Group();
  marks.name = "Suivi des travaux et activités";
  const solids = new THREE.Group();
  solids.name = "Aménagements terminés du suivi";
  scene.add(marks, solids);
  const originals = maskOriginals(targets);
  const displayed = new Map();
  const palette = new Map();

  function materialFor(status, style) {
    const key = `${status}:${style}`;
    if (!palette.has(key)) {
      const color = statusColors[status];
      const material = style === "stroke" ? new THREE.MeshBasicMaterial({
        color, side: THREE.DoubleSide, toneMapped: false, polygonOffset: true, polygonOffsetFactor: -1,
      }) : new THREE.MeshStandardMaterial({
        color, side: THREE.DoubleSide, roughness: .88, transparent: style === "preview",
        depthWrite: style === "solid", opacity: style === "solid" ? 1 : .28,
      });
      palette.set(key, material);
    }
    return palette.get(key);
  }

  function addMesh(positions, style, record) {
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
    if (style !== "stroke") geometry.computeVertexNormals();
    const mesh = new THREE.Mesh(geometry, materialFor(record.status, style));
    mesh.name = record.title;
    mesh.userData = { recordId: record.id, kind: record.kind, status: record.status, version: record.version };
    mesh.castShadow = style === "solid";
    mesh.receiveShadow = style === "solid";
    (style === "solid" ? solids : marks).add(mesh);
    return mesh;
  }

  return {
    update(records, version) {
      const removals = [];
      const remaining = new Set();
      for (const record of records) {
        if (record.version > version) continue;
        const ring = footprint(record);
        const buildable = version > 0 && record.version > 0;
        const done = buildable && record.status === "done";
        const volume = buildable && ring && record.height > 0 && (record.kind === "work" || record.kind === "activity");
        if (done && ring && record.kind === "remove") removals.push(record);
        const key = JSON.stringify([record.shape, record.points, record.radius, record.title,
          record.status, record.version, record.kind, record.height, done]);
        const prior = displayed.get(record.id);
        remaining.add(record.id);
        if (prior?.key === key) continue;
        if (prior) for (const mesh of prior.meshes) {
          mesh.removeFromParent();
          mesh.geometry.dispose();
        }
        const paths = pathsFor(record, ring);
        const stroke = [];
        addStrokes(stroke, paths, heightAt, .18, record.kind === "remove");
        if (volume) addStrokes(stroke, paths, heightAt, record.height + .14, false);
        const meshes = [addMesh(stroke, "stroke", record)];
        if (volume) {
          const positions = volumePositions(ring, heightAt, record.height);
          if (positions.length) meshes.push(addMesh(positions, done ? "solid" : "preview", record));
        }
        displayed.set(record.id, { key, meshes });
      }
      for (const [id, { meshes }] of displayed) {
        if (remaining.has(id)) continue;
        for (const mesh of meshes) {
          mesh.removeFromParent();
          mesh.geometry.dispose();
        }
        displayed.delete(id);
      }
      originals.set(removals);
    },
    syncTargets: originals.sync,
    isCleared: originals.covers,
    get solids() { return solids.children.length ? solids : null; },
  };
}
