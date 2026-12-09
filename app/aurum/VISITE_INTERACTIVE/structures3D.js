import * as THREE from "three";

// IGN BD ORTHO, 4 pixels par mètre. Les ombres masquent une partie du bord du bassin.
const waterOutline = [[829, 1397], [881, 1378], [888, 1398], [837, 1417]]
  .map(([x, y]) => [(x - 920) / 4, (y - 1140) / 4]);
const copingWidth = .28;
const deckOffset = .025;

function between(a, b, t = .5) {
  return [THREE.MathUtils.lerp(a[0], b[0], t), THREE.MathUtils.lerp(a[1], b[1], t)];
}

function outsideRing(ring, width) {
  const outward = ring.map(([x, z], i) => {
    const [u, v] = ring[(i + 1) % ring.length];
    const length = Math.hypot(u - x, v - z);
    return [(v - z) / length, (x - u) / length];
  });
  return ring.map(([x, z], i) => {
    const [ax, az] = outward[(i + ring.length - 1) % ring.length];
    const [bx, bz] = outward[i];
    const scale = width / (1 + ax * bx + az * bz);
    return [x + (ax + bx) * scale, z + (az + bz) * scale];
  });
}

function presentationLevel([a, b, c, d], ground) {
  const lengthSteps = Math.ceil(2 * Math.hypot(b[0] - a[0], b[1] - a[1]));
  const widthSteps = Math.ceil(2 * Math.hypot(d[0] - a[0], d[1] - a[1]));
  let high = -Infinity;
  for (let u = 0; u <= lengthSteps; u++) {
    const north = between(a, b, u / lengthSteps);
    const south = between(d, c, u / lengthSteps);
    for (let v = 0; v <= widthSteps; v++) high = Math.max(high, ground(...between(north, south, v / widthSteps)));
  }
  return high + .018;
}

function mesh(name, positions, material, texturePeriod = 1) {
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  if (material.normalMap) {
    const uv = [];
    for (let i = 0; i < positions.length; i += 3) uv.push(positions[i] / texturePeriod, positions[i + 2] / texturePeriod);
    geometry.setAttribute("uv", new THREE.Float32BufferAttribute(uv, 2));
  }
  geometry.computeVertexNormals();
  const result = new THREE.Mesh(geometry, material);
  result.name = name;
  result.receiveShadow = true;
  return result;
}

function terracePositions(ring, ground) {
  const positions = [];
  function add(a, b, c, divisions) {
    if (divisions === 0) {
      for (const [x, z] of [a, b, c]) positions.push(x, ground(x, z) + deckOffset, z);
      return;
    }
    const ab = between(a, b), bc = between(b, c), ca = between(c, a);
    add(a, ab, ca, divisions - 1);
    add(ab, b, bc, divisions - 1);
    add(ca, bc, c, divisions - 1);
    add(ab, bc, ca, divisions - 1);
  }
  const plan = ring.map(([x, z]) => new THREE.Vector2(x, z));
  for (const [i, j, k] of THREE.ShapeUtils.triangulateShape(plan, [])) {
    const [a, b, c] = [ring[i], ring[j], ring[k]];
    const signedArea = (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]);
    if (signedArea > 0) add(a, c, b, 3);
    else add(a, b, c, 3);
  }
  return positions;
}

function waterMaterial() {
  const size = 64;
  const data = new Uint8Array(size * size * 4);
  const waves = [[1, 2, .052, .5], [3, -2, .049, 1.8], [-3, 4, .041, 2.1],
    [2, 1, .055, 4.2], [-2, 5, .033, 1.5], [4, 7, .019, 2.8]].map(([x, z, strength, phase]) => ({
    x, z, phase, amplitude: strength / Math.hypot(x, z),
  }));
  const turn = 2 * Math.PI;
  for (let row = 0; row < size; row++) {
    for (let col = 0; col < size; col++) {
      const u = col / size, v = row / size;
      const bend = .58 * Math.sin(turn * (u - v));
      let dx = 0, dz = 0;
      for (const { x, z, amplitude, phase } of waves) {
        const slope = amplitude * Math.cos(turn * (x * u + z * v) + bend + phase);
        dx += x * slope;
        dz += z * slope;
      }
      const scale = 127.5 / Math.hypot(dx, dz, 1);
      data.set([Math.round(127.5 - dx * scale), Math.round(127.5 - dz * scale),
        Math.round(127.5 + scale), 255], 4 * (row * size + col));
    }
  }
  const normalMap = new THREE.DataTexture(data, size, size);
  normalMap.wrapS = normalMap.wrapT = THREE.RepeatWrapping;
  normalMap.minFilter = THREE.LinearMipmapLinearFilter;
  normalMap.magFilter = THREE.LinearFilter;
  normalMap.generateMipmaps = true;
  normalMap.needsUpdate = true;
  return new THREE.MeshStandardMaterial({ color: 0x569b99, roughness: .29, normalMap });
}

export function createPhysicalStructures(ground) {
  const group = new THREE.Group();
  group.name = "Structures existantes";
  const pool = new THREE.Group();
  pool.name = "Piscine · contour orthophoto";
  pool.userData = {
    id: "piscine",
    source: "IGN BD ORTHO et MNT LiDAR HD",
    outline: waterOutline.map(point => [...point]),
    note: "Contour estimé dans les zones ombragées. Eau, bord et plage visibles calés sur le terrain.",
  };
  group.add(pool);

  const rim = outsideRing(waterOutline, copingWidth);
  const water = presentationLevel(rim, ground);
  const top = water + .055;
  const point = ([x, z], y) => [x, y, z];
  const waterPoints = waterOutline.map(p => point(p, water));
  const [a, b, c, d] = waterPoints;
  pool.add(mesh("Surface d’eau", [...a, ...c, ...b, ...a, ...d, ...c], waterMaterial(), 2.15));

  const coping = [];
  function quad(a, b, c, d) { coping.push(...a, ...b, ...c, ...a, ...c, ...d); }
  for (let i = 0; i < rim.length; i++) {
    const j = (i + 1) % rim.length;
    const outA = point(rim[i], top), outB = point(rim[j], top);
    const inA = point(waterOutline[i], top), inB = point(waterOutline[j], top);
    const baseA = point(rim[i], Math.min(top - .015, ground(...rim[i]) + deckOffset));
    const baseB = point(rim[j], Math.min(top - .015, ground(...rim[j]) + deckOffset));
    quad(outA, inA, inB, outB);
    quad(waterPoints[i], waterPoints[j], inB, inA);
    quad(baseA, outA, outB, baseB);
  }
  pool.add(mesh("Margelle visible · profil indicatif", coping, new THREE.MeshStandardMaterial({
    color: 0xc0bca8, roughness: .78,
  })));

  // Plage claire lisible au nord-ouest, en continuité avec la margelle.
  const terrace = [[-27, 61.5], [-21.5, 59.25], between(rim[0], rim[1], .20),
    rim[0], rim[3], [-23.25, 71]];
  pool.add(mesh("Plage nord-ouest visible", terracePositions(terrace, ground),
    new THREE.MeshStandardMaterial({ color: 0xa39f91, roughness: .89 })));
  return group;
}
