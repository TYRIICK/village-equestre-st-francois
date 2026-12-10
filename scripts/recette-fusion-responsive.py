"""Vérifie les largeurs publiques et conserve les preuves sur un projet local jetable."""
import argparse
import json
import os
from pathlib import Path
import runpy
import subprocess
from tempfile import TemporaryDirectory
import time


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--projet", type=Path, required=True, help="Copie isolée du projet.")
    parser.add_argument("--preuves", type=Path, required=True)
    parser.add_argument("--navigateur", required=True)
    parser.add_argument("--php", default="C:/wamp64/bin/php/php8.4.28/php.exe")
    args = parser.parse_args()
    project = args.projet.resolve()
    output = args.preuves.resolve()
    output.mkdir(parents=True, exist_ok=True)
    helpers = runpy.run_path(str(project / "scripts/recette-montures.py"))
    quality = runpy.run_path(str(project / "prototype/controle_qualite.py"))
    pages = ["/", "/activites", "/la-rencontre", "/plan-et-acces", "/groupes",
             "/client-reservation.html?produit=chimen", "/client-vitrine.html?activite=lekol"]
    checks = []
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_AURUM_LOCAL_DEMO": "1"}
    with TemporaryDirectory(prefix="kh-visuel-") as profile, helpers["serve"](project, [args.php, "-n"], env) as base:
        process = subprocess.Popen([args.navigateur, "--headless", "--disable-gpu",
            "--no-first-run", "--remote-debugging-port=0", "--user-data-dir=" + profile, "about:blank"],
            stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            marker = Path(profile) / "DevToolsActivePort"
            for _ in range(150):
                if marker.is_file() or process.poll() is not None:
                    break
                time.sleep(.1)
            port = marker.read_text().splitlines()[0]
            browser = quality["Browser"]("http://127.0.0.1:" + port, base + "/")
            try:
                browser.call("Emulation.setEmulatedMedia", {"features":[{"name":"prefers-reduced-motion","value":"reduce"}]})
                for width, height in [(320,640),(390,844),(768,1024),(834,1112),(1024,768),(1440,960),(1920,1080)]:
                    browser.dims(width, height)
                    for idx, path in enumerate(pages):
                        url = base + path
                        browser.call("Page.navigate", {"url":url})
                        browser.until("location.href===" + json.dumps(url) + " && document.readyState==='complete' && !!document.querySelector('main h1')")
                        browser.js("document.fonts.ready.then(()=>true)", True)
                        layout = browser.js("""({
                            largeur:document.documentElement.scrollWidth,
                            titre:document.querySelector('main h1').innerText.trim(),
                            scripts:performance.getEntriesByType('resource').filter(x=>x.initiatorType==='script').map(x=>new URL(x.name).pathname),
                            sans_cadre_3d:!document.querySelector('iframe[src*=visite-aurum]')
                        })""")
                        ok = bool(layout["titre"]) and layout["largeur"] <= width + 1 and layout["sans_cadre_3d"]
                        checks.append({"route":path, "ok":ok, **layout, "fenetre":width})
                        if width in (390,1440) and idx in (0,1,3):
                            browser.shot(output, f"{width}-{('accueil','activites','rencontre','plan')[idx]}")
                report = {"version":browser.call("Browser.getVersion")["product"],
                          "controles":checks, "erreurs_navigateur":browser.errors}
                (output / "resultats.json").write_text(json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8")
                failures = [row for row in checks if not row["ok"]]
                print(f"{len(checks)-len(failures)}/{len(checks)} vues conformes, {len(browser.errors)} erreurs console.")
                if failures or browser.errors:
                    raise SystemExit(1)
            finally:
                try:
                    browser.call("Browser.close")
                finally:
                    browser.ws.close()
        finally:
            try:
                process.wait(timeout=5)
            except subprocess.TimeoutExpired:
                process.terminate()
                process.wait(timeout=10)


if __name__ == "__main__":
    main()
