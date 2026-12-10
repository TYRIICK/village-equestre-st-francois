"""Exerce le registre des montures sur une copie locale jetable."""

import argparse
from contextlib import closing, contextmanager
from html import escape
from html.parser import HTMLParser
from http.cookiejar import CookieJar
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
from tempfile import TemporaryDirectory
import time
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import (
    HTTPRedirectHandler,
    HTTPCookieProcessor,
    ProxyHandler,
    build_opener,
)


ROOT = Path(__file__).resolve().parents[1]
LIST = "/admin/montures"
NEW = LIST + "/nouvelle"
LOGIN = "/admin/connexion"
LOGOUT = "/admin/deconnexion"


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class CsrfField(HTMLParser):
    token = None

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag == "input" and attributes.get("name") == "csrf":
            self.token = attributes.get("value")


def csrf(html):
    field = CsrfField()
    field.feed(html)
    if not field.token:
        raise AssertionError("Jeton CSRF absent du formulaire.")
    return field.token


def fiche_key(html):
    match = re.search(r'name="cle" value="([a-f0-9]{32})"', html)
    assert match, "Clé d’opération de la fiche absente"
    return match[1]


class Client:
    def __init__(self, base):
        self.base = base
        self.cookies = CookieJar()
        self.opener = build_opener(ProxyHandler({}), NoRedirect(), HTTPCookieProcessor(self.cookies))

    def expect(self, path, status=200, data=None, location=None):
        payload = urlencode(data).encode() if data is not None else None
        try:
            response = self.opener.open(self.base + path, data=payload, timeout=5)
        except HTTPError as error:
            response = error
        with response:
            method = "POST" if data is not None else "GET"
            assert response.code == status, f"{method} {path}: HTTP {response.code}, attendu {status}"
            redirect = response.headers.get("Location")
            if location is not None:
                assert redirect == location, f"{path}: redirection {redirect!r}, attendue {location!r}"
            return response.read().decode("utf-8"), redirect

    def login(self, username, password):
        form, _ = self.expect(LOGIN)
        self.expect(
            LOGIN, 303, {"username": username, "password": password, "csrf": csrf(form)}, "/admin"
        )


def create_test_project(project, php, env):
    for directory in ("app", "public", "prototype", "migrations", "config"):
        shutil.copytree(ROOT / directory, project / directory)
    (project / "scripts").mkdir()
    shutil.copyfile(ROOT / "scripts/provision-admin.php", project / "scripts/provision-admin.php")
    result = subprocess.run(
        [*php, str(project / "scripts/provision-admin.php")],
        cwd=project, env=env, check=True, capture_output=True, timeout=10,
    )
    if env.get("KARUKERA_DICTEE_DEMO") == "1":
        (project / ".local/dictee-demo").write_text("fixture", encoding="ascii")
    return result.stdout.decode("utf-8").splitlines()


@contextmanager
def serve(project, php, env):
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        port = listener.getsockname()[1]
    with (project / "php.log").open("wb") as log:
        process = subprocess.Popen(
            [*php, "-d", "upload_max_filesize=16M", "-d", "post_max_size=18M",
             "-d", "display_errors=0", "-d", "log_errors=1",
             "-S", f"127.0.0.1:{port}", "-t", str(project / "public"),
             str(project / "public/index.php")],
            cwd=project, env=env, stdin=subprocess.DEVNULL, stdout=log, stderr=subprocess.STDOUT,
        )
        try:
            deadline = time.monotonic() + 8
            while process.poll() is None and time.monotonic() < deadline:
                try:
                    with socket.create_connection(("127.0.0.1", port), timeout=0.25):
                        break
                except OSError:
                    time.sleep(0.1)
            else:
                raise RuntimeError("Le serveur de recette n’a pas démarré.")
            yield f"http://127.0.0.1:{port}"
        finally:
            if process.poll() is None:
                process.terminate()
            process.wait(timeout=5)


def equides(project):
    database = (project / ".local/admin-auth.sqlite").as_uri() + "?mode=ro"
    with closing(sqlite3.connect(database, uri=True)) as connection:
        return connection.execute(
            "SELECT id, nom, type_equide, reference_identification FROM equide ORDER BY id"
        ).fetchall()


def check_first_run(project, php, env, username, password):
    with serve(project, php, env) as base:
        client = Client(base)
        client.expect(LIST, 303, location=LOGIN)
        client.expect(NEW, 303, {"nom": "Anonyme"}, LOGIN)
        client.login(username, password)

        dashboard, _ = client.expect("/admin")
        assert LIST in dashboard, "Lien Montures absent du tableau de bord."
        empty, _ = client.expect(LIST)
        assert "aucune monture" in empty.lower() and equides(project) == []

        form, _ = client.expect(NEW)
        token = csrf(form)
        client.expect(NEW, 403, {"nom": "Sans jeton"})
        client.expect(NEW, 422, {"csrf": token, "cle": fiche_key(form), "nom": "A" * 121})
        client.expect(NEW, 422, {"csrf": token, "cle": fiche_key(form), "nom[]": "Valeur mal formée"})
        assert equides(project) == [], "Une demande refusée a créé une ligne."

        name, kind, reference = "Écume & Grise", "Poney", "KH-RECETTE"
        _, detail_path = client.expect(NEW, 303, {
            "csrf": token, "cle": fiche_key(form), "nom": name, "type_equide": kind, "reference_identification": reference,
        })
        assert detail_path and re.fullmatch(r"/admin/montures/[1-9][0-9]*", detail_path)
        equide_id = int(detail_path.rsplit("/", 1)[1])
        assert equides(project) == [(equide_id, name, kind, reference)]
        listing, _ = client.expect(LIST)
        assert escape(name) in listing and detail_path in listing
        detail, _ = client.expect(detail_path)
        assert escape(name) in detail and kind in detail and reference in detail
        client.expect(LIST + f"/{equide_id + 100}", 404)

        edit_path = detail_path + "/modifier"
        edit_form, _ = client.expect(edit_path)
        assert escape(name) in edit_form and reference in edit_form
        updated_name, updated_reference = "Écume révisée", "KH-RECETTE-2"
        client.expect(edit_path, 303, {
            "csrf": csrf(edit_form), "cle": fiche_key(edit_form), "revision": 1, "nom": updated_name, "type_equide": "",
            "reference_identification": updated_reference,
        }, detail_path)
        expected = (equide_id, updated_name, None, updated_reference)
        assert equides(project) == [expected]
        detail, _ = client.expect(detail_path)
        assert updated_name in detail and updated_reference in detail
        old_cookies = list(client.cookies)
        client.expect(LOGOUT, 303, {"csrf": csrf(detail)}, LOGIN)
        client.expect(detail_path, 303, location=LOGIN)
        client.cookies.clear()
        for cookie in old_cookies:
            client.cookies.set_cookie(cookie)
        client.expect(detail_path, 303, location=LOGIN)
        return detail_path, expected


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}",
           "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}

    with TemporaryDirectory(prefix="karukera-montures-") as directory:
        project = Path(directory)
        username, password = create_test_project(project, php, env)
        detail_path, expected = check_first_run(project, php, env, username, password)
        print("HTTP et SQLite : accès, état vide, CSRF, validation, création, liste, fiche et modification.")
        with serve(project, php, env) as base:
            client = Client(base)
            client.login(username, password)
            detail, _ = client.expect(detail_path)
            assert expected[1] in detail and expected[3] in detail
            assert equides(project) == [expected]
        print("Redémarrage : compte et monture conservés. Connexion et déconnexion vérifiées.")


if __name__ == "__main__":
    main()
