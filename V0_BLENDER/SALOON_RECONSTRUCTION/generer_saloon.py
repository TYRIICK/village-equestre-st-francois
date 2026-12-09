"""Reconstruit la partie du Saloon visible depuis son entrée, en repère local."""
import math
import random
import sys
from pathlib import Path

import bpy
from mathutils import Vector


ROOT = Path(__file__).resolve().parent
PHOTO = next((ROOT.parent.parent / "SOURCES").glob("*10.34.29.jpeg"), None)
OUTPUT = Path(sys.argv[sys.argv.index("--") + 1]) if "--" in sys.argv else ROOT
BLEND = OUTPUT / "Saloon_reference.blend"
RENDER = OUTPUT / "Saloon_facade.png"
assert bpy.app.background
assert not BLEND.exists() and not RENDER.exists()

bpy.ops.wm.read_factory_settings(use_empty=True)
scene = bpy.context.scene
scene.name = "Saloon | Façade d’après photo"
scene.unit_settings.system = "METRIC"
scene.unit_settings.length_unit = "METERS"
scene.unit_settings.scale_length = 1
if PHOTO is not None:
    scene["Source photo"] = PHOTO.name
scene["Implantation"] = "Repère local. Position et orientation sur le site à confirmer."
scene["Cotes de travail"] = "Face visible ~7,6 m, passage ~2,3 m, porche +0,59 m. Hypothèses."
scene["Périmètre"] = "Façade et mobilier visible. Retours, intérieur et toiture arrière à relever."

rng = random.Random(97125)


def collection(name, parent=None):
    child = bpy.data.collections.new(name)
    (parent if parent is not None else scene.collection).children.link(child)
    return child


saloon = collection("Saloon • façade d’après photo")
deck = collection("Platelage, soubassement et marches", saloon)
walls = collection("Façade bois et volets", saloon)
porch = collection("Poteaux, contreventement et garde-corps", saloon)
roofing = collection("Tôle ondulée et charpente visible", saloon)
props = collection("Enseigne et mobilier visible", saloon)
context = collection("Présentation • sol et végétation indicative")
studio = collection("Caméras et éclairage")
reference = collection("Référence photo incorporée")


def linear(channel):
    value = channel / 255
    return value / 12.92 if value <= .04045 else ((value + .055) / 1.055) ** 2.4


def color(hexadecimal):
    return tuple(linear(int(hexadecimal[i:i+2], 16)) for i in (0, 2, 4))


def surface(name, tone, roughness=.65, metal=0):
    material = bpy.data.materials.new(name)
    material.diffuse_color = (*color(tone), 1)
    material.use_nodes = True
    shader = material.node_tree.nodes.get("Principled BSDF")
    shader.inputs["Base Color"].default_value = material.diffuse_color
    shader.inputs["Roughness"].default_value = roughness
    shader.inputs["Metallic"].default_value = metal
    return material, shader


def textured(name, tones, amount, grain=(1, 1, 1), roughness=.7, bump=.025):
    material, shader = surface(name, tones[1], roughness)
    nodes, links = material.node_tree.nodes, material.node_tree.links
    coordinates = nodes.new("ShaderNodeTexCoord")
    scale = nodes.new("ShaderNodeVectorMath")
    scale.operation = "MULTIPLY"
    scale.inputs[1].default_value = grain
    links.new(coordinates.outputs["Object"], scale.inputs[0])
    noise = nodes.new("ShaderNodeTexNoise")
    noise.inputs["Scale"].default_value = amount
    noise.inputs["Detail"].default_value = 3
    noise.inputs["Roughness"].default_value = .66
    links.new(scale.outputs["Vector"], noise.inputs["Vector"])
    ramp = nodes.new("ShaderNodeValToRGB")
    ramp.color_ramp.elements[0].position = .24
    ramp.color_ramp.elements[0].color = (*color(tones[0]), 1)
    ramp.color_ramp.elements[1].position = .80
    ramp.color_ramp.elements[1].color = (*color(tones[2]), 1)
    ramp.color_ramp.elements.new(.50).color = (*color(tones[1]), 1)
    links.new(noise.outputs["Fac"], ramp.inputs["Fac"])
    links.new(ramp.outputs["Color"], shader.inputs["Base Color"])
    normal = nodes.new("ShaderNodeBump")
    normal.inputs["Strength"].default_value = .25
    normal.inputs["Distance"].default_value = bump
    links.new(noise.outputs["Fac"], normal.inputs["Height"])
    links.new(normal.outputs["Normal"], shader.inputs["Normal"])
    return material


wood = [
    textured(f"Bardage vertical • nuance {i+1}", tones, 8, (9, 2, .38))
    for i, tones in enumerate((
        ("5c402c", "896549", "a17e59"),
        ("624431", "946c47", "ae885b"),
        ("644832", "89664a", "bd9669"),
        ("553c29", "7e5b3e", "a58259"),
    ))
]
weathered = textured("Bois blanchi et patiné • horizontal", ("746b5c", "ada697", "d3c9b2"), 6,
                    (.24, 4, 17), bump=.016)
upright = textured("Bois blanchi et patiné • poteaux", ("716958", "b6ad98", "d1c6b0"), 7,
                  (11, 6, .32), bump=.016)
floor = textured("Planches de porche grises • fil longitudinal", ("6e6453", "9c917e", "c6bca6"), 7,
                (11, .26, 4), bump=.017)
beam = textured("Bois de structure sombre", ("322319", "58412d", "785636"), 6,
               (.24, 8, 8), bump=.018)
concrete = textured("Parpaings vieillissants", ("685f51", "999387", "b9b2a1"), 15, bump=.016)
gravel = textured("Gravier gris de l’approche", ("373833", "666762", "928f87"), 46, bump=.095)
bare = textured("Terre et herbes du pied de façade", ("373d22", "626139", "9b925e"), 32, bump=.06)
steel, _ = surface("Métal noir mat • ferrures et sièges", "333b3d", .58, .25)
roof_metal, _ = surface("Tôle bleue ardoise", "2e414a", .71, .35)
roof_edge, _ = surface("Tôle • ombre sous les recouvrements", "273039", .74, .25)
sign, _ = surface("Planche de l’enseigne", "382a22", .79)
letters, _ = surface("Peinture ivoire", "e4e0ce", .74)
paper, _ = surface("Affichettes indicatives", "bbc9bd", .82)
rubber, _ = surface("Plastique anthracite", "303536", .72)
rope, _ = surface("Lien de corde claire", "c9baa1", .84)
lamp_glass, _ = surface("Diffuseur de lanterne", "dfdab9", .37)
greens = [
    surface("Feuillage de présentation " + str(i+1), tone, .8)[0]
    for i, tone in enumerate(("293d1c", "44672a", "567b2c", "82963b", "3e5629"))
]
stones = [
    surface("Granulat " + str(i+1), tone, .87)[0]
    for i,tone in enumerate(("3f423e", "5a5750", "85847a", "5a5d59", "a6a296"))
]


def place_mesh(name, layer, vertices, faces, mat):
    mesh = bpy.data.meshes.new(name)
    mesh.from_pydata(vertices, [], faces)
    mesh.update()
    obj = bpy.data.objects.new(name, mesh)
    layer.objects.link(obj)
    mesh.materials.append(mat)
    return obj


def box(name, layer, center, size, mat, radius=.012):
    sx, sy, sz = [component / 2 for component in size]
    obj = place_mesh(name, layer,
        [(-sx,-sy,-sz),(sx,-sy,-sz),(sx,sy,-sz),(-sx,sy,-sz),
         (-sx,-sy,sz),(sx,-sy,sz),(sx,sy,sz),(-sx,sy,sz)],
        [(3,2,1,0),(4,5,6,7),(0,1,5,4),(1,2,6,5),(2,3,7,6),(3,0,4,7)], mat)
    obj.location = center
    if radius:
        modifier = obj.modifiers.new("Arêtes", "BEVEL")
        modifier.width = radius
        modifier.segments = 2
    return obj


def timber(name, layer, a, b, width, thickness, mat):
    start, end = Vector(a), Vector(b)
    obj = box(name, layer, (start + end) / 2, (width, thickness, (end-start).length),
              mat, min(width, thickness)*.07)
    obj.rotation_euler = (end-start).to_track_quat("Z", "Y").to_euler()
    return obj


def tube(name, layer, a, b, radius, mat, sides=8):
    start, end = Vector(a), Vector(b)
    length = (end-start).length
    vertices = [(radius*math.cos(2*math.pi*i/sides), radius*math.sin(2*math.pi*i/sides), z)
                for z in (-length/2,length/2) for i in range(sides)]
    faces = [tuple(reversed(range(sides))), tuple(range(sides,2*sides))]
    faces += [(i,(i+1)%sides,(i+1)%sides+sides,i+sides) for i in range(sides)]
    obj = place_mesh(name, layer, vertices, faces, mat)
    obj.location = (start+end)/2
    obj.rotation_euler = (end-start).to_track_quat("Z", "Y").to_euler()
    return obj


def curve(name, layer, coordinates, radius, mat, closed=False):
    path = bpy.data.curves.new(name, "CURVE")
    path.dimensions = "3D"
    path.bevel_depth = radius
    path.bevel_resolution = 2
    points = path.splines.new("POLY")
    points.points.add(len(coordinates)-1)
    for point, position in zip(points.points, coordinates):
        point.co = (*position, 1)
    points.use_cyclic_u = closed
    obj = bpy.data.objects.new(name, path)
    layer.objects.link(obj)
    path.materials.append(mat)
    return obj


box("Approche en gravier", context, (0, -4.5, -.11), (22, 16, .21), gravel)
box("Bande végétale au pied du porche", context, (0,.25,.006), (9,4.4,.025), bare, .02)
chips = []
chip_faces = []
for _ in range(5200):
    x, y = rng.uniform(-5.3,5.3), rng.uniform(-7.3,-1.98)
    if abs(x) < 1.28 and y > -2.13:
        continue
    width, length = rng.uniform(.007,.032), rng.uniform(.008,.028)
    if rng.random() < .08:
        width *= 1.8
        length *= 1.5
    rotation = rng.uniform(0,math.tau)
    ca, sa = math.cos(rotation), math.sin(rotation)
    index = len(chips)
    chips.extend((x+ca*dx-sa*dy,y+sa*dx+ca*dy,z) for dx,dy,z in
                 ((-width,0,-.004),(0,-length,-.004),(width,0,-.004),(0,length,-.004),
                  (-width*.20,length*.12,rng.uniform(.005,.019))))
    chip_faces.extend((index+i, index+(i+1)%4, index+4) for i in range(4))
aggregate = place_mesh("Petits granulats de l’approche",context,chips,chip_faces,stones[0])
for stone in stones[1:]:
    aggregate.data.materials.append(stone)
for i in range(0,len(chip_faces),4):
    tone = rng.choices(range(len(stones)), (3,3,2,4,1))[0]
    for face_index in range(i,i+4):
        aggregate.data.polygons[face_index].material_index = tone

for i, x in enumerate((-3.44, -2.03, -.81, .83, 2.17, 3.45)):
    box(f"Appui maçonné {i+1}", deck, (x,-1.13,.205), (.41,.62,.40), concrete)
box("Poutre de rive et vide sous le plancher", deck, (0,-1.11,.48), (7.66,.25,.16), beam)
for i in range(45):
    x = (i-22)*.171
    plank = box(f"Planche de porche {i+1:02d}", deck, (x,.51,.562+rng.uniform(-.003,.003)),
                (.164,3.54,.064), floor, .005)
    plank.rotation_euler.z = rng.uniform(-.0015,.0015)
for index, (y, z, width) in enumerate(((-1.95,.104,2.46),(-1.63,.285,2.38),(-1.35,.476,2.32))):
    box(f"Marche {index+1:02d}, bois clair", deck, (0,y,z), (width,.35,.19), weathered)

for i in range(59):
    x = (i-29)*.128
    box(f"Bardage vertical {i+1:02d}", walls, (x,1.53,1.84), (.123,.09,2.50), rng.choice(wood), .003)
box("Fond sombre derrière les joints de bardage",walls,(0,1.602,1.84),(7.52,.04,2.50),beam)
box("Lisse haute contre façade", walls, (0,1.451,2.984), (7.62,.12,.17), beam)
for section, (left,right) in enumerate(((-3.73,-1.22),(-1.17,1.20),(1.24,2.34))):
    for i in range(round((right-left)/.136)):
        x = left+.065+i*.136
        if x+.059 > right:
            break
        box(f"Volet en bois {section+1:02d}.{i+1:02d}", walls, (x,1.406,2.10),
            (.130,.055,.79), rng.choice(wood), .003)
    for end in (1.704,2.494):
        box("Traverse de volet", walls, ((left+right)/2,1.367,end), (right-left,.072,.054), beam)
    for x in (left+.13,right-.17):
        box("Ferrure du volet", walls, (x,1.321,2.46), (.035,.021,.40), steel, .004)
box("Comptoir continu derrière les garde-corps", props, (0,1.29,1.643), (7.50,.50,.085), beam)
box("Façade basse de comptoir", walls, (0,1.436,1.18), (7.49,.05,.80), wood[1])
box("Ouverture latérale ombragée", walls, (3.33,1.415,2.21), (.89,.05,.80), sign)

for x in (-3.73,-1.225,1.225,2.52,3.73):
    post = box("Poteau de porche blanchissant", porch, (x,-1.16,2.020), (.148,.158,2.91), upright)
    post["Cote"] = "Hypothèse dérivée des proportions de la photo."
box("Poutre sous auvent", porch, (0,-1.20,3.324), (7.83,.21,.23), beam)
for left,right in ((-3.72,-1.225),(1.225,3.72)):
    for z in (.67,.812,.955):
        box("Bande basse du garde-corps", porch, ((left+right)/2,-1.258,z),
            (right-left,.054,.134), weathered)
    for z in (1.124,1.316,1.509,1.664):
        box("Lisse de garde-corps", porch, ((left+right)/2,-1.261,z),
            (right-left,.079,.063 if z<1.6 else .079), weathered)
        for x in (left+.067,right-.065):
            tube("Tête de fixation", porch, (x,-1.303,z), (x,-1.307,z), .009, steel, 8)

for end in (1.49,3.68):
    timber("Contrefiche diagonale apparente", porch, (2.52,-1.166,2.36), (end,-1.164,3.293),
           .165,.145,upright)
for i in range(11):
    x = (i-5)*.735
    timber("Chevron sous tôle", roofing, (x,-1.32,3.444), (x,2.81,3.187), .098,.145, beam)
for side in (-1,1):
    timber("Rive d’auvent", roofing, (side*3.86,-1.60,3.50), (side*3.86,2.84,3.26), .106,.113, roof_edge)
for i in range(42):
    width = 7.89 / 42
    x0 = -3.945 + i*width
    section = [(x0+d*width/7, .020*math.sin(d*math.pi*2/7)) for d in range(8)]
    shell = place_mesh(f"Profil ondulé {i+1:02d}", roofing,
        [(x,y,z+wave) for y,z in ((-1.60,3.512),(2.83,3.268)) for x,wave in section],
        [(j,j+1,j+9,j+8) for j in range(7)], roof_metal)
    thickness = shell.modifiers.new("Épaisseur de tôle", "SOLIDIFY")
    thickness.thickness = .004

placard = box("Enseigne sombre du Saloon", props, (0,-1.569,3.224), (2.44,.073,.480), sign, .013)
text = bpy.data.curves.new("SALOON", "FONT")
text.body = "SALOON"
text.align_x = "CENTER"
text.align_y = "CENTER"
text.extrude = .003
text.bevel_depth = .001
font_path = Path("C:/Windows/Fonts/georgiab.ttf")
if font_path.is_file():
    text.font = bpy.data.fonts.load(str(font_path))
title = bpy.data.objects.new("Lettrage SALOON", text)
props.objects.link(title)
title.location = (0,-1.61,3.230)
title.rotation_euler.x = math.pi/2
text.materials.append(letters)
bpy.context.view_layer.update()
title.scale = (2.105/title.dimensions.x, .312/title.dimensions.y, 1)
bpy.context.view_layer.objects.active = title
title.select_set(True)
bpy.ops.object.convert(target="MESH")
title["Texte de l’enseigne"] = "SALOON"

for i, (x,y) in enumerate(((-.69,.67),(.65,.67),(-2.70,.47),(3.10,.44))):
    z = .597
    box(f"Assise de tabouret {i+1}", props, (x,y,z+.716), (.34,.31,.043), steel, .017)
    for sx, sy in ((-1,-1),(-1,1),(1,-1),(1,1)):
        tube(f"Pied incliné du tabouret {i+1}", props,
             (x+sx*.205,y+sy*.190,z+.021),(x+sx*.133,y+sy*.118,z+.703),
             .018,steel)
    for direction in (-1,1):
        tube("Repose-pieds", props, (x-.167,y+direction*.147,z+.310),
             (x+.167,y+direction*.147,z+.310),.011,steel)
for left,right,z in ((-3.83,-1.23,3.19),(-1.23,1.22,3.08),(1.22,3.78,3.17)):
    strand = [(left+(right-left)*i/16,-.77,z-.13*math.sin(i*math.pi/16)) for i in range(17)]
    curve("Guirlande sous auvent", props, strand,.008,steel)
    for i, (x,y,h) in enumerate(strand[1::2]):
        box(f"Petit point lumineux {i+1:02d}", props, (x,y,h-.024), (.023,.025,.041),lamp_glass,.005)
box("Lanterne fixée au poteau à droite", props,(2.51,-1.345,3.036),(.25,.155,.31),steel)
box("Diffuseur de lanterne", props,(2.51,-1.427,3.02),(.17,.032,.20),lamp_glass)
loop = [(2.56+.105*math.cos(2*math.pi*i/32),-1.335,2.68+.34*math.sin(2*math.pi*i/32)) for i in range(32)]
curve("Boucle de corde visible", props, loop,.012,rope,True)
for x,z,wide,high in ((-2.15,.85,.24,.25),(1.81,.85,.26,.23),(1.74,2.08,.22,.33)):
    box("Affiche en façade · contenu non reproduit", props, (x,-1.294 if z<1 else 1.304,z),
        (wide,.010,high),paper,.001)

def pot(name, center, profile, mat):
    cx, cy = center
    count = 32
    vertices = [(cx+rad*math.cos(2*math.pi*i/count),cy+rad*math.sin(2*math.pi*i/count),z)
                for rad,z in profile for i in range(count)]
    faces = [(j*count+i,j*count+(i+1)%count,(j+1)*count+(i+1)%count,(j+1)*count+i)
             for j in range(len(profile)-1) for i in range(count)]
    return place_mesh(name,context,vertices,faces,mat)


pot("Poubelle nervurée près des marches", (-1.88,-1.78),
    ((.205,.02),(.27,.64),(.288,.650),(.272,.682),(.25,.661),(.218,.06)),rubber)
for i in range(27):
    theta = 2*math.pi*i/27
    tube("Nervure du bac", context,
        (-1.88+.205*math.cos(theta),-1.78+.205*math.sin(theta),.045),
        (-1.88+.271*math.cos(theta),-1.78+.271*math.sin(theta),.627),.009,rubber,5)
pot("Pot visible à gauche", (-3.63,-1.64), ((.245,.02),(.336,.435),(.30,.445),(.28,.413)),rubber)
leaf_vertices = []
leaf_faces = []
for _ in range(65):
    angle = rng.uniform(0,2*math.pi)
    cx, cy, cz = (-3.63+rng.uniform(-.13,.13),-1.64+rng.uniform(-.11,.11),.40)
    spread, height = rng.uniform(.14,.57),rng.uniform(.30,.95)
    ax, ay = math.cos(angle),math.sin(angle)
    index = len(leaf_vertices)
    leaf_vertices.extend(((cx,cy,cz),
        (cx+ax*spread*.45-ay*.039,cy+ay*spread*.45+ax*.039,cz+height*.62),
        (cx+ax*spread,cy+ay*spread,cz+height),
        (cx+ax*spread*.45+ay*.039,cy+ay*spread*.45-ax*.039,cz+height*.60)))
    leaf_faces.append(tuple(range(index,index+4)))
plant = place_mesh("Plante en bac • feuilles photographiées", context, leaf_vertices, leaf_faces, greens[2])

def canopy(name, origin, clusters):
    vertices = []
    faces = []
    x, y, z = origin
    tube("Tronc de présentation",context,(x,y,0),(x+.18,y,z),.13,wood[3],8)
    for dx,dy,dz,radius,narrow in clusters:
        cx,cy,cz = x+dx,y+dy,z+dz
        for _ in range(310):
            azimuth = rng.uniform(0, math.tau)
            t = rng.uniform(-1,1)
            distance = radius * rng.random()**(1/3)
            a = math.sqrt(1-t*t)
            px = cx + distance*a*math.cos(azimuth)
            py = cy + distance*a*math.sin(azimuth)
            pz = cz + distance*t*.73
            length = rng.uniform(.090,.20)
            hx,hy = math.cos(azimuth)*length, math.sin(azimuth)*length
            elevation = rng.uniform(-length*.8,length*.8)
            width = length*narrow
            wx,wy = -math.sin(azimuth)*width, math.cos(azimuth)*width
            i = len(vertices)
            vertices.extend(((px-hx,py-hy,pz-elevation),(px+wx,py+wy,pz),
                             (px+hx,py+hy,pz+elevation),(px-wx,py-wy,pz),
                             (px,py,pz+.03)))
            faces.extend((i+j,i+(j+1)%4,i+4) for j in range(4))
    tree = place_mesh(name,context,vertices,faces,greens[0])
    for material in greens[1:]:
        tree.data.materials.append(material)
    for i in range(0,len(faces),4):
        m = rng.choices(range(len(greens)),(2,5,4,1,3))[0]
        for j in range(i,i+4):
            tree.data.polygons[j].material_index = m


for i, origin in enumerate(((-3.57,4.30,4.49),(5.02,4.57,5.20),(-6.20,4.95,4.64))):
    nodes = [(rng.uniform(-1.63,1.63),rng.uniform(-.77,1.37),rng.uniform(-.62,1.41),
              rng.uniform(.68,1.15),rng.uniform(.27,.40)) for _ in range(28)]
    canopy(f"Feuillage étalé d’arrière-plan {i+1}",origin,nodes)
canopy("Silhouette conique d’arrière-plan",(2.22,5.09,3.98),
       [(0,0,i*.30,.77-i*.070,.15) for i in range(10)])

if PHOTO is not None:
    photo = bpy.data.images.load(str(PHOTO), check_existing=True)
    photo.name = "Saloon • photo de façade du 6 décembre 2026"
    photo.pack()
    photo_pin = bpy.data.objects.new("Photo de façade • ouvrir dans l’Éditeur d’images", None)
    reference.objects.link(photo_pin)
    photo_pin.empty_display_type = "IMAGE"
    photo_pin.data = photo
    photo_pin.empty_display_size = 5
    photo_pin.location = (-9,0,2.2)
    photo_pin.rotation_euler.x = math.pi/2
    photo_pin.hide_select = True


def camera(name, eye, target, lens):
    data = bpy.data.cameras.new(name)
    data.lens = lens
    obj = bpy.data.objects.new(name, data)
    studio.objects.link(obj)
    obj.location = eye
    obj.rotation_euler = (Vector(target)-obj.location).to_track_quat("-Z","Y").to_euler()
    return obj


def light(name, kind, energy, tone, location, target, size):
    data = bpy.data.lights.new(name, kind)
    data.energy = energy
    data.color = color(tone)
    if kind == "SUN":
        data.angle = size
    else:
        data.shape = "DISK"
        data.size = size
    obj = bpy.data.objects.new(name,data)
    studio.objects.link(obj)
    obj.location = location
    obj.rotation_euler = (Vector(target)-obj.location).to_track_quat("-Z","Y").to_euler()
    return obj


scene.camera = camera("Façade du Saloon", (.28,-10.65,2.17), (0,.25,1.91), 46)
camera("Porche du Saloon · vue oblique", (8.60,-10.00,3.35), (0,.51,1.83), 47)
light("Soleil des Antilles", "SUN", 2.9, "fff4e1",(-6,-5,9),(0,0,0),.087)
light("Rebond clair devant la façade", "AREA", 640, "e6efff",(0,-5,6),(0,.3,1.8),6.5)

world = bpy.data.worlds.new("Ciel et lumière ambiante")
scene.world = world
world.use_nodes = True
nodes, links = world.node_tree.nodes, world.node_tree.links
ambient = nodes.get("Background")
ambient.inputs["Color"].default_value = (.58,.68,.77,1)
ambient.inputs["Strength"].default_value = .45
sky = nodes.new("ShaderNodeBackground")
sky.inputs["Color"].default_value = (*color("2188e8"),1)
sky.inputs["Strength"].default_value = 1
path = nodes.new("ShaderNodeLightPath")
mix = nodes.new("ShaderNodeMixShader")
links.new(path.outputs["Is Camera Ray"],mix.inputs[0])
links.new(ambient.outputs["Background"],mix.inputs[1])
links.new(sky.outputs["Background"],mix.inputs[2])
links.new(mix.outputs[0],nodes.get("World Output").inputs["Surface"])
scene.view_settings.view_transform = "AgX"
scene.render.engine = "CYCLES"
scene.cycles.device = "CPU"
scene.cycles.samples = 16
scene.cycles.use_denoising = True
scene.cycles.max_bounces = 5
scene.render.resolution_x = 1280
scene.render.resolution_y = 920
scene.render.resolution_percentage = 100
scene.render.image_settings.file_format = "PNG"
scene.render.image_settings.color_mode = "RGB"
scene.render.filepath = "//Saloon_facade.png"
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type == "VIEW_3D":
            space = area.spaces.active
            space.shading.color_type = "MATERIAL"
            space.region_3d.view_perspective = "CAMERA"
            space.overlay.show_overlays = False
bpy.ops.object.select_all(action="DESELECT")
scene.render.threads_mode = "FIXED"
scene.render.threads = 2
bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(BLEND), compress=True)
scene.render.filepath = str(RENDER)
bpy.ops.render.render(write_still=True,scene=scene.name)
