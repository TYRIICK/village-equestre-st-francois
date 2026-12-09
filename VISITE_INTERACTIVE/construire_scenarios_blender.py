"""Reprend les implantations de parcours.js dans une copie Blender éditable."""

import hashlib
import json
import math
import subprocess
import sys
from pathlib import Path
from tempfile import TemporaryDirectory

import bpy
from mathutils import Vector, geometry
from mathutils.bvhtree import BVHTree


ROOT = Path(__file__).resolve().parent
SITE = "Site existant | Rendu réel"
SCENE = "Saint-François | Scénarios 2027–2029"
REFERENCE = "00 · Site existant · référence"
MARKERS = "01 · Repères publics · à relever"
LABELS = {
    "Services visiteurs à étudier": ("Services", 2.8, .48, .19),
    "Espace technique mobile": ("Technique", 1.9, .51, .50),
    "Périmètre locatif à définir": ("Périmètre locatif", 3.4, .45, .90),
}
PUBLIC_MARKERS = {
    "arrival": ("2", "Arrivée et accès", "Raccord du chemin repéré sur l'orthophoto", 4),
    "entrance": ("3", "Entrée publique", "Portail à relever côté piscine", 5),
    "pool": ("P", "Piscine", "Bassin repéré sur l'orthophoto", 4),
    "building": ("B", "Bâtiment près de la piscine", "Volume repéré sur l'orthophoto", 7),
    "stage": ("S", "Scène · provisoire", "Indication terrain, position et emprise à relever", 4),
}
OFFSET = .46


def programme():
    path = ROOT / "parcours.js"
    initial = hashlib.sha256(path.read_bytes()).hexdigest()
    result = subprocess.run(
        ["node", "--input-type=module", "-e",
         "import { phases, zones, stops, publicSite } from './parcours.js'; "
         "import { terrainVersions } from './suiviDonnees.js'; "
         "process.stdout.write(JSON.stringify({ zones, "
         "phases: terrainVersions.map(({ name }, index) => ({...phases[index], name, index})), "
         "markers: { arrival: stops[1].point, ...publicSite } }));"],
        cwd=ROOT, capture_output=True, check=True, encoding="utf-8",
        creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0),
    )
    assert initial == hashlib.sha256(path.read_bytes()).hexdigest()
    data = json.loads(result.stdout)
    phases = data["phases"]
    assert [phase["id"] for phase in phases] == ["existant", "v1", "v2", "v3"]
    assert {zone["title"] for zone in data["zones"]} == set(LABELS)
    assert set(data["markers"]) == set(PUBLIC_MARKERS)
    return phases, data["zones"], data["markers"], initial


def layer_name(phase):
    return f'V{phase["index"]} · {phase["name"]}'


def link_collection(scene, name):
    layer = bpy.data.collections.new(name)
    scene.collection.children.link(layer)
    return layer


def terrain_sampler(scene):
    ground, = scene.collection.children["Réel · 01 Sol et orthophoto IGN"].objects
    matrix = ground.matrix_world
    tree = BVHTree.FromPolygons(
        [matrix @ vert.co for vert in ground.data.vertices],
        [face.vertices[:] for face in ground.data.polygons],
        all_triangles=True,
    )

    def altitude(x, y):
        point, *_ = tree.ray_cast((x, y, 100), (0, 0, -1), 100)
        if point is None:
            raise ValueError(f"Point hors terrain : {x}, {y}.")
        return point.z

    return altitude


def linear_color(code):
    channels = [int(code[i:i+2], 16) / 255 for i in (1, 3, 5)]
    return tuple(c / 12.92 if c <= .04045 else ((c + .055) / 1.055) ** 2.4 for c in channels)


def ink(name, color, opacity=1):
    material = bpy.data.materials.new(name)
    material.diffuse_color = (*color, opacity)
    material.use_nodes = True
    nodes = material.node_tree.nodes
    nodes.clear()
    emission = nodes.new("ShaderNodeEmission")
    emission.inputs["Color"].default_value = (*color, 1)
    output = nodes.new("ShaderNodeOutputMaterial")
    links = material.node_tree.links
    shader = emission
    if opacity < 1:
        mix = nodes.new("ShaderNodeMixShader")
        mix.inputs[0].default_value = opacity
        links.new(nodes.new("ShaderNodeBsdfTransparent").outputs[0], mix.inputs[1])
        links.new(emission.outputs[0], mix.inputs[2])
        shader = mix
    links.new(shader.outputs[0], output.inputs["Surface"])
    return material


def closed_samples(polygon, spacing=None, divisions=None):
    sampled = []
    for (ax, ay), (bx, by) in zip(polygon, polygon[1:] + polygon[:1]):
        count = divisions or max(1, math.ceil(math.hypot(ax - bx, ay - by) / spacing))
        sampled.extend(
            (ax + (bx - ax) * i / count, ay + (by - ay) * i / count) for i in range(count)
        )
    return sampled


def to_local(point, pivot):
    return tuple(a - b for a, b in zip(point, pivot))


def perimeter(name, ring, offset, pivot, ground, layer, material):
    data = bpy.data.curves.new(name, "CURVE")
    data.dimensions = "3D"
    data.bevel_depth = .16
    data.bevel_resolution = 0
    curve = data.splines.new("POLY")
    points = closed_samples(ring, spacing=3)
    curve.points.add(len(points) - 1)
    for point, (x, y) in zip(curve.points, points):
        point.co = (*to_local((x, y, ground(x, y) + offset), pivot), 1)
    curve.use_cyclic_u = True
    data.materials.append(material)
    obj = bpy.data.objects.new(name, data)
    layer.objects.link(obj)
    return obj


def draped_mesh(name, ring, height, pivot, ground, layer, material):
    triangles = geometry.tessellate_polygon([[Vector((x, y, 0)) for x, y in ring]])
    longest = max(math.hypot(x - u, y - v) for x, y in ring for u, v in ring)
    depth = max(0, math.ceil(math.log2(max(1, longest / 6))))
    vertices, faces, cache = [], [], {}

    def vertex(point, lift):
        x, y = point
        key = (x, y, lift)
        if key not in cache:
            cache[key] = len(vertices)
            vertices.append(to_local((x, y, ground(x, y) + lift), pivot))
        return cache[key]

    def midpoint(a, b):
        return ((a[0] + b[0]) / 2, (a[1] + b[1]) / 2)

    def fill(a, b, c, remaining):
        if remaining:
            ab, bc, ca = midpoint(a, b), midpoint(b, c), midpoint(c, a)
            for triangle in ((a, ab, ca), (ab, b, bc), (ca, bc, c), (ab, bc, ca)):
                fill(*triangle, remaining - 1)
            return
        faces.append(tuple(vertex(p, OFFSET + height) for p in (a, b, c)))
        if height:
            faces.append(tuple(vertex(p, OFFSET) for p in (c, b, a)))

    for a, b, c in triangles:
        assert isinstance(a, int) and isinstance(b, int) and isinstance(c, int)
        pa, pb, pc = ring[a], ring[b], ring[c]
        cross = (pb[0] - pa[0]) * (pc[1] - pa[1]) - (pb[1] - pa[1]) * (pc[0] - pa[0])
        fill(pa, pb, pc, depth) if cross > 0 else fill(pa, pc, pb, depth)
    if height:
        boundary = closed_samples(ring, divisions=2 ** depth)
        for a, b in zip(boundary, boundary[1:] + boundary[:1]):
            faces.append((vertex(a, OFFSET), vertex(b, OFFSET),
                          vertex(b, OFFSET + height), vertex(a, OFFSET + height)))

    data = bpy.data.meshes.new(name)
    data.from_pydata(vertices, [], faces)
    data.update()
    data.materials.append(material)
    obj = bpy.data.objects.new(name, data)
    layer.objects.link(obj)
    return obj


def label_object(name, body, size, material, layer, parent, location):
    text = bpy.data.curves.new(body, "FONT")
    text.body = body
    text.align_x = "CENTER"
    text.align_y = "CENTER"
    text.size = size
    text.extrude = .025
    text.materials.append(material)
    tag = bpy.data.objects.new(name, text)
    layer.objects.link(tag)
    tag.parent = parent
    tag.location = location
    tag.hide_select = True


def public_markers(scene, markers, ground):
    layer = link_collection(scene, MARKERS)
    layer["Provenance"] = "parcours.js · parcours et repères du secteur piscine"
    observed = ink("Repère public · observé", linear_color("#81e2c6"))
    provisional = ink("Repère public · provisoire", linear_color("#ffbe6e"))
    for key, (x, z) in markers.items():
        symbol, name, status, height = PUBLIC_MARKERS[key]
        material = provisional if key in {"entrance", "stage"} else observed
        data = bpy.data.curves.new(name, "CURVE")
        data.dimensions = "3D"
        data.bevel_depth = .12
        data.materials.append(material)
        stem = data.splines.new("POLY")
        stem.points.add(1)
        stem.points[0].co = (0, 0, .03, 1)
        stem.points[1].co = (0, 0, height, 1)
        ring = data.splines.new("POLY")
        ring.points.add(19)
        for index, point in enumerate(ring.points):
            angle = math.tau * index / len(ring.points)
            point.co = (1.45 * math.cos(angle), 1.45 * math.sin(angle), height, 1)
        ring.use_cyclic_u = True
        marker = bpy.data.objects.new(name, data)
        layer.objects.link(marker)
        marker.location = (x, -z, ground(x, -z))
        marker["Statut"] = status
        marker["Point du plan (X Est, Z -Nord)"] = json.dumps([x, z])
        label_object(name + " · symbole", symbol, 1.85, material, layer, marker, (0, 0, height + .14))


def scenario_object(zone, layer, phase, ground, solid, highlight, translucent, print_material):
    name = zone["title"]
    original = zone["polygon"]
    ring = [(x, -z) for x, z in original]
    area = sum(ax * by - bx * ay for (ax, ay), (bx, by) in zip(ring, ring[1:] + ring[:1]))
    if area < 0:
        ring.reverse()
    x_mid = sum(x for x, _ in ring) / len(ring)
    y_mid = sum(y for _, y in ring) / len(ring)
    pivot = (x_mid, y_mid, ground(x_mid, y_mid))
    height = float(zone.get("height", 0))
    stroke = perimeter(name if zone.get("outline") else name + " · contour",
                       ring, height + .6, pivot, ground, layer, highlight)
    if zone.get("outline"):
        obj = stroke
    else:
        obj = draped_mesh(name, ring, height, pivot, ground, layer, solid if height else translucent)
        stroke.parent = obj
    obj.location = pivot
    obj["Phase"] = layer_name(phase)
    obj["Statut"] = "Implantation illustrative à valider sur le terrain"
    obj["Source"] = f'parcours.js · zones · {phase["pages"]}'
    obj["Polygone (X Est, Z -Nord)"] = json.dumps(original, ensure_ascii=False)
    obj["Hauteur (m)"] = height
    obj["Type"] = "Contour" if zone.get("outline") else "Volume" if height else "Emprise"
    label, size, u, v = LABELS[name]
    xmin, xmax = min(x for x, _ in ring), max(x for x, _ in ring)
    ymin, ymax = min(y for _, y in ring), max(y for _, y in ring)
    x, y = xmin + (xmax - xmin) * u, ymin + (ymax - ymin) * v
    label_object(name + " · étiquette", label, size, print_material, layer, obj,
                 to_local((x, y, ground(x, y) + height + 1.4), pivot))


def create_scene(phases, zones, markers, digest):
    assert SCENE not in bpy.data.scenes
    existing = bpy.data.scenes[SITE]
    assert existing["CRS"] == "EPSG:32620"
    ground = terrain_sampler(existing)
    scene = existing.copy()
    scene.name = SCENE
    scene.use_fake_user = True
    for layer in tuple(scene.collection.children):
        scene.collection.children.unlink(layer)
    reference = link_collection(scene, REFERENCE)
    reference.hide_select = True
    reference["Source"] = SITE
    for layer in existing.collection.children:
        reference.children.link(layer)
    public_markers(scene, markers, ground)

    phase_layers = [link_collection(scene, layer_name(phase)) for phase in phases[1:]]
    for phase, layer in zip(phases[1:], phase_layers):
        layer["Statut"] = "Hypothèses de travail à valider"
        layer["Provenance"] = "parcours.js · zones"
        color = linear_color(phase["color"])
        solid = ink(layer.name + " · volume", color)
        fill = ink(layer.name + " · emprise", color, .4)
        line = ink(layer.name + " · contour", tuple(min(c * 1.6 + .03, 1) for c in color))
        labels = ink(layer.name + " · étiquette", (.96, .91, .74))
        for zone in (zone for zone in zones if phases[zone["phase"]] == phase):
            scenario_object(zone, layer, phase, ground, solid, line, fill, labels)

    camera_data = bpy.data.cameras.new("Cadre des scénarios")
    camera_data.type = "ORTHO"
    camera_data.ortho_scale = 235
    camera_data.clip_end = 2000
    camera = bpy.data.objects.new(camera_data.name, camera_data)
    scene.collection.objects.link(camera)
    camera.location = (136, -223, 225)
    camera.rotation_euler = (Vector((0, -30, 43)) - camera.location).to_track_quat("-Z", "Y").to_euler()
    scene.camera = camera
    scene["Statut"] = "Les implantations sont illustratives. Portail, scène, flux et usages à relever."
    scene["Provenance"] = "VISITE_INTERACTIVE/parcours.js · zones et repères publics"
    scene["Empreinte parcours.js"] = digest
    scene["Placement"] = "X est, Y nord, Z altitude. Ordonnée Blender Y = −Z glTF. Mètres."
    scene["Altitude"] = "Placage sur la triangulation LiDAR de la scène Site existant."

    layers = [scene.view_layers[0]] + [scene.view_layers.new(layer_name(phase)) for phase in phases[1:]]
    layers[0].name = layer_name(phases[0])
    for stage, view_layer in enumerate(layers):
        for number, phase_layer in enumerate(phase_layers, start=1):
            view_layer.layer_collection.children[phase_layer.name].exclude = number > stage

    window = bpy.context.window
    window.scene = scene
    window.view_layer = layers[0]
    for window_screen in bpy.data.screens:
        for area in window_screen.areas:
            if area.type == "VIEW_3D":
                space = area.spaces.active
                space.camera = camera
                space.shading.type = "SOLID"
                space.shading.color_type = "TEXTURE"
                space.region_3d.view_perspective = "CAMERA"
                space.overlay.show_overlays = False


def verify(phases, zones, markers):
    scene = bpy.data.scenes[SCENE]
    previous = bpy.data.scenes[SITE]
    reference = scene.collection.children[REFERENCE]
    assert reference.hide_select
    assert set(reference.children) == set(previous.collection.children)
    assert set(reference.all_objects) == set(previous.objects)
    assert scene["CRS"] == previous["CRS"] == "EPSG:32620"
    altitude = terrain_sampler(previous)
    marker_layer = scene.collection.children[MARKERS]
    for key, (x, z) in markers.items():
        _, name, status, _ = PUBLIC_MARKERS[key]
        marker = marker_layer.objects[name]
        assert marker["Statut"] == status
        assert (marker.location - Vector((x, -z, altitude(x, -z)))).length < .001
        assert len(marker.children) == 1
    assert {layer.name for layer in scene.view_layers} == {layer_name(phase) for phase in phases}
    for index, phase in enumerate(phases):
        view = scene.view_layers[layer_name(phase)]
        for zone in zones:
            assert (zone["title"] in view.objects) == (zone["phase"] <= index)
        assert all(obj.name in view.objects for obj in previous.objects)
        assert all(obj.name in view.objects for obj in marker_layer.objects)

    window = bpy.context.window
    initial_layer = window.view_layer
    window.view_layer = scene.view_layers[layer_name(phases[-1])]
    bpy.ops.object.select_all(action="DESELECT")
    bpy.ops.object.select_all(action="SELECT")
    assert not set(bpy.context.selected_objects) & set(reference.all_objects)
    assert {zone["title"] for zone in zones} <= {obj.name for obj in bpy.context.selected_objects}
    bpy.ops.object.select_all(action="DESELECT")
    for zone in zones:
        obj = scene.objects[zone["title"]]
        assert obj["Phase"] == layer_name(phases[zone["phase"]])
        assert json.loads(obj["Polygone (X Est, Z -Nord)"]) == zone["polygon"]
        height = zone.get("height", 0)
        assert obj["Hauteur (m)"] == height
        if obj.type == "CURVE":
            assert zone["outline"]
            points = [obj.matrix_world @ p.co.to_3d() for p in obj.data.splines[0].points]
            offsets = (.6,)
        else:
            assert obj.type == "MESH" and len(obj.data.polygons) > 0
            points = [obj.matrix_world @ v.co for v in obj.data.vertices]
            offsets = (OFFSET, OFFSET + height)
        for x, z in zone["polygon"]:
            assert min(math.hypot(point.x - x, point.y + z) for point in points) < .001
        for point in points:
            lift = point.z - altitude(point.x, point.y)
            assert min(abs(lift - target) for target in offsets) < .001
    external = [image.name for image in bpy.data.images
                if image.source == "FILE" and image.users and not image.packed_file]
    assert not external, external
    assert bpy.data.images["Orthophoto_IGN.jpg"].packed_file
    window.view_layer = initial_layer
    print(f"VÉRIFIÉ · 4 versions cumulatives · {len(zones)} implantations · "
          f"{len(markers)} repères publics · référence verrouillée · images incorporées")


def main(args):
    assert bpy.app.background and bpy.data.filepath
    phases, zones, markers, digest = programme()
    if args == ["--verify"]:
        assert bpy.context.scene.name == SCENE
        assert bpy.context.view_layer.name == layer_name(phases[0])
        verify(phases, zones, markers)
        return
    output = (Path(args[0]).resolve() if args else
              ROOT / "Village_equestre_Saint_Francois_Scenarios_Visite.blend")
    if output.exists():
        raise FileExistsError(output)
    create_scene(phases, zones, markers, digest)
    bpy.ops.file.pack_all()
    verify(phases, zones, markers)
    with TemporaryDirectory(dir=output.parent) as temp:
        staged = Path(temp) / output.name
        result = bpy.ops.wm.save_as_mainfile(filepath=str(staged), check_existing=False,
                                            compress=True)
        assert result == {"FINISHED"}
        staged.rename(output)


if __name__ == "__main__":
    main(sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else [])
