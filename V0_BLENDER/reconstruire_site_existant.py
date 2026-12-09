"""Reconstruire le site observé, à partir de données référencées en EPSG:32620."""
import json
import math
import sys
from pathlib import Path

import bpy
import numpy as np
from mathutils import Vector
from mathutils.geometry import delaunay_2d_cdt


ROOT = Path(__file__).resolve().parent
SOURCE = ROOT / "REFERENCE_IGN"
OUTPUT = Path(sys.argv[sys.argv.index("--") + 1])
PREVIEWS = Path(sys.argv[sys.argv.index("--") + 2])
SCENE_NAME = "Site existant | Saint-François"
assert bpy.app.background and bpy.data.scenes.get(SCENE_NAME) is None
assert not OUTPUT.exists()


def read(name):
    return json.loads((SOURCE / name).read_text(encoding="utf-8-sig"))


calage = read("Calage.json")
ground_data = read("Altimetrie_IGN_LiDAR_HD.json")
surface_data = read("Surface_IGN_LiDAR_HD.json")
height_data = read("Hauteur_IGN_LiDAR_HD.json")
for dataset in (ground_data, surface_data, height_data):
    assert dataset["crs"] == calage["crs"]
    assert dataset["origine_est_nord"] == calage["origine_est_nord"]
    assert dataset["x_m"] == ground_data["x_m"] and dataset["y_m"] == ground_data["y_m"]
    assert dataset["pas_m"] == 1

east, north = calage["origine_est_nord"]
xs, ys = np.asarray(ground_data["x_m"]), np.asarray(ground_data["y_m"])
nx, ny = len(xs), len(ys)
ground = np.asarray(ground_data["z_m"], dtype=np.float32).reshape(ny, nx)
surface = np.asarray(surface_data["z_m"], dtype=np.float32).reshape(ny, nx)
height = np.asarray(height_data["z_m"], dtype=np.float32).reshape(ny, nx)
for grid in (ground, surface, height):
    assert np.isfinite(grid).all()

trace = read("Trace_equestre.json")
assert trace["dimensions_px"] == [1840, 2280] and trace["origine_est_nord"] == [east, north]
site = bpy.data.scenes.new(SCENE_NAME)
site.unit_settings.system = "METRIC"
site.unit_settings.length_unit = "METERS"
site.unit_settings.scale_length = 1
site["CRS"] = calage["crs"]
site["Origine Est Nord"] = [east, north]
site["Source relief"] = ground_data["ressource"]
site["Source sursol"] = surface_data["ressource"]
site["État de validation"] = "Données IGN et interprétation des images. Relevé terrain en attente."


def collection(name):
    layer = bpy.data.collections.new(name)
    site.collection.children.link(layer)
    return layer


terrain = collection("01 Terrain et orthophoto IGN")
parcel_layer = collection("02 Cadastre indicatif")
buildings = collection("03 Bâtiments BD TOPO")
inferred = collection("04 Toitures visibles à identifier")
arena_layer = collection("05 Carrière et rond de longe")
fences = collection("06 Clôtures et hauteurs à relever")
roads = collection("07 Chemins et voirie")
trees = collection("08 Sursol végétal LiDAR")
cameras = collection("09 Caméras")


def material(name, rgb, roughness=.73, grain=0):
    mat = bpy.data.materials.new(name)
    mat.diffuse_color = (*rgb, 1)
    mat.use_nodes = True
    nodes = mat.node_tree.nodes
    shader = nodes.get("Principled BSDF")
    shader.inputs["Base Color"].default_value = (*rgb, 1)
    shader.inputs["Roughness"].default_value = roughness
    if grain:
        coords = nodes.new("ShaderNodeTexCoord")
        noise = nodes.new("ShaderNodeTexNoise")
        noise.inputs["Scale"].default_value = 22
        bump = nodes.new("ShaderNodeBump")
        bump.inputs["Strength"].default_value = .26
        bump.inputs["Distance"].default_value = grain
        mat.node_tree.links.new(coords.outputs["Object"], noise.inputs["Vector"])
        mat.node_tree.links.new(noise.outputs["Fac"], bump.inputs["Height"])
        mat.node_tree.links.new(bump.outputs["Normal"], shader.inputs["Normal"])
    return mat


ortho = bpy.data.images.get("Orthophoto_IGN.jpg")
assert ortho and ortho.packed_file and list(ortho.size) == trace["dimensions_px"]
projected = material("Site · projection BD ORTHO © IGN", (.31,.35,.23), .87)


def use_orthophoto(mat):
    nodes = mat.node_tree.nodes
    image_node = nodes.new("ShaderNodeTexImage")
    image_node.image = ortho
    image_node.extension = "EXTEND"
    mat.node_tree.links.new(image_node.outputs["Color"],nodes["Principled BSDF"].inputs["Base Color"])
    nodes.active = image_node


use_orthophoto(projected)

sand = material("Sable clair de carrière · aspect photographique", (.77,.72,.61), .9, .022)
round_sand = material("Sable du rond · aspect photographique", (.51,.43,.32), .9, .019)
use_orthophoto(sand)
use_orthophoto(round_sand)
white_wood = material("Lisses en bois pâle · photographie de la carrière", (.63,.60,.50), .77, .013)
dark_wood = material("Bordure du rond · teinte vue du ciel", (.16,.105,.061), .81, .013)
wall = material("Murs · traitement neutre en l’absence de vue au sol", (.57,.51,.39), .82, .012)
tree_side = material("Sous-face du couvert végétal", (.12,.20,.085), .91)
tree_trunk = material("Portance des couronnes · bois approché", (.17,.105,.065), .88)
road_mat = material("Chemins clairs · traitement de sol", (.43,.38,.27), .92, .016)


def mesh_object(name, layer, vertices, faces, mats, photo_uv=False):
    mesh = bpy.data.meshes.new(name)
    mesh.from_pydata(vertices, [], faces)
    mesh.update()
    obj = bpy.data.objects.new(name, mesh)
    layer.objects.link(obj)
    for mat in mats:
        mesh.materials.append(mat)
    if photo_uv:
        vertex_xy = np.asarray(vertices, dtype=np.float32)[:, :2]
        indices = np.empty(len(mesh.loops), dtype=np.int32)
        mesh.loops.foreach_get("vertex_index", indices)
        uv = mesh.uv_layers.new(name="Calage orthophoto")
        dx, dy = xs[-1] - xs[0], ys[-1] - ys[0]
        values = (vertex_xy[indices] - [xs[0], ys[0]]) / [dx, dy]
        uv.data.foreach_set("uv", np.asarray(values, dtype=np.float32).ravel())
    return obj


def set_source(obj, provenance, coverage):
    obj["Provenance"] = provenance
    obj["Vérification"] = coverage


def at(grid, x, y):
    u, v = np.clip(x-xs[0], 0, nx-1), np.clip(y-ys[0], 0, ny-1)
    i, j = min(int(u),nx-2), min(int(v),ny-2)
    fx, fy = u-i, v-j
    return float((grid[j,i]*(1-fx)+grid[j,i+1]*fx)*(1-fy)
                 +(grid[j+1,i]*(1-fx)+grid[j+1,i+1]*fx)*fy)


def z_ground(x, y):
    return at(ground,x,y)


vertices = [(float(x),float(y),float(ground[j,i])) for j,y in enumerate(ys) for i,x in enumerate(xs)]
faces = [(j*nx+i,j*nx+i+1,(j+1)*nx+i+1,(j+1)*nx+i) for j in range(ny-1) for i in range(nx-1)]
base = mesh_object("Terrain LiDAR HD · grille de 1 m", terrain, vertices, faces, [projected], True)
set_source(base, ground_data["source"], "MNT IGN, altitudes vérifiées sur les échantillons.")
base["Pas de grille en m"] = 1
base.hide_select = True
del vertices, faces


def from_photo(points):
    origin_x,origin_y = trace["origine_pixel"]
    ratio = trace["pixels_par_metre"]
    return [((x-origin_x)/ratio,(origin_y-y)/ratio) for x,y in points]


def local_ring(coords):
    return [(x-east,y-north) for x,y,*_ in coords]


def area2(ring):
    return sum(a[0]*b[1]-b[0]*a[1] for a,b in zip(ring, ring[1:]+ring[:1]))


def polygon_nodes(ring):
    """Nœuds du raster situés dans le polygone, par test pair-impair."""
    i0 = max(0, math.ceil(min(x for x,_ in ring)-xs[0]))
    i1 = min(nx-1, math.floor(max(x for x,_ in ring)-xs[0]))
    j0 = max(0, math.ceil(min(y for _,y in ring)-ys[0]))
    j1 = min(ny-1, math.floor(max(y for _,y in ring)-ys[0]))
    if i0 > i1 or j0 > j1:
        return np.array([],dtype=int), np.array([],dtype=int)
    xx, yy = np.meshgrid(xs[i0:i1+1],ys[j0:j1+1])
    mask = np.zeros_like(xx,dtype=bool)
    for (x0,y0),(x1,y1) in zip(ring,ring[1:]+ring[:1]):
        if y0 != y1:
            mask ^= ((y0>yy)!=(y1>yy)) & (xx < (x1-x0)*(yy-y0)/(y1-y0)+x0)
    j, i = np.nonzero(mask)
    return j+j0, i+i0


def tessellate(ring, inner):
    n = len(ring)
    points = [Vector(xy) for xy in ring+inner]
    edges = [(i,(i+1)%n) for i in range(n)]
    verts2, _, triangles, _, _, _ = delaunay_2d_cdt(points, edges, [list(range(n))], 1, .0001)
    return [(float(p.x),float(p.y)) for p in verts2], [tuple(f) for f in triangles]


def drape_polygon(entity, mat):
    ring = from_photo(entity["points_px"])
    if area2(ring) < 0:
        ring.reverse()
    j,i = polygon_nodes(ring)
    xy, triangles = tessellate(ring,list(zip(xs[i].tolist(),ys[j].tolist())))
    obj = mesh_object(entity["label"],arena_layer,[(x,y,z_ground(x,y)+.085) for x,y in xy],
                      triangles,[mat],True)
    for polygon in obj.data.polygons:
        polygon.use_smooth = True
    obj["Identifiant tracé"] = entity["id"]
    obj["Limite photo en m²"] = abs(area2(ring))/2
    if entity.get("data_es"):
        obj["Identifiant Data ES"] = entity["data_es"]["id"]
        obj["Superficie déclarée en m²"] = entity["data_es"]["surface_declaree_m2"]
    set_source(obj, "Contour BD ORTHO interprété, équipement déclaré à Data ES", entity["note"])
    return ring


def tube(verts, faces, start, end, radius, sides=8):
    axis = Vector(end)-Vector(start)
    if axis.length < .01:
        return
    direction = axis.normalized()
    perpendicular = direction.cross(Vector((0,0,1)))
    if perpendicular.length < .01:
        perpendicular = direction.cross(Vector((0,1,0)))
    u = perpendicular.normalized()*radius
    v = direction.cross(u)
    offset = len(verts)
    for center in (Vector(start),Vector(end)):
        for i in range(sides):
            angle = 2*math.pi*i/sides
            verts.append(tuple(center+u*math.cos(angle)+v*math.sin(angle)))
    faces.append(tuple(offset+i for i in reversed(range(sides))))
    faces.append(tuple(offset+sides+i for i in range(sides)))
    for i in range(sides):
        j = (i+1)%sides
        faces.append((offset+i,offset+j,offset+j+sides,offset+i+sides))


def closed_fence(name, ring, mat, interval, levels):
    points = []
    for a,b in zip(ring,ring[1:]+ring[:1]):
        pieces = max(1,math.ceil(math.dist(a,b)/interval))
        points.extend((a[0]+(b[0]-a[0])*i/pieces,a[1]+(b[1]-a[1])*i/pieces) for i in range(pieces))
    verts, faces = [], []
    for a,b in zip(points,points[1:]+points[:1]):
        az,bz = z_ground(*a),z_ground(*b)
        tube(verts,faces,(*a,az-.12),(*a,az+levels[-1]+.15),.067)
        for level in levels:
            tube(verts,faces,(*a,az+level),(*b,bz+level),.042)
    obj = mesh_object(name,fences,verts,faces,[mat])
    set_source(obj, "Implantation d’après le contour visible. Bois pâle documenté pour la grande carrière.",
               "Hauteurs, sections, entraxes et franchissements à mesurer.")
    return obj


def drape_route(name, points, width, provenance, coverage, use_ortho):
    verts, faces = [], []
    for a,b in zip(points,points[1:]):
        delta = Vector((b[0]-a[0],b[1]-a[1]))
        if delta.length < .02:
            continue
        normal = Vector((-delta.y,delta.x)).normalized()*width/2
        steps = math.ceil(delta.length)
        prev = None
        for step in range(steps+1):
            center = Vector(a)+delta*step/steps
            left,right = center+normal,center-normal
            if not all(xs[0]<p.x<xs[-1] and ys[0]<p.y<ys[-1] for p in (left,right)):
                prev = None
                continue
            row = len(verts)
            verts.extend((p.x,p.y,z_ground(p.x,p.y)+.08) for p in (left,right))
            if prev is not None:
                faces.append((prev,prev+1,row+1,row))
            prev = row
    if not faces:
        return None
    obj = mesh_object(name,roads,verts,faces,[projected if use_ortho else road_mat],use_ortho)
    obj["Largeur du tracé en m"] = width
    set_source(obj, provenance, coverage)
    return obj


for entity in trace["entites"]:
    if entity["id"] in {"carriere","rond_longe"}:
        main = entity["id"] == "carriere"
        ring = drape_polygon(entity,sand if main else round_sand)
        closed_fence(entity["label"]+" · clôture indicative",ring,white_wood if main else dark_wood,
                     2.85 if main else 2.15,(.38,.75,1.10) if main else (.28,.55,.81,1.07))
    if entity["id"] == "chemin_central_visible":
        drape_route(entity["label"],from_photo(entity["points_px"]),entity["largeur_indicative_m"],
                    "Tracé visuel orthophoto",entity["note"],False)

road_features = read("Voirie_BD_TOPO.geojson")["features"]
for feature in road_features:
    info = feature["properties"]
    label = info.get("nom_voie_ban_gauche") or info.get("nom_voie_ban_droite")
    inside_site = info["cleabs"].endswith("2478483850")
    if label != "Chemin de la Princesse" and not inside_site:
        continue
    geom = feature["geometry"]
    lines = geom["coordinates"] if geom["type"]=="MultiLineString" else [geom["coordinates"]]
    width = info.get("largeur_de_chaussee") or 3.2
    for line in lines:
        drape_route(label or "Accès empierré",local_ring(line),width,info["cleabs"],
                    "Axe BD TOPO. Largeur" + (" déclarée." if info.get("largeur_de_chaussee") else " estimée."),True)


building_mask = np.zeros_like(ground,dtype=bool)
roof_count = 0


def make_building(name, ring, layer, fallback_height, provenance):
    global roof_count
    if area2(ring)<0:
        ring.reverse()
    j,i = polygon_nodes(ring)
    building_mask[j,i] = True
    valid = (height[j,i] >= max(1.0, .42*fallback_height)) & (height[j,i] <= fallback_height*1.6+1.25)
    elevated = np.count_nonzero(valid)>=4 and np.mean(valid)>=.40
    if elevated:
        samples = np.stack((xs[i[valid]],ys[j[valid]]),axis=1)
        levels = surface[j[valid],i[valid]]
        median = float(np.median(levels))
        roof_count += 1

        def roof_z(x,y):
            distances = np.sum((samples-[x,y])**2,axis=1)
            k = min(5,len(distances)-1)
            closest = np.argpartition(distances,k)[:k+1]
            weight = 1/(.4+distances[closest])
            value = float(np.average(levels[closest],weights=weight))
            return max(z_ground(x,y)+.55,float(np.clip(value,median-2.8,median+2.8)))
    else:
        average = float(np.median([z_ground(x,y) for x,y in ring]))

        def roof_z(x,y):
            return max(average+fallback_height,z_ground(x,y)+.55)

    inner = list(zip(xs[i[valid]].tolist(),ys[j[valid]].tolist())) if elevated else []
    xy, roof = tessellate(ring,inner)
    vertices = [(x,y,roof_z(x,y)) for x,y in xy]
    wall_faces = []
    n = len(ring)
    top_indices = [min(range(len(xy)),key=lambda i:math.dist(xy[i],p)) for p in ring]
    for p,k in zip(ring,top_indices):
        assert math.dist(xy[k],p)<.003
    offset = len(vertices)
    vertices += [(x,y,z_ground(x,y)-.12) for x,y in ring]
    for i in range(n):
        k = (i+1)%n
        wall_faces.append((offset+i,offset+k,top_indices[k],top_indices[i]))
    wall_faces.append(tuple(reversed(range(offset,offset+n))))
    obj = mesh_object(name,layer,vertices,roof+wall_faces,[projected,wall],True)
    for poly in obj.data.polygons[len(roof):]:
        poly.material_index = 1
    obj["Mode de hauteur"] = ("Points de sursol LiDAR dans l’emprise" if elevated
                              else "Hauteur de référence extrudée")
    obj["Hauteur nominale de référence en m"] = fallback_height
    obj["Emprise au sol en m²"] = abs(area2(ring))/2
    set_source(obj,provenance,"Façades, ouvertures et détails à relever.")
    return obj


skipped = 0
for feature in read("Batiments_BD_TOPO.geojson")["features"]:
    info = feature["properties"]
    polygons = feature["geometry"]["coordinates"]
    assert len(polygons)==1 and len(polygons[0])==1
    ring = local_ring(polygons[0][0][:-1])
    if any(not (xs[0]<=x<=xs[-1] and ys[0]<=y<=ys[-1]) for x,y in ring):
        skipped += 1
        continue
    h = info.get("hauteur")
    obj = make_building(info["cleabs"],ring,buildings,h if h and h>0 else 3,"BD TOPO "+info["cleabs"])
    obj["Hauteur nominale"] = "Attribut BD TOPO" if h and h>0 else "Hypothèse de 3 m"

for entity in trace["entites"]:
    if entity["type"] == "building_outline":
        obj = make_building(entity["label"],from_photo(entity["points_px"]),inferred,2.7,"Orthophoto IGN")
        obj["Vérification"] = entity["note"]


def vegetation_surface():
    visual_tree = np.zeros_like(ground,dtype=bool)
    for feature in read("Vegetation_BD_TOPO.geojson")["features"]:
        for polygon in feature["geometry"]["coordinates"]:
            j,i = polygon_nodes(local_ring(polygon[0][:-1]))
            visual_tree[j,i] = True
            for hole in polygon[1:]:
                j,i = polygon_nodes(local_ring(hole[:-1]))
                visual_tree[j,i] = False

    width,length = ortho.size
    pixels = np.empty(width*length*4,dtype=np.float32)
    ortho.pixels.foreach_get(pixels)
    ix = np.minimum(np.round((xs-xs[0])/(xs[-1]-xs[0])*(width-1)).astype(int),width-1)
    iy = np.minimum(np.round((ys-ys[0])/(ys[-1]-ys[0])*(length-1)).astype(int),length-1)
    sample = pixels.reshape(length,width,4)[iy[:,None],ix[None,:],:3]
    green = (sample[:,:,1]>sample[:,:,0]*1.035)&(sample[:,:,1]>sample[:,:,2]*1.09)
    expanded = building_mask.copy()
    for yoff,xoff in ((0,1),(0,-1),(1,0),(-1,0)):
        expanded |= np.roll(building_mask,(yoff,xoff),axis=(0,1))
    mask = (height>=1.8) & (height<=24) & (visual_tree|green) & ~expanded
    weighted = np.where(mask,surface,0).copy()
    weights = mask.astype(np.float32)
    for yoff,xoff in ((0,1),(0,-1),(1,0),(-1,0)):
        adjacent = np.roll(mask,(yoff,xoff),axis=(0,1))
        neighbor = np.roll(surface,(yoff,xoff),axis=(0,1))
        near = adjacent & (np.abs(neighbor-surface)<3)
        weighted += np.where(near,neighbor,0)
        weights += near
    cleaned = .74*surface+.26*weighted/np.maximum(weights,1)
    cells = mask[:-1,:-1].astype(np.int8)+mask[:-1,1:]+mask[1:,1:]+mask[1:,:-1]
    keys, verts, faces, edge_count = {}, [], [], {}
    for j,i in zip(*np.nonzero(cells>=3)):
        face = []
        for row,col in ((j,i),(j,i+1),(j+1,i+1),(j+1,i)):
            key = int(row),int(col)
            if key not in keys:
                keys[key] = len(verts)
                z = max(float(cleaned[row,col]),float(ground[row,col]+1.0))
                verts.append((float(xs[col]),float(ys[row]),z))
            face.append(keys[key])
        faces.append(tuple(face))
        for a,b in zip(face,face[1:]+face[:1]):
            key = tuple(sorted((a,b)))
            if key in edge_count:
                edge_count[key] = None
            else:
                edge_count[key] = a,b
    flat = len(faces)
    border = [edge for edge in edge_count.values() if edge]
    inward = {}
    for a,b in border:
        ax,ay,_ = verts[a]
        bx,by,_ = verts[b]
        normal = Vector((ay-by,bx-ax)).normalized()
        for i in (a,b):
            inward[i] = inward.get(i,Vector((0,0)))+normal
    underside = {}
    for index, direction in inward.items():
        x,y,z = verts[index]
        delta = direction.normalized()*.38 if direction.length else direction
        floor = z_ground(x,y)
        underside[index] = len(verts)
        verts.append((x+delta.x,y+delta.y,floor+.50*(z-floor)))
    faces.extend((b,a,underside[a],underside[b]) for a,b in border)
    obj = mesh_object("Canopée · sursol LiDAR et orthophoto",trees,verts,faces,[projected,tree_side],True)
    for polygon in obj.data.polygons[:flat]:
        polygon.use_smooth = True
    for polygon in obj.data.polygons[flat:]:
        polygon.material_index = 1
    set_source(obj,surface_data["source"],
               "Sursol LiDAR classé avec l’orthophoto et la BD TOPO. Bords arrondis pour le rendu. Espèces à relever.")
    obj["Cellules mesurées exploitées"] = flat

    peaks = mask & (height>=3.3)
    for yoff,xoff in ((0,3),(0,-3),(3,0),(-3,0),(2,2),(2,-2),(-2,2),(-2,-2)):
        peaks &= height>=np.roll(height,(yoff,xoff),axis=(0,1))
    verts, faces = [], []
    centers = []
    rows, cols = np.nonzero(peaks)
    for k in np.argsort(height[rows,cols])[::-1]:
        j,i = int(rows[k]),int(cols[k])
        center = (int(xs[i]),int(ys[j]))
        if (j,i) not in keys or any(math.dist(center,p)<4 for p in centers):
            continue
        centers.append(center)
        floor = float(ground[j,i])
        tube(verts,faces,(*center,floor-.06),(*center,floor+.68*float(height[j,i])),.11,7)
    if verts:
        trunks = mesh_object("Troncs indicatifs sous les couronnes",trees,verts,faces,[tree_trunk])
        set_source(trunks,"Maxima locaux LiDAR","Positions de soutien estimées, troncs réels à relever.")
    return flat


canopy_cells = vegetation_surface()
for layer in bpy.data.scenes["Relief IGN | MNT de repérage"].collection.children:
    if layer.name.startswith("02 "):
        for old in layer.objects:
            obj = old.copy()
            obj.data = old.data.copy()
            for spline in obj.data.splines:
                for point in spline.points:
                    point.co.z = z_ground(point.co.x,point.co.y)+.14
            parcel_layer.objects.link(obj)
parcel_layer.hide_render = True
parcel_layer.hide_viewport = True


def camera(name, eye, target, scale=None):
    data = bpy.data.cameras.new(name)
    data.clip_end = 2000
    if scale:
        data.type = "ORTHO"
        data.ortho_scale = scale
    else:
        data.lens = 33
    obj = bpy.data.objects.new(name,data)
    cameras.objects.link(obj)
    obj.location = eye
    obj.rotation_euler = (Vector(target)-obj.location).to_track_quat("-Z","Y").to_euler()
    return obj


wide = camera("01 Vue générale du site",(410,-560,430),(0,-10,42),744)
detail = camera("02 Carrière, bâtiments et rond",(120,-290,145),(0,-96,42),247)
eye = (34,-168,z_ground(34,-168)+15)
low = camera("03 Vue basse au-dessus de la carrière",eye,(-7,-91,41.8))
site.camera = wide
site["Nombre de bâtiments BD TOPO dans le cadre"] = len(buildings.objects)
site["Nombre d’emprises de bâtiments coupées au bord"] = skipped
site["Nombre de toits utilisant le LiDAR"] = roof_count
site["Cellules de canopée"] = canopy_cells
site.render.engine = "BLENDER_WORKBENCH"
site.render.resolution_x = 1600
site.render.resolution_y = 1200
site.render.resolution_percentage = 100
site.render.image_settings.file_format = "PNG"
site.render.image_settings.color_mode = "RGB"
site.world = bpy.data.worlds["Fond de présentation du cadre"]
site.view_settings.view_transform = "Standard"
shade = site.display.shading
shade.light = "FLAT"
shade.color_type = "TEXTURE"
shade.show_cavity = True
shade.cavity_type = "BOTH"
shade.show_shadows = False
shade.show_object_outline = False

saloon_file = ROOT/"SALOON_RECONSTRUCTION"/"Saloon_reference.blend"
if saloon_file.exists():
    with bpy.data.libraries.load(str(saloon_file),link=False) as (available, imported):
        imported.scenes = [name for name in available.scenes if "Façade" in name]
    assert imported.scenes and imported.scenes[0]

bpy.context.window.scene = site
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type == "VIEW_3D":
            area.spaces.active.region_3d.view_perspective = "CAMERA"
            area.spaces.active.shading.color_type = "TEXTURE"
            area.spaces.active.overlay.show_overlays = False

bpy.context.preferences.filepaths.save_version = 0
bpy.ops.wm.save_as_mainfile(filepath=str(OUTPUT),compress=True)
print(f"Données : {len(buildings.objects)} bâtiments + {len(inferred.objects)} toiture à confirmer, "
      f"{roof_count} toits LiDAR, {canopy_cells} cellules de canopée.")
PREVIEWS.mkdir(parents=True,exist_ok=True)
for name, view in (
    ("01_Vue_ensemble_LiDAR",wide),
    ("02_Carriere_et_rond",detail),
    ("03_Vue_basse_carriere",low),
):
    site.camera = view
    site.render.filepath = str(PREVIEWS / (name+".png"))
    bpy.ops.render.render(write_still=True,scene=site.name)
