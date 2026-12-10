"""Vérifie la préparation d'une séance, ses droits et la reprise sur une base fictive."""

import argparse
from contextlib import closing
import os
from pathlib import Path
import runpy
from tempfile import TemporaryDirectory


ROOT = Path(__file__).resolve().parents[1]
support = runpy.run_path(str(ROOT / "scripts/recette-consolidation.py"))
helpers = support["helpers"]
REGISTRY = "/admin/seances"
NEW = REGISTRY + "?nouvelle=1"


def hidden_form(client, path):
    page = support["get"](client, path)
    return next(fields for _, fields in page.forms if "cle" in fields and "csrf" in fields)


def check_http(project, base, credentials):
    loc = REGISTRY + "?id=1"
    admin = helpers["Client"](base)
    admin.login(*credentials)
    anon = helpers["Client"](base)
    anon.expect(REGISTRY, 303, location="/admin/connexion")
    support["coordination"]["create_people"](admin, project)
    worker = support["coordination"]["login_colleague"](base, "manon.recette")
    worker.expect(REGISTRY, 403)
    worker.expect(loc, 403, {"action":"archiver"})
    admin.expect(REGISTRY + "?id=0", 404)
    initial = hidden_form(admin, NEW) | {"heure_debut": "18:00", "action": "enregistrer"}
    admin.expect(NEW, 403, initial | {"csrf": ""})
    admin.expect(NEW, 303, initial, loc)
    admin.expect(NEW, 303, initial, loc)
    admin.expect(NEW, 409, initial | {"heure_debut": "12:00"})
    assert support["rows"](project, "SELECT id, titre, date_prevue, heure_debut, heure_fin, statut FROM seance") == [
        (1, None, None, "18:00", None, "brouillon")]
    reader = helpers["Client"](base)
    reader.login(*credentials)
    for path in [REGISTRY, "/admin?decision=completer", support["TODAY"] + "?decision=completer"]:
        supporting_page = support["get"](reader, path)
        assert supporting_page.link(REGISTRY, id=1) and "Séance n° 1" in supporting_page.html
    update = hidden_form(reader, loc) | {"action":"enregistrer", "titre":"Séance fictive du soir", "date_prevue":"2027-02-31"}
    reader.expect(loc, 303, update, loc)
    invalid, _ = reader.expect(loc)
    assert 'value="2027-02-31"' in invalid and 'Date à revoir' in invalid
    stale = hidden_form(reader, loc) | {"action":"enregistrer", "revision":"1", "titre":"Autre correction"}
    body, _ = reader.expect(loc, 409, stale)
    assert 'value="Autre correction"' in body and "Séance fictive du soir" in body
    assert support["rows"](project, "SELECT titre, date_prevue, heure_debut FROM seance") == [("Séance fictive du soir", None, "18:00")]
    complete = hidden_form(reader, loc) | {"action":"enregistrer", "date_prevue":"2027-02-28", "heure_fin":"19:30"}
    reader.expect(loc, 303, complete, loc)
    assert "Brouillon" in reader.expect(loc)[0]
    assert "Brouillon de séance" not in reader.expect("/admin?decision=completer")[0]
    archive = hidden_form(reader, loc) | {"action":"archiver"}
    reader.expect(loc, 303, archive, loc)
    reader.expect(loc, 303, archive, loc)
    archived = reader.expect(loc)[0]
    assert "Archivée" in archived and 'value="enregistrer"' not in archived
    assert "Séance fictive du soir" not in reader.expect(REGISTRY)[0]
    assert "Séance fictive du soir" in reader.expect(REGISTRY + "?archives=1")[0]
    assert support["rows"](project, """SELECT s.id,s.revision,s.statut,
               (SELECT count(*) FROM reservation),(SELECT count(*) FROM tache)
               FROM seance s WHERE archive_le IS NOT NULL""") == [(1,4,"brouillon",0,0)]
    assert support["rows"](project, "PRAGMA foreign_key_check") == []
    print("HTTP · début sans date, reprise, formulaire partiel, données invalides, révision, droits, même clé, "
          "liste commune, archivage et conservation du brouillon n° 1 vérifiés.")


def check_chronology(project, base, credentials):
    admin = helpers["Client"](base)
    admin.login(*credentials)
    title = "Brouillon horaires fictifs"
    fields = hidden_form(admin, NEW) | {"action": "enregistrer", "titre": title, "date_prevue": "2027-02-28",
                                        "heure_debut": "16:00", "heure_fin": "14:00"}
    _, path = admin.expect(NEW, 303, fields)
    queue = "/admin?decision=completer"
    for start, end in [("16:00", "14:00"), ("16:00", "16:00"), ("16:00", "17:00"), ("18:00", "17:00")]:
        if (start, end) != ("16:00", "14:00"):
            patch = {"heure_debut": start} if start == "18:00" else {"heure_fin": end}
            admin.expect(path, 303, hidden_form(admin, path) | {"action": "enregistrer"} | patch, path)
        assert support["rows"](project, "SELECT heure_debut,heure_fin,statut FROM seance WHERE titre=?", (title,)) == [
            (start, end, "brouillon")]
        assert ("Chronologie à revoir" in admin.expect(path)[0]) == (start >= end), (start, end)
        assert (title in admin.expect(queue)[0]) == (start >= end), (start, end)
    print("Séances HTTP/SQLite · fin antérieure, égale et postérieure, corrections partielles et file À compléter.")
    voice = runpy.run_path(str(ROOT / "scripts/recette-dictee-contextes.py"))
    preview = voice["prepare"](admin, "Crée une séance Rotation demain de 16 h à 14 h.")
    assert "Chronologie à revoir" in preview
    receipt = voice["submit"](admin, preview, "confirmer")
    assert "Chronologie à revoir" in receipt and "À compléter" in receipt
    [(identifier,)] = support["rows"](project, "SELECT id FROM seance WHERE titre='Rotation' AND heure_fin='14:00'")
    assert "Rotation" in admin.expect(queue)[0]
    preview = voice["prepare"](admin, f"Modifie la séance n° {identifier}, fin à 18 h.")
    assert "Chronologie à revoir" not in preview
    receipt = voice["submit"](admin, preview, "confirmer")
    assert "Renseignée" in receipt and "Rotation" not in admin.expect(queue)[0]
    assert support["rows"](project, "SELECT heure_debut,heure_fin,statut FROM seance WHERE id=?", (identifier,)) == [
        ("16:00", "18:00", "brouillon")]
    print("Séance dictée · chronologie sur aperçu et reçu, correction par ID, SQLite et file relus.")


def check_browser(base, credentials, axe):
    ui = runpy.run_path(str(ROOT / "scripts/recette-demandes-navigateur.py"))
    quality, cli = ui["quality"], ui["client"]
    with quality["browser_endpoint"](None) as endpoint:
        browser = quality["Browser"](endpoint, base + "/")
        with closing(browser.ws):
            cli["goto"](browser, "/admin/connexion")
            browser.set("[name=username]", credentials[0])
            browser.set("[name=password]", credentials[1])
            browser.click("main button[type=submit]")
            browser.until("location.pathname==='/admin'")
            cli["goto"](browser, NEW)
            origin = browser.js("performance.timeOrigin")
            browser.set("[name=heure_debut]", "17:45")
            ui["activate"](browser, "button[value=enregistrer]")
            browser.until("location.search==='?id=2' && !document.querySelector('[aria-busy=true]')")
            browser.set("[name=titre]", "Atelier de démonstration")
            ui["activate"](browser, "button[value=enregistrer]")
            browser.until("document.querySelector('h1').textContent==='Atelier de démonstration'")
            browser.check(f"performance.timeOrigin==={origin} && document.querySelector('[name=heure_debut]').value==='17:45'",
                          "complément AJAX de la même séance")
            browser.dims(320,800)
            browser.until("innerWidth===320")
            browser.check("document.documentElement.scrollWidth<=innerWidth", "largeur 320 px séance")
            report = {}
            cli["axe_check"](browser, axe.read_text(encoding="utf-8"), report, "séance")
            assert not report["séance"]["violations"], report
            ui["activate"](browser, "button[value=archiver]")
            browser.until("document.querySelector('main').textContent.includes('Archivée')")
            assert not browser.errors, browser.errors
            print(f"Chromium · {browser.checks} contrôles, même document et même ID à la création, à la correction et à l’archivage ; axe sans violation.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--axe", type=Path)
    args = parser.parse_args()
    exe = args.php.resolve()
    php = [str(exe), "-n", "-d", f"extension_dir={exe.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-seances-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            check_http(project, base, credentials)
            if args.axe:
                check_browser(base, credentials, args.axe)
            check_chronology(project, base, credentials)


if __name__ == "__main__":
    main()
