"""Exporte une grille LiDAR de 2 m et ses revêtements drapés, en mémoire."""

import hashlib
import json
import sys
from pathlib import Path
from tempfile import TemporaryDirectory

import bpy
import numpy as np


ROOT = Path(__file__).resolve().parent
sys.path.insert(0, str(ROOT))
sys.dont_write_bytecode = True
from exporter_site import GROUPS, ORTHOPHOTO_MATERIALS, UV, clone_mesh, simple_materials, validate

LIDAR = ROOT.parent / "V0_BLENDER/REFERENCE_IGN/Altimetrie_IGN_LiDAR_HD.json"
STEP = 2
OFFSETS = {"Sable": .06, "Routes": .08}
SITE = "Site existant | Rendu réel"
TRACE = LIDAR.with_name("Trace_equestre.json")


class Terrain:
    def __init__(self, x, north, heights):
        self.x, self.north = np.asarray(x), np.asarray(north)
        self.heights = np.asarray(heights)
        assert self.heights.shape == (len(north), len(x))
        assert (np.diff(self.x) > 0).all() and (np.diff(self.north) > 0).all()

    @classmethod
    def from_lidar(cls, source):
        assert source["pas_m"] == 1 and source["crs"] == "EPSG:32620"
        assert source["origine_est_nord"] == [684270, 1800740]
        grid = np.array(source["z_m"]).reshape(len(source["y_m"]), len(source["x_m"]))
        return cls(source["x_m"][::STEP], source["y_m"][::STEP], grid[::STEP, ::STEP])

    @classmethod
    def from_mesh(cls, mesh):
        points = coordinates(mesh)
        x, north = np.unique(points[:, 0]), np.unique(points[:, 1])
        heights = points[np.lexsort((points[:, 0], points[:, 1])), 2]
        return cls(x, north, heights.reshape(len(north), len(x)))

    def index(self, u, v):
        i = np.clip(np.searchsorted(self.x, u, side="right") - 1, 0, len(self.x) - 2)
        j = np.clip(np.searchsorted(self.north, v, side="right") - 1, 0, len(self.north) - 2)
        return i, j

    def interpolate(self, x, north, values=None):
        i, j = self.index(x, north)
        dx = np.clip((x - self.x[i]) / (self.x[i + 1] - self.x[i]), 0, 1)
        dn = np.clip((north - self.north[j]) / (self.north[j + 1] - self.north[j]), 0, 1)
        if values is None:
            values = self.heights
        if values.ndim == 3:
            dx, dn = dx[..., None], dn[..., None]
        sw, se = values[j, i], values[j, i + 1]
        nw, ne = values[j + 1, i], values[j + 1, i + 1]
        return np.where(dx >= dn, sw + (se - sw) * dx + (ne - se) * dn,
                        sw + (ne - nw) * dx + (nw - sw) * dn)

    def geometry(self):
        x, north = np.meshgrid(self.x, self.north)
        vertices = np.stack((x, north, self.heights), axis=-1).reshape(-1, 3)
        width = len(self.x)
        sw = np.arange(len(vertices), dtype=np.int32).reshape(x.shape)[:-1, :-1].ravel()
        faces = np.stack(((sw, sw + 1, sw + width + 1), (sw, sw + width + 1, sw + width)),
                         axis=-1).transpose(1, 2, 0).reshape(-1, 3)
        return vertices, faces


def coordinates(mesh):
    points = np.empty(len(mesh.vertices) * 3, dtype=np.float32)
    mesh.vertices.foreach_get("co", points)
    return points.reshape(-1, 3)


def textured_object(scene, name, vertices, faces, material, normals=None):
    mesh = bpy.data.meshes.new(name + " · géométrie")
    mesh.from_pydata(vertices.tolist(), [], faces.tolist())
    mesh.update()
    mesh.materials.append(material)
    mesh.polygons.foreach_set("use_smooth", np.ones(len(faces), dtype=bool))
    coords = np.empty(len(mesh.loops), dtype=np.int32)
    mesh.loops.foreach_get("vertex_index", coords)
    uv = (vertices[coords, :2] + [230, 285]) / [460, 570]
    layer = mesh.uv_layers.new(name=UV)
    layer.data.foreach_set("uv", uv.astype(np.float32).ravel())
    if normals is not None:
        mesh.normals_split_custom_set_from_vertices(normals.tolist())
    obj = bpy.data.objects.new(name, mesh)
    scene.collection.objects.link(obj)
    return obj


def area2(ring):
    return sum(a[0] * b[1] - b[0] * a[1] for a, b in zip(ring, ring[1:] + ring[:1]))


def intersect(ring, triangle):
    """Découpe un contour convexe par les trois demi-plans d’un triangle."""
    for (ax, ay), (bx, by) in zip(triangle, triangle[1:] + triangle[:1]):
        if not ring:
            break
        result = []
        for (u, v), (x, y) in zip(ring, ring[1:] + ring[:1]):
            a = (bx - ax) * (v - ay) - (by - ay) * (u - ax)
            b = (bx - ax) * (y - ay) - (by - ay) * (x - ax)
            inside_a, inside_b = a >= -1e-8, b >= -1e-8
            if inside_a:
                result.append((u, v))
            if inside_a != inside_b:
                t = a / (a - b)
                result.append((u + (x - u) * t, v + (y - v) * t))
        ring = result
    return ring


def drape(rings, terrain, offset):
    vertices, faces, lookup = [], [], {}
    source_area, covered_area = 0., 0.
    for ring in rings:
        signed = area2(ring)
        if abs(signed) < 1e-8:
            continue
        if signed < 0:
            ring = ring[::-1]
        source_area += abs(signed) / 2
        x, north = zip(*ring)
        i0, j0 = terrain.index(min(x), min(north))
        i1, j1 = terrain.index(max(x), max(north))
        for j in range(j0, j1 + 1):
            south, north = terrain.north[j:j+2].tolist()
            for i in range(i0, i1 + 1):
                west, east = terrain.x[i:i+2].tolist()
                sw, se, ne, nw = (west, south), (east, south), (east, north), (west, north)
                for triangle in ((sw, se, ne), (sw, ne, nw)):
                    patch = intersect(ring, triangle)
                    if len(patch) < 3 or area2(patch) <= 1e-8:
                        continue
                    covered_area += area2(patch) / 2
                    indices = []
                    for x, y in patch:
                        key = (round(x, 6), round(y, 6))
                        if key not in lookup:
                            lookup[key] = len(vertices)
                            vertices.append(key)
                        indices.append(lookup[key])
                    for k in range(1, len(indices) - 1):
                        face = (indices[0], indices[k], indices[k+1])
                        if area2([vertices[index] for index in face]) > 1e-7:
                            faces.append(face)
    assert abs(source_area - covered_area) < .02, (source_area, covered_area)
    xy = np.asarray(vertices)
    x, y = xy.T
    return np.column_stack((xy, terrain.interpolate(x, y) + offset)), np.asarray(faces), source_area


def surface_rings(objects):
    rings = []
    for obj in objects:
        matrix = obj.matrix_world
        coords = [tuple((matrix @ vertex.co)[:2]) for vertex in obj.data.vertices]
        rings.extend([coords[index] for index in face.vertices] for face in obj.data.polygons)
    return rings


def arena_rings():
    trace = json.loads(TRACE.read_text(encoding="utf-8-sig"))
    assert trace["origine_est_nord"] == [684270, 1800740]
    x0, y0 = trace["origine_pixel"]
    rate = trace["pixels_par_metre"]
    return [[((x-x0)/rate, (y0-y)/rate) for x, y in item["points_px"]]
            for item in trace["entites"] if item["id"] in {"carriere", "rond_longe"}]


def sources(scene, group):
    objects = list(scene.collection.children[GROUPS[group]].objects)
    if group in {"Routes", "Clotures"}:
        objects = [obj for obj in objects if
                   (obj.data.materials[0].name in ORTHOPHOTO_MATERIALS) == (group == "Routes")]
    return objects


def align_contacts(group, original, copy, coarse, detailed):
    points = coordinates(copy.data)
    if group == "Arbres":
        anchor = original.matrix_world.translation
        points[:, 2] += float(detailed.interpolate(anchor.x, anchor.y)) - anchor.z
    else:
        x, y = points[:, :2].T
        old = coarse.interpolate(x, y)
        new = detailed.interpolate(x, y)
        if group == "Batiments":
            ground_verts = np.isclose(points[:, 2] - old, -.20, atol=1e-3)
            points[ground_verts, 2] = np.minimum(points[ground_verts, 2], new[ground_verts] - .20)
        else:
            points[:, 2] += new - old
    copy.data.vertices.foreach_set("co", points.ravel())
    copy.data.update()


def join_contact_group(group, objects, scene, mats, coarse, detailed):
    copies = [clone_mesh(obj, scene, mats, group) for obj in objects]
    for original, copy in zip(objects, copies):
        align_contacts(group, original, copy, coarse, detailed)
        copy.select_set(True)
    bpy.context.view_layer.objects.active = copies[0]
    assert bpy.ops.object.join() == {"FINISHED"}
    joined = bpy.context.view_layer.objects.active
    joined.name = group
    joined.select_set(False)
    return joined


def bounds(obj, count):
    points = coordinates(obj.data)
    world = points[:, [0, 2, 1]].copy()
    world[:, 2] *= -1
    return {"sources": count, "min": world.min(axis=0).tolist(), "max": world.max(axis=0).tolist()}


def transverse_proof(obj, terrain, group):
    mesh = obj.data
    points = coordinates(mesh)
    corners = np.empty(len(mesh.loops), dtype=np.int32)
    mesh.loops.foreach_get("vertex_index", corners)
    assert len(corners) == 3 * len(mesh.polygons)
    centroids = points[corners.reshape(-1, 3)].mean(axis=1)
    samples = np.concatenate((points, centroids))
    x, y, z = samples.T
    offset = z - terrain.interpolate(x, y)
    np.testing.assert_allclose(offset, OFFSETS[group], atol=1e-4)


def assemble(source, scene, mats, terrain):
    reference = {}
    base, = sources(source, "Terrain")
    coarse = Terrain.from_mesh(base.data)
    vertices, faces = terrain.geometry()
    top = textured_object(scene, "Terrain", vertices, faces, mats[base.data.materials[0].name])
    reference["Terrain"] = bounds(top, 1)
    normals = np.empty(vertices.size, dtype=np.float32)
    top.data.vertices.foreach_get("normal", normals)
    normals = normals.reshape(*terrain.heights.shape, 3)
    for group in GROUPS:
        if group == "Terrain":
            continue
        objects = sources(source, group)
        if group in OFFSETS:
            rings = arena_rings() if group == "Sable" else surface_rings(objects)
            vertices, faces, area = drape(rings, terrain, OFFSETS[group])
            x, y = vertices[:, :2].T
            normal = terrain.interpolate(x, y, normals)
            normal /= np.linalg.norm(normal, axis=1, keepdims=True)
            obj = textured_object(scene, group, vertices, faces, mats[objects[0].data.materials[0].name],
                                  normals=normal)
            transverse_proof(obj, terrain, group)
            print(f"{group} · emprise source {area:.1f} m² · drapage aux sommets et centroïdes confirmé")
        else:
            obj = join_contact_group(group, objects, scene, mats, coarse, terrain)
        reference[group] = bounds(obj, len(objects))
    return reference


def reload_proof(folder):
    manifest = json.loads((folder / "relief_detail.json").read_text(encoding="utf-8"))
    grid = manifest["grid"]
    terrain = Terrain(grid["x"], grid["north"], np.array(grid["height"]).reshape(
        len(grid["north"]), len(grid["x"])))
    raw = (folder / "site_detail.glb").read_bytes()
    assert hashlib.sha256(raw).hexdigest() == manifest["glb_sha256"]
    bpy.ops.wm.read_factory_settings(use_empty=True)
    assert bpy.ops.import_scene.gltf(filepath=str(folder / "site_detail.glb")) == {"FINISHED"}
    objects = {obj.name: obj for obj in bpy.context.scene.objects}
    assert set(objects) == set(GROUPS)
    assert sum(len(obj.data.polygons) for obj in objects.values()) < 200_000
    xyz = coordinates(objects["Terrain"].data)
    x, north, height = xyz.T
    np.testing.assert_allclose(height, terrain.interpolate(x, north), atol=1e-5)
    assert len(x) == terrain.heights.size
    # La liste des sommets de chaque triangle atteste la même diagonale côté web.
    i = np.rint((x - terrain.x[0]) / STEP).astype(np.int32)
    j = np.rint((north - terrain.north[0]) / STEP).astype(np.int32)
    np.testing.assert_allclose(x, terrain.x[i], atol=1e-5)
    np.testing.assert_allclose(north, terrain.north[j], atol=1e-5)
    grid_index = j * len(terrain.x) + i
    mesh = objects["Terrain"].data
    loops = np.empty(len(mesh.loops), dtype=np.int32)
    mesh.loops.foreach_get("vertex_index", loops)
    received = np.sort(grid_index[loops].reshape(-1, 3), axis=1)
    _, triangles = terrain.geometry()
    expected = np.sort(triangles, axis=1)
    np.testing.assert_array_equal(received[np.lexsort(received.T)], expected[np.lexsort(expected.T)])
    for name in OFFSETS:
        transverse_proof(objects[name], terrain, name)
    for name in ("Terrain", "Batiments", "Sable", "Routes"):
        textures = [node for mat in objects[name].data.materials
                    for node in mat.node_tree.nodes if node.type == "TEX_IMAGE"]
        assert textures and all(node.image.packed_file and list(node.image.size) == [1840, 2280]
                                for node in textures)
    assert objects["Arbres"].data.color_attributes
    print(f"RÉIMPORT · {len(objects)} groupes · {len(x):,} altitudes du sol · diagonales, drapage, JPEG et couleurs confirmés")


def main(folder):
    assert bpy.app.background and bpy.data.filepath
    model = folder / "site_detail.glb"
    heights = folder / "relief_detail.json"
    if model.exists() or heights.exists():
        raise FileExistsError("Un export détaillé est déjà présent.")
    source = bpy.data.scenes[SITE]
    source_data = LIDAR.read_bytes()
    data = json.loads(source_data)
    terrain = Terrain.from_lidar(data)
    photo = bpy.data.images["Orthophoto_IGN.jpg"]
    assert source["CRS"] == data["crs"] and photo.packed_file
    photo_sha = hashlib.sha256(photo.packed_file.data).hexdigest()
    target = bpy.data.scenes.new("Village équestre de Saint-François · terrain détaillé")
    bpy.context.window.scene = target
    reference = assemble(source, target, simple_materials(photo), terrain)
    folder.mkdir(parents=True, exist_ok=True)
    with TemporaryDirectory(dir=folder) as temp:
        staged = Path(temp)
        output = staged / model.name
        bpy.ops.export_scene.gltf(filepath=str(output), export_format="GLB",
            use_active_scene=True, export_yup=True, export_animations=False,
            export_cameras=False, export_lights=False, export_image_format="AUTO",
            export_vertex_color="MATERIAL", export_all_vertex_colors=False,
            export_copyright="Orthophoto et données géographiques © IGN · Licence Ouverte 2.0")
        validate(output, reference, photo_sha)
        assert output.stat().st_size < 9_000_000
        (staged / heights.name).write_text(json.dumps({
            "grid": {"x": terrain.x.tolist(), "north": terrain.north.tolist(),
                     "height": terrain.heights.ravel().tolist()},
            "crs": data["crs"], "origin": data["origine_est_nord"],
            "step_m": STEP, "diagonal": "SW–NE",
            "source": data["ressource"], "source_sha256": hashlib.sha256(source_data).hexdigest(),
            "glb_sha256": hashlib.sha256(output.read_bytes()).hexdigest(),
        }, ensure_ascii=False, separators=(",", ":")) + "\n", encoding="utf-8")
        reload_proof(staged)
        (staged / heights.name).rename(heights)
        output.rename(model)


if __name__ == "__main__":
    args = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
    if args and args[0] == "--verify":
        reload_proof(Path(args[1]).resolve() if len(args) > 1 else ROOT / "assets")
    else:
        main(Path(args[0]).resolve() if args else ROOT / "assets")
