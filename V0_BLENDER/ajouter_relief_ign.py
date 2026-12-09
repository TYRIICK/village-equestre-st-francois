import json
import math
import sys
from pathlib import Path

import bpy
from mathutils import Vector


ROOT = Path(__file__).resolve().parent
source = ROOT / "REFERENCE_IGN"
data = json.loads((source / "Calage.json").read_text(encoding="utf-8"))
elevation = json.loads((source / "Altimetrie_IGN_10m.json").read_text(encoding="utf-8"))
assert data["crs"] == elevation["crs"]
assert data["origine_est_nord"] == elevation["origine_est_nord"]
xs, ys, zs = (elevation[key] for key in ("x_m", "y_m", "z_m"))
nx, ny = len(xs), len(ys)
step = elevation["pas_m"]
assert len(zs) == nx * ny

name = "Relief IGN | MNT de repérage"
assert bpy.data.scenes.get(name) is None
scenario = bpy.context.scene
assert scenario.name == "Saint-François | V0 de travail"
geo = bpy.data.scenes.new(name)
geo.unit_settings.system = "METRIC"
geo.unit_settings.length_unit = "METERS"
geo.unit_settings.scale_length = 1
geo["CRS"] = elevation["crs"]
geo["Origine Est Nord"] = elevation["origine_est_nord"]
geo["Source"] = elevation["source"]
geo["Ressource"] = elevation["ressource"]
geo["Pas de la grille livrée (m)"] = step
geo["Remarque"] = "MNT indicatif. Altitudes IGN en mètres. Taille verticale réelle."


def collection(name):
    child = bpy.data.collections.new(name)
    geo.collection.children.link(child)
    return child


def place(layer, name, data_block):
    obj = bpy.data.objects.new(name, data_block)
    layer.objects.link(obj)
    obj.hide_select = True
    obj.lock_location = obj.lock_rotation = obj.lock_scale = (True, True, True)
    return obj


surface = collection("01 Terrain IGN et orthophoto")
parcels = collection("02 Contours projetés sur le terrain")
views = collection("03 Vue oblique au relief naturel")
mesh = bpy.data.meshes.new("Grille RGE ALTI au pas de 10 m")
vertices = [(x, y, zs[j*nx+i]) for j, y in enumerate(ys) for i, x in enumerate(xs)]
faces = [
    (j*nx+i, j*nx+i+1, (j+1)*nx+i+1, (j+1)*nx+i)
    for j in range(ny-1) for i in range(nx-1)
]
mesh.from_pydata(vertices, [], faces)
mesh.update()
uv = mesh.uv_layers.new(name="Orthophoto")
for index, loop in enumerate(mesh.loops):
    x, y, _ = vertices[loop.vertex_index]
    uv.data[index].uv = (x-xs[0])/(xs[-1]-xs[0]), (y-ys[0])/(ys[-1]-ys[0])
mesh.materials.append(bpy.data.materials["Orthophoto © IGN"])
place(surface, "Relief IGN · terrain texturé", mesh)


def height(x, y):
    i = math.floor((x-xs[0]) / step)
    j = math.floor((y-ys[0]) / step)
    assert 0 <= i < nx-1 and 0 <= j < ny-1
    dx, dy = (x-xs[i])/step, (y-ys[j])/step
    south = zs[j*nx+i]*(1-dx) + zs[j*nx+i+1]*dx
    north = zs[(j+1)*nx+i]*(1-dx) + zs[(j+1)*nx+i+1]*dx
    return south*(1-dy) + north*dy


for parcel in data["couches"]:
    curve = bpy.data.curves.new(parcel["id"] + " · relief", "CURVE")
    curve.dimensions = "3D"
    curve.bevel_depth = .8
    curve.materials.append(bpy.data.materials[parcel["id"] + " · contour"])
    for ring in parcel["rings"]:
        samples = []
        for (x0,y0),(x1,y1) in zip(ring, ring[1:]):
            subdivisions = max(1, math.ceil(math.hypot(x1-x0,y1-y0)/2))
            samples.extend((
                x0+(x1-x0)*i/subdivisions, y0+(y1-y0)*i/subdivisions
            ) for i in range(subdivisions))
        spline = curve.splines.new("POLY")
        # Le bord du cadrage peut couper une parcelle voisine.
        spline.points.add(len(samples)-1)
        for point, (x, y) in zip(spline.points, samples):
            point.co = x, y, height(x,y)+1.2, 1
        spline.use_cyclic_u = True
    contour = place(parcels, parcel["id"] + " · relief", curve)
    contour["Contenance cadastrale en m²"] = parcel["contenance_m2"]

camera_data = bpy.data.cameras.new("Relief · vue oblique")
camera_data.type = "ORTHO"
camera_data.ortho_scale = 740
camera_data.clip_end = 2000
camera = place(views, camera_data.name, camera_data)
camera.location = (340, -530, 520)
camera.rotation_euler = (Vector((0,0,45)) - camera.location).to_track_quat("-Z","Y").to_euler()
geo.camera = camera
geo.render.engine = "BLENDER_WORKBENCH"
geo.render.resolution_x = 1440
geo.render.resolution_y = 1080
geo.render.resolution_percentage = 100
geo.display.shading.light = "STUDIO"
geo.display.shading.color_type = "TEXTURE"
geo.display.shading.show_shadows = False
geo.display.shading.show_object_outline = False
geo.view_settings.view_transform = "Standard"

output = Path(sys.argv[sys.argv.index("--")+1])
assert not output.exists()
bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(output), compress=True)
geo.render.filepath = str(ROOT / "Vue_relief_IGN_V0.png")
bpy.ops.render.render(write_still=True, scene=geo.name)
