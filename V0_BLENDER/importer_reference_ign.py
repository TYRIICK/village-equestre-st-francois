"""Reconstitue les couches IGN de référence, indépendamment du scénario."""
import io
import json
import math
from pathlib import Path
from urllib.parse import urlencode
from urllib.request import urlopen

from PIL import Image
from pyproj import Transformer


ROOT = Path(__file__).resolve().parent
OUT = ROOT / "REFERENCE_IGN"
OUT.mkdir(exist_ok=True)
CADASTRE = "https://apicarto.ign.fr/api/cadastre/parcelle"
WMS = "https://data.geopf.fr/wms-r/wms"
PROJECT = Transformer.from_crs("EPSG:4326", "EPSG:32620", always_xy=True)


def fetch(url, params):
    request = url + "?" + urlencode(params)
    with urlopen(request, timeout=30) as response:
        return request, response.read()


layers = []
for number in ("0459", "0460"):
    link, data = fetch(CADASTRE, {
        "code_insee": "97125", "section": "AI", "numero": number,
    })
    result = json.loads(data)
    assert len(result["features"]) == 1
    feature = result["features"][0]
    assert feature["properties"]["idu"] == "97125000AI" + number
    (OUT / f"AI{number}.geojson").write_bytes(data)
    geometry = feature["geometry"]
    assert geometry["type"] == "MultiPolygon"
    layers.append({
        "id": "AI " + str(int(number)),
        "url": link,
        "contenance_m2": feature["properties"]["contenance"],
        "rings": [
            [PROJECT.transform(lon, lat) for lon, lat in ring]
            for polygon in geometry["coordinates"] for ring in polygon
        ],
    })
points = [point for ring in layers[-1]["rings"] for point in ring]
east = round((max(x for x, _ in points) + min(x for x, _ in points)) / 20) * 10
north = round((max(y for _, y in points) + min(y for _, y in points)) / 20) * 10
width, height = 460, 570
bbox = [east-width//2, north-height//2, east+width//2, north+height//2]
url, jpeg = fetch(WMS, {
    "SERVICE": "WMS", "VERSION": "1.3.0", "REQUEST": "GetMap",
    "LAYERS": "HR.ORTHOIMAGERY.ORTHOPHOTOS", "STYLES": "",
    "CRS": "EPSG:32620", "BBOX": ",".join(map(str, bbox)),
    "WIDTH": width*4, "HEIGHT": height*4, "FORMAT": "image/jpeg",
})
picture = Image.open(io.BytesIO(jpeg))
assert picture.size == (width*4, height*4) and picture.format == "JPEG"
assert all(a != b for a, b in picture.convert("RGB").getextrema())
(OUT / "Orthophoto_IGN.jpg").write_bytes(jpeg)
for layer in layers:
    layer["rings"] = [
        [[round(x-east, 3), round(y-north, 3)] for x, y in ring]
        for ring in layer["rings"]
    ]
(OUT / "Calage.json").write_text(json.dumps({
    "crs": "EPSG:32620", "origine_est_nord": [east, north], "bbox": bbox,
    "largeur_m": width, "hauteur_m": height, "orthophoto": url,
    "couches": layers,
}, ensure_ascii=False, indent=2), encoding="utf-8")
print("IGN : orthophoto", picture.size, "origine", east, north, "contenance AI 460",
      layers[-1]["contenance_m2"])
