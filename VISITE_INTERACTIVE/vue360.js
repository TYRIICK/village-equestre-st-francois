import * as THREE from "three";
import { OrbitControls } from "three/addons/controls/OrbitControls.js";
import { createWalking } from "./marche.js";

const { clamp, degToRad, radToDeg, euclideanModulo } = THREE.MathUtils;
export const orbitTilt = [4, 88];
export const panoramaTilt = [-55, 62];

const bearing = (x, z) => euclideanModulo(radToDeg(Math.atan2(x, -z)), 360);
const polar = (heading, tilt, distance) => {
  const azimuth = degToRad(heading);
  const angle = degToRad(tilt);
  const flat = distance * Math.cos(angle);
  return new THREE.Vector3(flat * Math.sin(azimuth), distance * Math.sin(angle), -flat * Math.cos(azimuth));
};

export function createCameraRig(element, surface, ground, invalidate, allowMotion) {
  const camera = new THREE.PerspectiveCamera(42, 1, .30, 2500);
  const controls = new OrbitControls(camera, element);
  controls.enableDamping = true;
  controls.dampingFactor = .12;
  controls.minPolarAngle = degToRad(90 - orbitTilt[1]);
  controls.maxPolarAngle = degToRad(90 - orbitTilt[0]);
  controls.minDistance = 17;
  controls.maxDistance = 1650;
  controls.minAzimuthAngle = -Infinity;
  controls.maxAzimuthAngle = Infinity;
  element.tabIndex = 0;
  element.setAttribute("aria-label", "Maquette du village. Flèches pour orienter, plus et moins pour zoomer.");

  let mode = "orbit";
  let movement;
  let drag;
  let heading = 0;
  let tilt = 0;
  const station = new THREE.Vector3();
  const walking = createWalking(element, ground, invalidate, cancel);
  controls.addEventListener("change", invalidate);
  controls.addEventListener("start", cancel);

  function resize() {
    camera.aspect = surface.clientWidth / Math.max(1, surface.clientHeight);
    camera.updateProjectionMatrix();
  }

  function getAngles() {
    if (mode === "ground") return { heading: euclideanModulo(heading, 360), tilt, radius: 1 };
    const offset = camera.position.clone().sub(controls.target);
    return {
      heading: bearing(offset.x, offset.z),
      tilt: radToDeg(Math.atan2(offset.y, Math.hypot(offset.x, offset.z))),
      radius: offset.length(),
    };
  }

  function keepAboveGround() {
    const { x, z } = camera.position;
    if (ground.contains(x, z)) camera.position.y = Math.max(camera.position.y, ground.height(x, z) + 1.8);
  }

  function applyAngles(azimuth, inclination, radius) {
    const limits = mode === "ground" ? panoramaTilt : orbitTilt;
    inclination = clamp(inclination, ...limits);
    if (mode === "ground") {
      heading = euclideanModulo(azimuth, 360);
      tilt = inclination;
      camera.position.copy(station);
      camera.lookAt(station.clone().add(polar(heading, tilt, 1)));
    } else {
      camera.position.copy(controls.target).add(polar(azimuth, inclination, radius));
      keepAboveGround();
      camera.lookAt(controls.target);
    }
  }

  function cancel() {
    if (!movement) return;
    movement = undefined;
    invalidate();
  }

  function focus(point, offset, animate) {
    const sameMode = mode === "orbit";
    cancel();
    walking.clear();
    mode = "orbit";
    controls.enabled = true;
    camera.fov = 42;
    camera.updateProjectionMatrix();
    const target = new THREE.Vector3(point[0], ground.height(...point) + 2, point[1]);
    const size = Math.max(1, 1.1 / camera.aspect);
    const eye = target.clone().add(new THREE.Vector3(...offset).multiplyScalar(size));
    if (sameMode && animate && allowMotion()) {
      movement = { kind: "move", time: performance.now(), duration: 720,
        fromEye: camera.position.clone(), fromTarget: controls.target.clone(), eye, target };
    } else {
      camera.position.copy(eye);
      controls.target.copy(target);
      keepAboveGround();
      controls.update();
    }
    invalidate();
  }

  function lookFromGround({ from, toward }) {
    cancel();
    walking.clear();
    mode = "ground";
    controls.enabled = false;
    camera.fov = 56;
    camera.updateProjectionMatrix();
    station.set(from[0], ground.height(...from) + 1.65, from[1]);
    const dx = toward[0] - from[0];
    const dz = toward[1] - from[1];
    const dy = ground.height(...toward) + 1.25 - station.y;
    applyAngles(bearing(dx, dz), radToDeg(Math.atan2(dy, Math.hypot(dx, dz))), 1);
    invalidate();
  }

  function turn({ heading: desiredHeading, tilt: desiredTilt }, animate = true) {
    const from = getAngles();
    const delta = desiredHeading === undefined ? 0 : euclideanModulo(desiredHeading - from.heading + 180, 360) - 180;
    const destination = desiredTilt ?? from.tilt;
    cancel();
    if (animate && allowMotion()) {
      movement = { kind: "turn", time: performance.now(), duration: 430, from, delta, destination };
    } else {
      applyAngles(from.heading + delta, destination, from.radius);
    }
    invalidate();
  }

  function tour() {
    if (movement?.kind === "tour") {
      cancel();
      return;
    }
    if (!allowMotion()) return;
    const from = getAngles();
    movement = { kind: "tour", time: performance.now(), duration: 14400, from, delta: 360, destination: from.tilt };
    invalidate();
  }

  function zoom(factor) {
    cancel();
    if (mode === "ground") {
      camera.fov = clamp(camera.fov * factor, 24, 80);
      camera.updateProjectionMatrix();
    } else {
      const { heading, tilt, radius } = getAngles();
      applyAngles(heading, tilt, clamp(radius * factor, controls.minDistance, controls.maxDistance));
    }
    invalidate();
  }

  function tick(now) {
    const event = movement;
    if (event) {
      const time = allowMotion() ? clamp((now - event.time) / event.duration, 0, 1) : 1;
      const t = event.kind === "tour" ? time : time * time * (3 - 2 * time);
      if (event.kind === "move") {
        camera.position.lerpVectors(event.fromEye, event.eye, t);
        controls.target.lerpVectors(event.fromTarget, event.target, t);
        keepAboveGround();
      } else {
        const { from, delta, destination } = event;
        applyAngles(from.heading + delta * t, THREE.MathUtils.lerp(from.tilt, destination, t), from.radius);
      }
      if (time === 1) movement = undefined;
    }
    if (mode === "ground") {
      const stepping = walking.tick(station, heading, now);
      if (stepping) applyAngles(heading, tilt, 1);
      return stepping || Boolean(movement);
    }
    const changed = controls.update();
    keepAboveGround();
    camera.lookAt(controls.target);
    return Boolean(movement) || changed;
  }

  element.addEventListener("pointerdown", event => {
    if (mode !== "ground" || drag || event.button !== 0) return;
    cancel();
    drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
    element.setPointerCapture(event.pointerId);
  });
  element.addEventListener("pointermove", event => {
    if (mode !== "ground" || drag?.id !== event.pointerId) return;
    const sensitivity = camera.fov / Math.max(1, surface.clientHeight);
    applyAngles(heading - (event.clientX - drag.x) * sensitivity, tilt + (event.clientY - drag.y) * sensitivity, 1);
    drag.x = event.clientX;
    drag.y = event.clientY;
    invalidate();
  });
  for (const name of ["pointerup", "pointercancel", "lostpointercapture"]) {
    element.addEventListener(name, event => { if (drag?.id === event.pointerId) drag = undefined; });
  }
  element.addEventListener("wheel", event => {
    if (mode !== "ground" || !event.deltaY) return;
    event.preventDefault();
    zoom(event.deltaY < 0 ? .9 : 1.12);
  }, { passive: false });

  element.addEventListener("keydown", event => {
    if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey) return;
    const { heading, tilt } = getAngles();
    const directions = {
      ArrowLeft: { heading: heading - 12 }, ArrowRight: { heading: heading + 12 },
      ArrowUp: { tilt: tilt + 8 }, ArrowDown: { tilt: tilt - 8 },
    };
    if (Object.hasOwn(directions, event.key)) turn(directions[event.key], false);
    else if (event.key === "+" || event.key === "=") zoom(.8);
    else if (event.key === "-" || event.key === "−") zoom(1.25);
    else return;
    event.preventDefault();
  });

  return {
    camera, resize, focus, lookFromGround, zoom, turn, tour, tick, cancel, getAngles,
    walking,
    walkStep(direction) {
      if (!walking.step(station, heading, direction)) return;
      applyAngles(heading, tilt, 1);
      invalidate();
    },
    get touring() { return movement?.kind === "tour"; },
  };
}
