"""Positionne des couronnes stylisées sur l'évidence LiDAR, BD TOPO et BD ORTHO."""

import argparse
import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage
from scipy.spatial import cKDTree


ROOT = Path(__file__).resolve().parent / "REFERENCE_IGN"
NAMES = (
    "Altimetrie_IGN_LiDAR_HD.json", "Hauteur_IGN_LiDAR_HD.json", "Calage.json",
    "Vegetation_BD_TOPO.geojson", "Batiments_BD_TOPO.geojson",
    "Voirie_BD_TOPO.geojson", "Trace_equestre.json", "Orthophoto_IGN.jpg",
)


def read(name):
    return json.loads((ROOT / name).read_text(encoding="utf-8-sig"))


def polygons(geometry):
    if geometry["type"] == "Polygon":
        return [geometry["coordinates"]]
    if geometry["type"] == "MultiPolygon":
        return geometry["coordinates"]
    raise ValueError(f"Géométrie polygonale attendue, reçu {geometry['type']}.")


def lines(geometry):
    if geometry["type"] == "LineString":
        return [geometry["coordinates"]]
    if geometry["type"] == "MultiLineString":
        return geometry["coordinates"]
    raise ValueError(f"Ligne attendue, reçu {geometry['type']}.")


def feature_collection(name):
    data = read(name)
    if not data["crs"]["properties"]["name"].endswith("32620"):
        raise ValueError(f"Projection inattendue dans {name}.")
    return data["features"]


def local_masks(height_grid, calage):
    xs, ys = height_grid["x_m"], height_grid["y_m"]
    east, north = height_grid["origine_est_nord"]
    shape = (len(ys), len(xs))

    def canvas():
        return Image.new("1", shape[::-1])

    def grid(points):
        return [(round(x - xs[0]), round(y - ys[0])) for x, y, *_ in points]

    def carto(points):
        return grid((x - east, y - north) for x, y, *_ in points)

    def polygon_mask(data):
        mask = np.zeros(shape, dtype=bool)
        for feature in data:
            for exterior, *holes in polygons(feature["geometry"]):
                image = canvas()
                draw = ImageDraw.Draw(image)
                draw.polygon(carto(exterior), fill=1)
                for hole in holes:
                    draw.polygon(carto(hole), fill=0)
                mask |= np.asarray(image)
        return mask

    woodland = polygon_mask(feature_collection("Vegetation_BD_TOPO.geojson"))
    buildings = polygon_mask(feature_collection("Batiments_BD_TOPO.geojson"))
    routes = canvas()
    road_draw = ImageDraw.Draw(routes)
    for feature in feature_collection("Voirie_BD_TOPO.geojson"):
        width = feature["properties"].get("largeur_de_chaussee") or 3.2
        for line in lines(feature["geometry"]):
            road_draw.line(carto(line), fill=1, width=max(3, round(width)))

    trace = read("Trace_equestre.json")
    assert trace["origine_est_nord"] == [east, north] and trace["crs"] == calage["crs"]
    origin_x, origin_y = trace["origine_pixel"]
    rate = trace["pixels_par_metre"]
    facilities = canvas()
    fac_draw = ImageDraw.Draw(facilities)
    for feature in trace["entites"]:
        points = grid(((x - origin_x) / rate, (origin_y - y) / rate)
                      for x, y in feature["points_px"])
        if feature["type"] == "line":
            width = max(3, round(feature.get("largeur_indicative_m", 3.2)))
            road_draw.line(points, fill=1, width=width)
        else:
            fac_draw.polygon(points, fill=1)

    def with_margin(mask, margin):
        return ndimage.distance_transform_edt(~mask) <= margin if mask.any() else mask

    exclusions = (
        with_margin(buildings, 1.5),
        with_margin(np.asarray(routes), 1.5),
        with_margin(np.asarray(facilities), 1.5),
    )
    return woodland, exclusions


def foliage_vote(height_grid, calage):
    with Image.open(ROOT / "Orthophoto_IGN.jpg") as source:
        image = np.asarray(source.convert("RGB"), dtype=np.float32) / 255.0
    west, south, east, north = calage["bbox"]
    origin_x, origin_y = height_grid["origine_est_nord"]
    xs = (np.array(height_grid["x_m"]) + origin_x - west) * image.shape[1] / (east - west) - 0.5
    ys = (north - origin_y - np.array(height_grid["y_m"])) * image.shape[0] / (north - south) - 0.5
    coords = np.meshgrid(ys, xs, indexing="ij")
    r, g, b = [ndimage.map_coordinates(image[:, :, ch], coords, order=1, mode="nearest")
               for ch in range(3)]
    excess = (2 * g - r - b) / np.maximum(r + g + b, 0.07)
    strong = (g >= r) & (g - b >= 0.026) & (excess >= 0.060)
    plausible = (g - r >= -0.036) & (g - b >= 0.009) & (excess >= 0.024)
    fraction = ndimage.uniform_filter(strong.astype(np.float32), size=5)
    return strong, plausible, fraction


def seed_crowns(mask, woodland, height, clearance):
    labels, _ = ndimage.label(mask, structure=np.ones((3, 3), dtype=bool))
    sizes = np.bincount(labels.ravel())
    mask &= sizes[labels] >= 5
    labels[~mask] = 0
    dense = (sizes[labels] >= 115) & mask
    dense &= woodland | (ndimage.uniform_filter(mask.astype(np.float32), size=13) >= 0.42)
    tip = ndimage.gaussian_filter(np.maximum(height, 0), sigma=1.1)
    score = tip + np.minimum(ndimage.distance_transform_edt(mask), 5.0) * 0.16
    score[~mask] = -1
    maxima = mask & (score >= ndimage.maximum_filter(score, size=5)) & (clearance >= 2.0)
    y_peak, x_peak = np.nonzero(maxima)
    order = np.argsort(-score[y_peak, x_peak], kind="stable")
    peaks = list(zip(y_peak[order], x_peak[order]))
    # Les petits îlots sont représentés par un sommet. Les massifs continus
    # sont ponctués de plusieurs volumes avec une densité volontairement réduite.
    for spacing in (8, 10, 12, 14):
        suppressed = np.zeros(mask.shape, dtype=bool)
        seeds = []
        seen_component = set()
        for y, x in peaks:
            if suppressed[y, x]:
                continue
            group = labels[y, x]
            if sizes[group] < 65 and group in seen_component:
                continue
            seeds.append((y, x))
            seen_component.add(group)
            distance = spacing if dense[y, x] else max(4.0, spacing * 0.52)
            margin = math.ceil(distance)
            y0, y1 = max(0, y - margin), min(mask.shape[0], y + margin + 1)
            x0, x1 = max(0, x - margin), min(mask.shape[1], x + margin + 1)
            iy, ix = np.ogrid[y0:y1, x0:x1]
            suppressed[y0:y1, x0:x1] |= (iy - y) ** 2 + (ix - x) ** 2 < distance ** 2
        if len(seeds) <= 600:
            break
    return seeds, labels, dense, spacing


def main(output):
    ground, height_grid, calage = [read(name) for name in NAMES[:3]]
    for key in ("origine_est_nord", "crs", "x_m", "y_m", "pas_m"):
        if ground[key] != height_grid[key]:
            raise ValueError(f"Les grilles MNT et MNH divergent sur {key}.")
    assert height_grid["pas_m"] == 1
    xs, ys = height_grid["x_m"], height_grid["y_m"]
    shape = (len(ys), len(xs))
    terrain = np.asarray(ground["z_m"]).reshape(shape)
    height = np.asarray(height_grid["z_m"]).reshape(shape)
    woodland, exclusions = local_masks(height_grid, calage)
    excluded = np.logical_or.reduce(exclusions)
    clearance = ndimage.distance_transform_edt(~excluded)
    strong, plausible, fraction = foliage_vote(height_grid, calage)
    convincing = strong | (plausible & (fraction >= 0.30))
    convincing |= woodland & (fraction >= 0.26)
    candidate = (height >= 2.35) & convincing & ~excluded
    seeds, labels, dense, spacing = seed_crowns(candidate, woodland, height, clearance)
    sites = np.array(seeds, dtype=int)
    support = np.argwhere(labels > 0)
    distance, owner = cKDTree(sites).query(support)
    comparable = (labels[tuple(support.T)] == labels[tuple(sites[owner].T)]) & (distance <= 12)
    owner, support = owner[comparable], support[comparable]
    footprint = np.bincount(owner, minlength=len(sites))
    by_seed = np.argsort(owner, kind="stable")
    groups = np.split(support[by_seed], np.cumsum(footprint)[:-1])
    output_crowns = []
    for i, ((y, x), pixels) in enumerate(zip(seeds, groups)):
        if footprint[i] < 4:
            continue
        crown_height = max(float(np.quantile(height[tuple(pixels.T)], 0.92)), float(height[y, x]))
        radius = min(math.sqrt(footprint[i] / math.pi), 6.5, clearance[y, x] - 0.60)
        if radius < 1.0:
            continue
        in_woodland = bool(woodland[y, x])
        output_crowns.append({
            "x_m": xs[x], "y_m": ys[y],
            "rayon_m": round(radius, 2), "hauteur_m": round(crown_height, 2),
            "z_sol_m": float(terrain[y, x]),
            "source": "MNH LiDAR HD + orthophoto" + (" + zone arborée BD TOPO" if in_woodland else ""),
            "masse_boisee": bool(dense[y, x]),
        })

    assert 150 <= len(output_crowns) <= 600, len(output_crowns)
    for tree in output_crowns:
        y, x = tree["y_m"] - ys[0], tree["x_m"] - xs[0]
        assert not excluded[y, x]
        assert tree["rayon_m"] + 0.59 < clearance[y, x]
    statistics = {
        "couronnes_total": len(output_crowns),
        "couronnes_massifs": sum(tree["masse_boisee"] for tree in output_crowns),
        "couronnes_zone_bdtopo": sum("BD TOPO" in tree["source"] for tree in output_crowns),
        "centres_sur_exclusion": 0,
        "hauteurs_min_max_m": [min(tree["hauteur_m"] for tree in output_crowns),
                                max(tree["hauteur_m"] for tree in output_crowns)],
        "rayons_min_max_m": [min(tree["rayon_m"] for tree in output_crowns),
                             max(tree["rayon_m"] for tree in output_crowns)],
        "pixels_canopes_retenus": int((labels > 0).sum()),
        "pas_espacement_massif_m": spacing,
        "pixels_masques_bati_voirie_equestre": [int(item.sum()) for item in exclusions],
    }
    data = {
        "crs": height_grid["crs"],
        "origine_est_nord": height_grid["origine_est_nord"],
        "hypotheses": [
            "Centres et rayons de représentation à partir du sursol LiDAR à 1 m et de l’orthophoto.",
            "Les massifs continus sont échantillonnés. Espèce, tronc et nombre réel d’arbres restent inconnus.",
            "Aires équestres, voirie et bâti masqués aux centres et aux rayons représentés.",
        ],
        "sources_sha256": {name: hashlib.sha256((ROOT / name).read_bytes()).hexdigest() for name in NAMES},
        "statistiques": statistics,
        "couronnes": sorted(output_crowns, key=lambda tree: (tree["y_m"], tree["x_m"])),
    }
    with output.open("x", encoding="utf-8") as file:
        json.dump(data, file, ensure_ascii=False, indent=2)
        file.write("\n")
    print(json.dumps(statistics, ensure_ascii=False))


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--out", type=Path, default=ROOT / "Couronnes_low_poly.json")
    main(parser.parse_args().out)
