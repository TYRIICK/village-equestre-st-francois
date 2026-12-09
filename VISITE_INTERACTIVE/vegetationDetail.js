import * as THREE from "three";

const CAPACITY = 24;
const VARIANTS = 4;
const TAU = Math.PI * 2;
const UP = new THREE.Vector3(0, 1, 0);

function randomSeed(seed) {
  return () => {
    seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
    return seed / 4294967296;
  };
}

function canvasTexture(size, makeImage, anisotropy, color = true) {
  const canvas = document.createElement("canvas");
  [canvas.width, canvas.height] = size;
  makeImage(canvas.getContext("2d"), ...size);
  const texture = new THREE.CanvasTexture(canvas);
  texture.anisotropy = anisotropy;
  if (color) texture.colorSpace = THREE.SRGBColorSpace;
  return texture;
}

function foliageAtlas(ctx, w) {
  const size = w / 2;
  const tone = ["#314b22", "#3e5b29", "#4d6c31", "#59773b", "#6e8742", "#80984c", "#92a258"];
  for (let tile = 0; tile < 4; tile++) {
    const random = randomSeed(7127 + tile * 209);
    ctx.save();
    ctx.translate((tile % 2 + .5) * size, (Math.floor(tile / 2) + .5) * size);
    ctx.scale(size, size);
    // Broad leaves behind the outer layer close the interior while the perimeter keeps gaps.
    for (let i = 0; i < 420; i++) {
      const rear = i < 180;
      const angle = random() * TAU;
      const radial = Math.sqrt(random());
      const rim = .385 + .036 * Math.sin(3 * angle + tile) + .020 * Math.cos(7 * angle - tile);
      const reach = radial * rim;
      const length = (rear ? .125 + random() * .057 : .070 + random() * .058) * (1 - .30 * radial);
      const breadth = length * (.30 + random() * .16);
      const shade = Math.floor(random() * 4) + (rear ? 0 : Math.sin(angle) < .15 ? 3 : 2);
      ctx.save();
      ctx.translate(reach * Math.cos(angle), reach * Math.sin(angle));
      ctx.rotate(angle + (random() - .5) * 2.6);
      ctx.fillStyle = tone[shade];
      ctx.beginPath();
      ctx.moveTo(-length * .5, 0);
      ctx.bezierCurveTo(-length * .21, -breadth, length * .22, -breadth * .62, length * .57, 0);
      ctx.bezierCurveTo(length * .20, breadth * .66, -length * .17, breadth * .86, -length * .5, 0);
      ctx.closePath();
      ctx.fill();
      if (!rear && i % 3 === 0) {
        ctx.strokeStyle = "rgba(180, 191, 107, .46)";
        ctx.lineWidth = .0025;
        ctx.beginPath();
        ctx.moveTo(-length * .42, 0);
        ctx.quadraticCurveTo(0, breadth * .17, length * .43, 0);
        ctx.stroke();
      }
      ctx.restore();
    }
    ctx.restore();
  }
}

function barkGrain(ctx, w, h, monochrome) {
  const random = randomSeed(9527);
  const image = ctx.createImageData(w, h);
  const [red, green, blue] = monochrome ? [123, 123, 123] : [94, 75, 58];
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const u = x / w * TAU, v = y / h * TAU;
      const groove = Math.sin(17 * u + .36 * Math.sin(v * 2 + u)
        + .43 * Math.sin(3 * u - v) + .09 * Math.sin(11 * v));
      const ridge = Math.sin(49 * u - .9 * Math.sin(v * 3 + u * 2));
      const fibre = 13 * groove + 8 * ridge + 7 * Math.sin(6 * u + v) + 12 * random();
      const offset = (y * w + x) * 4;
      image.data[offset] = red + fibre;
      image.data[offset + 1] = green + fibre;
      image.data[offset + 2] = blue + fibre;
      image.data[offset + 3] = 255;
    }
  }
  ctx.putImageData(image, 0, 0);
}

function emptyShape() {
  return { positions: [], uvs: [], indices: [] };
}

function geometry(shape) {
  const mesh = new THREE.BufferGeometry();
  mesh.setAttribute("position", new THREE.Float32BufferAttribute(shape.positions, 3));
  mesh.setAttribute("uv", new THREE.Float32BufferAttribute(shape.uvs, 2));
  mesh.setIndex(shape.indices);
  mesh.computeVertexNormals();
  return mesh;
}

function tube(shape, points, sizes, sides = 6) {
  const offset = shape.positions.length / 3;
  const direction = new THREE.Vector3(), a = new THREE.Vector3(), b = new THREE.Vector3();
  const vertex = new THREE.Vector3();
  let length = 0;
  points.forEach((point, row) => {
    if (row) length += point.distanceTo(points[row - 1]);
    direction.subVectors(points[Math.min(row + 1, points.length - 1)], points[Math.max(0, row - 1)]).normalize();
    a.crossVectors(direction, Math.abs(direction.y) > .85 ? new THREE.Vector3(1, 0, 0) : UP).normalize();
    b.crossVectors(direction, a);
    for (let side = 0; side <= sides; side++) {
      const angle = side * TAU / sides;
      vertex.copy(point).addScaledVector(a, sizes[row] * Math.cos(angle))
        .addScaledVector(b, sizes[row] * Math.sin(angle));
      shape.positions.push(vertex.x, vertex.y, vertex.z);
      shape.uvs.push(side / sides, length * 2.8);
      if (row > 0 && side < sides) {
        const p = offset + (row - 1) * (sides + 1) + side;
        const q = p + sides + 1;
        shape.indices.push(p, p + 1, q, p + 1, q + 1, q);
      }
    }
  });
}

function card(shape, center, width, tall, yaw, pitch, tile) {
  const offset = shape.positions.length / 3;
  const direction = new THREE.Vector3(Math.cos(yaw), 0, Math.sin(yaw));
  const across = new THREE.Vector3(-direction.z * pitch, 1, direction.x * pitch).normalize();
  const translation = new THREE.Vector3();
  for (const [x, y] of [[-.5, -.5], [.5, -.5], [.5, .5], [-.5, .5]]) {
    translation.copy(center).addScaledVector(direction, x * width).addScaledVector(across, y * tall);
    const radius = Math.max(1, Math.hypot(translation.x, translation.z) / 1.1);
    shape.positions.push(translation.x / radius, THREE.MathUtils.clamp(translation.y, .35, 1), translation.z / radius);
    const pad = .006;
    shape.uvs.push(tile % 2 * .5 + pad + (x + .5) * (.5 - pad * 2),
      .5 * (1 - Math.floor(tile / 2)) + pad + (y + .5) * (.5 - pad * 2));
  }
  shape.indices.push(offset, offset + 1, offset + 2, offset, offset + 2, offset + 3);
}

function crownGeometry(variant) {
  const random = randomSeed(31077 + 223 * variant);
  const branches = emptyShape(), leaves = emptyShape();
  const lean = (random() - .5) * .22;
  const tip = new THREE.Vector3(lean * .9, .88, .04);
  const trunk = [
    new THREE.Vector3(0, -.022, 0), new THREE.Vector3(lean * .1, .20, -.016),
    new THREE.Vector3(lean * .6, .39, .027), new THREE.Vector3(lean, .61, .004), tip,
  ];
  tube(branches, trunk, [.081, .054, .038, .025, .006], 7);
  const angle0 = random() * TAU;
  for (let k = 0; k < 10; k++) {
    const angle = angle0 + 2.399963 * k + (random() - .5) * .45;
    const reach = .41 + random() * .42;
    const branchY = .54 + .29 * random();
    const source = new THREE.Vector3(lean * .54, .33 + random() * .24, 0);
    const joint = new THREE.Vector3(Math.cos(angle) * reach * .46, branchY - .15, Math.sin(angle) * reach * .46);
    const end = new THREE.Vector3(Math.cos(angle) * reach, branchY, Math.sin(angle) * reach);
    tube(branches, [source, joint, end], [.024, .012, .0025], 5);
    for (let fork = 0; fork < 3; fork++) {
      const yaw = angle + (fork - 1) * .81 + (random() - .5) * .42;
      const twigTip = end.clone().add(new THREE.Vector3(Math.cos(yaw) * .17,
        .038 + random() * .10, Math.sin(yaw) * .17));
      tube(branches, [joint.clone().lerp(end, .63), end, twigTip], [.008, .005, .0016], 4);
      for (let plane = 0; plane < 4; plane++) {
        const direction = yaw + plane * Math.PI * .41;
        const center = end.clone().lerp(twigTip, .40 + random() * .60);
        center.x += Math.cos(direction) * .09;
        center.z += Math.sin(direction) * .09;
        center.y += (random() - .5) * .09;
        const pitch = (plane % 2 ? 1 : -1) * (.32 + random() * 2.20);
        card(leaves, center, .45 + random() * .22, .22 + random() * .126,
          direction, pitch, (k + fork + plane) % 4);
      }
    }
    const inner = joint.clone().lerp(end, .58);
    inner.y += .095;
    card(leaves, inner, .54 + random() * .14, .26 + random() * .1, angle + .42, .65 + random(), k % 4);
    card(leaves, inner, .52 + random() * .17, .24 + random() * .1, angle - .82, -.55 - random(), (k + 1) % 4);
  }
  // Shallow tilted layers connect the lobes in a ground view and fill the crown from above.
  for (let k = 0; k < 12; k++) {
    const angle = k * 2.399963 + angle0 + .62;
    const reach = .41 + random() * .26;
    const center = new THREE.Vector3(Math.cos(angle) * reach, .52 + random() * .14, Math.sin(angle) * reach);
    card(leaves, center, .48 + random() * .16, .20 + random() * .11,
      angle + .52, .48 + random() * 2.25, (k + 2) % 4);
  }
  for (let k = 0; k < 22; k++) {
    const angle = k * 2.399963 + angle0;
    const reach = .08 + random() * .51;
    const center = tip.clone().add(new THREE.Vector3(Math.cos(angle) * reach,
      .106 * (random() - .5), Math.sin(angle) * reach));
    card(leaves, center, .46 + random() * .19, .23 + random() * .13, angle, .48 + random() * 2.15, k % 4);
  }
  return [geometry(branches), geometry(leaves)];
}

function anchors(data, groundAt) {
  const rows = Array.isArray(data) ? data : data?.couronnes;
  if (!Array.isArray(rows)) return [];
  return rows.flatMap((row, id) => {
    const { x_m: x, y_m: north, rayon_m: radius, hauteur_m: height, z_sol_m: altitude } = row;
    if (![x, north, radius, height, altitude].every(Number.isFinite) || radius <= 0 || height <= 0) return [];
    const z = -north;
    const ground = groundAt(x, z);
    const random = randomSeed(1903 + id * 5417);
    const tone = .77 + random() * .25;
    return [{ id, x, z, y: Number.isFinite(ground) ? ground : altitude, radius, height,
      yaw: random() * TAU, prototype: Math.floor(random() * VARIANTS),
      color: new THREE.Color(tone, .89 + random() * .12, tone * (.82 + random() * .14)) }];
  });
}

function components(mesh, group) {
  const position = mesh.geometry.getAttribute("position");
  const index = mesh.geometry.index?.array;
  const parent = new Int32Array(position.count).fill(-1);
  const find = id => {
    while (parent[id] >= 0) {
      if (parent[parent[id]] >= 0) parent[id] = parent[parent[id]];
      id = parent[id];
    }
    return id;
  };
  const union = (a, b) => {
    a = find(a); b = find(b);
    if (a === b) return;
    if (parent[a] > parent[b]) [a, b] = [b, a];
    parent[a] += parent[b];
    parent[b] = a;
  };
  const repeated = new Map();
  for (let i = 0; i < position.count; i++) {
    const key = [position.getX(i), position.getY(i), position.getZ(i)].join("/");
    const previous = repeated.get(key);
    if (previous !== undefined) union(previous, i);
    else repeated.set(key, i);
  }
  if (index) {
    for (let i = 0; i < index.length; i += 3) {
      union(index[i], index[i + 1]);
      union(index[i], index[i + 2]);
    }
  } else {
    for (let i = 0; i < position.count; i += 3) {
      union(i, i + 1);
      union(i, i + 2);
    }
  }
  const transform = new THREE.Matrix4().copy(group.matrixWorld).invert().multiply(mesh.matrixWorld);
  const byComponent = new Map();
  const point = new THREE.Vector3();
  for (let i = 0; i < position.count; i++) {
    const id = find(i);
    const part = byComponent.get(id) || { ids: [], x: 0, z: 0, bottom: Infinity, top: -Infinity };
    point.fromBufferAttribute(position, i).applyMatrix4(transform);
    part.x += point.x;
    part.z += point.z;
    part.bottom = Math.min(part.bottom, point.y);
    part.top = Math.max(part.top, point.y);
    part.ids.push(i);
    byComponent.set(id, part);
  }
  for (const part of byComponent.values()) {
    part.x /= part.ids.length;
    part.z /= part.ids.length;
  }
  return byComponent.values();
}

function closestAnchor(part, isCrown, trees) {
  let best, priority = Infinity;
  for (const tree of trees) {
    const distance = Math.hypot(part.x - tree.x, part.z - tree.z);
    if (distance > tree.radius + 3) continue;
    const difference = (bottom, top) =>
      Math.abs(part.bottom - tree.y - bottom) + Math.abs(part.top - tree.y - top);
    const score = isCrown
      ? Math.min(difference(.46 * tree.height, tree.height) * 24 + distance,
        difference(.40 * tree.height, .88 * tree.height) * 24 + Math.abs(distance - .47 * tree.radius))
      : difference(-.09, .62 * tree.height) * 24 + distance;
    if (score < priority) { best = tree; priority = score; }
  }
  return best;
}

function maskMaterial(source) {
  const mat = source.clone();
  mat.onBeforeCompile = (shader, renderer) => {
    source.onBeforeCompile(shader, renderer);
    shader.vertexShader = shader.vertexShader
      .replace("#include <common>", "#include <common>\nattribute float proxyDisplay;\nvarying float vProxyDisplay;")
      .replace("#include <begin_vertex>", "#include <begin_vertex>\nvProxyDisplay = proxyDisplay;");
    shader.fragmentShader = shader.fragmentShader
      .replace("#include <common>", "#include <common>\nvarying float vProxyDisplay;")
      .replace("#include <clipping_planes_fragment>",
        "#include <clipping_planes_fragment>\nif (vProxyDisplay < 0.5) discard;");
  };
  mat.customProgramCacheKey = () => source.customProgramCacheKey() + "|vegetation-proxy-display";
  return mat;
}

function proxyMasks(group, meshes, trees) {
  group.updateWorldMatrix(true, true);
  return meshes.map(mesh => {
    const lookup = new Map();
    const isCrown = Boolean(mesh.geometry.getAttribute("color"));
    for (const part of components(mesh, group)) {
      const anchor = closestAnchor(part, isCrown, trees);
      if (!anchor) continue;
      const pack = lookup.get(anchor.id) || [];
      pack.push(...part.ids);
      lookup.set(anchor.id, pack);
    }
    const attr = new THREE.BufferAttribute(new Float32Array(mesh.geometry.getAttribute("position").count).fill(1), 1);
    attr.setUsage(THREE.DynamicDrawUsage);
    mesh.geometry.setAttribute("proxyDisplay", attr);
    mesh.material = Array.isArray(mesh.material) ? mesh.material.map(maskMaterial) : maskMaterial(mesh.material);
    mesh.customDepthMaterial = maskMaterial(mesh.customDepthMaterial || new THREE.MeshDepthMaterial({
      depthPacking: THREE.RGBADepthPacking,
    }));
    mesh.customDistanceMaterial = maskMaterial(mesh.customDistanceMaterial || new THREE.MeshDistanceMaterial());
    return { attr, lookup };
  });
}

function instancedTemplates(layer, renderer) {
  const aniso = Math.min(6, renderer?.capabilities?.getMaxAnisotropy?.() ?? 1);
  const foliage = canvasTexture([512, 512], foliageAtlas, aniso);
  const barkColor = canvasTexture([128, 256], (ctx, w, h) => barkGrain(ctx, w, h, false), aniso);
  const barkBump = canvasTexture([128, 256], (ctx, w, h) => barkGrain(ctx, w, h, true), aniso, false);
  barkColor.wrapT = barkBump.wrapT = THREE.RepeatWrapping;
  const trunk = new THREE.MeshStandardMaterial({ map: barkColor, bumpMap: barkBump, bumpScale: .044, roughness: .88 });
  const leaf = new THREE.MeshStandardMaterial({ map: foliage, roughness: .88, side: THREE.DoubleSide,
    emissive: 0x223218, emissiveIntensity: .12, alphaTest: .37, alphaToCoverage: true });
  return Array.from({ length: VARIANTS }, (_, i) => crownGeometry(i).map((geo, part) => {
    const mesh = new THREE.InstancedMesh(geo, part ? leaf : trunk, CAPACITY);
    mesh.name = part ? "Feuillage ajouré" : "Troncs et rameaux";
    mesh.count = 0;
    mesh.frustumCulled = false;
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    mesh.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    layer.add(mesh);
    return mesh;
  }));
}

export function createDetailedVegetation(proxyGroup, renderer, groundAt, data) {
  if (!proxyGroup || typeof groundAt !== "function") return { update: () => false };
  const trees = anchors(data, groundAt);
  const proxies = [];
  proxyGroup.traverse(mesh => { if (mesh.isMesh && mesh.geometry.getAttribute("position")) proxies.push(mesh); });
  if (!trees.length || !proxies.length) return { update: () => false };
  const layer = new THREE.Group();
  layer.name = "Végétation de proximité";
  layer.userData.activeCount = 0;
  proxyGroup.add(layer);
  const cameraPosition = new THREE.Vector3();
  const previous = new THREE.Vector3(Infinity, Infinity, Infinity);
  const matrix = new THREE.Matrix4(), rotation = new THREE.Quaternion();
  const scale = new THREE.Vector3(), center = new THREE.Vector3();
  let active = new Set(), templates, masks;

  function update(camera) {
    if (!camera || !proxyGroup.visible) return false;
    camera.getWorldPosition(cameraPosition);
    proxyGroup.worldToLocal(cameraPosition);
    if (previous.distanceToSquared(cameraPosition) < 1.44) return false;
    previous.copy(cameraPosition);
    const nearby = [];
    for (const tree of trees) {
      const distance = Math.hypot(cameraPosition.x - tree.x,
        (cameraPosition.y - tree.y - tree.height * .64) * .92, cameraPosition.z - tree.z);
      const retained = active.has(tree.id);
      if (distance < Math.min(78, 42 + tree.radius * 5 + (retained ? 8 : 0))) {
        nearby.push({ tree, score: distance - (retained ? 3.2 : 0) });
      }
    }
    nearby.sort((a, b) => a.score - b.score || a.tree.id - b.tree.id);
    const chosen = nearby.slice(0, CAPACITY).map(entry => entry.tree);
    const next = new Set(chosen.map(tree => tree.id));
    if (next.size === active.size && [...next].every(id => active.has(id))) return false;
    if (!templates) {
      templates = instancedTemplates(layer, renderer);
      masks = proxyMasks(proxyGroup, proxies, trees);
      layer.userData.maskedTrees = new Set(masks.flatMap(mask => [...mask.lookup.keys()])).size;
      layer.userData.mappedVertices = masks.reduce((total, mask) =>
        total + [...mask.lookup.values()].reduce((sum, part) => sum + part.length, 0), 0);
      layer.userData.proxyVertices = masks.reduce((total, mask) => total + mask.attr.count, 0);
    }
    for (const { attr, lookup } of masks) {
      for (const id of new Set([...active, ...next])) {
        if (active.has(id) === next.has(id)) continue;
        for (const index of lookup.get(id) || []) attr.array[index] = next.has(id) ? 0 : 1;
      }
      attr.needsUpdate = true;
    }
    const counts = Array(VARIANTS).fill(0);
    for (const tree of chosen) {
      rotation.setFromAxisAngle(UP, tree.yaw);
      matrix.compose(center.set(tree.x, tree.y, tree.z), rotation, scale.set(tree.radius, tree.height, tree.radius));
      const template = templates[tree.prototype];
      const slot = counts[tree.prototype]++;
      template.forEach(mesh => mesh.setMatrixAt(slot, matrix));
      template[1].setColorAt(slot, tree.color);
    }
    templates.forEach((pair, i) => pair.forEach(mesh => {
      mesh.count = counts[i];
      mesh.instanceMatrix.needsUpdate = true;
      if (mesh.instanceColor) mesh.instanceColor.needsUpdate = true;
    }));
    active = next;
    layer.userData.activeCount = active.size;
    return true;
  }
  return { update };
}
