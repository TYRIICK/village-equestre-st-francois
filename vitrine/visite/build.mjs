import { createRequire } from "node:module";
import { createHash } from "node:crypto";
import { existsSync } from "node:fs";
import { mkdir, readFile, writeFile } from "node:fs/promises";
import path from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";

const root = path.dirname(fileURLToPath(import.meta.url));
const project = ["../..", "../../.."]
  .map(directory => path.resolve(root, directory))
  .find(directory => existsSync(path.join(directory, "VISITE_INTERACTIVE", "inventaireStructures.js")));
if (!project) throw new Error("Sources de la visite interactive introuvables");
const aurum = path.join(project, "VISITE_INTERACTIVE");
const { siteStructures } = await import(pathToFileURL(path.join(aurum, "inventaireStructures.js")).href);
const tooling = process.env.VISITE_NODE_MODULES || path.join(aurum, "node_modules");
const require = createRequire(path.join(tooling, "resolve-from-here.cjs"));
const { build } = require("esbuild");
const src = process.env.VISITE_IGN_DIR || path.join(project, "V0_BLENDER", "REFERENCE_IGN");

const load = name => readFile(path.join(root, name));
const loadAurum = name => readFile(path.join(aurum, name));
const font = name => readFile(path.join(tooling, "@fontsource", name));
const asUri = (bytes, type) => "data:" + type + ";base64," + bytes.toString("base64");
const encode = value => JSON.stringify(value).replaceAll("<", "\\u003c");

const [rawCSS, chartCSS, followupCSS, readingCSS, navigationCSS, dm, bold, lora, dmLicense, loraLicense, photo, calageFile, terrainFile, traceFile, buildingFile, glb] = await Promise.all([
  loadAurum("visite.css"), loadAurum("comparatif.css"), loadAurum("suivi.css"), loadAurum("lectureCarte.css"), loadAurum("navigationSite.css"),
  font("dm-sans/files/dm-sans-latin-400-normal.woff2"),
  font("dm-sans/files/dm-sans-latin-700-normal.woff2"),
  font("lora/files/lora-latin-500-normal.woff2"),
  font("dm-sans/LICENSE"), font("lora/LICENSE"),
  readFile(path.join(src, "Orthophoto_IGN.jpg")),
  readFile(path.join(src, "Calage.json")), loadAurum("assets/relief_detail.json"),
  readFile(path.join(src, "Trace_equestre.json")), readFile(path.join(src, "Batiments_BD_TOPO.geojson")),
  loadAurum("assets/site_detail.glb"),
]);
const [galleryGlb, crownsFile, heightFile, ...sandFiles] = await Promise.all([
  load("assets/galerie-arrivee.glb"),
  readFile(path.join(src, "Couronnes_low_poly.json")),
  readFile(path.join(src, "Hauteur_IGN_LiDAR_HD.json")),
  ...["diff", "nor_gl", "rough"].map(kind => loadAurum(`assets/dense_sand_${kind}_1k.jpg`)),
]);

if (glb.readUInt32LE(0) !== 0x46546c67 || glb.readUInt32LE(4) !== 2 ||
    glb.readUInt32LE(8) !== glb.length) throw new Error("GLB incomplet");
const calage = JSON.parse(calageFile);
const terrain = JSON.parse(terrainFile);
const trace = JSON.parse(traceFile);
const topography = JSON.parse(buildingFile);
const surfaceHeight = JSON.parse(heightFile);
const grid = terrain.grid;
if (terrain.crs !== calage.crs || trace.crs !== calage.crs || surfaceHeight.crs !== calage.crs ||
  !topography.crs?.properties.name.endsWith(calage.crs.replace(":", "::")) ||
  [terrain.origin, trace.origine_est_nord, surfaceHeight.origine_est_nord].some(origin => origin.join() !== calage.origine_est_nord.join())) {
  throw new Error("Les repères du terrain diffèrent");
}
if (grid.height.length !== grid.x.length * grid.north.length || !grid.height.every(Number.isFinite) ||
  createHash("sha256").update(glb).digest("hex") !== terrain.glb_sha256) {
  throw new Error("Le maillage détaillé et sa grille d’altitudes diffèrent");
}
const local = point => point.map((pixel, i) => (pixel - trace.origine_pixel[i]) / trace.pixels_par_metre);
const mean = points => [0,1].map(axis => points.reduce((sum, point) => sum + point[axis], 0) / points.length);
const landmarks = ["carriere", "rond_longe", "toiture_entre_carriere_et_rond"].map(id => {
  const feature = trace.entites.find(item => item.id === id);
  return { center: local(feature.centre_px || mean(feature.points_px)) };
});
const access = trace.reperes_a_verifier.find(item => item.id === "raccord_ouest_voie_empierree");
landmarks.push({ center: local(access.point_px) });
const terrainPaths = ["chemin_central_visible", "voie_ouest_visible"].map(id => ({
  id, points: trace.entites.find(item => item.id === id).points_px.map(local),
}));
const parcelRing = id => calage.couches.find(layer => layer.id === id).rings[0].map(([east, north]) => [east, -north]);
const [originEast, originNorth] = calage.origine_est_nord;
const metre = value => Math.round(value * 100) / 100;
const buildings = topography.features.map(({ id, geometry, properties }) => ({
  id,
  polygons: geometry.coordinates.map(polygon => polygon.map(ring =>
    ring.map(([east, north]) => [metre(east - originEast), metre(originNorth - north)]))),
  height: properties.hauteur,
}));
const facilities = trace.entites.filter(({ id }) => id === "carriere" || id === "rond_longe")
  .map(feature => ({
    id: feature.id, points: feature.points_px.map(local),
    area: feature.surface_tracee_m2 ?? feature.data_es.surface_declaree_m2,
  }));
const parcelAreas = Object.fromEntries(calage.couches.map(({ id, contenance_m2 }) => [id, contenance_m2]));
function surfacePatch(points) {
  const east = points.map(point => point[0]);
  const south = points.map(point => point[1]);
  const x = Math.max(-230, Math.floor(Math.min(...east)));
  const z = Math.max(-285, Math.floor(Math.min(...south)));
  const width = Math.min(230, Math.ceil(Math.max(...east))) - x + 1;
  const height = Math.min(285, Math.ceil(Math.max(...south))) - z + 1;
  const values = [];
  for (let row = 0; row < height; row++) {
    const north = surfaceHeight.y_m.indexOf(-z - row);
    const col = surfaceHeight.x_m.indexOf(x);
    values.push(...surfaceHeight.z_m.slice(north * surfaceHeight.x_m.length + col, north * surfaceHeight.x_m.length + col + width));
  }
  if (width < 2 || height < 2 || values.length !== width * height || values.some(value => !Number.isFinite(value))) {
    throw new Error("Sursol hors du cadre LiDAR");
  }
  return { x, z, width, height, values };
}
const structurePatches = Object.fromEntries(siteStructures
  .filter(item => item.treatment === "volume-study" && item.geometry === "polygon")
  .map(item => [item.id, surfacePatch(item.points)]));
const sand = Object.fromEntries(["color", "normal", "roughness"].map((key, index) => [key, asUri(sandFiles[index], "image/jpeg")]));
const data = {
  crs: calage.crs, origin: calage.origine_est_nord, parcel: parcelRing("AI 460"), poolParcel: parcelRing("AI 459"),
  grid, landmarks, buildings, facilities, parcelAreas, terrainPaths, structurePatches, terrainStep: terrain.step_m,
  crowns: JSON.parse(crownsFile).couronnes, sand,
};

const patch = (text, replacements) => Object.entries(replacements).reduce((out, [key, val]) =>
  out.replace("%%" + key + "%%", () => val), text);
const css = patch([rawCSS, chartCSS, followupCSS, readingCSS, navigationCSS].join("\n"), {
  DM_REGULAR: asUri(dm, "font/woff2"), DM_BOLD: asUri(bold, "font/woff2"), LORA: asUri(lora, "font/woff2"),
});
async function bundle(entry) {
  const result = await build({
    entryPoints: [path.join(root, entry)], bundle: true, minify: true,
    format: "iife", platform: "browser", target: ["es2020"], write: false,
    legalComments: "inline", nodePaths: [tooling],
    plugins: [{
      name: "modules-aurum",
      setup(build) {
        build.onResolve({ filter: /^\.\// }, args => {
          if (args.resolveDir !== root) return;
          const local = ["./carte.js", "./habillage-public.js", "./noel-mouvement.js"].includes(args.path);
          const directory = local ? root : aurum;
          return { path: path.resolve(directory, args.path) };
        });
      },
    }],
  });
  return result.outputFiles[0].text;
}

const [publicBundle, titleBundle, publicHtml, visitorCss, map, pictogrammes] = await Promise.all([
  bundle("visite-public.js"), bundle("front-titres.js"),
  load("public.template.html"), load("visite-public.css"), load("carte.template.html"), load("../prototype/assets/pictogrammes-haras.svg"),
]);
const visitor = patch(publicHtml.toString(), {
  FONT_NOTICES: [dmLicense.toString(), loraLicense.toString()].join("\n\n"),
  CSS: css, GLB: glb.toString("base64"), GALLERY: galleryGlb.toString("base64"), ORTHO: asUri(photo, "image/jpeg"),
  DATA: encode(data), MAP: map.toString().trim(), VISITOR_CSS: visitorCss.toString(), PICTOGRAMMES: pictogrammes.toString(),
  BUNDLE: publicBundle.replaceAll(/<\/script/gi, "<\\/script"),
});
if (/%%[A-Z_]+%%/.test(visitor)) {
  throw new Error("Certaines ressources n’ont pas été incorporées");
}

const output = process.argv[2] ? path.resolve(process.argv[2]) : path.resolve(root, "../.local/aurum");
await mkdir(output, { recursive: true });
await Promise.all([
  writeFile(path.join(output, "visite-public.html"), visitor),
  writeFile(path.join(output, "front-titres.js"), titleBundle),
]);
console.log("Visite publique et animation des titres générées dans " + output);
