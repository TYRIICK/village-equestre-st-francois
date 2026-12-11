// Parement indicatif d’après les photos de terrain. On intervient sur la face du bâti déjà relevée.
const galleryFinish = `
if (
  vBuildingLocal.x > -51.0 && vBuildingLocal.x < -25.0 &&
  vBuildingLocal.z > 87.5 && vBuildingLocal.z < 100.6
) {
  vec2 galleryOffset = vBuildingLocal.xz - vec2(-49.2, 99.3);
  float galleryAlong = dot(galleryOffset, vec2(.912, -.411));
  float galleryDepth = abs(dot(galleryOffset, vec2(.411, .912)));
  if (galleryAlong > -.35 && galleryAlong < 24.5 && galleryDepth < .92) {
    float slats = galleryAlong / .19;
    float seam = abs(fract(slats + .5) - .5);
    float seamShade = 1.0 - smoothstep(.012, .075, seam);
    float slatShade = buildingHash(vec3(floor(slats + .5), 2.0, 0.0));
    float fibers = buildingNoise(vec3(galleryAlong * 35.0, vBuildingLocal.y * 1.9, 2.0));
    vec3 timber = mix(vec3(.21, .134, .079), vec3(.43, .315, .212), slatShade);
    timber *= 1.0 + .11 * (fibers - .5) - .36 * seamShade * buildingGrainFade;
    diffuseColor.rgb = mix(diffuseColor.rgb, timber, .88 * buildingFade);
  }
}
`;

export function dressGallery(model) {
  const materials = new Set();
  model.getObjectByName("Batiments")?.traverse(mesh => {
    const material = mesh.material;
    if (mesh.isMesh && material?.isMeshStandardMaterial && material.name.toLowerCase().startsWith("façade") &&
        mesh.geometry.hasAttribute("buildingEdgeDistance")) {
      materials.add(material);
    }
  });

  for (const material of materials) {
    const prepare = material.onBeforeCompile;
    const cacheKey = material.customProgramCacheKey();
    material.customProgramCacheKey = () => cacheKey + "|bois-galerie";
    material.onBeforeCompile = function (shader, renderer) {
      prepare.call(this, shader, renderer);
      shader.fragmentShader = shader.fragmentShader.replace(
        "#include <color_fragment>", "#include <color_fragment>\n" + galleryFinish,
      );
    };
  }
}
