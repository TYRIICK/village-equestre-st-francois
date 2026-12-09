"""Extrait le relief IGN en EPSG:32620 et le convertit pour Blender."""

import argparse
import hashlib
import io
import json
import math
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import urlencode
from urllib.request import urlopen

from PIL import Image


ROOT = Path(__file__).resolve().parent / "REFERENCE_IGN"
SOURCE = "https://data.geopf.fr/wms-r/wms"
parser = argparse.ArgumentParser(description=__doc__)
kind = parser.add_mutually_exclusive_group()
kind.add_argument("--surface", action="store_true", help="Extraire le MNS corrélé IGN.")
kind.add_argument("--lidar", choices=("mnt", "mns", "mnh"), help="Sélectionner un produit LiDAR HD.")
options = parser.parse_args()
if options.lidar:
    product = options.lidar.upper()
    layer = f"IGNF_LIDAR-HD_{product}_ELEVATION.ELEVATIONGRIDCOVERAGE.WGS84G"
    stem = {"MNT": "Altimetrie", "MNS": "Surface", "MNH": "Hauteur"}[product]
    source_name = f"IGN_LiDAR_HD_{product}_WMS_1m.tif"
    grid_name = f"{stem}_IGN_LiDAR_HD.json"
    notice = f"https://www.data.gouv.fr/datasets/{options.lidar}-lidar-hd"
    note = f"{product} LiDAR HD reprojeté par le WMS. Centres des pixels de 1 m."
elif options.surface:
    layer = "ELEVATION.ELEVATIONGRIDCOVERAGE.HIGHRES.MNS"
    source_name, grid_name = "MNS_IGN_WMS_1m.tif", "Surface_IGN_Detail.json"
    notice = "https://geoservices.ign.fr/modeles-numeriques-de-surfaces-correles"
    note = "Sursol, centres des pixels WMS de 1 m. Produit et date à vérifier par emplacement."
else:
    layer = "RGEALTI-MNT_PYR-ZIP_GLP_WGS84UTM20_WMS"
    source_name, grid_name = "RGE_ALTI_Guadeloupe_WMS_1m.tif", "Altimetrie_IGN_Detail.json"
    notice = "https://www.data.gouv.fr/datasets/rge-alti-r"
    note = "Centres des pixels WMS de 1 m. La précision dépend du MNT source."
STEP = 1
calage = json.loads((ROOT / "Calage.json").read_text(encoding="utf-8"))
east, north = calage["origine_est_nord"]
x_min, y_min, x_max, y_max = calage["bbox"]
assert calage["crs"] == "EPSG:32620"

# La demi-cellule ajoute les quatre bords de la maquette aux centres des pixels.
bbox = [x_min - 0.5, y_min - 0.5, x_max + 0.5, y_max + 0.5]
width, height = x_max - x_min + 1, y_max - y_min + 1
url = SOURCE + "?" + urlencode({
    "SERVICE": "WMS",
    "VERSION": "1.3.0",
    "REQUEST": "GetMap",
    "LAYERS": layer,
    "STYLES": "",
    "CRS": calage["crs"],
    "BBOX": ",".join(str(edge) for edge in bbox),
    "WIDTH": width,
    "HEIGHT": height,
    "FORMAT": "image/geotiff",
})
with urlopen(url, timeout=30) as response:
    if response.headers.get_content_type() != "image/geotiff":
        raise ValueError(f"Le WMS a répondu {response.headers.get_content_type()}.")
    raw = response.read()

with Image.open(io.BytesIO(raw)) as raster:
    assert raster.format == "TIFF" and raster.mode == "F"
    assert raster.size == (width, height)
    assert raster.tag_v2[33550] == (1.0, 1.0, 0.0)
    assert raster.tag_v2[33922] == (0.0, 0.0, 0.0, bbox[0], bbox[3], 0.0)
    samples = list(raster.transpose(Image.Transpose.FLIP_TOP_BOTTOM).get_flattened_data())

assert len(samples) == width * height
low, high = (-1, 100) if options.lidar == "mnh" else (25, 100)
assert all(math.isfinite(z) and low < z < high for z in samples)
samples = [round(z, 2) for z in samples]

source_path = ROOT / source_name
grid_path = ROOT / grid_name
if source_path.exists() or grid_path.exists():
    raise FileExistsError("Un extrait IGN détaillé de ce type existe déjà.")
source_path.write_bytes(raw)
grid_path.write_text(json.dumps({
    "crs": calage["crs"],
    "origine_est_nord": [east, north],
    "pas_m": STEP,
    "x_m": list(range(x_min - east, x_max - east + 1)),
    "y_m": list(range(y_min - north, y_max - north + 1)),
    "z_m": samples,
    "source": url,
    "ressource": layer,
    "source_locale": source_path.name,
    "sha256_source": hashlib.sha256(raw).hexdigest(),
    "licence": "Licence Ouverte / Open Licence 2.0",
    "notice": notice,
    "extrait_utc": datetime.now(timezone.utc).isoformat(timespec="seconds"),
    "note": note,
}, ensure_ascii=False, separators=(",", ":")) + "\n", encoding="utf-8")
print(f"{width} × {height}, {len(samples)} altitudes de {min(samples):.2f} à {max(samples):.2f} m.")
