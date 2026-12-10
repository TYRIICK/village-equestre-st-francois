"""Vérifie les ressources incorporées dans les deux HTML de l’étude AURUM."""

import argparse
import base64
from collections import Counter
import hashlib
import json
from pathlib import Path
import re
import struct

GLB = "3fdc9f456d87ee16aca1ef319765c9e59b8a4997351b9d46e3d3288c06fee150"
ORTHO = "4171f8690f2c3a8708638b5d72fe8ec64b4d9e4e3792c948816af8c564349a82"
PUBLIC_FIELDS = {
    "crs", "origin", "parcel", "poolParcel", "grid", "landmarks", "buildings", "facilities",
    "parcelAreas", "terrainPaths", "structurePatches", "terrainStep", "crowns", "sand",
}


def script(document, selector):
    match = re.search(r"<script " + selector + r"[^>]*>(.*?)</script>", document, re.S)
    assert match, selector
    return match.group(1).strip()


def check_render(directory, private):
    name = "visite.html" if private else "visite-public.html"
    document = (directory / name).read_text(encoding="utf-8")
    assert document.rstrip().endswith("</html>") and not re.search(r"%%[A-Z_]+%%", document)
    markers = set(re.findall(r"{{KARUKERA_([A-Z_]+)}}", document))
    expected = {"NONCE", "RETURN", "SCOPE"} if private else {"NONCE", "RETURN", "RETURN_LABEL"}
    assert expected <= markers, (name, markers)
    model = base64.b64decode(script(document, 'id="site-geometry"'), validate=True)
    assert hashlib.sha256(model).hexdigest() == GLB
    magic, version, length, json_length, json_type = struct.unpack_from("<4sIIII", model)
    assert (magic, version, length, json_type) == (b"glTF", 2, len(model), 0x4E4F534A)
    gltf = json.loads(model[20:20 + json_length])
    assert len(gltf["images"]) == 1 and len(gltf["buffers"]) == 1 and "uri" not in gltf["buffers"][0]
    image = gltf["images"][0]
    assert image["mimeType"] == "image/jpeg" and "uri" not in image
    view = gltf["bufferViews"][image["bufferView"]]
    assert view["buffer"] == 0
    start = 28 + json_length + view.get("byteOffset", 0)
    photo = model[start:start + view["byteLength"]]
    assert hashlib.sha256(photo).hexdigest() == ORTHO
    map_photo = script(document, 'id="map-photo"')
    assert map_photo.startswith("data:image/jpeg;base64,")
    assert base64.b64decode(map_photo.split(",", 1)[1], validate=True) == photo

    resources = re.findall(r"data:([a-z0-9/+.-]+);base64,([A-Za-z0-9+/=]+)", document)
    assert Counter(mime for mime, data in resources) == {"image/jpeg": 5 if private else 4, "font/woff2": 3}
    for mime, data in resources:
        payload = base64.b64decode(data, validate=True)
        assert payload.startswith(b"wOF2" if mime == "font/woff2" else bytes.fromhex("ffd8ff"))
    survey = json.loads(script(document, 'id="site-data"'))
    assert set(survey) == PUBLIC_FIELDS and survey["crs"] == "EPSG:32620"
    assert len(survey["grid"]["height"]) == len(survey["grid"]["north"]) * len(survey["grid"]["x"])
    bundle = script(document, 'nonce="{{KARUKERA_NONCE}}"')
    internal = ("localStorage", "village-equestre.suivi", "feature-followup-notes", "rassemblement")
    for text in internal:
        assert (text in bundle) == private, (name, text)
    print(f"{name} · GLB, photo, grille, {len(resources)} ressources, marqueurs et périmètre validés")


if __name__ == "__main__":
    args = argparse.ArgumentParser(description=__doc__)
    args.add_argument("rendus", type=Path)
    directory = args.parse_args().rendus
    for private in (False, True):
        check_render(directory, private)
    assert "ScrollTrigger" in (directory / "front-titres.js").read_text(encoding="utf-8")
