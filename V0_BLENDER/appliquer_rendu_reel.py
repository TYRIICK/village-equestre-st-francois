"""Applique un rendu photographique à la variante low poly sans modifier ses maillages."""
import json
import math
import sys
from pathlib import Path

import bpy
import numpy as np
from mathutils import Vector


ROOT = Path(__file__).resolve().parent
ARGS = sys.argv[sys.argv.index("--")+1:]
OUTPUT, PREVIEWS = (Path(arg) for arg in ARGS[:2])
SCENE_NAME = "Site existant | Rendu réel"
assert bpy.app.background and bpy.data.scenes.get(SCENE_NAME) is None and not OUTPUT.exists()

reference = json.loads((ROOT/"REFERENCE_IGN"/"Calage.json").read_text(encoding="utf-8"))
low = bpy.data.scenes["Site existant | Low poly"]
assert low["CRS"] == reference["crs"]
east0,north0 = reference["origine_est_nord"]
x0,y0,x1,y1 = reference["bbox"]
x0,x1,y0,y1 = x0-east0,x1-east0,y0-north0,y1-north0
photo = bpy.data.images["Orthophoto_IGN.jpg"]
assert photo.packed_file and list(photo.size) == [1840,2280]

scene = bpy.data.scenes.new(SCENE_NAME)
scene.unit_settings.system = "METRIC"
scene.unit_settings.length_unit = "METERS"
scene.unit_settings.scale_length = 1
scene["CRS"] = low["CRS"]
scene["Origine Est Nord"] = reference["origine_est_nord"]
scene["Géométrie"] = low.name
scene["Orthophoto © IGN"] = reference["orthophoto"]
scene["Présentation"] = "Texture photographique géoréférencée, détails de matériaux et lumière de présentation."


def collection(name):
    child=bpy.data.collections.new(name)
    scene.collection.children.link(child)
    return child


terrain = collection("Réel · 01 Sol et orthophoto IGN")
buildings = collection("Réel · 02 Bâtiments et toits")
arenas = collection("Réel · 03 Carrière et rond en sable")
access = collection("Réel · 04 Chemins et clôtures")
trees = collection("Réel · 05 Couronnes et troncs")
staging = collection("Réel · 06 Caméras et lumière")


def material(name,color,roughness):
    item=bpy.data.materials.new("Réel · "+name)
    item.diffuse_color=(*color,1)
    item.use_nodes=True
    shader=item.node_tree.nodes.get("Principled BSDF")
    shader.inputs["Base Color"].default_value=(*color,1)
    shader.inputs["Roughness"].default_value=roughness
    shader.inputs["Specular IOR Level"].default_value=.28
    return item,shader


def noise(mat,location,scale,detail=2):
    nodes=mat.node_tree.nodes
    coordinates=nodes.new("ShaderNodeTexCoord")
    coordinates.location=(location[0]-220,location[1])
    pattern=nodes.new("ShaderNodeTexNoise")
    pattern.location=location
    pattern.inputs["Scale"].default_value=scale
    pattern.inputs["Detail"].default_value=detail
    mat.node_tree.links.new(coordinates.outputs["Object"],pattern.inputs["Vector"])
    return pattern


def bump(mat,shader,scale,distance,strength):
    grains=noise(mat,(-510,-330),scale,2)
    node=mat.node_tree.nodes.new("ShaderNodeBump")
    node.location=(-245,-320)
    node.inputs["Distance"].default_value=distance
    node.inputs["Strength"].default_value=strength
    mat.node_tree.links.new(grains.outputs["Fac"],node.inputs["Height"])
    mat.node_tree.links.new(node.outputs["Normal"],shader.inputs["Normal"])


def ortho_material(name,roughness,detail_scale,detail_height):
    mat,shader=material(name,(.43,.43,.36),roughness)
    nodes=mat.node_tree.nodes
    links=mat.node_tree.links
    raster=nodes.new("ShaderNodeTexImage")
    raster.label="Orthophoto IGN · EPSG:32620"
    raster.image=photo
    raster.extension="EXTEND"
    raster.interpolation="Linear"
    raster.location=(-640,180)
    tex_coord=nodes.new("ShaderNodeTexCoord")
    tex_coord.location=(-860,190)
    links.new(tex_coord.outputs["UV"],raster.inputs["Vector"])
    detail=noise(mat,(-590,-85),detail_scale)
    variation=nodes.new("ShaderNodeMapRange")
    variation.location=(-370,-25)
    variation.inputs["To Min"].default_value=.86
    variation.inputs["To Max"].default_value=1.08
    links.new(detail.outputs["Fac"],variation.inputs["Value"])
    tint=nodes.new("ShaderNodeMixRGB")
    tint.location=(-185,180)
    tint.blend_type="MULTIPLY"
    tint.inputs[0].default_value=1
    links.new(raster.outputs["Color"],tint.inputs[1])
    links.new(variation.outputs["Result"],tint.inputs[2])
    links.new(tint.outputs[0],shader.inputs["Base Color"])
    links.new(raster.outputs["Color"],shader.inputs["Emission Color"])
    shader.inputs["Emission Strength"].default_value=.12
    bump(mat,shader,detail_scale*1.6,detail_height,.28)
    nodes.active=raster
    mat["Référence"]=reference["orthophoto"]
    mat["Microrelief"]= "Procédural à des fins de rendu."
    return mat


ground_mat=ortho_material("Terrain BD ORTHO",.88,12,.085)
sand_mat=ortho_material("Sable · albédo photographique et grain",.92,36,.035)
roof_mat=ortho_material("Toitures · couverture photographique",.68,25,.032)
route_mat=ortho_material("Chemins · texture de la prise de vue",.87,14,.04)


def matte(name,color,low_tone,scale,distance,roughness=.8):
    mat,shader=material(name,color,roughness)
    pattern=noise(mat,(-540,0),scale,2)
    remap=mat.node_tree.nodes.new("ShaderNodeValToRGB")
    remap.location=(-300,50)
    remap.color_ramp.elements[0].color=(*low_tone,1)
    remap.color_ramp.elements[1].color=(*color,1)
    mat.node_tree.links.new(pattern.outputs["Fac"],remap.inputs["Fac"])
    mat.node_tree.links.new(remap.outputs["Color"],shader.inputs["Base Color"])
    bump(mat,shader,max(18,scale*4),distance,.33)
    return mat


plaster = {}
for name in ("Façade crème","Façade pierre chaude","Façade enduit pâle"):
    source=bpy.data.materials["LP · "+name].diffuse_color[:3]
    plaster["LP · "+name]=matte(name+" · enduit de présentation",source,tuple(c*.68 for c in source),
                                2.4,.035)
fence_pale=matte("Lisses en bois pâle",(.53,.45,.32),(.28,.225,.15),3.6,.026)
fence_dark=matte("Bois du rond",(.23,.155,.091),(.105,.066,.032),3.5,.025)
bark=matte("Écorce",(.125,.075,.037),(.045,.026,.012),3.1,.07,.87)


def foliage_material():
    mat,shader=material("Feuillage lissé · teinte du couvert local",(.13,.22,.07),.74)
    nodes=mat.node_tree.nodes
    links=mat.node_tree.links
    info=nodes.new("ShaderNodeObjectInfo")
    info.location=(-900,420)
    granularity=noise(mat,(-900,170),2.9,3)
    tones=nodes.new("ShaderNodeMapRange")
    tones.location=(-660,195)
    tones.inputs["To Min"].default_value=.37
    tones.inputs["To Max"].default_value=1.69
    links.new(granularity.outputs["Fac"],tones.inputs["Value"])
    tint=nodes.new("ShaderNodeMixRGB")
    tint.location=(-400,420)
    tint.blend_type="MULTIPLY"
    tint.inputs[0].default_value=1
    links.new(info.outputs["Color"],tint.inputs[1])
    links.new(tones.outputs["Result"],tint.inputs[2])

    raster=nodes.new("ShaderNodeTexImage")
    raster.label="Cimes visibles · orthophoto IGN"
    raster.location=(-910,-170)
    raster.image=photo
    raster.extension="EXTEND"
    raster.interpolation="Linear"
    channels=nodes.new("ShaderNodeSeparateColor")
    channels.location=(-665,-100)
    links.new(raster.outputs["Color"],channels.inputs["Color"])
    green_floor=nodes.new("ShaderNodeMath")
    green_floor.operation="MULTIPLY"
    green_floor.inputs[1].default_value=.94
    green_floor.location=(-475,-165)
    links.new(channels.outputs["Red"],green_floor.inputs[0])
    green=nodes.new("ShaderNodeMath")
    green.operation="GREATER_THAN"
    green.location=(-290,-95)
    links.new(channels.outputs["Green"],green.inputs[0])
    links.new(green_floor.outputs[0],green.inputs[1])

    surface=nodes.new("ShaderNodeNewGeometry")
    surface.location=(-760,-540)
    vertical=nodes.new("ShaderNodeSeparateXYZ")
    vertical.location=(-520,-470)
    links.new(surface.outputs["Normal"],vertical.inputs[0])
    weight=nodes.new("ShaderNodeMapRange")
    weight.location=(-330,-435)
    weight.inputs["From Min"].default_value=.18
    weight.inputs["To Max"].default_value=.83
    links.new(vertical.outputs["Z"],weight.inputs["Value"])
    factor=nodes.new("ShaderNodeMath")
    factor.operation="MULTIPLY"
    factor.location=(-105,-180)
    links.new(green.outputs[0],factor.inputs[0])
    links.new(weight.outputs["Result"],factor.inputs[1])
    overlay=nodes.new("ShaderNodeMixRGB")
    overlay.location=(100,310)
    links.new(factor.outputs[0],overlay.inputs[0])
    links.new(tint.outputs[0],overlay.inputs[1])
    links.new(raster.outputs["Color"],overlay.inputs[2])
    shader.location=(350,300)
    links.new(overlay.outputs[0],shader.inputs["Base Color"])
    shader.inputs["Subsurface Weight"].default_value=.045
    bump(mat,shader,9,.12,.48)
    nodes.active=raster
    return mat


leaves=foliage_material()
image_width,image_height=photo.size
image_data=np.empty(image_width*image_height*4,dtype=np.float32)
photo.pixels.foreach_get(image_data)
image_data=image_data.reshape(image_height,image_width,4)


def crown_color(x,y):
    ix=int(np.clip((x-x0)/(x1-x0)*(image_width-1),0,image_width-1))
    iy=int(np.clip((y-y0)/(y1-y0)*(image_height-1),0,image_height-1))
    patch=image_data[max(0,iy-5):iy+6,max(0,ix-5):ix+6,:3]
    r,g,b=np.median(patch,axis=(0,1))
    # La teinte locale reste dans une plage de feuilles tropicales, même en bord de clairière.
    green=float(np.clip(g*.51,.10,.26))
    red=float(np.clip(green*(.56+.21*r/max(g,.05)),.055,.165))
    blue=float(np.clip(green*(.24+.17*b/max(g,.05)),.023,.098))
    return red,green,blue,1


def duplicate(old, layer, materials):
    obj=old.copy()
    obj.data=old.data.copy()
    obj.name="Réel · "+old.name
    layer.objects.link(obj)
    obj["Source géométrique"]=old.name
    for index,mat in enumerate(materials):
        obj.data.materials[index]=mat
    assert len(obj.data.vertices)==len(old.data.vertices)
    return obj


def project_uv(obj):
    coords=np.array([tuple(v.co) for v in obj.data.vertices],dtype=np.float32)
    assert np.allclose(obj.rotation_euler,(0,0,0)) and np.allclose(obj.scale,(1,1,1))
    xy=coords[:,:2]+tuple(obj.location)[:2]
    loop_indices=np.empty(len(obj.data.loops),dtype=np.int32)
    obj.data.loops.foreach_get("vertex_index",loop_indices)
    layer=obj.data.uv_layers.new(name="Orthophoto · EPSG 32620")
    values=(xy[loop_indices]-[x0,y0])/[x1-x0,y1-y0]
    layer.data.foreach_set("uv",np.asarray(values,dtype=np.float32).ravel())


def photograph(old,layer,mats,smooth=False):
    obj=duplicate(old,layer,mats)
    project_uv(obj)
    if smooth:
        for polygon in obj.data.polygons:
            polygon.use_smooth=True
    return obj


for old in low.collection.children["LP · 01 Sol LiDAR simplifié"].objects:
    photograph(old,terrain,[ground_mat]*len(old.data.materials),True)
for name in ("LP · 02 Bâtiments BD TOPO","LP · 03 Toiture interprétée"):
    for old in low.collection.children[name].objects:
        photograph(old,buildings,[plaster[old.data.materials[0].name],roof_mat])
for old in low.collection.children["LP · 04 Sable et manèges"].objects:
    photograph(old,arenas,[sand_mat]*len(old.data.materials),True)
for old in low.collection.children["LP · 05 Voirie et clôtures"].objects:
    material_name=old.data.materials[0].name
    if "Clôture" in material_name:
        item=fence_dark if "rond" in material_name.lower() else fence_pale
        duplicate(old,access,[item])
    else:
        photograph(old,access,[route_mat],True)
for old in low.collection.children["LP · 06 Couronnes et troncs"].objects:
    obj=duplicate(old,trees,[bark]+[leaves]*(len(old.data.materials)-1))
    project_uv(obj)
    obj.color=crown_color(obj.location.x,obj.location.y)
    for face in obj.data.polygons:
        face.use_smooth=face.material_index>0

base=low.collection.children["LP · 07 Présentation et caméras"].objects["Socle de présentation"]
side=matte("Coupe de terrain",(.19,.235,.17),(.11,.145,.095),.28,.07,.86)
duplicate(base,staging,[side])


def camera(name,station,target,lens=None,scale=None):
    data=bpy.data.cameras.new(name)
    data.clip_end=3700
    if scale:
        data.type="ORTHO"
        data.ortho_scale=scale
    else:
        data.lens=lens
    obj=bpy.data.objects.new(name,data)
    staging.objects.link(obj)
    obj.location=station
    obj.rotation_euler=(Vector(target)-obj.location).to_track_quat("-Z","Y").to_euler()
    return obj


detail=camera("01 Carrière et rond · vue photographique",(126,-262,152),(2,-99,40),lens=39)
wide=camera("02 Site et abords · vue photographique",(417,-555,436),(0,-12,38),scale=750)
scene.camera=detail

scene.render.resolution_x=1200
scene.render.resolution_y=900
scene.render.resolution_percentage=100
scene.render.image_settings.file_format="PNG"
scene.render.image_settings.color_mode="RGB"
scene.render.threads_mode="FIXED"
scene.render.threads=2
scene.render.engine="CYCLES"
scene.cycles.device="CPU"
scene.cycles.samples=6
scene.cycles.use_adaptive_sampling=True
scene.cycles.adaptive_threshold=.09
scene.cycles.use_denoising=True
scene.cycles.denoising_use_gpu=False
scene.cycles.max_bounces=3
scene.cycles.diffuse_bounces=2
scene.cycles.glossy_bounces=1
scene.view_settings.view_transform="AgX"
scene.view_settings.exposure=.10

world=bpy.data.worlds.new("Réel · lumière diffuse extérieure")
world.color=(.54,.59,.56)
world.use_nodes=True
world.node_tree.nodes["Background"].inputs["Color"].default_value=(.75,.85,1,1)
world.node_tree.nodes["Background"].inputs["Strength"].default_value=.53
scene.world=world
sun_data=bpy.data.lights.new("Réel · lumière naturelle douce","SUN")
sun_data.energy=1.6
sun_data.angle=math.radians(7)
sun_data.color=(1,.945,.87)
sun=bpy.data.objects.new(sun_data.name,sun_data)
staging.objects.link(sun)
sun.rotation_euler=Vector((.32,.42,-.79)).to_track_quat("-Z","Y").to_euler()

studio_mat,_=material("Fond mat de présentation",(.61,.65,.59),.91)
plane=bpy.data.meshes.new("Fond de présentation du cadre")
plane.from_pydata([(-1800,-1800,28.96),(1800,-1800,28.96),(1800,1800,28.96),(-1800,1800,28.96)],
                  [],[(0,1,2,3)])
plane.materials.append(studio_mat)
floor=bpy.data.objects.new("Fond de présentation",plane)
staging.objects.link(floor)
floor.hide_set(True,view_layer=scene.view_layers[0])
floor.hide_select=True

shade=scene.display.shading
shade.light="FLAT"
shade.color_type="TEXTURE"
shade.show_cavity=True
shade.cavity_type="WORLD"
shade.background_type="WORLD"

bpy.context.window.scene=scene
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type=="VIEW_3D":
            space=area.spaces.active
            space.region_3d.view_perspective="CAMERA"
            space.shading.color_type="TEXTURE"
            space.overlay.show_overlays=False

bpy.context.preferences.filepaths.save_version=0
bpy.ops.wm.save_as_mainfile(filepath=str(OUTPUT),compress=True)
print(f"Géométrie reprise : {len(buildings.objects)} bâtiments et toitures, {len(trees.objects)} couronnes, "
      f"{len(arenas.objects)} surfaces de sable.")
PREVIEWS.mkdir(parents=True,exist_ok=True)
shots=(
    ("01_Carriere_et_rond_rendu_reel",detail,90),
    ("02_Vue_ensemble_rendu_reel",wide,80),
)
if "--apercu" in ARGS:
    scene.render.engine="BLENDER_WORKBENCH"
    scene.view_settings.view_transform="Standard"
    shots=tuple((name,view,65) for name,view,_ in shots)
for name,view,percentage in shots:
    scene.camera=view
    scene.render.resolution_percentage=percentage
    scene.render.filepath=str(PREVIEWS/(name+".png"))
    bpy.ops.render.render(write_still=True,scene=scene.name)
