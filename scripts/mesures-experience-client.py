"""Relevés reproductibles de laboratoire pour les pages publiques."""

import argparse
from io import BytesIO
import json
import os
from pathlib import Path
import runpy
import shutil
import statistics
import subprocess
from tempfile import TemporaryDirectory
import time
from zipfile import ZipFile


ROOT = Path(__file__).resolve().parents[1]
PAGES = {
    "accueil": "/",
    "activites": "/client-vitrine.html",
    "activite": "/client-vitrine.html?activite=chimen",
    "famille": "/client-reservation.html?produit=chimen",
    "groupe": "/admin-guichet-groupes.html?profil=organisateur&produit=lekol",
}
OBSERVE = """(() => {
    window.clientMetrics = {lcp: null, cls: 0};
    new PerformanceObserver(list => {
        const last = list.getEntries().at(-1);
        window.clientMetrics.lcp = last.startTime;
    }).observe({type:'largest-contentful-paint', buffered:true});
    new PerformanceObserver(list => {
        for (const entry of list.getEntries()) {
            if (!entry.hadRecentInput) window.clientMetrics.cls += entry.value;
        }
    }).observe({type:'layout-shift', buffered:true});
})()"""
READ = r"""(() => {
    const navigation = performance.getEntriesByType('navigation')[0];
    const entries = performance.getEntriesByType('resource').filter(entry => new URL(entry.name).origin === location.origin);
    const size = pattern => entries.filter(entry => pattern.test(new URL(entry.name).pathname))
        .reduce((sum, entry) => sum + entry.encodedBodySize, 0);
    return {
        fcp_ms: performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? null,
        reponse_ms: navigation.responseStart - navigation.requestStart,
        scripts_ms: entries.filter(e => e.initiatorType === 'script').reduce((n,e) => n + e.duration, 0),
        lcp_ms: window.clientMetrics.lcp,
        cls: window.clientMetrics.cls,
        requetes: entries.length + 1,
        total_octets: navigation.encodedBodySize + entries.reduce((sum, entry) => sum + entry.encodedBodySize, 0),
        images_octets: size(/\.(webp|svg|jpe?g|png)$/),
        css_octets: size(/\.css$/),
        js_octets: size(/\.js$/)
    };
})()"""


def prepare(project, revision):
    if revision:
        archive = subprocess.check_output(["git", "archive", "--format=zip", revision], cwd=ROOT)
        with ZipFile(BytesIO(archive)) as files:
            files.extractall(project)
    else:
        for name in ("app", "public", "prototype", "migrations"):
            shutil.copytree(ROOT / name, project / name)
    (project / ".local").mkdir(exist_ok=True)


def record(browser, path):
    last_origin = browser.js("performance.timeOrigin")
    target = browser.base + path.lstrip("/")
    browser.call("Network.clearBrowserCache")
    browser.call("Page.navigate", {"url": target})
    browser.until(f"location.href==={json.dumps(target)} && performance.timeOrigin>{last_origin}"
                  " && document.readyState==='complete' && !!document.querySelector('main') && !!window.clientMetrics")
    browser.js("document.fonts.ready.then(()=>true)", True)
    browser.until("!!performance.getEntriesByName('first-contentful-paint')[0] && window.clientMetrics.lcp !== null")
    # Laisse arriver les derniers événements d’observation après le chargement.
    time.sleep(0.35)
    return browser.js(READ)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--revision", help="Mesure une copie Git, sinon le dossier actuel.")
    parser.add_argument("--rapport", type=Path, required=True)
    parser.add_argument("--titres", type=Path, help="Bundle front-titres.js à inclure dans la copie mesurée.")
    parser.add_argument("--essais", type=int, default=3, choices=range(2, 8))
    parser.add_argument("--pages", nargs="+", choices=PAGES, default=("accueil", "activite", "famille", "groupe"))
    args = parser.parse_args()
    helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
    quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
    php = ["C:/wamp64/bin/php/php8.4.28/php.exe", "-n"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    local = ROOT / ".local"
    local.mkdir(exist_ok=True)
    profile = (local / f"chromium-mesures-client-{os.getpid()}").resolve()
    results = {}
    with TemporaryDirectory(prefix="karukera-mesures-") as folder:
        project = Path(folder)
        prepare(project, args.revision)
        if args.titres:
            target = project / ".local/aurum"
            target.mkdir()
            shutil.copyfile(args.titres, target / "front-titres.js")
        with helpers["serve"](project, php, env) as base, subprocess.Popen([
            os.environ["CHROME_EXECUTABLE"], "--headless", "--disable-gpu",
            "--remote-debugging-port=0", f"--user-data-dir={profile}", "about:blank",
        ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as chrome:
            try:
                marker = profile / "DevToolsActivePort"
                for _ in range(100):
                    if marker.is_file():
                        break
                    time.sleep(0.1)
                port = marker.read_text().splitlines()[0]
                browser = quality["Browser"](f"http://127.0.0.1:{port}", base + "/")
                try:
                    version = browser.call("Browser.getVersion")["product"]
                    browser.call("Emulation.setDeviceMetricsOverride",
                                 dict(width=390, height=844, deviceScaleFactor=1, mobile=True))
                    browser.call("Emulation.setCPUThrottlingRate", {"rate": 4})
                    browser.call("Network.enable")
                    browser.call("Network.setCacheDisabled", {"cacheDisabled": True})
                    browser.call("Network.emulateNetworkConditions", dict(
                        offline=False, latency=40, downloadThroughput=200000, uploadThroughput=93750))
                    browser.call("Page.addScriptToEvaluateOnNewDocument", {"source": OBSERVE})
                    for label in args.pages:
                        path = PAGES[label]
                        values = [record(browser, path) for _ in range(args.essais)]
                        results[label] = {"url": path, "essais": values,
                                          "mediane": {key: round(statistics.median(row[key] for row in values), 3)
                                                      for key in values[0]}}
                finally:
                    browser.ws.close()
            finally:
                chrome.terminate()
    report = {"revision": args.revision or "dossier de travail", "navigateur": version,
              "profil": "390 × 844, DPR 1, processeur ×4, 40 ms, 1,6 Mbit/s / 750 kbit/s, cache froid",
              "pages": results}
    args.rapport.write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps({key: value["mediane"] for key, value in results.items()}, ensure_ascii=False))


if __name__ == "__main__":
    main()
