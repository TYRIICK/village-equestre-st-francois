import * as THREE from "three";

const tileMetres = 1.8;

export async function loadSandMaps(data, renderer, grid) {
  const loader = new THREE.TextureLoader();
  const [color, normal, roughness] = await Promise.all([
    loader.loadAsync(data.color), loader.loadAsync(data.normal), loader.loadAsync(data.roughness),
  ]);
  color.colorSpace = THREE.SRGBColorSpace;
  const repeat = new THREE.Vector2((grid.x.at(-1) - grid.x[0]) / tileMetres,
    (grid.north.at(-1) - grid.north[0]) / tileMetres);
  for (const texture of [color, normal, roughness]) {
    texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
    texture.repeat.copy(repeat);
    texture.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    texture.needsUpdate = true;
  }
  return { color, normal, roughness, repeat };
}

export function detailSand(material, maps) {
  material.normalMap = maps.normal;
  material.normalScale.setScalar(.60);
  material.roughness = 1;
  material.roughnessMap = maps.roughness;
  material.customProgramCacheKey = () => "Saint-François · sable 1,8 m";
  material.onBeforeCompile = shader => {
    shader.uniforms.sandDiffuse = { value: maps.color };
    shader.uniforms.sandRepeat = { value: maps.repeat };
    shader.fragmentShader = shader.fragmentShader.replace("#include <map_pars_fragment>", `
      #include <map_pars_fragment>
      uniform sampler2D sandDiffuse;
      uniform vec2 sandRepeat;
    `).replace("#include <map_fragment>", `
      #include <map_fragment>
      vec3 grain = texture2D(sandDiffuse, vMapUv * sandRepeat).rgb;
      float grainLuma = dot(grain, vec3(0.2126, 0.7152, 0.0722));
      float closeSand = 1.0 - smoothstep(25.0, 76.0, length(vViewPosition));
      float gain = clamp(grainLuma / 0.22777, 0.60, 1.41);
      diffuseColor.rgb *= mix(vec3(1.0), gain * vec3(0.97, 0.94, 0.88), closeSand * 0.90);
    `);
  };
  material.needsUpdate = true;
}
