"""Vérifie les compléments des fiches dans Chromium, y compris le conflit entre deux opérateurs."""

import argparse
from contextlib import closing
import os
from pathlib import Path
import runpy
import sqlite3
from tempfile import TemporaryDirectory
from time import perf_counter

ROOT = Path(__file__).resolve().parents[1]
support = runpy.run_path(str(ROOT / "scripts/recette-fiches-progressives.py"))
helpers = support["helpers"]
quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
navigation = runpy.run_path(str(ROOT / "scripts/recette-client-chromium.py"))
goto = navigation["goto"]


def attach(browser, selector, file):
    root = browser.call("DOM.getDocument")["root"]["nodeId"]
    node = browser.call("DOM.querySelector", {"nodeId": root, "selector": selector})["nodeId"]
    browser.call("DOM.setFileInputFiles", {"nodeId": node, "files": [str(file)]})


def contraste(browser, selector):
    ratio = navigation["field_contrast"](browser, selector)
    assert ratio >= 4.5, (selector, ratio)
    print(f"{selector} · contraste du texte {ratio:.2f}:1.")


def verifier_identites(browser, project):
    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db, db:
        db.executemany("INSERT INTO equide(nom) VALUES(?)", [("Étoile",), ("Étoile de la Plaine",)])
        db.commit()
        cible = db.execute("SELECT id FROM equide WHERE nom='Étoile de la Plaine'").fetchone()[0]
        goto(browser, "/admin/dictee")
        browser.until("document.querySelector('[data-statut]').textContent.includes('Prêt')")
        browser.set("#adm-dictee textarea", "Modifie la monture Étoile de la Plaine, elle pèse 450 kilos.")
        browser.click("[data-form-texte] button")
        browser.until("!!document.querySelector('[data-confirmer]')")
        browser.check(f"document.querySelector('[data-apercu] article').textContent.includes('Monture n° {cible}')",
                      "numéro de la monture au nom composé")
        browser.click("[data-confirmer]")
        browser.until("document.querySelector('[data-statut]').textContent.includes('Enregistrement vérifié')")
        assert db.execute("SELECT poids_kg FROM equide WHERE nom LIKE 'Étoile%' ORDER BY id").fetchall() == [(None,), (450,)]
        goto(browser, "/admin/demandes/nouvelle")
        browser.set("[name='participants[0][poids]']", "à peser")
        browser.click("[value=ajouter_participant]")
        browser.until("!!document.querySelector(\"[name='participants[1][poids]']\")")
        browser.set("[name='participants[1][nom]']", "Lina")
        browser.set("[name='participants[1][poids]']", "26")
        browser.click("[value=enregistrer]")
        browser.until("location.pathname==='/admin/demandes/fiche' && document.readyState==='complete'")
        browser.check("document.querySelector('main').textContent.includes('Cavalier 1 · poids · à peser')",
                      "mention du premier cavalier dans la fiche")
        rid = browser.js("new URLSearchParams(location.search).get('id')")
        sql = "SELECT id,nom,poids_g FROM participation WHERE reservation_id=? ORDER BY ordre_bloc"
        p1, p2 = db.execute(sql, (rid,)).fetchall()
        assert p1[1:] == (None, None) and p2[1:] == ("Lina", 26000)
        goto(browser, f"/admin/demandes/modifier?id={rid}")
        browser.set("[name='participants[0][poids]']", "24")
        browser.click("[value=enregistrer]")
        browser.until("location.pathname==='/admin/demandes/fiche' && document.readyState==='complete'")
        assert db.execute(sql, (rid,)).fetchall() == [(p1[0], None, 24000), p2]
    print("Chromium et SQLite · cible composée, déclaration sans mesure et correction des deux identités après réouverture.")


def exercise(browser, client, credentials, project, axe):
    goto(browser, "/admin/connexion")
    browser.set("[name=username]", credentials[0])
    browser.set("[name=password]", credentials[1])
    browser.click("main button[type=submit]")
    browser.until("location.pathname==='/admin'")
    goto(browser, support["NEW"])
    origin = browser.js("performance.timeOrigin")
    browser.set("[name=nom]", "Anse fictive")
    browser.js("document.querySelector('main details > summary').click()")
    browser.set("[name=reference_identification]", "DEMO-CHEVAL")
    browser.js("document.querySelector('main details > summary').click()")
    start = perf_counter()
    browser.click("[data-fiche-form] button[type=submit]")
    browser.until("document.querySelector('h1')?.textContent==='Anse fictive'")
    print(f"Création, affichage de la fiche en AJAX : {(perf_counter()-start)*1000:.0f} ms.")
    browser.check(f"performance.timeOrigin==={origin} && document.activeElement.matches('h1')", "focus et même document après création")
    browser.check("document.querySelector('main').innerText.includes('DEMO-CHEVAL')", "la section repliée est enregistrée")
    start = perf_counter()
    browser.click("[data-fiche-lien]")
    browser.until("!!document.querySelector('[name=poids_kg]')")
    print(f"Ouverture du complément : {(perf_counter()-start)*1000:.0f} ms.")
    browser.click("main details > summary")
    browser.set("[name=poids_kg]", "420")
    edit = "/admin/montures/1/modifier"
    fields = support["fields"](client, edit, "enregistrer")
    client.expect(edit, 303, fields | {"type_equide": "Poney de recette"})
    browser.click("[data-fiche-form] button[type=submit]")
    browser.until("!!document.querySelector('[data-fiche-status] button')")
    browser.check("document.querySelector('[name=poids_kg]').value==='420' && document.querySelector('[data-fiche-status]').textContent.includes('Poney de recette')", "saisie et version serveur visibles")
    browser.click("[data-fiche-status] button")
    browser.check("document.querySelector('[name=type_equide]').value==='Poney de recette' && document.querySelector('[name=poids_kg]').value==='420'", "fusion explicite des corrections")
    browser.click("[data-fiche-form] button[type=submit]")
    browser.until("document.querySelector('h1')?.textContent==='Anse fictive'")
    assert support["rows"](project, "SELECT reference_identification,type_equide,poids_kg FROM equide") == [("DEMO-CHEVAL", "Poney de recette", 420)]
    upload = "form:has([name=fichier])"
    browser.js("document.querySelector('input[name=fichier]').closest('details').open=true")
    wrong = project / "piece-invalide.txt"
    wrong.write_text("Document fictif incomplet", encoding="utf-8")
    right = project / "passeport-fictif.pdf"
    right.write_bytes(support["pdf_fictif"]())
    browser.set("[name=categorie]", "passeport", "change")
    attach(browser, "[name=fichier]", wrong)
    browser.click(upload + " button")
    browser.until("document.querySelector('form:has([name=fichier]) [data-fiche-status]').textContent.includes('PDF')")
    browser.check("document.querySelector('input[name=fichier]').files.length === 1", "fichier conservé après erreur")
    attach(browser, "[name=fichier]", right)
    browser.click(upload + " button")
    browser.until("!!document.querySelector('a[href*=piece]')")
    browser.check(f"performance.timeOrigin==={origin}", "cycle complet de monture sans rechargement")
    report = {}
    if axe:
        navigation["axe_check"](browser, axe, report, "Fiche monture")
    browser.dims(320, 740)
    browser.check("document.documentElement.scrollWidth<=innerWidth", "fiche monture à 320 px")
    goto(browser, support["TEAM"])
    team_origin = browser.js("performance.timeOrigin")
    selector = "form[data-fiche-form]:has([value=collaborateur])"
    browser.set(selector + " [name=nom]", "Lucie fictive")
    browser.click(selector + " button[type=submit]")
    browser.until("document.querySelector('h1')?.textContent==='Lucie fictive'")
    browser.set("#completer [name=fonction]", "Soins de démonstration")
    browser.set("#completer [name=responsabilites]", "Vérifier le matériel fictif")
    browser.click("#completer form[data-fiche-form] button")
    browser.until("document.querySelector('dl').innerText.includes('Soins de démonstration')")
    browser.check(f"performance.timeOrigin==={team_origin} && document.documentElement.scrollWidth<=innerWidth", "fiche personnel à 320 px sans rechargement")
    if axe:
        navigation["axe_check"](browser, axe, report, "Fiche personnel")
    contraste(browser, "#completer textarea")
    contraste(browser, "main .adm-badge")
    for name, result in report.items():
        print(f"{name} : {result['passes']} règles axe réussies, à examiner {result['incomplete']}, violations {result['violations']}.")
        assert not result["violations"], result
    verifier_identites(browser, project)
    expected_http_errors = ("409", "422")
    assert not [error for error in browser.errors if not any(code in error for code in expected_http_errors)], browser.errors
    print(f"{browser.checks} contrôles Chromium. Champs repliés, reprise sur conflit, fichier rejeté puis remplacé, personnel et absence de rechargement.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--axe", type=Path)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    php = [str(args.php), "-n", "-d", f"extension_dir={args.php.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-fiches-ui-") as target:
        project = Path(target)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base, quality["browser_endpoint"](None) as endpoint:
            client = helpers["Client"](base)
            client.login(*credentials)
            browser = quality["Browser"](endpoint, base + "/")
            with closing(browser.ws):
                exercise(browser, client, credentials, project, args.axe.read_text(encoding="utf-8") if args.axe else None)


if __name__ == "__main__":
    main()
