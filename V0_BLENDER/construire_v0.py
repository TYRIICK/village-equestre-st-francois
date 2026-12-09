import math
import sys
from pathlib import Path

import bpy
from mathutils import Vector


OUT = Path(__file__).resolve().parent
TARGET = OUT / "Village_equestre_Saint_Francois_V0.blend"
assert not TARGET.exists() or "--reviser-v0" in sys.argv, f"Fichier déjà présent : {TARGET}"
bpy.ops.wm.read_factory_settings(use_empty=True)
scene = bpy.context.scene
scene.name = "Saint-François | V0 de travail"
scene.unit_settings.system = "METRIC"
scene.unit_settings.length_unit = "METERS"
scene.unit_settings.scale_length = 1
scene["Statut"] = "ASSUMED — maquette de principe. Levé, nord et parcelles à confirmer."
scene["Axes"] = "Repère local. 1 BU = 1 m. +Y = haut du plan, nord géographique inconnu."


def collection(name, parent=None):
    layer = bpy.data.collections.new(name)
    (parent or scene.collection).children.link(layer)
    return layer


reference = collection("00 RÉFÉRENCE | verrouillée")
terrain = collection("01 Terrain | support plat approximatif", reference)
observed = collection("02 Saloon | façade documentée, photo", reference)
approx = collection("10 DONNÉES APPROXIMATIVES")
saloon = collection("11 Saloon | volume et position à lever", approx)
horses = collection("12 Zones chevaux | emprises à confirmer", approx)
proposed = collection("20 PROPOSITIONS | objets déplaçables")
public = collection("21 Accès public et stationnement", proposed)
rescue = collection("22 Accès secours dédié", proposed)
equipment = collection("23 Futurs équipements | pilote", proposed)
rain = collection("24 Variante pluie | à valider (masquée)", proposed)
cameras = collection("30 Caméras et parcours")
lighting = collection("31 Éclairage")


def material(name, color):
    mat = bpy.data.materials.new(name)
    mat.diffuse_color = (*color, 1)
    return mat


green = material("Sol • support de maquette", (.32, .43, .28))
equine = material("Zone équine • emprise indicative", (.48, .47, .24))
wood = material("Bois Saloon • teinte indicative", (.46, .22, .09))
roof = material("Toitures", (.13, .11, .08))
white = material("Garde-corps et repères", (.89, .83, .67))
ochre = material("Volume approximatif", (.61, .38, .13))
blue = material("Flux public", (.14, .54, .71))
red = material("Flux secours", (.73, .21, .19))
purple = material("Équipement proposé", (.43, .27, .61))
dark = material("Stationnement proposé", (.23, .27, .28))
wet = material("Hypothèse pluie", (.20, .52, .48))


def move(obj, layer):
    for existing in tuple(obj.users_collection):
        existing.objects.unlink(obj)
    layer.objects.link(obj)
    return obj


def box(name, layer, center, size, mat, parent=None):
    bpy.ops.mesh.primitive_cube_add(size=1, location=center)
    obj = move(bpy.context.object, layer)
    obj.name = name
    for vertex in obj.data.vertices:
        for axis in range(3):
            vertex.co[axis] *= size[axis]
    obj.data.materials.append(mat)
    if parent:
        obj.parent = parent
        obj.location = Vector(center) - parent.location
    return obj


def group(name, layer, center):
    obj = bpy.data.objects.new(name, None)
    layer.objects.link(obj)
    obj.location = center
    obj.empty_display_type = "PLAIN_AXES"
    obj.empty_display_size = 1.2
    return obj


def strip(name, layer, points, width, material, z=.045):
    parent = group(name, layer, (0, 0, 0))
    for i, (start, end) in enumerate(zip(points, points[1:]), 1):
        dx, dy = end[0] - start[0], end[1] - start[1]
        segment = box(f"{name} · {i:02}", layer,
                      ((start[0]+end[0])/2, (start[1]+end[1])/2, z),
                      (math.hypot(dx, dy), width, .055), material, parent)
        segment.rotation_euler.z = math.atan2(dy, dx)
    return parent


def lock(obj):
    obj.hide_select = True
    obj.lock_location = obj.lock_rotation = obj.lock_scale = (True, True, True)


base = box("Support plat · 120 × 90 m de travail", terrain, (0, 0, -.62),
           (120, 90, 1.24), green)
base["Source"] = "Repère de travail arbitraire, altimétrie non mesurée."
lock(base)
photo_path = next((OUT.parent / "SOURCES").glob("*10.34.29.jpeg"), None)
if photo_path is not None:
    photo = bpy.data.images.load(str(photo_path), check_existing=True)
    photo.pack()
    photo.name = "Saloon | photo source 06-12-2026"
    pin = bpy.data.objects.new("Photo façade | référence non géolocalisée", None)
    observed.objects.link(pin)
    pin.empty_display_type = "IMAGE"
    pin.data = photo
    pin.empty_display_size = 15
    pin.location = (-77, 20, .1)
    lock(pin)
    pin["Source"] = photo_path.name

sal = group("Saloon · déplacer le volume approximatif", saloon, (-33, 2, 0))
sal["Source"] = "Façade observée sur photo. Cotes, volume et implantation supposés."
box("Saloon · corps", saloon, (-33, 3.5, 1.64), (12, 6, 3.28), wood, sal)
box("Saloon · porche", saloon, (-33, -1.6, .28), (13, 4.2, .56), wood, sal)
box("Saloon · couverture du porche", saloon, (-33, .3, 3.48), (13.8, 12, .39), roof, sal)
for x in (-39, -35, -31, -27):
    box("Saloon · poteau", saloon, (x, -3.4, 1.88), (.25, .26, 2.7), white, sal)
for x in (-37, -29):
    for z in (.83, 1.11, 1.39):
        box("Saloon · lisse du porche", saloon, (x, -3.4, z), (3.9, .09, .09), white, sal)
for i in range(3):
    box("Saloon · marche", saloon, (-33, -4.55+i*.35, .08*(i+1)),
        (3, .46, .16*(i+1)), wood, sal)

paddock = group("Paddock et boxes · déplacer ensemble", horses, (-26, 27, 0))
box("Paddock · sol hypothétique", horses, (-26, 27, .02), (40, 24, .04), equine, paddock)
for x, y, sx, sy in [(-26, 15, 40, .15), (-26, 39, 40, .15),
                     (-46, 27, .15, 24), (-6, 27, .15, 24)]:
    for z in (.55, 1.15):
        box("Paddock · lisse schématique", horses, (x, y, z), (sx, sy, .12), wood, paddock)
for x in range(-46, -5, 5):
    for y in (15, 39):
        box("Paddock · poteau", horses, (x, y, .65), (.18, .18, 1.3), wood, paddock)
for x in (-41, -38, -35):
    box("Box · volume indicatif", horses, (x, 35, 1.4), (2.9, 4, 2.8), ochre, paddock)
strip("Circulation chevaux • service à confirmer", horses, [(-60, 33), (-46, 33)], 3, ochre)

box("Parking proposé", public, (-43, -30, .055), (26, 18, .1), dark)
for x in range(-54, -30, 3):
    box("Parking · marquage symbolique", public, (x, -33, .113), (.12, 5, .012), white)
strip("Accès véhicules", public, [(-54,-45),(-54,-39)], 5, dark)
strip("Chemin public proposé", public, [(-30,-30),(-21,-30),(-21,-12),(6,-12),(6,-1)], 3, blue)
strip("Liaison proposée vers le parvis du Saloon", public, [(-26,-12),(-21,-12)], 3, blue)
strip("Liaison proposée vers l’accueil", public, [(-21,-30),(-19,-30)], 2, blue)
strip("Sortie publique proposée", public, [(17,-1),(17,-19),(28,-27)], 3, blue)
box("Parvis Saloon proposé", public, (-33,-9,.045), (14,7,.08), blue)
box("Accueil et comptage", public, (-17,-30,1.05), (3.5,3,2.1), blue)
box("Point de rassemblement proposé", public, (28,-28,.05), (14,10,.08), blue)
strip("Axe secours à garder dégagé", rescue, [(50,-45),(50,-10),(50,20),(35,20)], 5, red)
box("Aire de manœuvre indicative", rescue, (49,23,.055), (17,15,.10), red)
box("Point secours indicatif", rescue, (33,20,1), (3,3,2), red)
box("Public · zone pilote proposée", equipment, (17,6,.05), (24,14,.08), blue)
box("Scène", equipment, (17,17,.7), (10,6,1.4), purple)
box("Scène · fond", equipment, (17,19.65,2.45), (10,.3,2.1), purple)
box("Régie", equipment, (23,-6,1.1), (4,3,2.2), purple)
box("Sanitaires · option accessible à vérifier", equipment, (-11,-17,1.15), (5,4,2.3), purple)
box("Option accueil abrité · hors orage", rain, (-13,-6,1.35), (8,6,2.7), wet)
strip("Variante parcours pluie à vérifier", rain, [(-21,-17),(-17,-17),(-17,-8)], 3, wet, .16)
rain.hide_render = rain.hide_viewport = True


def camera(name):
    data = bpy.data.cameras.new(name)
    obj = bpy.data.objects.new(name, data)
    cameras.objects.link(obj)
    data.clip_end = 500
    return obj


def aim(obj, eye, target):
    obj.location = eye
    obj.rotation_euler = (Vector(target) - Vector(eye)).to_track_quat("-Z", "Y").to_euler()


air = camera("Vue aérienne | survol du schéma")
air.data.type = "ORTHO"
air.data.ortho_scale = 154
aim(air, (81,-126,144), (0,0,0))
air_exact = camera("Vue en plan | orthographique")
air_exact.data.type = "ORTHO"
air_exact.data.ortho_scale = 129
air_exact.location = (0,0,180)
walk = camera("Visite au sol | 1,65 m")
walk.data.lens = 24
stops = [
    (1, "Arrivée / parking", (-28,-30,1.65), (-17,-29,1.65)),
    (100, "Accueil", (-21,-30,1.65), (-20,-15,1.65)),
    (240, "Vers le Saloon", (-21,-12,1.65), (-33,-2,2.0)),
    (360, "Vers le public", (-5,-12,1.65), (8,0,1.65)),
    (480, "Zone pilote et scène", (6,-3,1.65), (17,17,2.0)),
]
for frame, name, eye, point in stops:
    aim(walk, eye, point)
    walk.keyframe_insert(data_path="location", frame=frame)
    walk.keyframe_insert(data_path="rotation_euler", frame=frame)
    scene.timeline_markers.new(name, frame=frame)
for channel in walk.animation_data.action.layers[0].strips[0].channelbag(
        walk.animation_data.action_slot).fcurves:
    for key in channel.keyframe_points:
        key.interpolation = "LINEAR"

scene.camera = air
scene.frame_start, scene.frame_end = 1, 480
scene.render.fps = 24
scene.render.resolution_x, scene.render.resolution_y = 1400, 1050
scene.render.resolution_percentage = 100
scene.render.engine = "BLENDER_WORKBENCH"
scene.render.image_settings.file_format = "PNG"
shade = scene.display.shading
shade.light = "STUDIO"
shade.color_type = "MATERIAL"
shade.show_shadows = True
shade.show_cavity = True
shade.cavity_type = "BOTH"
shade.show_object_outline = True
shade.background_type = "WORLD"
world = bpy.data.worlds.new("Fond de présentation")
world.color = (.13,.16,.17)
scene.world = world
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type == "VIEW_3D":
            space = area.spaces.active
            space.region_3d.view_perspective = "CAMERA"
            space.shading.color_type = "MATERIAL"
            space.overlay.show_overlays = False
bpy.ops.object.select_all(action="DESELECT")
scene.frame_set(1)
bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(TARGET), compress=True)
for name, selected, frame in [("Vue_aerienne_V0", air, 1), ("Vue_sol_Saloon_V0", walk, 240)]:
    scene.camera = selected
    scene.frame_set(frame)
    scene.render.filepath = str(OUT / (name + ".png"))
    bpy.ops.render.render(write_still=True)
