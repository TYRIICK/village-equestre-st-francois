"""Vérifie les contrats PHP du parcours ordinaire et de l’étude avec deux bases fictives."""

import argparse
from contextlib import ExitStack, closing
import hashlib
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import re
import runpy
import shutil
import sqlite3
import subprocess
from tempfile import TemporaryDirectory
from urllib.error import HTTPError
from urllib.request import HTTPCookieProcessor, ProxyHandler, Request, build_opener


ROOT = Path(__file__).resolve().parents[1]
ROUTES = ("/activites", "/la-rencontre", "/plan-et-acces", "/groupes", "/visite-aurum", "/js/front-titres.js")
MODULES = ("/admin/visite/suivi.js", "/admin/visite/suiviDonnees.js")
ARTIFACTS = ("visite.html", "visite-public.html", "front-titres.js", "visite-relief.webp", "visite-relief-600.webp")


def database_state(project):
    uri = (project / ".local/admin-auth.sqlite").resolve().as_uri() + "?mode=ro"
    with closing(sqlite3.connect(uri, uri=True)) as database:
        return tuple(database.iterdump())


def prepare_copy(source, project, php, environment):
    for folder in ("app", "public", "prototype", "config", "migrations"):
        shutil.copytree(source / folder, project / folder, ignore=shutil.ignore_patterns("node_modules", "__pycache__"))
    scripts = project / "scripts"
    scripts.mkdir()
    provision = scripts / "provision-admin.php"
    shutil.copyfile(source / "scripts/provision-admin.php", provision)
    result = subprocess.run([*php, str(provision)], cwd=project, env=environment, capture_output=True, check=True)
    destination = project / ".local/aurum"
    destination.mkdir()
    for name in ARTIFACTS:
        shutil.copyfile(source / ".local/aurum" / name, destination / name)
    return result.stdout.decode("utf-8").splitlines()


def test_contracts(source, executable):
    montures = runpy.run_path(str(source / "scripts/recette-montures.py"))
    coordination = runpy.run_path(str(source / "scripts/recette-coordination.py"))
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    checks = []

    def check(label, condition):
        if not condition:
            raise AssertionError(label)
        checks.append(label)

    def request(opener, base, path, method="GET", status=200):
        try:
            response = opener.open(Request(base + path, method=method), timeout=15)
        except HTTPError as error:
            response = error
        with response:
            body = response.read()
            check(f"{method} {path} → {status}", response.status == status)
            if method == "HEAD":
                check("HEAD sans corps " + path, body == b"")
            return response.headers, body

    with TemporaryDirectory(prefix="kh-f2-contrats-") as directory, ExitStack() as servers:
        projects = {}
        addresses = {}
        credentials = {}
        for mode in ("ordinaire", "etude"):
            project = Path(directory) / mode
            environment = dict(os.environ, KARUKERA_ENV="local", KARUKERA_AURUM_LOCAL_DEMO="1" if mode == "etude" else "0")
            projects[mode] = project
            credentials[mode] = prepare_copy(source, project, php, environment)
            addresses[mode] = servers.enter_context(montures["serve"](project, php, environment))
        normal = addresses["ordinaire"]
        study = addresses["etude"]
        cookies = CookieJar()
        shared = build_opener(ProxyHandler({}), HTTPCookieProcessor(cookies), montures["NoRedirect"]())
        visitor = montures["Client"](study)

        for base in addresses.values():
            for path in ROUTES:
                headers, body = request(shared, base, path)
                check("Corps reçu " + path, bool(body))
                check("Anti-sniff " + path, headers.get("X-Content-Type-Options") == "nosniff")
                check("CSP anti-framing " + path, "frame-ancestors 'none'" in headers.get("Content-Security-Policy", ""))
                head_headers, _ = request(shared, base, path, "HEAD")
                check("Type HEAD identique " + path, head_headers.get_content_type() == headers.get_content_type())
                refused, _ = request(shared, base, path, "POST", 405)
                check("Allow " + path, {"GET", "HEAD"} == {m.strip() for m in refused.get("Allow", "").split(",")})
            headers, _ = request(shared, base, "/admin/visite-aurum", "GET", 303)
            check("Redirection anonyme", headers.get("Location") == "/admin/connexion")
            check("Réponse interne sans cache", "no-store" in headers.get("Cache-Control", ""))
            request(shared, base, "/admin/visite-aurum", "HEAD", 303)
            for path in ("/admin/connexion", "/client-reservation.html?produit=chimen"):
                headers, body = request(shared, base, path)
                check("Formulaire sans cache " + path, "no-store" in headers.get("Cache-Control", ""))
                check("Jeton du formulaire présent " + path, bool(montures["csrf"](body.decode("utf-8"))))
            expired = montures["Client"](base)
            expired.expect("/client-reservation.html", 403, {"produit": "chimen"})
            checks.append("Formulaire public expiré refusé")
            expired.expect("/admin/connexion", 403, {"destination": "dictee"})
            checks.append("Formulaire de connexion expiré refusé")

        _, fiction = request(shared, normal, "/visite-aurum")
        check("Visite fictive par défaut malgré les rendus", "fictif" in fiction.decode().lower())
        request(shared, normal, "/assets/visite-relief.webp", "GET", 404)
        request(shared, study, "/assets/visite-relief.webp", "HEAD")
        names = {cookie.name for cookie in cookies}
        check("Cookies de session indépendants", len(names) == 4 and
              sum(name.startswith("KARUKERA_DEV_ADMIN_") for name in names) == 2 and
              sum(name.startswith("KARUKERA_VISITE_") for name in names) == 2)
        check("Répertoires isolés", all((p / ".local" / d).is_dir() for p in projects.values() for d in ("client-sessions", "admin-sessions")))
        check("Cookies HttpOnly", all(cookie.has_nonstandard_attr("HttpOnly") for cookie in cookies))
        check("Cookies SameSite du parcours", all(
            cookie.get_nonstandard_attr("SameSite") == ("Strict" if cookie.name.startswith("KARUKERA_DEV_ADMIN") else "Lax")
            for cookie in cookies
        ))

        admin = montures["Client"](study)
        admin.login(*credentials["etude"])
        coordination["create_people"](admin, projects["etude"])
        worker = coordination["login_colleague"](study, "manon.recette")
        for path in ("/admin/visite-aurum", *MODULES):
            request(worker.opener, study, path, "GET", 403)
            request(worker.opener, study, path, "HEAD", 403)
        saved = database_state(projects["etude"])
        nonces = []
        for path in ("/visite-aurum?depuis=pratique", "/admin/visite-aurum"):
            headers, body = request(admin.opener, study, path)
            nonce = re.search(r"script-src 'self' 'nonce-([^']+)'", headers["Content-Security-Policy"])
            check("Nonce du document " + path, nonce and b'nonce="' + nonce.group(1).encode() + b'"' in body)
            nonces.append(nonce.group(1))
            check("Marqueurs résolus " + path, b"{{KARUKERA_" not in body)
            if path.startswith("/admin"):
                check("Visite interne sans cache", "no-store" in headers.get("Cache-Control", ""))
            else:
                check("Retour au plan présent en session admin", b"/plan-et-acces" in body)
                _, public_body = request(visitor.opener, study, path)
                pattern = rb'nonce="[^"]+"'
                check("Même document public dans les deux profils", re.sub(pattern, b"", body) == re.sub(pattern, b"", public_body))
            request(admin.opener, study, path, "HEAD")
        check("Nonce renouvelé", len(set(nonces)) == 2)
        for path in MODULES:
            headers, _ = request(admin.opener, study, path, "HEAD")
            check("Module privé sans cache " + path, "no-store" in headers.get("Cache-Control", ""))
        check("SQLite identique après lecture des visites", database_state(projects["etude"]) == saved)
        request(admin.opener, normal, "/admin/visite-aurum", "GET", 303)
        for path in ("/.local/aurum/visite.html", "/.local/admin-auth.sqlite", "/app/auth.php"):
            request(visitor.opener, study, path, "GET", 404)
        headers, _ = request(shared, normal, "/activites/?public=famille", "GET", 308)
        check("URL canonique à paramètres conservés", headers.get("Location") == "/activites?public=famille")
    return checks


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source", type=Path, default=ROOT, help="Projet à examiner et rendus construits sous .local/aurum.")
    parser.add_argument("--rapport", type=Path, help="JSON de preuve, par défaut sous .local du projet.")
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    source = args.source.resolve()
    target = args.rapport or source / ".local/recette-isolation-aurum.json"
    hashes = {}
    for name in ARTIFACTS:
        with (source / ".local/aurum" / name).open("rb") as stream:
            hashes[name] = hashlib.file_digest(stream, "sha256").hexdigest()
    checks = test_contracts(source, args.php.resolve())
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(json.dumps({"resultat": "réussi", "assertions": len(checks), "sha256_rendus": hashes,
                                  "contrats": checks}, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"{len(checks)} assertions HTTP réussies. Rapport écrit dans {target}.")


if __name__ == "__main__":
    main()
