"""Cadre 3D géoréférencé du village et du bâti cartographié."""
import json
import math
import sys
from pathlib import Path

import bpy
from mathutils import Vector


ROOT = Path(__file__).resolve().parent
source = ROOT / "REFERENCE_IGN"
calage = json.loads((source / "Calage.json").read_text(encoding="utf-8"))
elevation = json.loads((source / "Altimetrie_IGN_10m.json").read_text(encoding="utf-8"))
features = json.loads((source / "Batiments_BD_TOPO.geojson").read_text(encoding="utf-8-sig"))
assert features["crs"]["properties"]["name"].endswith("::32620")
assert features["numberReturned"] == features["totalFeatures"] == len(features["features"])
east, north = calage["origine_est_nord"]
xs, ys, zs = (elevation[key] for key in ("x_m", "y_m", "z_m"))
step = elevation["pas_m"]

base = bpy.data.scenes["Relief IGN | MNT de repérage"]
scene = bpy.data.scenes.new("Cadre 3D | Village et abords")
scene.unit_settings.system = "METRIC"
scene.unit_settings.length_unit = "METERS"
scene.unit_settings.scale_length = 1
scene["CRS"] = calage["crs"]
scene["Origine Est Nord"] = calage["origine_est_nord"]
scene["Bâti"] = "IGN BD TOPO V3, volumes à toit plat. Identités et usages à confirmer."
for layer in base.collection.children:
    if layer.name.startswith(("01 ", "02 ")):
        scene.collection.children.link(layer)


def new_layer(name):
    layer = bpy.data.collections.new(name)
    scene.collection.children.link(layer)
    return layer


def material(name, color):
    mat = bpy.data.materials.new(name)
    mat.diffuse_color = (*color, 1)
    return mat


def obj_mesh(name, layer, vertices, faces, mat):
    mesh = bpy.data.meshes.new(name)
    mesh.from_pydata(vertices, [], faces)
    mesh.update()
    mesh.materials.append(mat)
    obj = bpy.data.objects.new(name, mesh)
    layer.objects.link(obj)
    return obj


def height(x, y):
    u, v = (x-xs[0])/step, (y-ys[0])/step
    i, j = min(math.floor(u), len(xs)-2), min(math.floor(v), len(ys)-2)
    dx, dy = u-i, v-j
    index = j*len(xs)+i
    return ((1-dx)*zs[index] + dx*zs[index+1])*(1-dy) + (
        (1-dx)*zs[index+len(xs)] + dx*zs[index+len(xs)+1]
    )*dy


def inside(x, y, ring):
    return sum(
        (ay > y) != (by > y) and x < ax+(bx-ax)*(y-ay)/(by-ay)
        for (ax, ay), (bx, by) in zip(ring, ring[1:])
    ) % 2 == 1


def centroid(ring):
    edges = list(zip(ring, ring[1:]+ring[:1]))
    cross = [a[0]*b[1]-b[0]*a[1] for a, b in edges]
    area2 = sum(cross)
    assert abs(area2) > .001
    return tuple(
        sum((a[axis]+b[axis])*c for (a, b), c in zip(edges, cross))/(3*area2)
        for axis in (0,1)
    ), area2


local = new_layer("04 Bâti dont le centre tombe dans AI 460")
nearby = new_layer("05 Bâti des abords")
display = new_layer("06 Socle de présentation")
views = new_layer("07 Caméras du cadre")
highlight_mat = material("Bâti AI 460 · turquoise clair", (.36,.76,.66))
neighbor_mat = material("Bâti des abords · ivoire", (.91,.83,.68))
case_mat = material("Socle · ardoise", (.115,.158,.15))
parcel = next(item for item in calage["couches"] if item["id"] == "AI 460")
omitted = estimated = 0
for feature in features["features"]:
    assert feature["geometry"]["type"] == "MultiPolygon"
    polygons = feature["geometry"]["coordinates"]
    assert len(polygons) == 1 and len(polygons[0]) == 1
    ring = [(x-east,y-north) for x,y,*_ in polygons[0][0][:-1]]
    if any(not (xs[0] <= x <= xs[-1] and ys[0] <= y <= ys[-1]) for x,y in ring):
        omitted += 1
        continue
    (x, y), area2 = centroid(ring)
    if area2 < 0:
        ring.reverse()
    in_parcel = any(inside(x,y,outline) for outline in parcel["rings"])
    height_ign = feature["properties"]["hauteur"]
    documented = isinstance(height_ign, (int,float)) and height_ign > 0
    estimated += not documented
    rise = height_ign if documented else 3.0
    grounds = [height(x,y) for x,y in ring]
    top = sum(grounds)/len(grounds)+rise
    n = len(ring)
    vertices = [(x,y,z-.18) for (x,y),z in zip(ring,grounds)]
    vertices += [(x,y,top) for x,y in ring]
    faces = [tuple(reversed(range(n))), tuple(range(n,2*n))]
    faces += [(i,(i+1)%n,(i+1)%n+n,i+n) for i in range(n)]
    identifier = feature["properties"]["cleabs"]
    building = obj_mesh(identifier, local if in_parcel else nearby, vertices, faces,
                        highlight_mat if in_parcel else neighbor_mat)
    building["Identifiant BD TOPO"] = identifier
    building["Hauteur du volume en m"] = rise
    building["Source de hauteur"] = "BD TOPO V3" if documented else "Hypothèse 3 m"


def border(indices):
    return [(xs[i],ys[j],zs[j*len(xs)+i]-.025) for i,j in indices]


border_points = border(
    [(i,0) for i in range(len(xs))] +
    [(len(xs)-1,j) for j in range(1,len(ys))] +
    [(i,len(ys)-1) for i in range(len(xs)-2,-1,-1)] +
    [(0,j) for j in range(len(ys)-2,0,-1)]
)
count = len(border_points)
case = obj_mesh("Socle de coupe", display,
                border_points+[(x,y,29) for x,y,_ in border_points],
                [(i,i+count,(i+1)%count+count,(i+1)%count) for i in range(count)]+
                [tuple(reversed(range(count,2*count)))], case_mat)
case["Rôle"] = "Support visuel, altitude de base 29 m choisie pour la présentation."


def add_camera(name, station, target, scale):
    optic = bpy.data.cameras.new(name)
    optic.type = "ORTHO"
    optic.ortho_scale = scale
    optic.clip_end = 2000
    camera = bpy.data.objects.new(name, optic)
    views.objects.link(camera)
    camera.location = station
    camera.rotation_euler = (Vector(target)-camera.location).to_track_quat("-Z","Y").to_euler()
    return camera


scene.camera = add_camera("Cadre entier", (358,-500,515), (0,0,38), 775)
add_camera("Parcelle et bâti proche", (310,-420,367), (0,-21,39), 410)
scene.render.engine = "BLENDER_WORKBENCH"
scene.render.resolution_x = 1600
scene.render.resolution_y = 1200
scene.render.resolution_percentage = 100
scene.render.image_settings.file_format = "PNG"
world = bpy.data.worlds.new("Fond de présentation du cadre")
world.color = (.51,.54,.51)
scene.world = world
shading = scene.display.shading
shading.light = "FLAT"
shading.color_type = "TEXTURE"
shading.show_cavity = True
shading.cavity_type = "WORLD"
shading.show_object_outline = False
shading.background_type = "WORLD"
scene.view_settings.view_transform = "Standard"
scene["Bâtiments dans le cadre"] = len(local.objects)+len(nearby.objects)
scene["Bâtiments partiellement hors cadre écartés"] = omitted
scene["Hauteurs estimées"] = estimated

bpy.context.window.scene = scene
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type == "VIEW_3D":
            space = area.spaces.active
            space.shading.color_type = "TEXTURE"
            space.region_3d.view_perspective = "CAMERA"
            space.overlay.show_overlays = False
output = Path(sys.argv[sys.argv.index("--")+1])
assert not output.exists()
bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(output), compress=True)
scene.render.filepath = str(ROOT / "Cadre_3D_Village_V0.png")
bpy.ops.render.render(write_still=True, scene=scene.name)
print(f"Bâti AI 460 : {len(local.objects)} ; abords : {len(nearby.objects)} ; "
      f"hors cadre partiel : {omitted} ; hauteurs estimées : {estimated}.")
