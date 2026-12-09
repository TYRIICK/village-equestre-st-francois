"""Variante low poly éditable du site existant géoréférencé."""
import json
import math
import random
import sys
from bisect import bisect_right
from pathlib import Path

import bpy
import numpy as np
from mathutils import Vector


ROOT = Path(__file__).resolve().parent
SOURCE = ROOT / "REFERENCE_IGN"
OUTPUT, PREVIEWS = (Path(arg) for arg in sys.argv[sys.argv.index("--")+1:][:2])
SCENE_NAME = "Site existant | Low poly"
assert bpy.app.background and bpy.data.scenes.get(SCENE_NAME) is None and not OUTPUT.exists()


def read(name):
    return json.loads((SOURCE/name).read_text(encoding="utf-8-sig"))


calage = read("Calage.json")
ground_data = read("Altimetrie_IGN_LiDAR_HD.json")
surface_data = read("Surface_IGN_LiDAR_HD.json")
height_data = read("Hauteur_IGN_LiDAR_HD.json")
trace = read("Trace_equestre.json")
crown_data = read("Couronnes_low_poly.json")
east, north = calage["origine_est_nord"]
for dataset in (ground_data,surface_data,height_data,trace,crown_data):
    assert dataset["crs"] == calage["crs"] == "EPSG:32620"
    assert dataset["origine_est_nord"] == [east,north]
for dataset in (surface_data,height_data):
    assert dataset["x_m"] == ground_data["x_m"] and dataset["y_m"] == ground_data["y_m"]
assert ground_data["pas_m"] == 1
xs,ys = ground_data["x_m"],ground_data["y_m"]
nx,ny = len(xs),len(ys)
ground = np.asarray(ground_data["z_m"]).reshape(ny,nx)
surface = np.asarray(surface_data["z_m"]).reshape(ny,nx)
height = np.asarray(height_data["z_m"]).reshape(ny,nx)
x0,x1,y0,y1 = xs[0],xs[-1],ys[0],ys[-1]
grid_x = sorted(set(range(x0,x1+1,10))|set(range(-65,86,5)))
grid_y = sorted(set(range(y0,y1+1,10))|set(range(-195,-9,5)))
scene = bpy.data.scenes.new(SCENE_NAME)
scene.unit_settings.system = "METRIC"
scene.unit_settings.length_unit = "METERS"
scene.unit_settings.scale_length = 1
scene["CRS"] = calage["crs"]
scene["Origine Est Nord"] = [east,north]
scene["Présentation"] = "Dérivé low poly. Scène documentaire Site existant disponible séparément."


def collection(name):
    layer = bpy.data.collections.new(name)
    scene.collection.children.link(layer)
    return layer


terrain = collection("LP · 01 Sol LiDAR simplifié")
buildings = collection("LP · 02 Bâtiments BD TOPO")
inferred = collection("LP · 03 Toiture interprétée")
arenas = collection("LP · 04 Sable et manèges")
access = collection("LP · 05 Voirie et clôtures")
trees = collection("LP · 06 Couronnes et troncs")
staging = collection("LP · 07 Présentation et caméras")


def color(hex_rgb):
    values = tuple(int(hex_rgb[i:i+2],16)/255 for i in (0,2,4))
    return tuple(c/12.92 if c<=.04045 else ((c+.055)/1.055)**2.4 for c in values)


def material(name,hex_rgb,roughness=.82):
    rgb=color(hex_rgb)
    mat=bpy.data.materials.new("LP · "+name)
    mat.diffuse_color=(*rgb,1)
    mat.use_nodes=True
    shader=mat.node_tree.nodes.get("Principled BSDF")
    shader.inputs["Base Color"].default_value=(*rgb,1)
    shader.inputs["Roughness"].default_value=roughness
    return mat


land_mats = [material(n,c) for n,c in (
    ("Sous-bois","6A8050"),("Prairie verte","8DAA63"),("Prairie claire","A7B877"),
    ("Terre sèche","A99264"),("Parcelle travaillée","988159"),("Herbe en lisière","809357"),
)]
sand_mats = [material("Sable "+str(i+1),c,.93) for i,c in enumerate(
    ("DCC49A","E3CDA7","E4CAA1","EAD6B2","D3B990","DFC59C")
)]
roof_mats = [material(n,c) for n,c in (
    ("Tôle gris ardoise","66767A"),("Toiture terre cuite","AD6252"),
    ("Toit métallique clair","DBD7C8"),("Toiture rouge patinée","945350"),
    ("Toiture gris bleuté","879195"),("Tôle sable","B79D7E"),
)]
wall_mats = [material(n,c) for n,c in (
    ("Façade crème","E5D6BC"),("Façade pierre chaude","C8AE8D"),
    ("Façade enduit pâle","E9E3D0"),
)]
tree_mats = [material("Feuillage "+str(i+1),c) for i,c in enumerate(
    ("40664E","507A50","689454","557B4B","739754","84A35E","456852","5E8559","2F5948")
)]


def mesh(name, layer, vertices, faces, mats, indices=None):
    datablock=bpy.data.meshes.new(name)
    datablock.from_pydata(vertices,[],faces)
    datablock.update()
    obj=bpy.data.objects.new(name,datablock)
    layer.objects.link(obj)
    for mat in mats:
        datablock.materials.append(mat)
    if indices is not None:
        datablock.polygons.foreach_set("material_index",np.asarray(indices,dtype=np.int32))
    return obj


def at_ground(x,y):
    """Interpolation sur le triangle du sol low poly sous le point."""
    i=max(0,min(len(grid_x)-2,bisect_right(grid_x,x)-1))
    j=max(0,min(len(grid_y)-2,bisect_right(grid_y,y)-1))
    xa,xb,ya,yb=grid_x[i],grid_x[i+1],grid_y[j],grid_y[j+1]
    ux,uy=(x-xa)/(xb-xa),(y-ya)/(yb-ya)
    sw,se=ground[ya-y0,xa-x0],ground[ya-y0,xb-x0]
    nw,ne=ground[yb-y0,xa-x0],ground[yb-y0,xb-x0]
    if ux>=uy:
        return float(sw+(se-sw)*ux+(ne-se)*uy)
    return float(sw+(ne-nw)*ux+(nw-sw)*uy)


ortho=bpy.data.images["Orthophoto_IGN.jpg"]
width,length=ortho.size
pixels=np.empty(width*length*4,dtype=np.float32)
ortho.pixels.foreach_get(pixels)
image=pixels.reshape(length,width,4)


def photo_color(x,y,spread=2):
    u=(x-x0)/(x1-x0)*(width-1)
    v=(y-y0)/(y1-y0)*(length-1)
    pairs=zip((u-spread,u+spread,u,u),(v,v,v-spread,v+spread))
    samples=[image[round(max(0,min(length-1,b))),round(max(0,min(width-1,a))),:3] for a,b in pairs]
    return np.mean(samples,axis=0)


def land_color(x,y,jitter):
    r,g,b=photo_color(x,y,14)
    luminosity=.25*r+.61*g+.14*b+jitter
    if g>r*1.03 and g>b*1.06:
        if luminosity<.25:
            return 0
        return 2 if luminosity>.48 else 1
    if r>g*1.09 and r>b*1.12:
        return 3 if luminosity>.35 else 4
    if luminosity<.18:
        return 0
    return 5


rng=random.Random(7411)
columns=len(grid_x)
vertices=[(x,y,float(ground[y-y0,x-x0])) for y in grid_y for x in grid_x]
faces,types=[],[]
land_triangles=[]
for j,y in enumerate(grid_y[:-1]):
    for i,x in enumerate(grid_x[:-1]):
        index=j*columns+i
        tri=((index,index+1,index+columns+1),(index,index+columns+1,index+columns))
        for face in tri:
            xy=[vertices[k][:2] for k in face]
            mx,my=(sum(p[d] for p in xy)/3 for d in (0,1))
            faces.append(face)
            land_triangles.append(xy)
            types.append(land_color(mx,my,rng.uniform(-.027,.027)))
base=mesh("Terrain low poly · LiDAR à 5 et 10 m",terrain,vertices,faces,land_mats,types)
base["Source"]=ground_data["ressource"]
base["Triangles"]=len(faces)


def area2(ring):
    return sum(a[0]*b[1]-b[0]*a[1] for a,b in zip(ring,ring[1:]+ring[:1]))


def clip(ring,nx,ny,limit):
    """Limiter un anneau par le demi-plan nx*x+ny*y <= limit."""
    out=[]
    for a,b in zip(ring,ring[1:]+ring[:1]):
        d0=nx*a[0]+ny*a[1]-limit
        d1=nx*b[0]+ny*b[1]-limit
        if d0<=1e-8:
            out.append(a)
        if (d0>1e-8)!=(d1>1e-8):
            t=d0/(d0-d1)
            out.append((a[0]+t*(b[0]-a[0]),a[1]+t*(b[1]-a[1])))
    if not out:
        return []
    return [p for i,p in enumerate(out) if math.dist(p,out[i-1])>.0001]


def ring_center(ring):
    return tuple(sum(p[axis] for p in ring)/len(ring) for axis in (0,1))


def footprint(coords):
    ring=[(x-east,y-north) for x,y,*_ in coords]
    if ring[0] == ring[-1]:
        ring.pop()
    return ring if area2(ring)>0 else list(reversed(ring))


def from_photo(points):
    a,b=trace["origine_pixel"]
    ratio=trace["pixels_par_metre"]
    ring=[((x-a)/ratio,(b-y)/ratio) for x,y in points]
    return ring if area2(ring)>0 else list(reversed(ring))


def samples_in_polygon(ring):
    bounds = (
        max(x0,math.ceil(min(x for x,_ in ring))),min(x1,math.floor(max(x for x,_ in ring))),
        max(y0,math.ceil(min(y for _,y in ring))),min(y1,math.floor(max(y for _,y in ring))),
    )
    a,b,c,d=bounds
    xx,yy=np.meshgrid(np.arange(a,b+1),np.arange(c,d+1))
    mask=np.zeros(xx.shape,dtype=bool)
    for (ax,ay),(bx,by) in zip(ring,ring[1:]+ring[:1]):
        if ay!=by:
            mask ^= ((ay>yy)!=(by>yy)) & (xx<(bx-ax)*(yy-ay)/(by-ay)+ax)
    return xx[mask],yy[mask]


def roof_tone(x,y):
    r,g,b=photo_color(x,y,7)
    if r>g*1.13 and r>b*1.18:
        return 1 if r>.43 else 3
    shade=(r+g+b)/3
    if shade>.66:
        return 2
    if b>r*1.045:
        return 4
    return 0 if shade<.36 else 5


def build(name, ring, layer, nominal, provenance):
    """Volume simple, avec faîtage uniquement si les points LiDAR le soutiennent."""
    center=ring_center(ring)
    axis=max((Vector(b)-Vector(a) for a,b in zip(ring,ring[1:]+ring[:1])),key=lambda v:v.length).normalized()
    normal=np.array((-axis.y,axis.x))
    offsets=np.asarray(ring)@normal
    mid=float((offsets.min()+offsets.max())/2)
    xx,yy=samples_in_polygon(ring)
    h=height[yy-y0,xx-x0]
    valid=(h>=max(.95,.42*nominal))&(h<=1.55*nominal+1.25)
    fit=np.stack((xx[valid],yy[valid]),axis=1)
    levels=surface[yy[valid]-y0,xx[valid]-x0]
    plateau=float(np.median(levels)) if len(levels)>=4 and np.mean(valid)>=.40 else at_ground(*center)+nominal
    slope=0.0
    if len(levels)>=8 and np.mean(valid)>=.5:
        distance=np.abs(fit@normal-mid)
        p,q=np.linalg.lstsq(np.column_stack((np.ones(len(distance)),distance)),levels,rcond=None)[0]
        candidate=np.median(np.abs(p+q*distance-levels))
        baseline=np.median(np.abs(plateau-levels))
        if -.9<q<-.12 and baseline-candidate>.12:
            plateau,slope=float(p),float(q)

    def roof(x,y):
        return max(at_ground(x,y)+.48,plateau+slope*abs(x*normal[0]+y*normal[1]-mid))

    if slope:
        patches=[clip(ring,*normal,mid),clip(ring,*(-normal),-mid)]
        walls=[]
        for a,b in zip(ring,ring[1:]+ring[:1]):
            walls.append(a)
            da,db=np.dot(a,normal)-mid,np.dot(b,normal)-mid
            if da*db<-.00001:
                ratio=da/(da-db)
                walls.append((a[0]+ratio*(b[0]-a[0]),a[1]+ratio*(b[1]-a[1])))
    else:
        patches=[ring]
        walls=ring

    vertices,faces,indices,lookup=[],[],[],{}
    def add(x,y,z):
        key=round(x,5),round(y,5),round(z,5)
        if key not in lookup:
            lookup[key]=len(vertices)
            vertices.append((x,y,z))
        return lookup[key]

    for patch in patches:
        if len(patch)>=3 and abs(area2(patch))>.02:
            faces.append(tuple(add(x,y,roof(x,y)) for x,y in patch))
            indices.append(1)
    for (ax,ay),(bx,by) in zip(walls,walls[1:]+walls[:1]):
        faces.append((add(ax,ay,at_ground(ax,ay)-.20),add(bx,by,at_ground(bx,by)-.20),
                      add(bx,by,roof(bx,by)),add(ax,ay,roof(ax,ay))))
        indices.append(0)
    faces.append(tuple(add(x,y,at_ground(x,y)-.20) for x,y in reversed(walls)))
    indices.append(0)
    tone=roof_tone(*center)
    obj=mesh(name,layer,vertices,faces,[wall_mats[1 if tone==1 else 2 if tone==2 else 0],
                                     roof_mats[tone]],indices)
    obj["Provenance"]=provenance
    obj["Surface d’emprise en m²"]=abs(area2(ring))/2
    obj["Toiture"]=("Deux pans proposés d’après le sursol LiDAR" if slope else "Plan simplifié")
    obj["Hauteur nominale de référence en m"]=nominal
    return obj


feature_collection=read("Batiments_BD_TOPO.geojson")
cut_at_edge=0
for feature in feature_collection["features"]:
    assert feature["geometry"]["type"]=="MultiPolygon"
    polygons=feature["geometry"]["coordinates"]
    assert len(polygons)==1 and len(polygons[0])==1
    ring=footprint(polygons[0][0])
    clipped=any(not(x0<=x<=x1 and y0<=y<=y1) for x,y in ring)
    if clipped:
        for a,b,c in ((1,0,x1),(-1,0,-x0),(0,1,y1),(0,-1,-y0)):
            ring=clip(ring,a,b,c) if ring else []
    assert len(ring)>=3 and area2(ring)>.01, feature["id"]
    props=feature["properties"]
    obj=build("LP "+props["cleabs"],ring,buildings,props.get("hauteur") or 3.0,"IGN BD TOPO")
    obj["Identifiant BD TOPO"]=props["cleabs"]
    obj["Emprise coupée au cadre"]=clipped
    cut_at_edge+=clipped

for entity in trace["entites"]:
    if entity["type"]=="building_outline":
        obj=build(entity["label"]+" · LP",from_photo(entity["points_px"]),inferred,2.7,"Orthophoto IGN")
        obj["Interprétation"]=entity["note"]


def sand_patch(entity):
    ring=from_photo(entity["points_px"])
    px0,px1=min(x for x,_ in ring),max(x for x,_ in ring)
    py0,py1=min(y for _,y in ring),max(y for _,y in ring)
    vertices,faces,indices,xy_indices=[],[],[],{}
    area=0.0
    for tri in land_triangles:
        if (max(x for x,_ in tri)<px0 or min(x for x,_ in tri)>px1 or
                max(y for _,y in tri)<py0 or min(y for _,y in tri)>py1):
            continue
        patch=ring
        for a,b in zip(tri,tri[1:]+tri[:1]):
            ax,ay=b[1]-a[1],a[0]-b[0]
            patch=clip(patch,ax,ay,ax*a[0]+ay*a[1]) if patch else []
        if len(patch)<3 or area2(patch)<.00001:
            continue
        area+=area2(patch)/2
        corner=[]
        for x,y in patch:
            key=round(x,5),round(y,5)
            if key not in xy_indices:
                xy_indices[key]=len(vertices)
                vertices.append((x,y,at_ground(x,y)+.06))
            corner.append(xy_indices[key])
        for i in range(1,len(corner)-1):
            tri=(corner[0],corner[i],corner[i+1])
            if area2([vertices[j][:2] for j in tri])>.000002:
                faces.append(tri)
                indices.append(rng.choices(range(len(sand_mats)),[4,10,5,4,1,7])[0])
    assert abs(area-abs(area2(ring))/2)<.01
    obj=mesh(entity["label"]+" · sable low poly",arenas,vertices,faces,sand_mats,indices)
    obj["Identifiant Data ES"]=entity["data_es"]["id"]
    obj["Surface d’emprise en m²"]=area
    obj["Provenance"]="Contour de l’orthophoto, surface facettée reposant sur le sol LiDAR simplifié"
    return obj


equine=[entity for entity in trace["entites"] if entity["id"] in {"carriere","rond_longe"}]
for entity in equine:
    sand_patch(entity)


raw_site=bpy.data.scenes["Site existant | Saint-François"]
road_mat=material("Accès minéral","9B9E91")
path_mat=material("Chemin en terre","B6A178")
fence_mat=material("Clôture claire","E2D6B6")
fence_dark=material("Clôture du rond","826449")
for group in ("07 Chemins et voirie","06 Clôtures et hauteurs à relever"):
    for old in raw_site.collection.children[group].objects:
        obj=old.copy()
        obj.data=old.data.copy()
        obj.name=old.name+" · LP"
        access.objects.link(obj)
        obj.data.materials.clear()
        color_mat=road_mat if "Princesse" in old.name else path_mat
        if group.startswith("06"):
            color_mat=fence_dark if "Rond" in old.name else fence_mat
        obj.data.materials.append(color_mat)
        for v in obj.data.vertices:
            x,y,z=v.co
            i,j=max(0,min(nx-2,math.floor(x-x0))),max(0,min(ny-2,math.floor(y-y0)))
            u,vv=x-(x0+i),y-(y0+j)
            sw,se,nw,ne=ground[j,i],ground[j,i+1],ground[j+1,i],ground[j+1,i+1]
            raw=(1-vv)*(sw+(se-sw)*u)+vv*(nw+(ne-nw)*u)
            v.co.z=z-raw+at_ground(x,y)


ICO = [
    (-1,1.618,0),(1,1.618,0),(-1,-1.618,0),(1,-1.618,0),
    (0,-1,1.618),(0,1,1.618),(0,-1,-1.618),(0,1,-1.618),
    (1.618,0,-1),(1.618,0,1),(-1.618,0,-1),(-1.618,0,1),
]
ICO_FACES = [
    (0,11,5),(0,5,1),(0,1,7),(0,7,10),(0,10,11),
    (1,5,9),(5,11,4),(11,10,2),(10,7,6),(7,1,8),
    (3,9,4),(3,4,2),(3,2,6),(3,6,8),(3,8,9),
    (4,9,5),(2,4,11),(6,2,10),(8,6,7),(9,8,1),
]
wood=material("Troncs","765742")
for number,crown in enumerate(crown_data["couronnes"],1):
    x,y,r,h=(crown[key] for key in ("x_m","y_m","rayon_m","hauteur_m"))
    assert x0<=x<=x1 and y0<=y<=y1 and r>0 and h>0
    supports=max(.05,min(r*.09,h*.039))
    # Le fût et les couronnes partagent un pivot au pied de l’arbre.
    vertices,faces,indices=[],[],[]
    for z,scale in ((-.09,1),(.62*h,.58)):
        vertices.extend((math.cos(a*math.tau/5)*supports*scale,math.sin(a*math.tau/5)*supports*scale,z)
                        for a in range(5))
    faces.extend((i,(i+1)%5,(i+1)%5+5,i+5) for i in range(5))
    indices.extend([0]*5)
    angle=rng.uniform(0,math.tau)
    canopies=[(0,0,.73*h,r,.27*h)]
    if r>1.8:
        canopies.extend((math.cos(angle+d)*.47*r,math.sin(angle+d)*.47*r,.64*h,.62*r,.24*h)
                        for d in (0,2.35))
    colors=rng.choice(((1,2,3),(4,5,6),(7,8,9)))
    for dx,dy,z,rx,rz in canopies:
        offset=len(vertices)
        for vx,vy,vz in ICO:
            vx,vy,vz=vx/1.618,vy/1.618,vz/1.618
            u,v=vx*math.cos(angle)-vy*math.sin(angle),vx*math.sin(angle)+vy*math.cos(angle)
            vertices.append((dx+u*rx*rng.uniform(.85,1.12),dy+v*rx*rng.uniform(.85,1.12),z+vz*rz))
        for i,j,k in ICO_FACES:
            faces.append((offset+i,offset+j,offset+k))
            indices.append(rng.choices(colors,[5,9,4])[0])
    obj=mesh(f"Couronne LP {number:03d}",trees,vertices,faces,[wood,*tree_mats],indices)
    obj.location=(x,y,at_ground(x,y))
    obj["Hauteur LiDAR approchée en m"]=h
    obj["Rayon interprété en m"]=r
    obj["Provenance"]=crown.get("source","MNH LiDAR HD IGN et zones arborées BD TOPO")


border=([(x,y0) for x in grid_x]+[(x1,y) for y in grid_y[1:]]+
        [(x,y1) for x in reversed(grid_x[:-1])]+[(x0,y) for y in reversed(grid_y[1:-1])])
n=len(border)
vertices=[(x,y,at_ground(x,y)-.018) for x,y in border]+[(x,y,29) for x,y in border]
faces=[(i,i+n,(i+1)%n+n,(i+1)%n) for i in range(n)]
faces.append(tuple(reversed(range(n,2*n))))
mesh("Socle de présentation",staging,vertices,faces,[material("Socle gris eucalyptus","5D766F")])


def camera(name,eye,target,scale):
    data=bpy.data.cameras.new(name)
    data.type="ORTHO"
    data.ortho_scale=scale
    data.clip_end=3500
    obj=bpy.data.objects.new(name,data)
    staging.objects.link(obj)
    obj.location=eye
    obj.rotation_euler=(Vector(target)-obj.location).to_track_quat("-Z","Y").to_euler()
    return obj


wide=camera("01 Village Low Poly",(402,-555,438),(0,-14,37),762)
detail=camera("02 Arbres, toitures et sable",(148,-275,155),(0,-102,40),204)
scene.camera=wide
scene.render.resolution_x=1440
scene.render.resolution_y=1080
scene.render.resolution_percentage=100
scene.render.image_settings.file_format="PNG"
scene.render.image_settings.color_mode="RGB"
scene.render.engine="BLENDER_WORKBENCH"
scene.render.threads_mode="FIXED"
scene.render.threads=2
scene.view_settings.view_transform="Standard"
scene.view_settings.exposure=.68
world=bpy.data.worlds.new("LP · Fond mat")
world.color=(.47,.54,.49)
scene.world=world
shade=scene.display.shading
shade.light="STUDIO"
shade.color_type="MATERIAL"
shade.show_cavity=True
shade.cavity_type="BOTH"
shade.show_shadows=True
shade.shadow_intensity=.38
shade.show_object_outline=False
shade.background_type="WORLD"
scene["Bâtiments BD TOPO"]=len(buildings.objects)
scene["Empreintes partielles au bord du cadre"]=cut_at_edge
scene["Couronnes interprétées"]=len(trees.objects)

saloon_file=ROOT/"SALOON_RECONSTRUCTION"/"Saloon_low_poly.blend"
if saloon_file.exists():
    with bpy.data.libraries.load(str(saloon_file),link=False) as (available,imported):
        imported.scenes=[name for name in available.scenes if name=="Saloon | Façade low poly"]
    assert imported.scenes

bpy.context.window.scene=scene
for screen in bpy.data.screens:
    for area in screen.areas:
        if area.type=="VIEW_3D":
            area.spaces.active.region_3d.view_perspective="CAMERA"
            area.spaces.active.shading.color_type="MATERIAL"
            area.spaces.active.overlay.show_overlays=False

bpy.context.preferences.filepaths.save_version=0
bpy.ops.wm.save_as_mainfile(filepath=str(OUTPUT),compress=True)
print(f"Données : {len(buildings.objects)} bâtiments, {cut_at_edge} emprises coupées au bord, "
      f"{len(trees.objects)} couronnes, {len(base.data.polygons)} triangles de sol.")
PREVIEWS.mkdir(parents=True,exist_ok=True)
for name,view in (("01_Site_low_poly",wide),("02_Arbres_bati_sable_low_poly",detail)):
    scene.camera=view
    scene.render.filepath=str(PREVIEWS/(name+".png"))
    bpy.ops.render.render(write_still=True,scene=scene.name)
