import json
from pathlib import Path

import bpy


ROOT = Path(__file__).resolve().parent
source = ROOT / "REFERENCE_IGN"
data = json.loads((source / "Calage.json").read_text(encoding="utf-8"))
target = ROOT / "Village_equestre_Saint_Francois_V0.blend"
assert Path(bpy.data.filepath) == target
model = bpy.context.scene
assert model.unit_settings.system == "METRIC"
assert bpy.data.scenes.get("Référence IGN | AI 460 et AI 459") is None

geo = bpy.data.scenes.new("Référence IGN | AI 460 et AI 459")
geo.unit_settings.system = "METRIC"
geo.unit_settings.length_unit = "METERS"
geo.unit_settings.scale_length = 1
geo["CRS"] = data["crs"]
geo["Origine Est Nord"] = data["origine_est_nord"]
geo["Précision"] = "Fond planimétrique IGN. Z = 0. Nord de grille en haut. Cadastre indicatif."
geo["Projet"] = "AI 460 repérée dans le fil cadastral. Droit d'usage et emprise du projet à confirmer."


def new_layer(name):
    collection = bpy.data.collections.new(name)
    geo.collection.children.link(collection)
    return collection


def place(layer, name, data_block):
    obj = bpy.data.objects.new(name, data_block)
    layer.objects.link(obj)
    return obj


def lock(obj):
    obj.hide_select = True
    obj.lock_location = obj.lock_rotation = obj.lock_scale = (True, True, True)


aerial = new_layer("01 Orthophoto IGN | verrouillée")
cadastre = new_layer("02 Cadastre API Carto | verrouillé")
control = new_layer("03 Caméra orthographique")
x, y = data["largeur_m"]/2, data["hauteur_m"]/2
mesh = bpy.data.meshes.new("Emprise raster EPSG:32620")
mesh.from_pydata([(-x,-y,0),(x,-y,0),(x,y,0),(-x,y,0)], [], [(0,1,2,3)])
mesh.update()
uv = mesh.uv_layers.new(name="Orthophoto")
for index, point in enumerate([(0,0),(1,0),(1,1),(0,1)]):
    uv.data[index].uv = point
material = bpy.data.materials.new("Orthophoto © IGN")
material.use_nodes = True
nodes = material.node_tree.nodes
output = nodes.get("Material Output")
texture = nodes.new("ShaderNodeTexImage")
texture.image = bpy.data.images.load(str(source / "Orthophoto_IGN.jpg"))
texture.image.pack()
nodes.active = texture
emission = nodes.new("ShaderNodeEmission")
material.node_tree.links.new(texture.outputs["Color"], emission.inputs["Color"])
material.node_tree.links.new(emission.outputs["Emission"], output.inputs["Surface"])
mesh.materials.append(material)
plate = place(aerial, "Orthophoto IGN · 460 × 570 m", mesh)
plate["URL WMS"] = data["orthophoto"]
lock(plate)

for i, layer in enumerate(data["couches"]):
    curve = bpy.data.curves.new(layer["id"], "CURVE")
    curve.dimensions = "3D"
    curve.bevel_depth = .54 if i else .34
    mat = bpy.data.materials.new(layer["id"] + " · contour")
    mat.diffuse_color = (.02,.80,.62,1) if i else (1,.62,.18,1)
    curve.materials.append(mat)
    for ring in layer["rings"]:
        spline = curve.splines.new("POLY")
        spline.points.add(len(ring)-2)
        for point, (east, north) in zip(spline.points, ring[:-1]):
            point.co = east, north, .85, 1
        spline.use_cyclic_u = True
    obj = place(cadastre, layer["id"] + " · contour cadastral", curve)
    obj["Source"] = layer["url"]
    obj["Contenance cadastrale en m²"] = layer["contenance_m2"]
    lock(obj)

camera_data = bpy.data.cameras.new("IGN · nord de grille en haut")
camera_data.type = "ORTHO"
camera_data.ortho_scale = 578
camera_data.clip_end = 1500
camera = place(control, camera_data.name, camera_data)
camera.location.z = 650
geo.camera = camera
geo.render.engine = "BLENDER_WORKBENCH"
geo.render.resolution_x = 920
geo.render.resolution_y = 1140
geo.display.shading.light = "FLAT"
geo.display.shading.color_type = "TEXTURE"
geo.display.shading.show_shadows = False
geo.display.shading.show_object_outline = False
geo.view_settings.view_transform = "Standard"
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type == "VIEW_3D":
            area.spaces.active.region_3d.view_perspective = "CAMERA"
bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(target), compress=True)
