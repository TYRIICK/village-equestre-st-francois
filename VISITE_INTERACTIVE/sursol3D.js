import * as THREE from "three";

function aboveGround(patch, x, z) {
  const u = THREE.MathUtils.clamp(x - patch.x, 0, patch.width - 1);
  const v = THREE.MathUtils.clamp(z - patch.z, 0, patch.height - 1);
  const i = Math.min(Math.floor(u), patch.width - 2), j = Math.min(Math.floor(v), patch.height - 2);
  const offset = j * patch.width + i;
  const lerp = THREE.MathUtils.lerp;
  return lerp(
    lerp(patch.values[offset], patch.values[offset + 1], u - i),
    lerp(patch.values[offset + patch.width], patch.values[offset + patch.width + 1], u - i),
    v - j,
  );
}

function cover(points, patch, ground, material) {
  const ring = points.map(([x, z]) => new THREE.Vector2(x, z));
  const faces = THREE.ShapeUtils.triangulateShape(ring, []);
  const positions = [];
  function vertex({ x, y: z }) {
    positions.push(x, ground(x, z) + Math.max(.18, aboveGround(patch, x, z)), z);
  }
  function face(a, b, c) {
    if (Math.max(a.distanceTo(b), b.distanceTo(c), c.distanceTo(a)) <= 2.3) {
      vertex(a); vertex(b); vertex(c);
      return;
    }
    const ab = a.clone().lerp(b, .5), bc = b.clone().lerp(c, .5), ca = c.clone().lerp(a, .5);
    face(a, ab, ca); face(ab, b, bc); face(ca, bc, c); face(ab, bc, ca);
  }
  for (const [a, b, c] of faces) face(ring[c], ring[b], ring[a]);
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geometry.computeVertexNormals();
  const mesh = new THREE.Mesh(geometry, material);
  mesh.receiveShadow = true;
  return mesh;
}

export function createSurfaceStudies(structures, patches, ground) {
  const root = new THREE.Group();
  root.name = "Sursol LiDAR à identifier";
  root.visible = false;
  const material = new THREE.MeshStandardMaterial({
    color: 0xcd944e, roughness: .88, side: THREE.DoubleSide, transparent: true, opacity: .76, depthWrite: false,
  });
  for (const item of structures) {
    const patch = patches[item.id];
    if (!patch) continue;
    const mesh = cover(item.points, patch, ground, material);
    mesh.name = item.label;
    mesh.userData.source = "MNH LiDAR HD IGN";
    mesh.userData.structureId = item.id;
    root.add(mesh);
  }
  return root;
}
