"""Vérifie les parcours publics et produit des captures sur une copie jetable."""

import argparse
from datetime import datetime, timedelta, timezone
import json
import os
from pathlib import Path
import re
import runpy
import shutil
import subprocess
from tempfile import TemporaryDirectory
import time
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parents[1]
DETAIL = "/client-vitrine.html?activite=chimen&public=famille"
FAMILY = "/client-reservation.html?produit=chimen&public=famille"
GROUP = "/client-groupes.html?produit=lekol"


def goto(browser, path):
    previous = browser.js("performance.timeOrigin")
    target = browser.base + path.lstrip("/")
    browser.call("Page.navigate", {"url": target})
    browser.until(f"location.href==={json.dumps(target)} && performance.timeOrigin>{previous} && document.readyState==='complete'")


def keyboard(browser, key, code):
    for event in ("keyDown", "keyUp"):
        browser.call("Input.dispatchKeyEvent", {"type": event, "key": key, "code": key, "windowsVirtualKeyCode": code})


def axe_check(browser, source, destination, name):
    browser.js(source + "\n;void 0;")
    result = browser.js("axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})", True)
    findings = [{"id": item["id"], "nodes": [node["target"] for node in item["nodes"]]} for item in result["violations"]]
    manual = [{"id": item["id"], "nodes": [node["target"] for node in item["nodes"]]} for item in result["incomplete"]]
    destination[name] = {"violations": findings, "incomplete": manual, "passes": len(result["passes"])}


def field_contrast(browser, selector):
    foreground, background = browser.js(f"""(() => {{
        const style = getComputedStyle(document.querySelector({json.dumps(selector)}));
        return [style.color, style.backgroundColor];
    }})()""")

    def luminance(rgb):
        red, green, blue = (int(value) / 255 for value in re.findall(r"\d+", rgb))
        linear = lambda value: value / 12.92 if value <= 0.04045 else ((value + 0.055) / 1.055) ** 2.4
        return sum(weight * linear(value) for weight, value in ((0.2126, red), (0.7152, green), (0.0722, blue)))

    low, high = sorted((luminance(foreground), luminance(background)))
    return round((high + 0.05) / (low + 0.05), 2)


def scenarios(browser, captures, axe_source):
    date = (datetime.now(timezone(timedelta(hours=-4))) + timedelta(days=14)).date().isoformat()
    report = {}
    browser.dims(390, 844)
    goto(browser, "/")
    axe_check(browser, axe_source, report, "accueil")
    goto(browser, "/client-vitrine.html")
    axe_check(browser, axe_source, report, "catalogue")
    goto(browser, DETAIL)
    browser.shot(captures, "01-activite-mobile")
    axe_check(browser, axe_source, report, "activité")
    browser.js("document.querySelector('[data-client-dialog]').focus()")
    keyboard(browser, "Enter", 13)
    browser.until("!!document.querySelector('dialog[open]')")
    browser.check("document.activeElement.id==='titre-participants-famille'", "focus initial du dialogue")
    keyboard(browser, "Tab", 9)
    browser.check("document.activeElement.matches('[data-client-dialog-close]')", "fermeture accessible au clavier")
    keyboard(browser, "Escape", 27)
    browser.until("!document.querySelector('dialog[open]')")
    browser.check("document.activeElement.hasAttribute('data-client-dialog')", "retour du focus après Échap")
    browser.click("main a[href^='/client-vitrine.html?public=famille']")
    browser.until("location.search.includes('public=famille') && !location.search.includes('activite=')")
    browser.check("document.querySelectorAll('main article').length>0", "retour au catalogue filtré")

    goto(browser, FAMILY)
    axe_check(browser, axe_source, report, "formulaire famille")
    browser.set("#client-date", date)
    browser.set("#client-cavaliers", "2")
    browser.set("#client-meneurs", "1")
    browser.set("#client-visiteurs", "2")
    pending = browser.js("""(() => {
        const form = document.querySelector('form[data-client-pending]');
        const invalid = Array.from(form.elements).filter(field => field.validity && !field.validity.valid)
            .map(field => [field.name, field.validationMessage, field.value]);
        form.querySelector('button[type=submit]').click();
        const status = form.querySelector('[data-client-status]');
        status.scrollIntoView({block:'center',behavior:'instant'});
        return {invalid, active: form.hasAttribute('data-client-pending-active'),
                status: status.textContent};
    })()""")
    assert pending["active"] and "Préparation" in pending["status"], pending
    browser.shot(captures, "02-attente-mobile")
    browser.until("!!document.querySelector('.client-review') && document.readyState==='complete'")
    browser.check("document.querySelector('.client-review').textContent.includes('pas été transmis')", "récapitulatif famille")
    result_url = browser.js("location.pathname + location.search")
    browser.shot(captures, "03-recapitulatif-famille")
    axe_check(browser, axe_source, report, "récapitulatif famille")
    goto(browser, result_url)
    browser.click("main a[href*='modifier=1']")
    browser.until("location.search.includes('modifier=1') && !!document.querySelector('#client-cavaliers')")
    browser.check("document.querySelector('#client-cavaliers').value==='2' && document.querySelector('#client-meneurs').value==='1'", "modification sans ressaisie")

    goto(browser, GROUP)
    axe_check(browser, axe_source, report, "formulaire groupe")
    browser.set("#client-date", date)
    browser.set("#client-enfants", "18")
    browser.set("#client-accompagnateurs", "3")
    browser.set("#client-type_groupe", "elementaire", "change")
    browser.call("Network.enable")
    browser.call("Network.emulateNetworkConditions", dict(offline=True, latency=0, downloadThroughput=0, uploadThroughput=0))
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!document.querySelector('main') || location.origin==='null'")
    browser.call("Network.emulateNetworkConditions", dict(offline=False, latency=0, downloadThroughput=-1, uploadThroughput=-1))
    goto(browser, GROUP)
    browser.check("document.querySelector('#client-enfants').value==='18' && document.querySelector('#client-date').value!==''", "reprise des choix après coupure")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-review')")
    browser.check("document.querySelector('.client-review').textContent.includes('18') && document.querySelector('.client-review').textContent.includes('École élémentaire')", "récapitulatif du groupe")
    browser.shot(captures, "04-recapitulatif-groupe")
    axe_check(browser, axe_source, report, "récapitulatif groupe")

    goto(browser, "/client-groupes.html?produit=seminaire")
    browser.set("#client-date", date)
    browser.set("#client-participants", "2")
    browser.set("#client-non_montants", "3")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-error-summary')")
    browser.check("document.querySelector('#client-non_montants').getAttribute('aria-invalid')==='true' && document.querySelector('#client-participants').value==='2'", "erreur reliée au champ et autres informations conservées")
    browser.js("window.scrollTo(0,document.querySelector('.client-error-summary').offsetTop-25)")
    browser.shot(captures, "05-erreur-groupe")
    axe_check(browser, axe_source, report, "erreur groupe")
    contrast = field_contrast(browser, "#client-objectifs")
    report["erreur groupe"]["contraste_texte_objectifs"] = contrast
    assert contrast >= 4.5, contrast

    browser.call("Emulation.setEmulatedMedia", {"features": [{"name": "prefers-reduced-motion", "value": "reduce"}]})
    for width, height in ((1440, 960), (834, 1112), (320, 720)):
        browser.dims(width, height)
        for path in ("/", DETAIL, FAMILY, GROUP):
            goto(browser, path)
            browser.check("document.documentElement.scrollWidth<=innerWidth+1", f"repli sans débordement à {width} px")
    browser.check("matchMedia('(prefers-reduced-motion: reduce)').matches", "mouvement réduit")
    browser.js("document.documentElement.style.fontSize='200%'")
    browser.check("document.documentElement.scrollWidth<=innerWidth+1", "texte agrandi sur 320 px")

    # Le navigateur reste utilisable quand la seule amélioration JavaScript ne charge pas.
    browser.call("Network.setCacheDisabled", {"cacheDisabled": True})
    browser.call("Network.setBlockedURLs", {"urls": ["*/js/experience-client.js*"]})
    goto(browser, DETAIL)
    browser.click("a[data-client-dialog]")
    browser.until("location.hash==='#roles-visite-famille' && !document.querySelector('dialog[open]')")
    goto(browser, GROUP)
    browser.check("document.querySelector('[data-client-status]').hidden", "amélioration JavaScript indisponible")
    browser.set("#client-date", date)
    browser.set("#client-enfants", "12")
    browser.set("#client-accompagnateurs", "2")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-review')")
    browser.check("document.querySelector('.client-review').textContent.includes('12')", "résultat natif sans script public")
    return report


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--axe", type=Path, required=True)
    parser.add_argument("--captures", type=Path, required=True)
    args = parser.parse_args()
    captures = args.captures.resolve()
    captures.mkdir(parents=True, exist_ok=True)
    axe_source = args.axe.read_text(encoding="utf-8")
    helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
    quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
    php = ["C:/wamp64/bin/php/php8.4.28/php.exe", "-n"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    profile = (captures.parent / f"chromium-recette-client-{os.getpid()}").resolve()
    with TemporaryDirectory(prefix="karukera-recette-client-") as directory:
        project = Path(directory)
        for name in ("app", "public", "prototype", "migrations"):
            shutil.copytree(ROOT / name, project / name)
        (project / ".local").mkdir()
        router = project / "public/index.php"
        source = router.read_text(encoding="utf-8")
        # Le serveur de recette exerce un délai perceptible, jamais le serveur de développement.
        delay = "\nif ($_SERVER['REQUEST_METHOD'] === 'POST') { usleep(3000000); }\n"
        router.write_text(source.replace("declare(strict_types=1);", "declare(strict_types=1);" + delay, 1), encoding="utf-8")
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
                    report = scenarios(browser, captures, axe_source)
                    print(f"{browser.checks} contrôles Chromium.")
                finally:
                    browser.ws.close()
            finally:
                chrome.terminate()
    (captures / "axe.json").write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps(report, ensure_ascii=False))
    assert not any(result["violations"] for result in report.values()), "Violations axe à corriger."


if __name__ == "__main__":
    main()
