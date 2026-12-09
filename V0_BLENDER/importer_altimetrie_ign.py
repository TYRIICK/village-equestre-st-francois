"""Échantillonne le MNT IGN dans l'emprise de l'orthophoto."""
import json
import math
import time
from pathlib import Path
from urllib.parse import urlencode
from urllib.request import urlopen

from pyproj import Transformer


ROOT = Path(__file__).resolve().parent / "REFERENCE_IGN"
DATA = json.loads((ROOT / "Calage.json").read_text(encoding="utf-8"))
URL = "https://data.geopf.fr/altimetrie/1.0/calcul/alti/rest/elevation.json"
RESOURCE = "ign_rge_alti_wld"
STEP = 10
east, north = DATA["origine_est_nord"]
xsize, ysize = DATA["largeur_m"], DATA["hauteur_m"]
xs = [i - xsize / 2 for i in range(0, xsize + 1, STEP)]
ys = [i - ysize / 2 for i in range(0, ysize + 1, STEP)]
project = Transformer.from_crs(DATA["crs"], "EPSG:4326", always_xy=True)
coordinates = [project.transform(east + x, north + y) for y in ys for x in xs]
elevations = []
batch_size = 100
for offset in range(0, len(coordinates), batch_size):
    points = coordinates[offset:offset+batch_size]
    query = urlencode({
        "lon": "|".join(f"{lon:.8f}" for lon, _ in points),
        "lat": "|".join(f"{lat:.8f}" for _, lat in points),
        "resource": RESOURCE, "delimiter": "|", "measures": "false", "zonly": "false",
    })
    with urlopen(f"{URL}?{query}", timeout=30) as response:
        batch = json.load(response)["elevations"]
    assert len(batch) == len(points)
    for (lon, lat), value in zip(points, batch):
        assert abs(value["lon"] - lon) < 1e-6 and abs(value["lat"] - lat) < 1e-6
        z = value["z"]
        assert math.isfinite(z) and z > -9999
        elevations.append(z)
    time.sleep(.24)
assert min(elevations) < max(elevations)
target = ROOT / "Altimetrie_IGN_10m.json"
target.write_text(json.dumps({
    "crs": DATA["crs"], "origine_est_nord": [east, north], "pas_m": STEP,
    "x_m": xs, "y_m": ys, "z_m": elevations, "source": URL, "ressource": RESOURCE,
}, ensure_ascii=False), encoding="utf-8")
print(f"{len(elevations)} points IGN, pas {STEP} m, altitude {min(elevations)} à {max(elevations)} m.")
