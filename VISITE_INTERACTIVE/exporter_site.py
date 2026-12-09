"""Exporte la scène géoréférencée du site en GLB pour la visite locale."""

import hashlib
import json
import struct
import sys
from pathlib import Path
from tempfile import TemporaryDirectory

import bpy
import numpy as np


ROOT = Path(__file__).resolve().parent
UV = "Orthophoto · EPSG 32620"
CROWN_COLOR = "Teinte du couvert arboré"
GROUPS = {
    "Terrain": "Réel · 01 Sol et orthophoto IGN",
    "Batiments": "Réel · 02 Bâtiments et toits",
    "Sable": "Réel · 03 Carrière et rond en sable",
    "Routes": "Réel · 04 Chemins et clôtures",
    "Clotures": "Réel · 04 Chemins et clôtures",
    "Arbres": "Réel · 05 Couronnes et troncs",
}
ORTHOPHOTO_MATERIALS = {
    "Réel · Terrain BD ORTHO",
    "Réel · Sable · albédo photographique et grain",
    "Réel · Toitures · couverture photographique",
    "Réel · Chemins · texture de la prise de vue",
}


def simple_materials(photo):
    mats = {}
    for source in tuple(bpy.data.materials):
        if not source.name.startswith("Réel · "):
            continue
        mat = bpy.data.materials.new(source.name.removeprefix("Réel · "))
        mat.use_nodes = True
        mat.diffuse_color = source.diffuse_color
        nodes = mat.node_tree.nodes
        shader = nodes.get("Principled BSDF")
        shader.inputs["Base Color"].default_value = mat.diffuse_color
        shader.inputs["Roughness"].default_value = .88
        if source.name in ORTHOPHOTO_MATERIALS:
            texture = nodes.new("ShaderNodeTexImage")
            texture.image = photo
            texture.extension = "EXTEND"
            mat.node_tree.links.new(texture.outputs["Color"], shader.inputs["Base Color"])
        elif "Feuillage lissé" in source.name:
            shader.inputs["Base Color"].default_value = (1, 1, 1, 1)
            colors = nodes.new("ShaderNodeVertexColor")
            colors.layer_name = CROWN_COLOR
            mat.node_tree.links.new(colors.outputs["Color"], shader.inputs["Base Color"])
        mats[source.name] = mat
    return mats


def clone_mesh(original, target, mats, group):
    if original.type != "MESH" or original.modifiers:
        raise ValueError(f"Maillage direct attendu pour {original.name}.")
    data = original.data.copy()
    data.transform(original.matrix_world)
    if any(mat.name in ORTHOPHOTO_MATERIALS for mat in data.materials):
        if UV not in data.uv_layers:
            raise ValueError(f"UV orthophoto manquante sur {original.name}.")
        for layer in list(data.uv_layers):
            if layer.name != UV:
                data.uv_layers.remove(layer)
        data.uv_layers[UV].active_render = True
    else:
        for layer in list(data.uv_layers):
            data.uv_layers.remove(layer)
    if group == "Arbres":
        attr = data.color_attributes.new(name=CROWN_COLOR, type="FLOAT_COLOR", domain="POINT")
        tint = np.tile(np.array(original.color, dtype=np.float32), len(data.vertices))
        attr.data.foreach_set("color", tint)
    for index, old_mat in enumerate(data.materials):
        data.materials[index] = mats[old_mat.name]
    copy = bpy.data.objects.new("Export · " + original.name, data)
    target.collection.objects.link(copy)
    return copy


def assemble(source, target, mats):
    reference = {}
    for name, collection in GROUPS.items():
        objects = source.collection.children[collection].objects
        if name in {"Routes", "Clotures"}:
            objects = [obj for obj in objects if
                       (obj.data.materials[0].name in ORTHOPHOTO_MATERIALS) == (name == "Routes")]
        copies = [clone_mesh(obj, target, mats, name) for obj in objects]
        for obj in copies:
            obj.select_set(True)
        bpy.context.view_layer.objects.active = copies[0]
        if len(copies) > 1:
            bpy.ops.object.join()
        joined = bpy.context.view_layer.objects.active
        joined.name = name
        joined.data.name = name + " · géométrie"
        joined.select_set(False)
        xyz = np.empty(len(joined.data.vertices) * 3, dtype=np.float32)
        joined.data.vertices.foreach_get("co", xyz)
        xyz = xyz.reshape(-1, 3)[:, [0, 2, 1]]
        xyz[:, 2] *= -1
        reference[name] = {
            "sources": len(objects),
            "min": xyz.min(axis=0).tolist(),
            "max": xyz.max(axis=0).tolist(),
        }
    return reference


def validate(path, reference, photo_sha):
    raw = path.read_bytes()
    magic, version, byte_length = struct.unpack_from("<4sII", raw)
    assert (magic, version, byte_length) == (b"glTF", 2, len(raw))
    length, kind = struct.unpack_from("<I4s", raw, 12)
    assert kind == b"JSON"
    gltf = json.loads(raw[20:20 + length])
    start = 20 + length
    length, kind = struct.unpack_from("<I4s", raw, start)
    assert kind == b"BIN\0" and start + 8 + length == len(raw)
    payload = memoryview(raw)[start + 8:]
    assert len(raw) < 14_000_000 and len(gltf["buffers"]) == 1
    assert not gltf["buffers"][0].get("uri")
    assert not gltf.get("extensionsRequired") and not gltf.get("extensionsUsed")
    assert not gltf.get("cameras") and not gltf.get("animations")
    assert len(gltf["images"]) == 1
    image = gltf["images"][0]
    image_view = gltf["bufferViews"][image["bufferView"]]
    offset = image_view.get("byteOffset", 0)
    embedded_photo = payload[offset:offset + image_view["byteLength"]]
    assert image["mimeType"] == "image/jpeg"
    assert hashlib.sha256(embedded_photo).hexdigest() == photo_sha

    def array(accessor, dimensions, dtype):
        reader = gltf["accessors"][accessor]
        view = gltf["bufferViews"][reader["bufferView"]]
        offset = view.get("byteOffset", 0) + reader.get("byteOffset", 0)
        size = np.dtype(dtype).itemsize
        stride = view.get("byteStride", dimensions * size)
        return np.ndarray((reader["count"], dimensions), dtype=dtype,
                          buffer=payload, offset=offset, strides=(stride, size))

    nodes = gltf["nodes"]
    assert set(reference) == {node["name"] for node in nodes}
    assert sorted(gltf["scenes"][gltf["scene"]]["nodes"]) == list(range(len(nodes)))
    print(f"GLB 2.0 · {len(raw)} octets · 1 orthophoto JPEG identique aux octets source")
    total = 0
    for node in nodes:
        name = node["name"]
        assert not any(key in node for key in ("matrix", "scale", "rotation", "translation"))
        positions = []
        triangles = 0
        textures = 0
        colors = 0
        for primitive in gltf["meshes"][node["mesh"]]["primitives"]:
            attributes = primitive["attributes"]
            assert primitive.get("mode", 4) == 4
            p = array(attributes["POSITION"], 3, "<f4")
            assert np.isfinite(p).all()
            positions.append(p)
            index_type = gltf["accessors"][primitive["indices"]]["componentType"]
            indices = array(primitive["indices"], 1, {5123: "<u2", 5125: "<u4"}[index_type])
            assert indices.size % 3 == 0 and indices.max() < len(p)
            triangles += indices.size // 3
            material = gltf["materials"][primitive["material"]]["pbrMetallicRoughness"]
            if "baseColorTexture" in material:
                uv = array(attributes["TEXCOORD_0"], 2, "<f4")
                np.testing.assert_allclose(uv[:, 0], (p[:, 0] + 230.) / 460., atol=2e-6)
                np.testing.assert_allclose(uv[:, 1], (p[:, 2] + 285.) / 570., atol=2e-6)
                textures += 1
            colors += "COLOR_0" in attributes
        points = np.concatenate(positions)
        for field, measured in (("min", points.min(axis=0)), ("max", points.max(axis=0))):
            np.testing.assert_allclose(measured, reference[name][field], atol=1e-4)
        assert bool(textures) == (name in {"Terrain", "Batiments", "Sable", "Routes"})
        assert bool(colors) == (name == "Arbres")
        total += triangles
        bounds = [np.round(value, 3).tolist() for value in (points.min(axis=0), points.max(axis=0))]
        print(f"{name} · {reference[name]['sources']} objets source · {triangles} triangles · {bounds}")
    print(f"Total : {total} triangles · {len(gltf['materials'])} matériaux · aucune extension requise")


def main(output):
    assert bpy.app.background and bpy.data.filepath
    if output.exists():
        raise FileExistsError(output)
    source = bpy.data.scenes["Site existant | Rendu réel"]
    assert source["CRS"] == "EPSG:32620"
    assert list(source["Origine Est Nord"]) == [684270, 1800740]
    photo = bpy.data.images["Orthophoto_IGN.jpg"]
    assert photo.packed_file and list(photo.size) == [1840, 2280]
    photo_sha = hashlib.sha256(photo.packed_file.data).hexdigest()
    target = bpy.data.scenes.new("Village équestre de Saint-François")
    bpy.context.window.scene = target
    reference = assemble(source, target, simple_materials(photo))
    output.parent.mkdir(parents=True, exist_ok=True)
    with TemporaryDirectory(dir=output.parent) as temp:
        staged = Path(temp) / "site.glb"
        bpy.ops.export_scene.gltf(
            filepath=str(staged), export_format="GLB",
            use_active_scene=True, export_yup=True,
            export_cameras=False, export_lights=False, export_animations=False,
            export_vertex_color="MATERIAL", export_all_vertex_colors=False,
            export_image_format="AUTO",
            export_copyright="Orthophoto et données géographiques © IGN · Licence Ouverte 2.0",
        )
        validate(staged, reference, photo_sha)
        staged.rename(output)


if __name__ == "__main__":
    args = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
    main(Path(args[0]).resolve() if args else ROOT / "assets/site.glb")
