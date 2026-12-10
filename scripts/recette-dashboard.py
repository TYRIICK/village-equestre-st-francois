"""Vérifie les indicateurs ADM-01 et le retour d'une affectation sur une copie SQLite fictive."""

import argparse
from contextlib import closing
from datetime import datetime, timedelta, timezone
import json
import os
from pathlib import Path
import re
import runpy
import sqlite3
from statistics import median
from tempfile import TemporaryDirectory
from time import perf_counter


ROOT = Path(__file__).resolve().parents[1]
http = runpy.run_path(str(ROOT / "scripts/recette-consolidation.py"))
helpers = http["helpers"]
ADMIN, TODAY = "/admin", http["TODAY"]
CUSTOM = "/admin?periode=personnalisee&date_debut=2026-01-05&date_fin=2026-01-05"


def seed(project):
    day = datetime.now(timezone(timedelta(hours=-4))).date()
    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db, db:
        db.execute("PRAGMA foreign_keys=ON")
        db.executemany("INSERT INTO equide(nom, disponibilite, disponibilite_le, archive_le) VALUES(?,?,?,?)",
                       [("Amande fictive", "exempte", day.isoformat(), None),
                        ("Bambou fictif", "disponible", (day - timedelta(days=1)).isoformat(), None),
                        ("Ancienne fiche fictive", "exempte", day.isoformat(), "2026-01-01")])
        for n, stamp, archived in [(1, "2026-01-05T03:59:59Z", None), (2, "2026-01-05T04:00:00Z", None),
                                   (3, "2026-01-06T03:59:59Z", None), (4, "2026-01-06T04:00:00Z", None),
                                   (5, "2026-01-05T15:00:00Z", "2026-01-08")]:
            db.execute("""INSERT INTO reservation(canal, date_souhaitee, heure_souhaitee, cree_par,
                modifie_par, cree_le, modifie_le, archivee_le, capture_progressive, contact_nom_declare)
                VALUES('telephone', ?, ?, 'recette', 'recette', ?, ?, ?, 1, ?)""",
                       (day.isoformat(), f"{8 + n:02d}:00", stamp, stamp, archived, f"Contact fictif {n}"))
        for n, (title, offset, priority) in enumerate([
                ("Affecter la sellerie fictive", 0, None), ("Urgence déclarée fictive", 2, "urgent"),
                ("Entretien en retard fictif", -1, None)]):
            db.execute("""INSERT INTO tache (titre, zone_id, consignes, echeance, priorite, statut, revision,
                cree_par, cree_le, modifie_le, cle_requete, empreinte_requete)
                VALUES (?, (SELECT MIN(id) FROM zone_plan), 'Observer', ?, ?, 'a_faire', 1,
                      'recette', '2026-01-01', '2026-01-01', ?, ?)""",
                       (title, (day + timedelta(days=offset)).isoformat(), priority, f"recette-{n}", f"trace-{n}"))
    return day


def scope(html, fragment, end):
    return html.split(fragment, 1)[1].split(end, 1)[0]


def expect_metric(html, name, value):
    assert re.search(rf'<span>{name}</span>\s*<strong>{value}</strong>', html), name


def check_activity_intervals(admin):
    period = {"periode":"personnalisee", "date_debut":"2026-01-01", "date_fin":"2026-01-24"}
    overview = http["get"](admin, http["url"](ADMIN, **period))
    for key, expected in [("demandes-2026-01-03", [1]), ("demandes-2026-01-05", [2,3,4]), ("demandes", [1,2,3,4])]:
        target = overview.link(ADMIN, **period, detail=key)
        if key != "demandes":
            graph = http["Page"](scope(overview.html, 'class="dash-bars"', '</ol>'))
            assert target in graph.links and re.search(rf'<b>{len(expected)}</b>', graph.html)
        view = http["get"](admin, target)
        records = http["Page"](scope(view.html, 'class="dash-detail-list"', '</ul>'))
        assert sorted(int(http["target_parts"](url)[1]['id']) for url in records.links) == expected
        record = http["get"](admin, records.links[0])
        back = record.link(ADMIN, **period, detail=key)
        assert back.endswith('#detail')
        reopened = http["get"](admin, back)
        assert scope(view.html, 'class="dash-detail-list"', '</ul>') == scope(reopened.html, 'class="dash-detail-list"', '</ul>')
        editing = http["get"](admin, record.link("/admin/demandes/modifier"))
        assert editing.link(ADMIN, **period, detail=key) == back
    print("Activité · intervalle des 3–4 janvier (1 dossier), des 5–6 (3) et série entière (4) : "
          "identifiants exacts et retour à la même liste depuis la fiche et sa correction.")


def check_observation(admin, project, day):
    detail_url = CUSTOM + "&detail=cheptel-inconnu"
    unknown = http["get"](admin, detail_url)
    mount_url = unknown.link("/admin/montures/2")
    mount = http["get"](admin, mount_url)
    edit = mount.link("/admin/montures/2/modifier")
    form, _ = admin.expect(edit)
    _, saved = admin.expect(edit, 303, {
        "csrf": helpers["csrf"](form), "cle": helpers["fiche_key"](form), "revision": 1,
        "disponibilite": "exempte", "disponibilite_le": day.isoformat(),
        "motif_disponibilite": "Observation de recette", "nom": "Bambou fictif",
    })
    assert http["target_parts"](saved)[0] == "/admin/montures/2"
    rows = http["rows"](project, """SELECT id FROM equide WHERE archive_le IS NULL AND disponibilite_le=?
                         AND disponibilite='exempte' ORDER BY id""", (day.isoformat(),))
    assert rows == [(1,), (2,)]
    updated = http["get"](admin, CUSTOM + "&detail=cheptel-exempte")
    detail = scope(updated.html, 'id="titre-detail"', "</section>")
    assert f"Exemption déclarée · {len(rows)}" in detail and "Bambou fictif" in detail
    for (record_id,) in rows:
        updated.link(f"/admin/montures/{record_id}")
    assert "À renseigner · 0" in scope(http["get"](admin, detail_url).html, 'id="titre-detail"', '</section>')
    expect_metric(updated.html, "Cheptel actif", 2)
    print("Skill indicateurs · fiche n° 2 actualisée via formulaire ; exemptions 1 → 2, état inconnu 1 → 0, "
          "cheptel actif 2 ; identifiants 1 et 2 vérifiés dans SQLite et dans le détail.")


def check_unassigned_tasks(admin, project, day):
    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db, db:
        for state in ("a_completer", "archivee"):
            db.execute("""INSERT INTO tache (titre,echeance,statut,preparation,revision,cree_par,
                cree_le,modifie_le,cle_requete,empreinte_requete) VALUES (?,?,'a_faire',?,1,'recette',?,?,?,?)""",
                       (state, day.isoformat(), state, day.isoformat(), day.isoformat(), state, state))
    for first, last, expected in [
            (day - timedelta(days=1), day + timedelta(days=2), [3, 2]),
            (day, day, []),
            (day + timedelta(days=2), day + timedelta(days=2), [2])]:
        period = {"periode": "personnalisee", "date_debut": first.isoformat(), "date_fin": last.isoformat()}
        page = http["get"](admin, http["url"](ADMIN, **period))
        coverage = http["Page"](scope(page.html, "<dt>Encadrement</dt>", "</dd>"))
        detail = coverage.link(ADMIN, **period, detail="sans-responsable")
        assert re.search(rf">{len(expected)} tâches? à échéance", coverage.html)
        entries = http["Page"](scope(http["get"](admin, detail).html, 'id="titre-detail"', "</section>"))
        assert f"Tâches sans responsable · {len(expected)}" in entries.html
        links = [h for h in entries.links if http["target_parts"](h)[0] == http["TASK"]]
        assert [int(http["target_parts"](h)[1]["suivi"]) for h in links] == expected
        for link in links:
            back = http["get"](admin, link).link(ADMIN, **period, detail="sans-responsable")
            assert back.endswith("#detail")
    print("Encadrement · chevauchement de période, date sans résultat et bornes inclusives : 2, 0 et 1 "
          "tâches ; identifiants, affectation, préparations, archives et retour au détail vérifiés.")


def check_page_return(admin, project):
    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db, db:
        db.executemany("INSERT INTO equide(nom) VALUES(?)", [(f"Pagination fictive {i:02}",) for i in range(26)])
    detail = http["get"](admin, CUSTOM + "&detail=cheptel&page=2")
    record = http["get"](admin, detail.link("/admin/montures/29"))
    assert any(http["target_parts"](url) == ("/admin", {"periode": "personnalisee", "date_debut": "2026-01-05",
               "date_fin": "2026-01-05", "detail": "cheptel", "page": "2"}) for url in record.links)
    cross_year = http["get"](admin, CUSTOM.replace("date_debut=2026-01-05", "date_debut=2025-12-31"))
    bars = scope(cross_year.html, 'class="dash-bars"', '</ol>')
    assert "31/12/2025" in bars and "01/01/2026" in bars
    print("Pagination · retour depuis la monture n° 29 sur la deuxième page de l’indicateur ; bornes de deux années explicites.")


def check_http(admin, base, project, assignee, day):
    page = http["get"](admin, CUSTOM)
    assert page.html.index('id="titre-analyse"') < page.html.index('id="titre-traiter"') < page.html.index('id="titre-outils"')
    for label, count in (("Demandes reçues", 2), ("Cheptel actif", 2), ("Tâches à échéance", 0), ("Personnes affectées", 0)):
        expect_metric(page.html, label, count)
    data = http["get"](admin, CUSTOM + "&detail=demandes")
    detail = scope(data.html, 'id="titre-detail"', "</section>")
    assert "Contact fictif 2" in detail and "Contact fictif 3" in detail
    assert all(f"Contact fictif {i}" not in detail for i in [1, 4, 5])
    check_activity_intervals(admin)
    assert "Amande fictive" in scope(http["get"](admin, CUSTOM + "&detail=cheptel-exempte").html, 'id="titre-detail"', "</section>")
    assert "Bambou fictif" in scope(http["get"](admin, CUSTOM + "&detail=cheptel-inconnu").html, 'id="titre-detail"', "</section>")
    assert "Ancienne fiche fictive" not in http["get"](admin, CUSTOM + "&detail=cheptel").html
    check_observation(admin, project, day)
    empty = http["get"](admin, CUSTOM.replace("2026-01-05", "2025-01-01"))
    expect_metric(empty.html, "Demandes reçues", 0)
    expect_metric(empty.html, "Cheptel actif", 2)
    assert "Capacité à renseigner" in empty.html and "Données indisponibles" in empty.html
    admin.expect(CUSTOM.replace("date_fin=2026-01-05", "date_fin=2026-01-01"), 422)
    admin.expect(CUSTOM.replace("date_debut=2026-01-05", "date_debut=2026-02-31"), 422)
    today = http["get"](admin, TODAY)
    appointments = scope(today.html, 'id="titre-rendezvous"', "</section>")
    assert "Contact fictif 5" not in appointments and appointments.index("09:00") < appointments.index("12:00")
    for filter_name, keep, omit in [
            ("urgences", "Urgence déclarée fictive", "Entretien en retard fictif"),
            ("retards", "Entretien en retard fictif", "Urgence déclarée fictive")]:
        for route in [ADMIN, TODAY]:
            listing = scope(http["get"](admin, route + "?decision=" + filter_name).html, 'class="adm-work-list"', '</ul>')
            assert keep in listing and omit not in listing
    start = TODAY + "?decision=affecter"
    task = http["get"](admin, start).link(http["TASK"], suivi=1)
    _, saved = http["submit"](admin, http["get"](admin, task), "affectation", revision=1, collaborateur_id=assignee)
    assert start in http["get"](admin, saved).links
    for route in [ADMIN, TODAY]:
        listing = scope(http["get"](admin, route + "?decision=affecter").html, 'class="adm-work-list"', '</ul>')
        assert "Affecter la sellerie fictive" not in listing
    current = http["get"](admin, "/admin?periode=jour")
    expect_metric(current.html, "Tâches à échéance", 1)
    expect_metric(current.html, "Personnes affectées", 1)
    assert http["rows"](project, "SELECT collaborateur_id, revision FROM tache WHERE id=1") == [(assignee, 2)]
    reader = http["coordination"]["login_colleague"](base, "theo.recette")
    reader.expect(CUSTOM, 403)
    reader.expect(TODAY, 403)
    print("HTTP · indicateurs, bornes locales inclusives, archive, inconnues, urgences, rendez-vous triés, accès, affectation et persistance réussis.")
    for label, path in [("accueil", ADMIN), ("filtre", CUSTOM), ("fiche", task)]:
        values = []
        for _ in range(10):
            t = perf_counter()
            admin.expect(path)
            values.append(1000 * (perf_counter() - t))
        print(f"HTTP local · {label}, 10 requêtes : médiane {median(values):.1f} ms, maximum {max(values):.1f} ms.")


def check_browser(base, credentials, axe, captures):
    suite = runpy.run_path(str(ROOT / "scripts/recette-demandes-navigateur.py"))
    cli, quality = suite["client"], suite["quality"]
    report = {}
    with quality["browser_endpoint"](None) as endpoint:
        browser = quality["Browser"](endpoint, base + "/")
        with closing(browser.ws):
            cli["goto"](browser, "/admin/connexion")
            browser.set("[name=username]", credentials[0])
            browser.set("[name=password]", credentials[1])
            browser.click("main button[type=submit]")
            browser.until("!!document.querySelector('.dash-metric')")
            for name, path in [("accueil", ADMIN), ("filtre", CUSTOM), ("détail", CUSTOM + "&detail=cheptel-exempte"),
                               ("aujourd-hui", TODAY)]:
                cli["goto"](browser, path)
                for width in [1440, 768, 320]:
                    browser.dims(width, 900)
                    browser.until(f"innerWidth==={width}")
                    browser.check("document.documentElement.scrollWidth<=innerWidth", f"{name}, {width} px")
                cli["axe_check"](browser, axe.read_text(encoding="utf-8"), report, name)
                if report[name]["violations"]:
                    for finding in report[name]["violations"]:
                        for target in finding["nodes"]:
                            print(browser.js("(() => {const e=document.querySelector(" + json.dumps(target[0]) +
                                  ");return [e?.outerHTML.slice(0,200),e?.getBoundingClientRect().toJSON()]})()"))
                    raise AssertionError((name, report[name]["violations"]))
                if captures and name in ["accueil", "aujourd-hui"]:
                    browser.dims(1440, 1000)
                    browser.shot(captures, name)
            cli["goto"](browser, ADMIN)
            suite["tab_to"](browser, ".dash-custom summary")
            browser.call("Input.dispatchKeyEvent", {"type": "keyDown", "key": " ", "code": "Space",
                                                     "windowsVirtualKeyCode": 32, "text": " "})
            browser.call("Input.dispatchKeyEvent", {"type": "keyUp", "key": " ", "code": "Space",
                                                     "windowsVirtualKeyCode": 32})
            browser.until("document.querySelector('.dash-custom').open")
            origin = browser.js("performance.timeOrigin")
            suite["activate"](browser, ".dash-metric[data-domain=chevaux]")
            browser.until("document.querySelector('#titre-detail')?.textContent.includes('Cheptel actif')")
            browser.check(f"performance.timeOrigin === {origin}", "détail chargé sans navigation complète")
            suite["activate"](browser, ".dash-detail-list a")
            browser.until("location.pathname.startsWith('/admin/montures/')")
            cli["goto"](browser, CUSTOM)
            origin = browser.js("performance.timeOrigin")
            suite["activate"](browser, ".dash-bar-lane")
            browser.until("document.querySelector('#titre-detail')?.textContent.includes('Demandes reçues le 05/01/2026 · 2')")
            browser.check(f"performance.timeOrigin === {origin}", "intervalle du graphique ouvert sans rechargement")
            suite["activate"](browser, ".dash-detail-list a")
            browser.until("location.pathname==='/admin/demandes/fiche'")
            suite["activate"](browser, "main a[href*='detail=demandes-2026-01-05']")
            browser.until("location.hash==='#detail' && document.querySelectorAll('.dash-detail-list li').length===2")
            print("Navigateur", browser.js("navigator.userAgent.match(/Chrome\\/[0-9.]+/)[0]"))
            times = {"accueil": [], "filtre AJAX": [], "fiche": []}
            for _ in range(7):
                cli["goto"](browser, ADMIN)
                times["accueil"].append(browser.js("performance.getEntriesByType('navigation')[0].loadEventEnd"))
                browser.js("window.debutChrono=performance.now()")
                browser.click(".dash-tabs a[href*=mois]")
                browser.until("location.search==='?periode=mois' && !document.querySelector('[aria-busy=true]')")
                times["filtre AJAX"].append(browser.js("performance.now()-window.debutChrono"))
                cli["goto"](browser, "/admin/montures/2")
                times["fiche"].append(browser.js("performance.getEntriesByType('navigation')[0].loadEventEnd"))
            for label, durations in times.items():
                print(f"Chromium local · {label}, 7 répétitions : médiane {median(durations):.1f} ms, "
                      f"maximum {max(durations):.1f} ms.")
            assert not browser.errors, browser.errors
            print(f"Chromium · {browser.checks} contrôles, clavier, 320/768/1440 px, 4 états sans violation automatique WCAG A/AA.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--axe", type=Path, help="Active les parcours Chromium avec cette copie locale d’axe-core.")
    parser.add_argument("--captures", type=Path)
    args = parser.parse_args()
    binary = args.php.resolve()
    php = [str(binary), "-n", "-d", f"extension_dir={binary.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-adm01-dashboard-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            assignee, _ = http["coordination"]["create_people"](admin, project)
            day = seed(project)
            try:
                check_http(admin, base, project, assignee, day)
                if args.axe:
                    check_browser(base, credentials, args.axe, args.captures)
                check_unassigned_tasks(admin, project, day)
                check_page_return(admin, project)
            except Exception:
                print("\n".join(line for line in (project / "php.log").read_text(encoding="utf-8", errors="replace").splitlines()
                                if "Exception" in line or "Warning" in line or "Error" in line))
                raise


if __name__ == "__main__":
    main()
