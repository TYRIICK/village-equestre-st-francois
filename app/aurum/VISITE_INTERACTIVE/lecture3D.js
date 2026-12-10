import * as THREE from "three";
import { flowColors, flowShown, lineStations, shiftLine, wayColors } from "./lectureCarte.js";

function subdivide(points, step) {
  const sampled = [points[0]];
  for (let index = 1; index < points.length; index++) {
    const [x, z] = points[index - 1], [ex, ez] = points[index];
    const length = Math.hypot(ex - x, ez - z);
    if (!length) continue;
    const count = Math.ceil(length / step);
    for (let part = 1; part <= count; part++) sampled.push([x + (ex - x) * part / count, z + (ez - z) * part / count]);
  }
  return sampled;
}

export function band(points, width, lift, ground, color, opacity, order = 10) {
  const path = subdivide(points, 1.3);
  const right = shiftLine(path, width / 2);
  const left = shiftLine(path, -width / 2);
  const vertices = [];
  function append([x, z]) { vertices.push(x, ground(x, z) + lift, z); }
  for (let index = 1; index < path.length; index++) {
    append(left[index - 1]); append(right[index - 1]); append(right[index]);
    append(left[index - 1]); append(right[index]); append(left[index]);
  }
  return sceneMesh(vertices, color, opacity, order);
}

function sceneMesh(vertices, color, opacity, order) {
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute("position", new THREE.Float32BufferAttribute(vertices, 3));
  const material = new THREE.MeshBasicMaterial({
    color, opacity, transparent: opacity < 1, depthWrite: false, side: THREE.DoubleSide, toneMapped: false,
  });
  const mesh = new THREE.Mesh(geometry, material);
  mesh.renderOrder = order;
  return mesh;
}

function arrows(flow, ground) {
  const vertices = [];
  for (const { x, z, direction: [dx, dz] } of lineStations(flow.line, 10, flow.direction === "retour" ? 7 : 4)) {
    const spot = (forward, side) => {
      const east = x + dx * forward - dz * side, south = z + dz * forward + dx * side;
      return [east, ground(east, south) + .36, south];
    };
    const left = spot(-2.1, 1.15), right = spot(-2.1, -1.15), point = spot(1.7, 0), inside = spot(-.85, 0);
    vertices.push(...left, ...point, ...inside, ...inside, ...point, ...right);
  }
  return sceneMesh(vertices, 0xfff8de, .98, 14);
}

function placard(text, point, ground) {
  const canvas = document.createElement("canvas");
  const context = canvas.getContext("2d");
  const font = '700 31px "DM Sans", sans-serif';
  context.font = font;
  canvas.width = Math.ceil(context.measureText(text).width + 44);
  canvas.height = 57;
  context.beginPath();
  context.roundRect(0, 0, canvas.width, canvas.height, 9);
  context.fillStyle = "#fffbf0";
  context.fill();
  context.textBaseline = "middle";
  context.font = font;
  context.fillStyle = "#202d28";
  context.fillText(text, 22, 30);
  const texture = new THREE.CanvasTexture(canvas);
  texture.colorSpace = THREE.SRGBColorSpace;
  const material = new THREE.SpriteMaterial({ map: texture, depthWrite: false, toneMapped: false });
  const sprite = new THREE.Sprite(material);
  sprite.scale.set(canvas.width * .062, canvas.height * .062, 1);
  sprite.position.set(point[0], ground(...point) + 3.2, point[1]);
  return sprite;
}

function addContourLines(group, contours) {
  const major = [], minor = [];
  for (const [height, segments] of contours) {
    const positions = Number.isInteger(height) ? major : minor;
    for (const [[x, z], [ex, ez]] of segments) {
      positions.push(x, height + .075, z, ex, height + .075, ez);
    }
  }
  for (const [positions, color, opacity] of [[major, 0x3e6453, .88], [minor, 0xd5e1ba, .63]]) {
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
    const material = new THREE.LineBasicMaterial({ color, transparent: true, opacity, depthWrite: false, toneMapped: false });
    const lines = new THREE.LineSegments(geometry, material);
    lines.renderOrder = 8;
    group.add(lines);
  }
}

export function createReadingOverlays(scene, data, ground) {
  const roads = new THREE.Group(), direction = new THREE.Group(), footprints = new THREE.Group();
  const facilities = new THREE.Group(), names = new THREE.Group();
  const relief = new THREE.Group();
  relief.visible = false;
  const wayTargets = new Map(), flowTargets = new Map(), buildingTargets = new Map(), landTargets = new Map();
  for (const way of data.ways) {
    const group = new THREE.Group();
    group.add(
      band(way.points, way.width + .85, .19, ground, 0xfff6df, .88),
      band(way.points, way.width, .23, ground, wayColors[way.kind], .88, 11),
    );
    roads.add(group);
    wayTargets.set(way.id, group.children[1]);
    names.add(placard(way.short, way.kind === "road" ? [-74, 26] : way.point, ground));
  }
  for (const flow of data.flows) {
    const group = new THREE.Group();
    group.add(band(flow.line, flow.kind === "public" ? 1.45 : 1.85, .30, ground, flowColors[flow.kind], .92, 12), arrows(flow, ground));
    direction.add(group);
    flowTargets.set(flow.id, group);
  }
  const closed = points => points[0][0] === points.at(-1)[0] && points[0][1] === points.at(-1)[1] ?
    points : [...points, points[0]];
  for (const building of data.buildings.filter(item => item.local)) {
    const group = new THREE.Group();
    for (const [outer] of building.polygons) {
      group.add(band(closed(outer), .58, .25, ground, building.priority ? 0xf6c969 : 0xf2e5b7, .83));
    }
    footprints.add(group);
    buildingTargets.set(building.id, group);
  }
  for (const use of data.facilities) {
    const bandMesh = band(closed(use.points), .85, .22, ground, 0xffd19b, .94);
    facilities.add(bandMesh);
    landTargets.set(use.id, bandMesh);
  }
  scene.add(roads, direction, footprints, facilities, names, relief);
  return ({ mode, filter, entry }, groundView) => {
    roads.visible = direction.visible = mode === "traffic";
    names.visible = roads.visible && !groundView;
    footprints.visible = mode === "buildings" && !groundView;
    facilities.visible = mode === "land";
    relief.visible = mode === "relief" && !groundView;
    if (relief.visible && !relief.children.length) addContourLines(relief, data.contours());
    for (const way of data.ways) {
      wayTargets.get(way.id).material.opacity = entry?.type === "way" && entry.id === way.id ? 1 : .86;
    }
    for (const flow of data.flows) {
      const group = flowTargets.get(flow.id);
      group.visible = flowShown(flow, filter);
      group.children[0].material.opacity = entry?.type === "flow" && entry.id !== flow.id ? .58 : .92;
    }
    for (const [id, group] of buildingTargets) {
      for (const mesh of group.children) mesh.material.opacity = entry?.type === "building" && entry.id !== id ? .44 : .90;
    }
    for (const [id, mesh] of landTargets) mesh.material.opacity = entry?.type === "land" && entry.id !== id ? .55 : .94;
  };
}
