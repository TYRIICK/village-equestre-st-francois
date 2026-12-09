import * as THREE from "three";

function daytimeSky() {
  const material = new THREE.ShaderMaterial({
    side: THREE.BackSide, depthWrite: false, toneMapped: false,
    uniforms: {
      horizon: { value: new THREE.Color(0xd6e7ea) },
      zenith: { value: new THREE.Color(0x579ac9) },
    },
    vertexShader: `
      varying vec3 skyDirection;
      void main() {
        skyDirection = position;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
      }
    `,
    fragmentShader: `
      varying vec3 skyDirection;
      uniform vec3 horizon;
      uniform vec3 zenith;
      void main() {
        float blue = smoothstep(-0.02, 0.65, normalize(skyDirection).y);
        gl_FragColor = vec4(mix(horizon, zenith, blue), 1.0);
        #include <colorspace_fragment>
      }
    `,
  });
  const sky = new THREE.Mesh(new THREE.SphereGeometry(1400, 20, 12), material);
  sky.renderOrder = -10;
  sky.frustumCulled = false;
  sky.visible = false;
  return sky;
}

export function siteLighting(scene, renderer, terrain) {
  const sky = daytimeSky();
  const haze = new THREE.Fog(0xd6e7ea, 118, 360);
  scene.add(sky);
  scene.add(new THREE.HemisphereLight(0xfffaf0, 0x879180, 1.67));
  const sunlight = new THREE.DirectionalLight(0xfff3dc, 2.55);
  const ray = new THREE.Vector3(56, 122, 82);
  sunlight.position.copy(ray);
  scene.add(sunlight, sunlight.target);

  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFShadowMap;
  renderer.shadowMap.autoUpdate = false;
  const { shadow } = sunlight;
  shadow.mapSize.set(1536, 1536);
  shadow.intensity = .66;
  shadow.normalBias = .045;
  shadow.bias = -.00012;
  shadow.radius = 2;
  const shadowCamera = shadow.camera;
  Object.assign(shadowCamera, { left: -62, right: 62, top: 62, bottom: -62, near: 25, far: 270 });
  shadowCamera.updateProjectionMatrix();

  let sector;
  let dirty = true;
  return {
    invalidate() { dirty = true; },
    groundView(ground) {
      sky.visible = ground;
      scene.fog = ground ? haze : null;
    },
    update(camera, changed) {
      if (sky.visible) sky.position.copy(camera.position);
      const { x, y, z } = camera.position;
      const close = terrain.contains(x, z) && y - terrain.height(x, z) < 70;
      if (close !== sunlight.castShadow) {
        sunlight.castShadow = close;
        dirty = true;
      }
      if (!close) return;
      const east = Math.round(x / 16) * 16;
      const south = Math.round(z / 16) * 16;
      const key = east + "/" + south;
      if (key !== sector) {
        sunlight.target.position.set(east, terrain.height(east, south), south);
        sunlight.position.copy(sunlight.target.position).add(ray);
        sector = key;
        dirty = true;
      }
      if (dirty || changed) {
        renderer.shadowMap.needsUpdate = true;
        dirty = false;
      }
    },
  };
}
