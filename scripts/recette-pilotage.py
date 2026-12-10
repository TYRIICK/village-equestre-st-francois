"""Vérifie les indicateurs ADM-01 et leur passage aux fiches, dans une copie SQLite fictive."""

import argparse
from contextlib import closing
from datetime import datetime, timedelta, timezone
from html import unescape
import os
from pathlib import Path
import re
import runpy
import sqlite3
from tempfile import TemporaryDirectory
from time import perf_counter
from urllib.parse import parse_qs, urlsplit


ROOT = Path(__file__).resolve().parents[1]
coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
helpers = coord["helpers"]
TODAY = coord["TODAY"]
TEST_PERIOD = "/admin?periode=personnalisee&date_debut=2026-05-04&date_fin=2026-05-04"


def fixtures(project, day):
    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db, db:
        db.execute("PRAGMA foreign_keys = ON")
        db.executemany("INSERT INTO equide(nom, disponibilite, motif_disponibilite, disponibilite_le, archive_le) VALUES(?,?,?,?,?)", [
            ("Lagon fictif", "exempte", "Repos et suivi", day, None),
            ("Mangrove fictive", "disponible", None, "2024-01-08", None), ("Ancienne fiche", "disponible", None, day, day),
        ])
        for name, instant, archived in [
                ("Avant la période", "2026-05-04T03:59:59Z", None),
                ("Dossier inclus", "2026-05-04T04:00:00Z", None),
                ("Deuxième dossier", "2026-05-05T03:59:59Z", None),
                ("Après la période", "2026-05-05T04:00:00Z", None),
                ("Dossier archivé", "2026-05-04T06:00:00Z", day)]:
            db.execute("""INSERT INTO reservation(canal, statut, cree_par, modifie_par, cree_le, modifie_le,
                contact_nom_declare, capture_progressive, archivee_le) VALUES('telephone','demande',
                'recette','recette',?,?,?,1,?)""", (instant, instant, name, archived))


def elapsed(client, path):
    begun = perf_counter()
    html, _ = client.expect(path)
    return html, (perf_counter() - begun) * 1000


def detail(html):
    return html.split('id="detail"', 1)[1].split("</section>", 1)[0]


def verify_maintenance(client, day):
    task = coord["TASK"]
    yesterday = (datetime.fromisoformat(day) - timedelta(days=1)).date().isoformat()
    for domain, title, deadline in (("terrain", "Sol du paddock fictif", yesterday),
                                    ("materiel", "Sangle fictive à vérifier", day)):
        values = coord["form"](client, task, "capturer") | {"titre": title, "domaine": domain,
                  "consignes": "Vérifier sur place", "echeance": deadline}
        _, record = client.expect(task, 303, values)
        change = coord["form"](client, record, "completer") | values | {"action": "planifier", "revision": "1"}
        client.expect(record, 303, change)
    for page in (TODAY, "/admin"):
        for decision, domain, title in (("jour", "chevaux", "Pansage de recette"),
                                        ("jour", "materiel", "Sangle fictive à vérifier"),
                                        ("retards", "terrain", "Sol du paddock fictif")):
            path = page + f"?decision={decision}&entretien={domain}"
            html = client.expect(path)[0]
            queue = html.split('class="adm-work-list"', 1)[1].split("</ul>", 1)[0]
            assert queue.count('class="adm-work-title"') == 1 and title in queue, path
            href = unescape(re.search(r'class="adm-work-title"[^>]+href="([^"]+)', queue)[1])
            return_page = unescape(client.expect(href)[0])
            links = [urlsplit(link) for link in re.findall(r'href="([^"]+)"', return_page)]
            assert any(link.path == page and parse_qs(link.query).get("decision") == [decision]
                       and parse_qs(link.query).get("entretien") == [domain] for link in links), href
        empty = client.expect(page + "?decision=retards&entretien=chevaux")[0]
        assert "Aucun élément dans cette sélection." in empty
    print("Entretien : les tâches et le retour à la sélection concordent sur les deux vues par domaine et échéance.")


def verify(client):
    initial, load_ms = elapsed(client, "/admin")
    assert initial.index(">Vue d’ensemble<") < initial.index(">À traiter<")
    assert 'href="/admin/demandes"' in initial and 'data-adm-dictee' in initial
    assert "Capacité à renseigner" in initial and "Aucune source de paiements enregistrés" in initial
    period, filter_ms = elapsed(client, TEST_PERIOD + "&detail=demandes")
    assert "Demandes reçues · 2" in detail(period)
    assert "Dossier inclus" in detail(period) and "Deuxième dossier" in detail(period)
    assert all(name not in detail(period) for name in ("Avant la période", "Après la période", "Dossier archivé"))
    assert re.search(r'class="dash-bar-lane"[^>]*>\s*<b>2</b>', period)
    later, _ = elapsed(client, TEST_PERIOD.replace("05-04", "05-05") + "&detail=demandes")
    assert "Demandes reçues · 1" in detail(later) and "Après la période" in detail(later)
    assert re.search(r'class="dash-bar-lane"[^>]*>\s*<b>1</b>', later)
    filtered, _ = elapsed(client, TEST_PERIOD + "&detail=cheptel-exempte")
    assert "Exemption déclarée · 1" in detail(filtered) and "Lagon fictif" in detail(filtered)
    href = unescape(re.search(r'<li><a href="([^"]+)', detail(filtered))[1])
    horse, file_ms = elapsed(client, href)
    assert "Lagon fictif" in horse
    assert "À renseigner · 1" in detail(client.expect(TEST_PERIOD + "&detail=cheptel-inconnu")[0])
    assert "Cheptel actif · 2" in detail(client.expect(TEST_PERIOD + "&detail=cheptel")[0])
    invalid, _ = client.expect("/admin?periode=personnalisee&date_debut=abc", 422)
    assert 'role="alert"' in invalid and 'value="abc"' in invalid

    day = datetime.now(timezone(timedelta(hours=-4))).date().isoformat()
    signal = coord["form"](client, coord["REPORT"], "signalement") | {"ressource": "equide:1", "details": "Observer le pansage fictif"}
    _, create = client.expect(coord["REPORT"], 303, signal)
    for path in (TODAY, "/admin"):
        assert "Observer le pansage fictif" in client.expect(path + "?decision=signalements")[0]
    signal_id = create.rsplit("=", 1)[-1]
    data = coord["form"](client, create, "tache") | {"signalement_id": signal_id, "titre": "Pansage de recette",
              "consignes": "Relever les observations.", "echeance": day, "priorite": "Critique"}
    _, task = client.expect(create, 303, data)
    assert "Pansage de recette" in client.expect(task)[0]
    for path in (TODAY, "/admin"):
        rows = client.expect(path + "?decision=urgences")[0]
        assert rows.count('class="adm-work-title"') == 1 and "Pansage de recette" in rows and "Urgent" in rows
        assert 'data-domain="chevaux"' in rows
        assert "Observer le pansage fictif" not in client.expect(path + "?decision=signalements")[0]
    verify_maintenance(client, day)
    print(f"HTTP sur boucle locale · ouverture {load_ms:.1f} ms · filtre et détail {filter_ms:.1f} ms · ouverture monture {file_ms:.1f} ms.")


def browser_check(base, credentials, captures, axe):
    import base64
    checks = runpy.run_path(str(ROOT / "scripts/recette-demandes-navigateur.py"))
    quality, web = checks["quality"], checks["client"]
    report = {}
    with quality["browser_endpoint"](None) as endpoint:
        browser = quality["Browser"](endpoint, base + "/")
        with closing(browser.ws):
            web["goto"](browser, "/admin/connexion")
            browser.set("[name=username]", credentials[0])
            browser.set("[name=password]", credentials[1])
            browser.click("main button[type=submit]")
            browser.until("!!document.querySelector('.dash-tabs')")
            origin = browser.js("performance.timeOrigin")
            checks["activate"](browser, ".dash-tabs a[href*='mois']")
            browser.until("location.search==='?periode=mois' && !document.querySelector('[aria-busy=true]')")
            browser.check(f"performance.timeOrigin==={origin} && document.activeElement.matches('.dash-tabs a[aria-current]')",
                          "Filtre clavier sans rechargement, focus conservé")
            web["goto"](browser, TEST_PERIOD)
            for path, prefix in ((TEST_PERIOD, "tableau-de-bord"), (TODAY, "aujourdhui")):
                web["goto"](browser, path)
                checks["check_page"](browser, axe.read_text(encoding="utf-8"), report, prefix)
                for width in [1440, 360]:
                    browser.dims(width, 960)
                    browser.js("scrollTo({top:0,behavior:'instant'})")
                    image = browser.call("Page.captureScreenshot", {"format": "png"})
                    (captures / f"{prefix}-{width}.png").write_bytes(base64.b64decode(image["data"]))
            assert not any(v["violations"] for v in report.values()), report
            print(f"{browser.checks} contrôles Chromium. Axe sur les deux vues, captures {captures}.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--captures", type=Path)
    parser.add_argument("--axe", type=Path)
    args = parser.parse_args()
    if bool(args.captures) != bool(args.axe):
        parser.error("--captures et --axe s’utilisent ensemble")
    php = [str(args.php), "-n", "-d", f"extension_dir={args.php.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-pilotage-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            fixtures(project, datetime.now(timezone(timedelta(hours=-4))).date().isoformat())
            verify(admin)
            if args.captures:
                args.captures.mkdir(parents=True, exist_ok=True)
                browser_check(base, credentials, args.captures, args.axe)
    print("Indicateurs, bornes locales, archives, états déclarés et file partagée vérifiés.")


if __name__ == "__main__":
    main()
