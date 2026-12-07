"""Capture les mêmes pages du Carnet du haras aux mêmes dimensions."""

import argparse
import base64
from io import BytesIO
import json
import os
from pathlib import Path
import runpy
import subprocess
from tempfile import TemporaryDirectory
import time


ROOT = Path(__file__).resolve().parents[1]
PAGES = {
    "accueil": "/",
    "activites": "/client-vitrine.html",
    "chimen": "/client-vitrine.html?activite=chimen",
}
SIZES = {"ordinateur": (1440, 1000), "telephone": (390, 844)}


def visit(browser, target):
    browser.call("Page.navigate", {"url": target})
    browser.until(f"location.href==={json.dumps(target)} && document.readyState==='complete'")
    browser.js("document.fonts.ready.then(()=>true)", True)
    browser.js("""Promise.all(Array.from(document.images)
        .filter(image => image.getBoundingClientRect().top < innerHeight)
        .map(image => image.decode().catch(() => undefined))).then(()=>true)""", True)


def capture(browser, directory, reference):
    for mode, (width, height) in SIZES.items():
        browser.call("Emulation.setDeviceMetricsOverride",
                     dict(width=width, height=height, deviceScaleFactor=1, mobile=mode == "telephone"))
        for name, path in PAGES.items():
            visit(browser, browser.base + path.lstrip("/"))
            assert browser.js("innerWidth") == width
            browser.shot(directory, f"{name}-{mode}")

        if reference:
            visit(browser, reference.resolve().as_uri())
            browser.shot(directory, f"reference-accueil-{mode}")
            browser.js("document.querySelector('#experiences').scrollIntoView({block:'start',behavior:'instant'})")
            browser.click("[data-activity='balad']")
            browser.until("document.querySelector('[data-activity=balad]').getAttribute('aria-pressed')==='true'")
            browser.js("document.querySelector('#activity-image').decode().catch(()=>undefined).then(()=>true)", True)
            browser.shot(directory, f"reference-exploration-{mode}")


def record_motion(browser, directory):
    from PIL import Image

    browser.dims(1100, 770)
    browser.call("Emulation.setEmulatedMedia", {"features": []})
    visit(browser, browser.base + PAGES["activites"].lstrip("/"))
    browser.js("document.querySelector('.carnet-explorer-layout').scrollIntoView({block:'start',behavior:'instant'})")
    frames, durations = [], []

    def frame(duration):
        shot = browser.call("Page.captureScreenshot", {"format": "jpeg", "quality": 78})
        with Image.open(BytesIO(base64.b64decode(shot["data"]))) as image:
            frames.append(image.resize((880, 616), Image.Resampling.LANCZOS))
        durations.append(duration)

    browser.until("document.querySelector('.carnet-preview-media').dataset.carnetImageState==='ready'")
    frame(750)
    for offer in ("balad", "lekol"):
        selector = f'[data-carnet-choice="{offer}"]'
        position = browser.js(f"""(() => {{
            const box = document.querySelector({json.dumps(selector)}).getBoundingClientRect();
            return [Math.round(box.left + box.width / 2), Math.round(box.top + box.height / 2)];
        }})()""")
        browser.point(*position)
        for _ in range(5):
            frame(80)
        browser.until(f"location.search.includes('apercu={offer}') && "
                      "document.querySelector('.carnet-preview-media').dataset.carnetImageState==='ready'")
        frame(850)
    frames[0].save(directory / "exploration.gif", save_all=True, append_images=frames[1:], duration=durations, loop=0)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--revision")
    parser.add_argument("--dossier", type=Path, required=True)
    parser.add_argument("--reference", type=Path)
    parser.add_argument("--demo", action="store_true", help="Enregistre aussi deux sélections en mouvement avec Pillow.")
    args = parser.parse_args()
    directory = args.dossier.resolve()
    directory.mkdir(parents=True, exist_ok=True)
    measure = runpy.run_path(str(ROOT / "scripts/mesures-experience-client.py"))
    fixture = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
    quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
    chrome_profile = directory.parent / f"chromium-carnet-{os.getpid()}"
    php = ["C:/wamp64/bin/php/php8.4.28/php.exe", "-n"]
    env = {**os.environ, "KARUKERA_ENV": "local"}

    with TemporaryDirectory(prefix="karukera-carnet-") as folder:
        project = Path(folder)
        measure["prepare"](project, args.revision)
        with fixture["serve"](project, php, env) as base, subprocess.Popen([
            os.environ["CHROME_EXECUTABLE"], "--headless", "--disable-gpu",
            "--remote-debugging-port=0", f"--user-data-dir={chrome_profile}", "about:blank",
        ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as chrome:
            try:
                marker = chrome_profile / "DevToolsActivePort"
                for _ in range(100):
                    if marker.is_file():
                        break
                    time.sleep(0.1)
                port = marker.read_text().splitlines()[0]
                browser = quality["Browser"](f"http://127.0.0.1:{port}", base + "/")
                try:
                    browser.call("Emulation.setEmulatedMedia", {
                        "features": [{"name": "prefers-reduced-motion", "value": "reduce"}],
                    })
                    capture(browser, directory, args.reference)
                    if args.demo:
                        record_motion(browser, directory)
                finally:
                    browser.ws.close()
            finally:
                chrome.terminate()
    print(f"Captures enregistrées dans {directory}")


if __name__ == "__main__":
    main()
