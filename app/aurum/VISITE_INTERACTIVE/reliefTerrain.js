import * as THREE from "three";

const MIN_GAIN = .72;
const MAX_GAIN = 1.22;
// Même azimut que la lumière de la visite, avec l'incidence rasante d'un estompage.
const light = new THREE.Vector3(56, 61, 82).normalize();

function hillshade({ x, north, height }) {
  const width = x.length, rows = north.length;
  const data = new Uint8Array(width * rows);
  for (let j = 0; j < rows; j++) {
    const south = Math.max(0, j - 1), northward = Math.min(rows - 1, j + 1);
    for (let i = 0; i < width; i++) {
      const west = Math.max(0, i - 1), east = Math.min(width - 1, i + 1);
      const dx = (height[j * width + east] - height[j * width + west]) / (x[east] - x[west]);
      const dn = (height[northward * width + i] - height[south * width + i]) / (north[northward] - north[south]);
      // L'axe Z de la scène pointe vers le sud. La normale locale est (-dx, 1, dn).
      const incidence = (light.y - light.x * dx + light.z * dn) / Math.hypot(dx, 1, dn);
      const gain = THREE.MathUtils.clamp(1 + .88 * (incidence - light.y), MIN_GAIN, MAX_GAIN);
      data[j * width + i] = Math.round(255 * (gain - MIN_GAIN) / (MAX_GAIN - MIN_GAIN));
    }
  }
  const texture = new THREE.DataTexture(data, width, rows, THREE.RedFormat);
  texture.name = "Estompage du MNT LiDAR affiché";
  texture.minFilter = texture.magFilter = THREE.LinearFilter;
  texture.needsUpdate = true;
  // Le centre d'un texel correspond à un nœud du MNT, y compris au bord du terrain.
  const scale = new THREE.Vector2((width - 1) / (width * (x.at(-1) - x[0])),
    (rows - 1) / (rows * (north.at(-1) - north[0])));
  const offset = new THREE.Vector2(.5 / width - x[0] * scale.x, .5 / rows - north[0] * scale.y);
  return { texture, scale, offset };
}

export function accentuateTerrainRelief(model, grid) {
  const { texture, scale, offset } = hillshade(grid);
  const materials = new Set();
  for (const name of ["Terrain", "Routes", "Sable"]) model.getObjectByName(name)?.traverse(object => {
    if (!object.isMesh) return;
    const slots = Array.isArray(object.material) ? object.material : [object.material];
    for (const material of slots) if (material?.isMeshStandardMaterial) materials.add(material);
  });
  for (const material of materials) {
    const original = material.onBeforeCompile;
    const key = material.customProgramCacheKey();
    material.customProgramCacheKey = () => `${key}|estompage-mnt`;
    material.onBeforeCompile = function (shader, renderer) {
      original.call(this, shader, renderer);
      shader.uniforms.reliefShade = { value: texture };
      shader.uniforms.reliefScale = { value: scale };
      shader.uniforms.reliefOffset = { value: offset };
      shader.vertexShader = shader.vertexShader
        .replace("#include <common>", `#include <common>
          varying vec2 vReliefMap;
          uniform vec2 reliefScale, reliefOffset;
        `)
        .replace("#include <project_vertex>", `#include <project_vertex>
          vec3 reliefWorld = (modelMatrix * vec4(transformed, 1.0)).xyz;
          vReliefMap = vec2(reliefWorld.x, -reliefWorld.z) * reliefScale + reliefOffset;
        `);
      shader.fragmentShader = shader.fragmentShader
        .replace("#include <common>", `#include <common>
          varying vec2 vReliefMap;
          uniform sampler2D reliefShade;
        `)
        .replace("#include <map_fragment>", `#include <map_fragment>
          float reliefValue = texture2D(reliefShade, vReliefMap).r;
          float reliefAmount = mix(1.0, 0.62, smoothstep(55.0, 320.0, length(vViewPosition)));
          diffuseColor.rgb *= mix(1.0, mix(${MIN_GAIN}, ${MAX_GAIN}, reliefValue), reliefAmount);
        `);
    };
    material.needsUpdate = true;
  }
}
