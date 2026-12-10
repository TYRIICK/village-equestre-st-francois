"""Vérifie au clavier l’appel, la semaine et la fiche S01 sur une copie fictive."""

import argparse
from contextlib import closing
import json
import os
from pathlib import Path
import runpy
from tempfile import TemporaryDirectory


ROOT = Path(__file__).resolve().parents[1]
client = runpy.run_path(str(ROOT / "scripts/recette-client-chromium.py"))
helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
requests = runpy.run_path(str(ROOT / "scripts/recette-demandes.py"))
quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))

VISIBLE_OUTLINE = ("getComputedStyle(document.activeElement).outlineStyle !== 'none' "
                   "&& parseFloat(getComputedStyle(document.activeElement).outlineWidth) > 0")


def tab_to(browser, selector):
    """Atteindre une commande par tabulations réelles et vérifier son focus visible."""
    for _ in range(90):
        if browser.js(f"document.activeElement?.matches({json.dumps(selector)})"):
            browser.check(VISIBLE_OUTLINE, "focus clavier visible")
            return
        client["keyboard"](browser, "Tab", 9)
    raise AssertionError(f"Commande inaccessible par tabulation : {selector}")


def activate(browser, selector):
    tab_to(browser, selector)
    if browser.js("document.activeElement.matches('button,input[type=checkbox]')"):
        browser.call("Input.dispatchKeyEvent", {"type": "keyDown", "key": " ", "code": "Space",
                                                "windowsVirtualKeyCode": 32, "text": " "})
        browser.call("Input.dispatchKeyEvent", {"type": "keyUp", "key": " ", "code": "Space",
                                                "windowsVirtualKeyCode": 32})
    else:
        client["keyboard"](browser, "Enter", 13)


def enter_in_field(browser):
    browser.call("Input.dispatchKeyEvent", {"type": "keyDown", "key": "Enter", "code": "Enter",
                                            "windowsVirtualKeyCode": 13, "text": "\r"})
    browser.call("Input.dispatchKeyEvent", {"type": "keyUp", "key": "Enter", "code": "Enter",
                                            "windowsVirtualKeyCode": 13})


def return_to_week(browser, target, label):
    record_id = browser.js("new URLSearchParams(location.search).get('id')")
    focused = f"{target}#demande-{record_id}"
    activate(browser, "main a[href*='reperer=']")
    browser.until("!!document.querySelector('.demandes-week') && document.readyState==='complete'")
    browser.until(f"document.activeElement?.matches({json.dumps(focused)})")
    browser.check("new URLSearchParams(location.search).get('semaine')==='2027-01-04' "
                  f"&& location.hash==='#demande-{record_id}' "
                  f"&& document.activeElement?.matches({json.dumps(focused)}) && {VISIBLE_OUTLINE}",
                  label)


def check_page(browser, axe, report, name):
    for width, height in ((1440, 960), (834, 1112), (320, 720)):
        browser.dims(width, height)
        browser.until(f"innerWidth==={width}")
        browser.check("document.documentElement.scrollWidth<=innerWidth", f"largeur {name} à {width} px")
    client["axe_check"](browser, axe, report, name)


def check_daily_preparation(browser, admin, reader_id, axe, report, captures):
    day = "2027-01-10"
    new = requests["NEW"]
    admin.expect(new, 303, requests["form"](admin, new) | {
        "activite": "balade_main", "date_souhaitee": day, "moniteur_id": reader_id,
    } | requests["participant"](0, nom="Enfant de démonstration"))
    client["goto"](browser, "/admin/demandes?semaine=2027-01-04")
    browser.set("#jour", day, "change")
    activate(browser, ".demandes-day-picker button")
    browser.until("!!document.querySelector('.demandes-daily')")
    check_page(browser, axe, report, "préparation du jour")
    browser.check("[...document.querySelectorAll('.demandes-day-totals dd')].map(e=>e.textContent).join(',')==='2,2,1'",
                  "totaux de la journée limités aux dossiers du référent")
    browser.check("document.querySelectorAll('.demandes-day-files a').length===2 && "
                  "document.querySelector('.demandes-day-slot:last-child').innerText.includes('1 enfant sans adulte meneur')",
                  "demande datée sans horaire et meneur restant à désigner")
    if captures:
        for width, height in ((1440, 1000), (320, 740)):
            browser.dims(width, height)
            browser.js("document.querySelector('.demandes-daily').scrollIntoView({behavior:'instant'})")
            browser.shot(captures, f"preparation-jour-{width}")
    link = ".demandes-day-slot:last-child a"
    record = browser.js(f"document.querySelector({json.dumps(link)}).id")
    activate(browser, link)
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    activate(browser, "main a[href*='reperer=']")
    browser.until(f"document.activeElement?.id==={json.dumps(record)}")
    browser.check("location.search.includes('jour=2027-01-10') && " + VISIBLE_OUTLINE,
                  "retour à la même journée avec focus visible sur le dossier")
    browser.set("#jour", "2027-01-11", "change")
    activate(browser, ".demandes-day-picker button")
    browser.until("document.querySelector('.demandes-daily .plain-empty')?.textContent.includes('Aucune demande')")
    browser.check("!document.querySelector('.demandes-day-files')", "journée vide après changement de date")


def exercise(browser, credentials, admin, reader_id, axe, captures):
    report = {}
    browser.call("Emulation.setFocusEmulationEnabled", {"enabled": True})
    client["goto"](browser, "/admin/connexion")
    browser.set("[name=username]", credentials[0])
    browser.set("[name=password]", credentials[1])
    browser.click("main button[type=submit]")
    browser.until("location.pathname==='/admin' && document.readyState==='complete'")
    activate(browser, "nav a[href='/admin/demandes']")
    browser.until("!!document.querySelector('.demandes-week')")
    activate(browser, "main a[href*='/nouvelle']")
    browser.until("!!document.querySelector('#contact_nom')")
    check_page(browser, axe, report, "saisie")

    tab_to(browser, "#contact_nom")
    browser.call("Input.insertText", {"text": "Parent de démonstration"})
    browser.set("#activite", "balade_main", "change")
    avant_activite = browser.js("performance.timeOrigin")
    activate(browser, "[value=actualiser_activite]")
    browser.until(f"performance.timeOrigin > {avant_activite} && document.readyState === 'complete' "
                  "&& !!document.querySelector('[value=ajouter_adulte]')")
    activate(browser, "[value=contact_accompagne]")
    browser.until("!!document.querySelector('[name=\"adultes[0][nom]\"]')")
    browser.check("document.querySelector('[name=\"adultes[0][nom]\"]').value==='Parent de démonstration'",
                  "parent appelant repris dans les adultes")
    browser.set("[name='participants[0][nom]']", "Camille de démonstration")
    browser.set("[name='participants[0][age]']", "9")
    browser.set("[name='participants[0][taille]']", "135")
    browser.set("[name='participants[0][niveau]']", "Première balade")
    ref = browser.js("document.querySelector('[name=\"adultes[0][ref]\"]').value")
    browser.set("[name='participants[0][meneur_ref]']", ref, "change")
    browser.set("#date_souhaitee", "2027-01-10")
    browser.set("#heure_souhaitee", "09:30")
    browser.set("#moniteur_id", reader_id, "change")
    activate(browser, "[value=enregistrer]")
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    check_page(browser, axe, report, "fiche")
    browser.call("Emulation.setEmulatedMedia", {"features": [{"name": "forced-colors", "value": "active"}]})
    for label in ("Demande provisoire", "Poids à renseigner", "Parent de démonstration"):
        browser.check(f"document.querySelector('main').innerText.includes({json.dumps(label)})", label)
    return_to_week(browser, "a.demandes-event", "focus sur le dossier isolé à la fermeture de la fiche")
    browser.call("Emulation.setEmulatedMedia", {"features": []})
    check_page(browser, axe, report, "semaine")
    browser.check("document.querySelectorAll('.demandes-day').length===7", "sept jours")
    browser.check("document.querySelector('.demandes-day:last-child .demandes-event').innerText.includes('09:30')",
                  "demande du dimanche dans la bonne case")
    if captures:
        browser.dims(1440, 1100)
        browser.js("window.scrollTo(0,0)")
        browser.shot(captures, "agenda-des-demandes")
    browser.set("#jour", "2027-01-10", "change")
    activate(browser, ".demandes-day-picker button")
    browser.until("!!document.querySelector('.demandes-daily')")
    activate(browser, ".demandes-day-files a")
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    record_id = browser.js("new URLSearchParams(location.search).get('id')")
    activate(browser, "main a[href*='/modifier']")
    browser.until("!!document.querySelector('#contact_nom')")

    tab_to(browser, "#recherche_contact")
    browser.call("Input.insertText", {"text": "Parent de démonstration"})
    enter_in_field(browser)
    browser.until("!!document.querySelector('button[name=choisir_contact]')")
    browser.check("location.pathname.endsWith('/modifier') && !!document.querySelector('[name=choisir_contact]')",
                  "Entrée dans la recherche propose le contact connu sans quitter la correction")
    browser.set("#recherche_contact", "")
    tab_to(browser, "[name='participants[0][poids]']")
    browser.call("Input.insertText", {"text": "31,5"})
    enter_in_field(browser)
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    browser.check(f"new URLSearchParams(location.search).get('id')==={json.dumps(record_id)} && "
                  "document.querySelector('main').innerText.includes('31,5 kg')",
                  "Entrée dans le poids enregistre la correction sur le même dossier")
    if captures:
        browser.dims(1280, 1700)
        browser.js("window.scrollTo(0,0)")
        browser.shot(captures, "fiche-balade-en-main")
    activate(browser, "main a[href*='reperer=']")
    browser.until(f"document.activeElement?.id==='demande-{record_id}' && !!document.querySelector('.demandes-daily')")
    browser.check("new URLSearchParams(location.search).get('jour')==='2027-01-10' && "
                  "document.querySelector('.demandes-day-totals div:last-child dd').textContent==='0'",
                  "après correction la journée retrouve le dossier et compte zéro poids manquant")
    activate(browser, ".demandes-daily a[href*='semaine=']")
    browser.until("!!document.querySelector('.demandes-week')")
    activate(browser, f"a#demande-{record_id}")
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    own_detail = browser.js("location.pathname + location.search")
    # Un second appel arrive à l'accueil pendant que le premier dossier est ouvert.
    new = requests["NEW"]
    _, other_detail = admin.expect(new, 303, requests["form"](admin, new) | {
        "activite": "balade_main", "date_souhaitee": "2027-01-10", "heure_souhaitee": "09:30",
        "contact_nom": "Deuxième famille fictive",
    })
    client["goto"](browser, own_detail)
    browser.until("!!document.querySelector('#cible-depart option:nth-child(2)')")
    option = browser.js("document.querySelector('#cible-depart option:nth-child(2)').value")
    browser.set("#cible-depart", option, "change")
    activate(browser, "input[name=equipe_verifiee]")
    activate(browser, "form:has([name=cible]) button[type=submit]")
    browser.until("document.querySelector('#titre-depart')?.textContent.includes('Départ commun')")
    return_to_week(browser, ".demandes-depart a", "focus sur le dossier individuel du départ commun")
    browser.check("document.querySelectorAll('.demandes-depart li a').length===2", "deux dossiers dans un départ")
    check_page(browser, axe, report, "départ commun")
    if captures:
        browser.dims(1440, 1100)
        browser.js("window.scrollTo(0,0)")
        browser.shot(captures, "depart-commun")

    # L'accueil planifie un dossier sans horaire pendant qu'une autre personne consulte sa fiche.
    new_in_week = new + requests["WEEK"]
    _, draft = admin.expect(new_in_week, 303, requests["form"](admin, new_in_week) | {
        "contact_nom": "Appel à planifier fictif",
    })
    client["goto"](browser, "/admin/demandes" + requests["WEEK"])
    activate(browser, "a.coordination-row[id^='demande-']")
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    return_to_week(browser, "a.coordination-row", "focus sur la demande sans horaire")
    activate(browser, "a.coordination-row[id^='demande-']")
    browser.until("location.pathname.endsWith('/fiche') && document.readyState==='complete'")
    edit = draft.replace("/fiche?", "/modifier?")
    admin.expect(edit, 303, requests["form"](admin, edit) | {
        "date_souhaitee": "2027-01-15", "heure_souhaitee": "10:00",
    })
    return_to_week(browser, "p.notice", "focus sur l’explication après report hors de la semaine")

    activate(browser, "[data-admin-menu] > summary")
    browser.until("document.querySelector('[data-admin-menu]').open")
    activate(browser, "form[action='/admin/deconnexion'] button")
    browser.until("location.pathname==='/admin/connexion' && !!document.querySelector('[name=username]')")
    browser.set("[name=username]", "theo.recette")
    browser.set("[name=password]", coord["PASSWORD"])
    browser.click("main button[type=submit]")
    browser.until("location.pathname.endsWith('/mon-travail')")
    client["goto"](browser, "/admin/demandes?semaine=2027-01-04")
    browser.check("document.querySelectorAll('.demandes-depart li a').length===1", "un seul dossier autorisé")
    browser.check(f"![...document.querySelectorAll('main a')].some(a=>a.getAttribute('href')==={json.dumps(other_detail)})",
                  "dossier de l'autre famille masqué")
    activate(browser, ".demandes-depart li a")
    browser.until("document.querySelector('main')?.innerText.includes('31,5 kg')")
    browser.check("!document.querySelector('main').innerText.includes('Contact de réservation')", "coordonnées privées")
    if captures:
        browser.dims(1280, 1500)
        browser.js("window.scrollTo(0,0)")
        browser.shot(captures, "fiche-referent")
    check_daily_preparation(browser, admin, reader_id, axe, report, captures)
    assert not browser.errors, browser.errors
    print(f"R15 · {browser.checks} contrôles Chromium. Saisie, correction et retour à la semaine au clavier.")
    for name, result in report.items():
        print(f"{name} · {result['passes']} règles axe satisfaites, "
              f"{len(result['incomplete'])} à examiner, violations : {result['violations']}")
        assert not result["violations"], result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--axe", type=Path, required=True)
    parser.add_argument("--captures", type=Path)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    executable = args.php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-s01-ui-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base, quality["browser_endpoint"](None) as endpoint:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            _, reader_id = coord["create_people"](admin, project)
            browser = quality["Browser"](endpoint, base + "/")
            with closing(browser.ws):
                try:
                    exercise(browser, credentials, admin, reader_id, args.axe.read_text(encoding="utf-8"), args.captures)
                except AssertionError:
                    print(browser.js("""({path:location.pathname, hash:location.hash,
                        query:location.search, focusOutline:getComputedStyle(document.activeElement).outline,
                        target:document.activeElement?.matches(':target'), focusMatch:document.activeElement?.matches(':focus'),
                        visible:document.activeElement?.matches(':focus-visible'), focusedPage:document.hasFocus(),
                        title:document.title, activity:document.querySelector('#activite')?.value,
                        focus:document.activeElement?.outerHTML.slice(0,200),
                        alerts:[...document.querySelectorAll('[role=alert]')].map(e=>e.textContent),
                        actions:[...document.querySelectorAll('button[name=action]')].map(e=>e.value)})"""))
                    raise


if __name__ == "__main__":
    main()
