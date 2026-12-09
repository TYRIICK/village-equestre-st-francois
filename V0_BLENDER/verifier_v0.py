import hashlib
import json
import sys
from pathlib import Path

import bpy
import numpy as np


root = Path(__file__).resolve().parent
scene = bpy.data.scenes["Saint-François | V0 de travail"]
geo = bpy.data.scenes["Référence IGN | AI 460 et AI 459"]
cadre = bpy.data.scenes.get("Cadre 3D | Village et abords")
current_site = bpy.data.scenes.get("Site existant | Saint-François")
low_poly = bpy.data.scenes.get("Site existant | Low poly")
real_render = bpy.data.scenes.get("Site existant | Rendu réel")
assert bpy.context.scene == (real_render or low_poly or current_site or cadre or scene)
assert scene.camera.name.startswith("Vue aérienne")
for item in (scene, geo):
    assert item.unit_settings.system == "METRIC"
    assert item.unit_settings.scale_length == 1
image = bpy.data.images["Orthophoto_IGN.jpg"]
assert image.packed_file and list(image.size) == [1840, 2280]
assert bpy.data.images["Saloon | photo source 06-12-2026"].packed_file
plate = geo.objects["Orthophoto IGN · 460 × 570 m"]
parcel = geo.objects["AI 460 · contour cadastral"]
assert tuple(plate.dimensions) == (460, 570, 0)
assert parcel["Contenance cadastrale en m²"] == 54150
assert plate.hide_select and parcel.hide_select
assert all(plate.lock_location) and all(parcel.lock_location)
assert scene.objects.get(plate.name) is None

relief = bpy.data.scenes.get("Relief IGN | MNT de repérage")
if relief:
    elevation = json.loads((root / "REFERENCE_IGN" / "Altimetrie_IGN_10m.json").read_text(
        encoding="utf-8"
    ))
    ground = relief.objects["Relief IGN · terrain texturé"]
    assert ground.hide_select and all(ground.lock_location)
    assert relief.unit_settings.scale_length == 1
    assert list(relief["Origine Est Nord"]) == list(geo["Origine Est Nord"])
    assert len(ground.data.vertices) == len(elevation["z_m"])
    assert all(abs(vertex.co.z - z) < .00001 for vertex, z in
               zip(ground.data.vertices, elevation["z_m"]))
    assert scene.objects.get(ground.name) is None and geo.objects.get(ground.name) is None
    assert len(ground.data.uv_layers) == 1
    print("CONFIRMED : relief calé sur la référence IGN, toutes les altitudes contrôlées.")

if cadre:
    buildings = list(cadre.collection.children["04 Bâti dont le centre tombe dans AI 460"].objects)
    buildings += list(cadre.collection.children["05 Bâti des abords"].objects)
    reference = json.loads((root / "REFERENCE_IGN" / "Batiments_BD_TOPO.geojson").read_text(
        encoding="utf-8-sig"
    ))
    by_id = {feature["properties"]["cleabs"]: feature for feature in reference["features"]}
    assert cadre["Bâtiments dans le cadre"] == len(buildings)
    assert len(buildings) + cadre["Bâtiments partiellement hors cadre écartés"] == len(by_id)
    assert cadre.unit_settings.system == "METRIC"
    assert cadre.objects.get(ground.name) == ground
    east, north = cadre["Origine Est Nord"]
    for building in buildings:
        feature = by_id[building["Identifiant BD TOPO"]]
        ring = feature["geometry"]["coordinates"][0][0][:-1]
        expected = sorted((x-east, y-north) for x,y,*_ in ring)
        vertices = building.data.vertices
        observed = sorted((v.co.x, v.co.y) for v in vertices[:len(ring)])
        assert all(abs(ax-bx) < .001 and abs(ay-by) < .001
                   for (ax,ay), (bx,by) in zip(expected, observed))
        assert building["Hauteur du volume en m"] == (feature["properties"]["hauteur"] or 3)
        assert building.data.polygons[1].normal.z > .99
        assert scene.objects.get(building.name) is None
    print(f"CONFIRMED : {len(buildings)} emprises et hauteurs contrôlées pour le cadre 3D.")

if current_site:
    models = root / "REFERENCE_IGN"
    lidar = json.loads((models/"Altimetrie_IGN_LiDAR_HD.json").read_text(encoding="utf-8"))
    assert current_site["CRS"] == lidar["crs"] == "EPSG:32620"
    assert list(current_site["Origine Est Nord"]) == lidar["origine_est_nord"]
    assert current_site.unit_settings.system == "METRIC"
    assert current_site.unit_settings.scale_length == 1
    mesh = current_site.objects["Terrain LiDAR HD · grille de 1 m"].data
    xx, yy = np.meshgrid(lidar["x_m"],lidar["y_m"])
    expected = np.column_stack((xx.ravel(), yy.ravel(),lidar["z_m"]))
    observed = np.empty(len(mesh.vertices)*3,dtype=np.float32)
    mesh.vertices.foreach_get("co",observed)
    assert len(mesh.vertices) == len(expected) == 263231
    assert np.max(np.abs(observed.reshape(-1,3)-expected)) < .00001
    assert len(mesh.uv_layers) == 1

    reference = json.loads((models/"Batiments_BD_TOPO.geojson").read_text(encoding="utf-8-sig"))
    east, north = lidar["origine_est_nord"]
    known = current_site.collection.children["03 Bâtiments BD TOPO"].objects
    expected_footprints = {}
    for feature in reference["features"]:
        ring = [(x-east,y-north) for x,y,*_ in feature["geometry"]["coordinates"][0][0][:-1]]
        if all(xx.min()<=x<=xx.max() and yy.min()<=y<=yy.max() for x,y in ring):
            expected_footprints[feature["properties"]["cleabs"]] = sorted(ring)
    assert {obj.name.split(".")[0] for obj in known} == set(expected_footprints)
    for obj in known:
        ring = expected_footprints[obj.name.split(".")[0]]
        bottom = sorted((v.co.x,v.co.y) for v in obj.data.vertices[-len(ring):])
        assert np.allclose(bottom,ring,rtol=0,atol=.001)

    entities = json.loads((models/"Trace_equestre.json").read_text(encoding="utf-8"))["entites"]
    for obj in current_site.collection.children["05 Carrière et rond de longe"].objects:
        expected_entity = next(x for x in entities if x["id"]==obj["Identifiant tracé"])
        assert obj["Identifiant Data ES"] == expected_entity["data_es"]["id"]
        assert obj["Superficie déclarée en m²"] == expected_entity["data_es"]["surface_declaree_m2"]
        coords = np.array([(v.co.x,v.co.y) for v in obj.data.vertices])
        for px,py in expected_entity["points_px"]:
            assert np.min(np.linalg.norm(coords-[(px-920)/4,(1140-py)/4],axis=1)) < .001

    canopy = current_site.objects["Canopée · sursol LiDAR et orthophoto"]
    assert canopy["Cellules mesurées exploitées"] == current_site["Cellules de canopée"] > 20000
    assert current_site.collection.children["02 Cadastre indicatif"].hide_render
    assert current_site.objects.get("Scène") is None
    saloon = bpy.data.scenes["Saloon | Façade d’après photo"]
    assert saloon["Source photo"] and saloon.unit_settings.system == "METRIC"
    pin_image = next(obj.data for obj in saloon.objects if obj.type=="EMPTY" and obj.empty_display_type=="IMAGE")
    original = root.parent/"SOURCES"/saloon["Source photo"]
    assert hashlib.sha256(pin_image.packed_file.data).digest() == hashlib.sha256(original.read_bytes()).digest()
    print(f"CONFIRMED : {len(expected)} cotes LiDAR, {len(known)} empreintes de bâtiments, deux "
          "contours équestres, canopée et photo Saloon incorporée.")

if low_poly:
    assert low_poly["CRS"] == current_site["CRS"] == "EPSG:32620"
    assert list(low_poly["Origine Est Nord"]) == list(current_site["Origine Est Nord"])
    miniature = low_poly.objects["Terrain low poly · LiDAR à 5 et 10 m"].data
    assert len(miniature.polygons) < len(mesh.polygons)/20
    assert all(len(face.vertices)==3 for face in miniature.polygons)
    sample = np.asarray(lidar["z_m"]).reshape(len(lidar["y_m"]),len(lidar["x_m"]))
    x0,y0 = lidar["x_m"][0],lidar["y_m"][0]
    for v in miniature.vertices:
        x,y,z = v.co
        assert abs(z-sample[round(y-y0),round(x-x0)])<.00001

    objects = low_poly.collection.children["LP · 02 Bâtiments BD TOPO"].objects
    ids = {feature["properties"]["cleabs"] for feature in reference["features"]}
    assert len(objects) == len(ids) == low_poly["Bâtiments BD TOPO"]
    assert {obj["Identifiant BD TOPO"] for obj in objects} == ids
    assert sum(obj["Emprise coupée au cadre"] for obj in objects) == 12
    for obj in objects:
        assert all(-230.001<=v.co.x<=230.001 and -285.001<=v.co.y<=285.001 for v in obj.data.vertices)
        assert len(obj.data.polygons) < 40

    by_id = {entity["data_es"]["id"]:entity for entity in entities if "data_es" in entity}
    sand = low_poly.collection.children["LP · 04 Sable et manèges"].objects
    assert len(sand) == 2
    for obj in sand:
        entity = by_id[obj["Identifiant Data ES"]]
        ring = entity["points_px"]
        expected = abs(sum(x0*y1-x1*y0 for (x0,y0),(x1,y1) in zip(ring,ring[1:]+ring[:1])))/32
        assert abs(obj["Surface d’emprise en m²"]-expected)<.01
        assert len(obj.data.materials) == 6 and len(obj.data.polygons)>16
        assert all(len(face.vertices)==3 and face.area>1e-6 for face in obj.data.polygons)

    crowns = json.loads((models/"Couronnes_low_poly.json").read_text(encoding="utf-8-sig"))["couronnes"]
    observed_trees = low_poly.collection.children["LP · 06 Couronnes et troncs"].objects
    assert len(observed_trees) == len(crowns) == low_poly["Couronnes interprétées"]
    for i, record in enumerate(crowns,1):
        obj = observed_trees[f"Couronne LP {i:03d}"]
        assert abs(obj.location.x-record["x_m"])<.0001 and abs(obj.location.y-record["y_m"])<.0001
        assert abs(max(v.co.z for v in obj.data.vertices)-record["hauteur_m"])<.0001
        assert len(obj.data.polygons)<=65
    assert bpy.data.scenes["Saloon | Façade low poly"].unit_settings.system=="METRIC"
    print(f"CONFIRMED : {len(miniature.polygons)} triangles de sol, {len(objects)} bâtiments, "
          f"{len(observed_trees)} couronnes, deux sols en sable et scène Saloon low poly.")

if real_render:
    assert real_render["CRS"] == low_poly["CRS"] == "EPSG:32620"
    assert list(real_render["Origine Est Nord"]) == list(low_poly["Origine Est Nord"])
    assert real_render.unit_settings.scale_length == 1
    counts = {
        "Réel · 01 Sol et orthophoto IGN": 1,
        "Réel · 02 Bâtiments et toits": 78,
        "Réel · 03 Carrière et rond en sable": 2,
        "Réel · 05 Couronnes et troncs": 545,
    }
    for collection, count in counts.items():
        assert len(real_render.collection.children[collection].objects) == count
    compared = 0
    for obj in real_render.objects:
        if "Source géométrique" not in obj:
            continue
        old = low_poly.objects[obj["Source géométrique"]]
        # La scène source peut être inactive au chargement. Les deux objets sont racine.
        assert obj.parent is None and old.parent is None
        assert obj.rotation_mode == old.rotation_mode
        assert obj.location == old.location and obj.scale == old.scale
        assert obj.rotation_euler == old.rotation_euler
        assert len(obj.data.vertices) == len(old.data.vertices)
        assert len(obj.data.polygons) == len(old.data.polygons)
        left = np.empty(len(obj.data.vertices)*3,dtype=np.float32)
        right = np.empty_like(left)
        obj.data.vertices.foreach_get("co",left)
        old.data.vertices.foreach_get("co",right)
        assert np.array_equal(left,right)
        compared += 1
    assert compared > 620
    for name in ("Terrain BD ORTHO","Sable · albédo photographique et grain",
                 "Toitures · couverture photographique"):
        mat = bpy.data.materials["Réel · "+name]
        assert any(node.type=="TEX_IMAGE" and node.image==image for node in mat.node_tree.nodes)
        assert any(node.type=="BUMP" for node in mat.node_tree.nodes)
    loaded_calage = json.loads((root/"REFERENCE_IGN"/"Calage.json").read_text(encoding="utf-8"))
    east,north = loaded_calage["origine_est_nord"]
    xmin,ymin,xmax,ymax = loaded_calage["bbox"]
    for key in ("Réel · 01 Sol et orthophoto IGN","Réel · 02 Bâtiments et toits",
                "Réel · 03 Carrière et rond en sable","Réel · 05 Couronnes et troncs"):
        for obj in real_render.collection.children[key].objects:
            layer = obj.data.uv_layers["Orthophoto · EPSG 32620"]
            n = len(obj.data.loops)
            for index in (0,n//2,n-1):
                local = obj.data.vertices[obj.data.loops[index].vertex_index].co
                position = obj.matrix_world @ local
                u,v = layer.data[index].uv
                assert abs(u-(position.x+east-xmin)/(xmax-xmin)) < .00001
                assert abs(v-(position.y+north-ymin)/(ymax-ymin)) < .00001
    assert real_render.render.engine == "CYCLES" and real_render.cycles.device == "CPU"
    assert real_render.render.threads_mode == "FIXED" and real_render.render.threads == 2
    assert bpy.data.scenes["Saloon | Façade d’après photo"].camera
    print(f"CONFIRMED : {compared} maillages identiques à la variante low poly, "
          "UV IGN contrôlés et matériaux de sol, sable et toitures en place.")

bpy.context.window.scene = scene

stage = scene.objects["Scène"]
old_stage = stage.location.copy()
old_plate = plate.matrix_world.copy()
old_terrain = scene.objects["Support plat · 120 × 90 m de travail"].matrix_world.copy()
stage.location.x += 3
bpy.context.view_layer.update()
assert stage.location.x == old_stage.x + 3
assert plate.matrix_world == old_plate
assert scene.objects["Support plat · 120 × 90 m de travail"].matrix_world == old_terrain
stage.location = old_stage

walk = scene.objects["Visite au sol | 1,65 m"]
assert len(scene.timeline_markers) == 5
assert scene.frame_end == 480
obstacles = [
    obj for obj in scene.objects
    if obj.type == "MESH" and obj.dimensions.z >= .6
]
for frame in range(1, 481):
    scene.frame_set(frame)
    eye = walk.location
    assert abs(eye.z - 1.65) < .001
    for obj in obstacles:
        local = obj.matrix_world.inverted() @ eye
        assert not all(abs(local[i]) <= obj.dimensions[i]/2 for i in range(3)), (frame, obj.name)

if "--sans-rendu" not in sys.argv:
    geo.render.resolution_percentage = 75
    geo.render.filepath = str(root / "Vue_reference_IGN_V0.png")
    bpy.ops.render.render(write_still=True, scene=geo.name)
print("CONFIRMED : ouverture, scènes métriques, images de référence incorporées, "
      "contours verrouillés, déplacement isolé et 480 positions caméra sans intersection "
      "avec les volumes testés. Aucun changement de la V0 enregistré par la vérification.")
