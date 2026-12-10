"""Exerce la visite publique et son suivi interne sur une copie de démonstration isolée."""

import argparse
import json
import os
from pathlib import Path
import runpy
import shutil
import subprocess
import time
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parents[1]


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--chrome", default=os.environ.get("CHROME_EXECUTABLE", "chrome"))
    parser.add_argument("--axe", type=Path)
    parser.add_argument("--rendu-aurum", type=Path, help="Dossier contenant les deux HTML de la visite compilée à contrôler.")
    options = parser.parse_args()
    helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
    browser_type = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))["Browser"]
    php = [str(options.php), "-n", "-d", f"extension_dir={options.php.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_AURUM_LOCAL_DEMO": "1"}
    with TemporaryDirectory(prefix="kh-visite-") as directory:
        project = Path(directory)
        username, password = helpers["create_test_project"](project, php, env)
        profile = project / "chrome"
        with helpers["serve"](project, php, env) as base, subprocess.Popen([
            options.chrome, "--headless", "--enable-unsafe-swiftshader" if options.rendu_aurum else "--disable-gpu", "--remote-debugging-port=0",
            f"--user-data-dir={profile}", "about:blank",
        ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as chrome:
            try:
                marker = profile / "DevToolsActivePort"
                for _ in range(100):
                    if marker.is_file():
                        break
                    time.sleep(.1)
                browser = browser_type("http://127.0.0.1:" + marker.read_text().splitlines()[0], base + "/")
                try:
                    check_visit(browser, base, username, password, options.axe, project)
                    if options.rendu_aurum:
                        destination = project / ".local/aurum"
                        destination.mkdir()
                        for name in ("visite.html", "visite-public.html", "visite-relief.webp", "visite-relief-600.webp", "front-titres.js"):
                            shutil.copyfile(options.rendu_aurum / name, destination / name)
                        check_compiled(browser, base)
                finally:
                    browser.ws.close()
            finally:
                chrome.terminate()


def navigate(browser, base, path):
    browser.call("Page.navigate", {"url": base + path})
    browser.until("location.href===" + json.dumps(base + path) + " && document.readyState==='complete'")

def check_compiled(browser, base):
    before = browser.checks
    for route, back in (("/visite-aurum?depuis=pratique", "/plan-et-acces"), ("/admin/visite-aurum", "/admin/vue-haras")):
        browser.dims(320, 667)
        navigate(browser, base, route)
        browser.until("document.querySelector('#viewer')?.dataset.model==='ready'")
        browser.check("document.documentElement.scrollWidth <= document.documentElement.clientWidth", "largeur de la maquette")
        for control, mode in (("#view-3d", "three"), ("#view-ground", "ground"), ("#view-plan", "plan")):
            browser.click(control)
            browser.check("document.querySelector('#surface').dataset.perspective===" + json.dumps(mode), "vue sélectionnée")
        first = browser.js("document.querySelector('#map2d > svg').getAttribute('viewBox')")
        browser.js("document.querySelector('#map2d > svg').focus()")
        for kind in ("keyDown", "keyUp"):
            browser.call("Input.dispatchKeyEvent", {"type": kind, "key": "ArrowRight", "code": "ArrowRight", "windowsVirtualKeyCode": 39})
        browser.check("document.querySelector('#map2d > svg').getAttribute('viewBox')!==" + json.dumps(first), "déplacement du plan au clavier")
        browser.click("header a[href=" + json.dumps(back) + "]")
        browser.until("location.pathname===" + json.dumps(back))
    assert not browser.errors, browser.errors
    print(f"{browser.checks - before} contrôles Chromium sur le modèle AURUM compilé.")


def check_accessibility(browser, axe):
    if axe:
        browser.js(axe.read_text(encoding="utf-8") + "\n;void 0;")
        violations = browser.js("axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa']}})"
                                ".then(r => r.violations.map(v => [v.id,v.nodes.map(n => n.target)]))", True)
        assert not violations, violations


def check_visit(browser, base, username, password, axe, project):
    browser.dims(390, 844)
    navigate(browser, base, "/client-vitrine.html")
    browser.click("a[href='/visite-village']")
    browser.until("location.pathname==='/visite-village' && document.readyState==='complete'")
    public = "document.querySelectorAll('textarea,input[type=file],script[src^=\"/admin/\"]').length===0"
    browser.check(public, "page publique en lecture seule")
    browser.check("document.documentElement.scrollWidth <= innerWidth", "largeur de la visite mobile")
    check_accessibility(browser, axe)
    exercise_map(browser)
    assert not browser.errors, browser.errors

    navigate(browser, base, "/admin/connexion")
    browser.set("input[name=username]", username)
    browser.set("input[name=password]", password)
    browser.js("document.querySelector('input[name=password]').form.requestSubmit()")
    browser.until("location.pathname==='/admin' && document.readyState==='complete'")
    navigate(browser, base, "/admin/vue-haras")
    browser.click("a[href^='/admin/visite-village']")
    browser.until("location.pathname==='/admin/visite-village' && document.readyState==='complete'")
    browser.dims(1280, 900)
    check_accessibility(browser, axe)
    exercise_followup(browser, project)
    navigate(browser, base, "/visite-village")
    browser.check(public + " && !document.body.innerText.includes('Note de recette fictive')",
                  "la session interne laisse la visite publique en lecture seule")
    assert not browser.errors, browser.errors
    print(f"{browser.checks} contrôles Chromium sur la visite et le suivi.")


def exercise_map(browser):
    browser.click("[data-visit-place=carriere]")
    browser.check("document.querySelector('[data-visit]').dataset.lieu==='carriere'", "lieu sélectionné")
    browser.click("[data-visit-view='3d']")
    browser.check("document.querySelector('[data-visit]').dataset.view==='3d'", "projection 3D active")
    before = browser.js("document.querySelector('[data-visit-scene]').innerHTML")
    browser.click("[data-visit-rotate='1']")
    after = browser.js("document.querySelector('[data-visit-scene]').innerHTML")
    assert before != after, "La rotation doit changer la projection."
    browser.click("[data-visit-version='3']")
    browser.check("document.querySelector('[data-visit]').dataset.version==='3'", "scénario V3 actif")
    browser.click("[data-visit-next]")
    browser.check("document.querySelector('[data-visit]').dataset.lieu!=='carriere'", "étape guidée suivante")
    browser.click("[data-visit-prev]")
    browser.click("[data-visit-view=plan]")
    browser.check("document.querySelector('[data-visit]').dataset.view==='plan'", "retour au plan")


def exercise_followup(browser, project):
    browser.until("!!document.querySelector('#suivi-note')")
    browser.click("[data-visit-version='0']")
    browser.click("[data-visit-place=prairie]")
    browser.set("#suivi-note", "Note de recette fictive")
    browser.set("#suivi-statut", "doing", "change")
    browser.click("#suivi-enregistrer")
    browser.until("document.querySelector('#suivi-message').textContent.includes('enregistrée')")
    previous = browser.js("performance.timeOrigin")
    browser.call("Page.reload")
    browser.until(f"performance.timeOrigin>{previous} && document.querySelector('#suivi-note')?.value==='Note de recette fictive'")
    browser.check("document.querySelector('#suivi-statut').value==='doing'", "statut relu après rechargement")
    browser.click("[data-visit-version='2']")
    browser.check("document.querySelector('#suivi-note').value==='Note de recette fictive'", "note héritée en V2")
    browser.click("[data-visit-place=abri]")
    browser.check("document.querySelector('#suivi-note').value===''", "suivis des lieux indépendants")
    downloads = project / "exports"
    downloads.mkdir()
    browser.call("Browser.setDownloadBehavior", {"behavior": "allow", "downloadPath": str(downloads)})
    browser.click("#suivi-export")
    for _ in range(100):
        files = list(downloads.glob("*.json"))
        if files:
            break
        time.sleep(.05)
    assert files and "Note de recette fictive" in files[0].read_text(encoding="utf-8")
    browser.js("localStorage.clear()")  # Profil éphémère dédié à cette seule recette.
    previous = browser.js("performance.timeOrigin")
    browser.call("Page.reload")
    browser.until(f"performance.timeOrigin>{previous} && document.querySelector('#suivi-note')?.value==='' && document.querySelector('#suivi-import')?.disabled===false")
    document = browser.call("DOM.getDocument")["root"]["nodeId"]
    field = browser.call("DOM.querySelector", {"nodeId": document, "selector": "#suivi-import"})
    browser.call("DOM.setFileInputFiles", {"nodeId": field["nodeId"], "files": [str(files[0])]})
    browser.until("document.querySelector('#suivi-note')?.value==='Note de recette fictive'")


if __name__ == "__main__":
    main()
