"""Vérifie les parcours HTTP de la visite fictive avec une base locale jetable."""

import argparse
from contextlib import closing
import os
from pathlib import Path
import runpy
import sqlite3
from tempfile import TemporaryDirectory
from urllib.request import Request


navigation = runpy.run_path(str(Path(__file__).with_name("recette-consolidation.py")))
coordination = navigation["coordination"]
helpers = navigation["helpers"]
get = navigation["get"]
Client = helpers["Client"]
PUBLIC = "/visite-village"
INTERNAL = "/admin/visite-village"
AURUM = "/visite-aurum"
INTERNAL_AURUM = "/admin/visite-aurum"
PLAN = "/admin/vue-haras"
MODULES = ("/admin/visite/suivi.js", "/admin/visite/suiviDonnees.js")


def snapshot(project):
    uri = (project / ".local/admin-auth.sqlite").as_uri() + "?mode=ro"
    with closing(sqlite3.connect(uri, uri=True)) as db:
        return tuple(db.iterdump())


def check_head(client, path, content_type, private=False):
    request = Request(client.base + path, method="HEAD")
    with client.opener.open(request, timeout=5) as response:
        assert response.status == 200 and response.read() == b"", path
        assert response.headers.get_content_type() == content_type, path
        if private:
            assert "no-store" in response.headers["Cache-Control"], path


def check_visit(project, base, credentials):
    visitor = Client(base)
    before_public = snapshot(project)
    for path, target in (("/", "/#infos-pratiques"), ("/client-vitrine.html", "/client-vitrine.html?apercu=chimen#parcours"), ("/plan-et-acces", "/plan-et-acces")):
        entry = get(visitor, path).link(PUBLIC)
        visit = get(visitor, entry)
        assert target in visit.links and "fictif" in visit.html.lower()
        assert 'id="visite-suivi"' not in visit.html
        assert all(module not in visit.html for module in MODULES)
    check_head(visitor, PUBLIC, "text/html")
    for path, content_type in (("/assets/visite-village.css", "text/css"), ("/js/visite-village.js", "text/javascript")):
        check_head(visitor, path, content_type)
        assert visitor.expect(path)[0].strip(), path
    visitor.expect(PUBLIC, 405, {"version": "2"})
    visitor.expect(AURUM, 405, {"version": "2"})
    for query, back in (("?depuis=pratique", "/plan-et-acces"), ("?depuis=accueil", "/#infos-pratiques"), ("", "/client-vitrine.html#parcours")):
        body, _ = visitor.expect(AURUM + query, 503)
        diagnostic = navigation["Page"](body)
        assert back in diagnostic.links and PUBLIC + query in diagnostic.links
        assert "reconstruit" in body
    assert snapshot(project) == before_public, "La visite publique a modifié la base."
    for path in (INTERNAL, INTERNAL_AURUM, *MODULES):
        visitor.expect(path, 303, location=helpers["LOGIN"])

    admin = Client(base)
    admin.login(*credentials)
    coordination["create_people"](admin, project)
    colleague = coordination["login_colleague"](base, "manon.recette")
    for path in (INTERNAL, INTERNAL_AURUM, *MODULES):
        colleague.expect(path, 403)

    before_admin = snapshot(project)
    zone_id = coordination["rows"](project, "SELECT min(id) FROM zone_plan")[0][0]
    origin = PLAN + "?zone=" + str(zone_id)
    entry = get(admin, origin).link(INTERNAL, retour=origin)
    aurum_entry = get(admin, origin).link(INTERNAL_AURUM, retour=origin)
    diagnostic = navigation["Page"](admin.expect(aurum_entry, 503)[0])
    assert entry in diagnostic.links and origin in diagnostic.links
    built = project / ".local/aurum"
    built.mkdir()
    for name in ("visite.html", "visite-public.html"):
        (built / name).write_text("<html>{{KARUKERA_NONCE}}{{KARUKERA_RETURN}}", encoding="utf-8")
    for client, route, fallback in ((visitor, AURUM, PUBLIC), (admin, aurum_entry, entry)):
        body, _ = client.expect(route, 503)
        assert "incomplet" in body and fallback in navigation["Page"](body).links
    page = get(admin, entry)
    assert origin in page.links and MODULES[0] in page.html, entry
    assert 'id="visite-suivi"' in page.html and "fictif" in page.html.lower()
    check_head(admin, INTERNAL, "text/html", private=True)
    for module in MODULES:
        check_head(admin, module, "text/javascript", private=True)
        source, _ = admin.expect(module)
        assert source.strip() and "<?php" not in source, module
    for path in (INTERNAL, INTERNAL_AURUM, *MODULES):
        admin.expect(path, 405, {"action": "enregistrer"})
    assert snapshot(project) == before_admin, "Le suivi fictif a modifié la base métier."

    dashboard = get(admin, "/admin")
    admin.expect(helpers["LOGOUT"], 303, {"csrf": helpers["csrf"](dashboard.html)}, helpers["LOGIN"])
    for path in (INTERNAL, INTERNAL_AURUM, *MODULES):
        admin.expect(path, 303, location=helpers["LOGIN"])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_AURUM_LOCAL_DEMO": "1"}
    with TemporaryDirectory(prefix="karukera-visite-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            check_visit(project, base, credentials)
    print("Visite fictive vérifiée sur boucle locale : liens aller-retour, ressources, droits, méthodes et intégrité SQLite.")


if __name__ == "__main__":
    main()
