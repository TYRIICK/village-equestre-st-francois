"""Reconstruit les titres et, sur demande, les rendus locaux de l’étude AURUM."""

import argparse
import hashlib
import os
from pathlib import Path
import shutil
import subprocess
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parents[1]
MODULE = Path("app/aurum/VISITE_INTERACTIVE")
ETUDE = "c7f7dd7df255c4d638f35acf51eff20f3fc7e24f"
IGN = "f57770ea14aaa5a7417432a0b9221e8654823ddd"
DONNEES_IGN = (
    "Orthophoto_IGN.jpg", "Calage.json", "Trace_equestre.json",
    "Batiments_BD_TOPO.geojson", "Couronnes_low_poly.json", "Hauteur_IGN_LiDAR_HD.json",
)
DONNEES_ETUDE = (
    "assets/site_detail.glb", "assets/relief_detail.json", "assets/saloon.jpg",
    "formesBatiments.data.json", "inventaireStructures.js", "lectureCarte.js",
    "structures3D.js", "reseauSite.js", "parcours.js",
)
VIGNETTES = ("visite-relief.webp", "visite-relief-600.webp")


def depot_pour(revision, depots):
    for depot in depots:
        if subprocess.run(["git", "-C", depot, "cat-file", "-e", revision + "^{commit}"],
                          capture_output=True).returncode == 0:
            return depot
    raise ValueError(f"Commit {revision} absent. Indiquer sa copie locale avec --depot-sources.")


def extraire(depot, revision, chemin, destination, fournie=False):
    ref = f"{revision}:{chemin}"
    oid = subprocess.check_output(["git", "-C", depot, "rev-parse", "--verify", ref], text=True).strip()
    data = destination.read_bytes() if fournie else subprocess.check_output(["git", "-C", depot, "cat-file", "blob", ref])
    empreinte = hashlib.sha1(b"blob " + str(len(data)).encode() + b"\0" + data).hexdigest()
    if empreinte != oid:
        raise ValueError(f"Empreinte inattendue pour {chemin}")
    if not fournie:
        destination.parent.mkdir(parents=True, exist_ok=True)
        destination.write_bytes(data)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--etude", action="store_true", help="Construire aussi les deux HTML géographiques locaux.")
    parser.add_argument("--depot-sources", action="append", type=Path, default=[], help="Dépôt Git local contenant une référence.")
    parser.add_argument("--npm", default=os.environ.get("npm_execpath") or shutil.which("npm"), help="npm, npm.cmd ou npm-cli.js.")
    parser.add_argument("--hors-ligne", action="store_true", help="Installer les paquets depuis le cache npm.")
    args = parser.parse_args()
    if not args.npm:
        parser.error("npm introuvable. Fournir --npm <chemin>.")
    node = shutil.which("node")
    if not node:
        parser.error("Node.js introuvable.")
    local = ROOT / ".local"
    local.mkdir(exist_ok=True)
    env = os.environ.copy()
    env.setdefault("NPM_CONFIG_CACHE", str(local / "aurum-cache-npm"))
    npm = [node, args.npm] if str(args.npm).endswith(".js") else [args.npm]
    with TemporaryDirectory(prefix="construction-aurum-", dir=local) as work:
        travail = Path(work)
        sources = travail / "moteur"
        shutil.copytree(ROOT / MODULE, sources, ignore=shutil.ignore_patterns("node_modules", "__pycache__", "*.glb"))
        subprocess.run([*npm, "ci", "--ignore-scripts", "--no-audit", "--no-fund",
                        *(["--offline"] if args.hors_ligne else [])], cwd=sources, env=env, check=True)
        env["VISITE_NODE_MODULES"] = str(sources / "node_modules")
        env["VISITE_SOURCE_DIR"] = str(sources)
        fichiers = ["front-titres.js"]
        if args.etude:
            depots = [*args.depot_sources, ROOT]
            depot_ign = depot_pour(IGN, depots)
            depot_etude = depot_pour(ETUDE, depots)
            ign_externe = env.get("VISITE_IGN_DIR")
            ign = Path(ign_externe).resolve() if ign_externe else local / "reference-ign"
            for nom in DONNEES_IGN:
                cible = ign / nom
                extraire(depot_ign, IGN, f"V0_BLENDER/REFERENCE_IGN/{nom}", cible, bool(ign_externe) or cible.exists())
            env["VISITE_IGN_DIR"] = str(ign)
            for nom in DONNEES_ETUDE:
                extraire(depot_etude, ETUDE, (MODULE / nom).as_posix(), sources / nom)
            for nom in VIGNETTES:
                extraire(depot_etude, ETUDE, f"prototype/assets/{nom}", travail / nom)
            fichiers += ["visite.html", "visite-public.html", *VIGNETTES]
        subprocess.run([node, sources / "build.mjs", travail / "visite.html",
                        *([] if args.etude else ["--titres-seuls"])], env=env, check=True)
        sortie = local / "aurum"
        sortie.mkdir(exist_ok=True)
        for nom in fichiers:
            os.replace(travail / nom, sortie / nom)
        print("Ressources reconstruites dans", sortie)


if __name__ == "__main__":
    try:
        main()
    except (OSError, ValueError, subprocess.CalledProcessError) as erreur:
        raise SystemExit(str(erreur))
