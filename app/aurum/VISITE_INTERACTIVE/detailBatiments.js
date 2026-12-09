import { Float32BufferAttribute } from "three";

const treated = new WeakSet();
const wallEdgeAttribute = "buildingEdgeDistance";
const finishAttribute = "buildingFinish";

const noiseGLSL = `
float buildingHash(vec3 cell) {
  vec3 p = fract(cell * vec3(.1031, .1030, .0973));
  p += dot(p, p.yzx + 33.33);
  return fract((p.x + p.y) * p.z);
}

float buildingNoise(vec3 point) {
  vec3 i = floor(point);
  vec3 f = fract(point);
  f = f * f * (3.0 - 2.0 * f);
  vec2 low = vec2(
    mix(buildingHash(i), buildingHash(i + vec3(1,0,0)), f.x),
    mix(buildingHash(i + vec3(0,1,0)), buildingHash(i + vec3(1,1,0)), f.x)
  );
  vec2 high = vec2(
    mix(buildingHash(i + vec3(0,0,1)), buildingHash(i + vec3(1,0,1)), f.x),
    mix(buildingHash(i + vec3(0,1,1)), buildingHash(i + vec3(1,1,1)), f.x)
  );
  return mix(mix(low.x, low.y, f.y), mix(high.x, high.y, f.y), f.z);
}

vec3 buildingBump(vec3 dx, vec3 dy, vec3 surfaceNormal, vec2 heightGradient, float side) {
  vec3 r1 = cross(dy, surfaceNormal);
  vec3 r2 = cross(surfaceNormal, dx);
  float determinant = dot(dx, r1) * side;
  if (abs(determinant) < 1e-8) return surfaceNormal;
  vec3 gradient = sign(determinant) * (heightGradient.x * r1 + heightGradient.y * r2);
  return normalize(abs(determinant) * surfaceNormal - gradient);
}
`;

const wallGLSL = `
float buildingMacro = buildingNoise(vBuildingLocal * vec3(1.3, .46, 1.3)) - .5;
float buildingMicro = (buildingNoise(vBuildingLocal * 13.0) - .5) * buildingGrainFade;
float buildingEave = 1.0 - smoothstep(.015, .27, vBuildingEdges.x);
float buildingFoot = 1.0 - smoothstep(.04, .40, vBuildingEdges.y);
float buildingTone = .24 * buildingMacro + .12 * buildingMicro - .20 * buildingEave - .13 * buildingFoot;
float buildingHeight = .010 * buildingMicro;
float buildingRoughness = .88 + .09 * buildingMacro;
`;

const roofGLSL = `
float buildingMacro = buildingNoise(vBuildingLocal * 1.15) - .5;
float buildingMicro = (buildingNoise(vBuildingLocal * 9.0) - .5) * buildingGrainFade;
float buildingTone = .18 * buildingMacro + .09 * buildingMicro;
float buildingHeight = .006 * buildingMicro;
float buildingRoughness = .74 + .15 * buildingMacro;
`;

// Une valeur par face dans la géométrie des profils. La finition utilise les matériaux d’origine.
const wallProfileGLSL = `
if (vBuildingFinish > 2.5) {
  float aggregate = (buildingNoise(vBuildingLocal * 22.0) - .5) * buildingGrainFade;
  buildingTone += -.18 + .19 * aggregate + .12 * buildingMacro;
  buildingHeight += .008 * aggregate;
  buildingRoughness = .96;
}
`;

const roofProfileGLSL = `
if (vBuildingFinish > 3.5) {
  buildingTone -= .22; // Faîtage ou arêtier sur une jonction de pans.
  buildingRoughness = .86;
} else if (vBuildingFinish > 1.5) {
  buildingTone -= .48; // Sous-face.
  buildingHeight *= .45;
  buildingRoughness = .90;
} else if (vBuildingFinish > .5) {
  buildingTone -= .31; // Bandeau extérieur de rive.
  buildingRoughness = .88;
}
`;

function materialRole(material) {
  if (!material?.isMeshStandardMaterial) return undefined;
  const name = material.name.normalize().toLowerCase();
  if (material.map && name.startsWith("toitures")) return "roof";
  if (name.startsWith("façade") && name.includes("enduit de présentation")) return "wall";
}

function finishMaterial(original, role, profile) {
  const material = original.clone();
  const wall = role === "wall";
  const originalKey = original.customProgramCacheKey();
  material.customProgramCacheKey = () => `${originalKey}|village-finition-2-${role}-${Number(profile)}`;
  material.onBeforeCompile = function (shader, renderer) {
    original.onBeforeCompile.call(this, shader, renderer);
    shader.vertexShader = shader.vertexShader
      .replace("#include <common>", `#include <common>
        varying vec3 vBuildingLocal;
        ${wall ? `attribute vec2 ${wallEdgeAttribute}; varying vec2 vBuildingEdges;` : ""}
        ${profile ? `attribute float ${finishAttribute}; varying float vBuildingFinish;` : ""}
      `)
      .replace("#include <begin_vertex>", `#include <begin_vertex>
        vBuildingLocal = position;
        ${wall ? `vBuildingEdges = ${wallEdgeAttribute};` : ""}
        ${profile ? `vBuildingFinish = ${finishAttribute};` : ""}
      `);
    shader.fragmentShader = shader.fragmentShader
      .replace("#include <common>", `#include <common>
        varying vec3 vBuildingLocal;
        ${wall ? "varying vec2 vBuildingEdges;" : ""}
        ${profile ? "varying float vBuildingFinish;" : ""}
        ${noiseGLSL}
      `)
      .replace("#include <map_fragment>", `#include <map_fragment>
        float buildingFade = 1.0 - smoothstep(28.0, 76.0, length(vViewPosition));
        float buildingPixel = max(length(dFdx(vBuildingLocal)), length(dFdy(vBuildingLocal)));
        float buildingGrainFade = 1.0 - smoothstep(.035, .105, buildingPixel);
        ${wall ? wallGLSL : roofGLSL}
        ${profile ? (wall ? wallProfileGLSL : roofProfileGLSL) : ""}
        diffuseColor.rgb *= 1.0 + buildingFade * buildingTone;
      `)
      .replace("#include <roughnessmap_fragment>", `#include <roughnessmap_fragment>
        roughnessFactor = mix(roughnessFactor, buildingRoughness, buildingFade);
      `)
      .replace("#include <normal_fragment_maps>", `#include <normal_fragment_maps>
        vec2 buildingGradient = vec2(dFdx(buildingHeight), dFdy(buildingHeight)) * buildingFade;
        vec3 buildingDx = dFdx(-vViewPosition);
        vec3 buildingDy = dFdy(-vViewPosition);
        if (buildingFade > 0.0) normal = buildingBump(buildingDx, buildingDy, normal, buildingGradient, faceDirection);
      `);
  };
  return material;
}

function pointKey(position, index) {
  return `${Math.round(position.getX(index) * 1000)},${Math.round(position.getZ(index) * 1000)}`;
}

// L’export place les primitives du bâti dans le même repère métrique.
// Les contacts verticaux mur-toit donnent les distances aux rives et aux pieds.
function wallExtents(meshes) {
  const roofs = new Map();
  const feet = new Map();
  for (const { mesh, role } of meshes) {
    const position = mesh.geometry.getAttribute("position");
    for (let i = 0; i < position.count; i++) {
      const key = pointKey(position, i);
      const height = position.getY(i);
      if (role === "roof") {
        if (!roofs.has(key)) roofs.set(key, []);
        roofs.get(key).push(height);
      } else {
        feet.set(key, Math.min(height, feet.get(key) ?? height));
      }
    }
  }
  return { roofs, feet };
}

function addWallExtents(mesh, { roofs, feet }) {
  const position = mesh.geometry.getAttribute("position");
  const edges = new Float32Array(position.count * 2);
  for (let i = 0; i < position.count; i++) {
    const key = pointKey(position, i);
    const y = position.getY(i);
    let distanceToEave = .80;
    for (const height of roofs.get(key) ?? []) {
      if (height >= y - .001) distanceToEave = Math.min(distanceToEave, Math.max(0, height - y));
    }
    edges[2 * i] = distanceToEave;
    edges[2 * i + 1] = Math.max(0, y - feet.get(key));
  }
  mesh.geometry = mesh.geometry.clone();
  mesh.geometry.setAttribute(wallEdgeAttribute, new Float32BufferAttribute(edges, 2));
}

export function detailBuildings(group, renderer) {
  if (!group || renderer?.isWebGPURenderer || treated.has(group)) return;
  const meshes = [];
  group.traverse(mesh => {
    if (!mesh.isMesh || !mesh.geometry.hasAttribute("position")) return;
    const role = materialRole(mesh.material);
    if (role) meshes.push({ mesh, role });
  });
  const extents = wallExtents(meshes);
  const materials = new Map();
  const profiledMaterials = new Map();
  for (const { mesh, role } of meshes) {
    if (role === "wall") addWallExtents(mesh, extents);
    const profile = mesh.geometry.hasAttribute(finishAttribute);
    const cache = profile ? profiledMaterials : materials;
    if (!cache.has(mesh.material)) cache.set(mesh.material, finishMaterial(mesh.material, role, profile));
    mesh.material = cache.get(mesh.material);
  }
  treated.add(group);
}
