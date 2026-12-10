"""Recette ADM-01 des fiches, pièces, reprises et archives sur une base fictive."""

import argparse
from contextlib import closing, nullcontext
from html.parser import HTMLParser
import hashlib
import json
import os
from pathlib import Path
import runpy
import secrets
import shutil
import sqlite3
from tempfile import TemporaryDirectory
from urllib.error import HTTPError
from urllib.request import Request

ROOT = Path(__file__).resolve().parents[1]
coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
helpers = coord["helpers"]
TEAM = coord["TEAM"]
NEW = helpers["NEW"]
rows = coord["rows"]


class Forms(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.items = []
        self.current = None
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        values = dict(attrs)
        if tag == "form":
            self.current = {} if "data-fiche-form" in values else None
            if self.current is not None:
                self.items.append(self.current)
        if self.current is not None and tag == "input" and values.get("type") == "hidden":
            self.current[values["name"]] = values.get("value", "")

    def handle_endtag(self, tag):
        if tag == "form":
            self.current = None


def fields(client, url, action):
    page, _ = client.expect(url)
    return next(f for f in Forms(page).items if f.get("action", "enregistrer") == action)


def upload(client, url, payload, name, content, status, field="fichier"):
    boundary = "karukera-" + secrets.token_hex(12)
    sections = [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{v}\r\n'.encode()
                for key, v in payload.items()]
    sections.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{field}"; filename="{name}"\r\n'
                    f'Content-Type: application/octet-stream\r\n\r\n'.encode() + content + b"\r\n")
    sections.append(f'--{boundary}--\r\n'.encode())
    request = Request(client.base + url, data=b"".join(sections),
                      headers={"Content-Type": "multipart/form-data; boundary=" + boundary})
    try:
        response = client.opener.open(request)
    except HTTPError as error:
        response = error
    with response:
        assert response.code == status, (url, response.code, status)
        return response.headers.get("Location")


def pdf_fictif():
    body = b"BT /F1 14 Tf 40 740 Td (Passeport fictif - verification ADM-01) Tj ET"
    objects = [
        b"<< /Type /Catalog /Pages 2 0 R >>",
        b"<< /Type /Pages /Count 1 /Kids [3 0 R] >>",
        b"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
        f"<< /Length {len(body)} >>\nstream\n".encode() + body + b"\nendstream",
        b"<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
    ]
    content = bytearray(b"%PDF-1.4\n")
    offsets = []
    for i, value in enumerate(objects, 1):
        offsets.append(len(content))
        content.extend(f"{i} 0 obj\n".encode() + value + b"\nendobj\n")
    start = len(content)
    content.extend(f"xref\n0 6\n0000000000 65535 f \n".encode())
    for offset in offsets:
        content.extend(f"{offset:010} 00000 n \n".encode())
    content.extend(f"trailer << /Size 6 /Root 1 0 R >>\nstartxref\n{start}\n%%EOF\n".encode())
    return bytes(content)


def migration():
    with closing(sqlite3.connect(":memory:")) as db:
        db.execute("PRAGMA foreign_keys=ON")
        for version in range(1, 9):
            sql = next((ROOT / "migrations").glob(f"{version:03}-*.sql")).read_text(encoding="utf-8-sig")
            db.executescript(sql)
        db.executescript("""
            INSERT INTO equide(id,nom) VALUES(17,'Monture historique fictive');
            INSERT INTO collaborateur(id,nom,cree_le,cle_requete,empreinte_requete)
                VALUES(22,'Équipe historique fictive','2026-12-01','ancienne-cle','ancienne-empreinte');
            INSERT INTO zone_plan_equide(zone_id,equide_id) VALUES(1,17);
            INSERT INTO signalement(equide_id,details,auteur,cree_le,cle_requete,empreinte_requete)
                VALUES(17,'Observation fictive','test','2026-12-01','ancienne-cle','ancienne-empreinte');
            INSERT INTO equipe_compte(collaborateur_id,username,password_hash) VALUES(22,'fictif','inutilisable');
        """)
        db.executescript((ROOT / "migrations/009-fiches-progressives.sql").read_text(encoding="utf-8-sig"))
        assert db.execute("PRAGMA foreign_key_check").fetchall() == []
        assert db.execute("SELECT id,nom FROM equide JOIN zone_plan_equide z ON z.equide_id=id WHERE z.zone_id=1").fetchone() == (17, "Monture historique fictive")
        assert db.execute("SELECT id,nom FROM collaborateur JOIN equipe_compte ON collaborateur_id=id").fetchone() == (22, "Équipe historique fictive")
    print("v8 → v9 : noms, ID, observation, lieu et lien de compte conservés, contrôle FK vide.")


def exercise(project, base, credentials):
    client = helpers["Client"](base)
    client.login(*credentials)
    empty = fields(client, NEW, "enregistrer")
    _, horse = client.expect(NEW, 303, empty)
    client.expect(NEW, 303, empty, horse)
    client.expect(NEW, 409, empty | {"nom": "Divergence fictive"})
    assert rows(project, "SELECT id,nom,a_completer FROM equide") == [(1, None, 1)]
    assert "Monture n° 1" in client.expect(horse)[0]
    edit = horse + "/modifier"
    first = fields(client, edit, "enregistrer")
    second = fields(client, edit, "enregistrer")
    client.expect(edit, 303, first | {"nom": "Tango de démonstration", "age_declare": "8",
                                     "poids_kg": "450,5", "reference_identification": "DEMO-TANGO",
                                     "poids_reference": "2026-12-09", "age_reference": "2026-12-09",
                                     "passeport_note": "Copie annoncée"}, horse)
    client.expect(edit, 409, second | {"nom": "Version périmée"})
    assert rows(project, "SELECT id,date_naissance,age_declare,age_reference,poids_kg FROM equide") == [(1, None, 8, "2026-12-09", 450.5)]
    assert rows(project, "SELECT COUNT(*) FROM equide_piece") == [(0,)]
    files = [("photo", "photo-fictive.webp", (ROOT / "prototype/assets/balade-600.webp").read_bytes()),
             ("passeport", "passeport-fictif.pdf", pdf_fictif())]
    for category, name, content in files:
        submission = fields(client, horse, "piece") | {"categorie": category}
        upload(client, edit, submission, name, b"incomplet", 422)
        upload(client, edit, submission, name, content, 303)
        upload(client, edit, submission, name, content, 303)
        [(item,)] = rows(project, "SELECT id FROM equide_piece WHERE categorie=?", (category,))
        with client.opener.open(base + horse + f"?piece={item}") as response:
            assert response.read() == content
            if category == "passeport":
                assert response.headers["Content-Disposition"].startswith("attachment")
        assert name in client.expect(horse)[0]
    client.expect(edit, 303, fields(client, horse, "palmares") | {
        "evenement": "Présentation fictive", "date_evenement": "2026-12-02", "resultat": "Participation",
    }, horse)
    assert "Présentation fictive" in client.expect(horse)[0]
    client.expect(edit, 303, fields(client, edit, "enregistrer") | {"type_equide": "Poney", "a_completer": 0}, horse)
    assert rows(project, "SELECT reference_identification,a_completer FROM equide WHERE id=1") == [("DEMO-TANGO", 0)]
    print("Monture n° 1 : âge daté, poids, reprise sur le même ID ; WebP et PDF relus octet pour octet ; palmarès ; doubles envois et conflit.")

    _, person = client.expect(TEAM, 303, fields(client, TEAM, "collaborateur") | {"fonction": "Entretien fictif"})
    assert "Collaborateur n° 1" in client.expect(person)[0]
    client.expect(TEAM, 303, fields(client, person, "modifier_collaborateur") | {
        "nom": "Paul de démonstration", "responsabilites": "Préparation du matériel fictif", "a_completer": 0}, person)
    assert "Paul de démonstration" in client.expect(TEAM)[0]
    invalid_role = "x" * 123
    change = fields(client, person, "modifier_collaborateur")
    client.expect(TEAM, 303, change | {"fonction": invalid_role, "responsabilites": "Préparation du matériel fictif"}, person)
    resumed = client.expect(person)[0]
    assert f'value="{invalid_role}"' in resumed and "Champs à reprendre" in resumed
    assert rows(project, "SELECT fonction,a_completer FROM collaborateur WHERE id=1") == [("Entretien fictif", 1)]
    client.expect(TEAM, 303, fields(client, person, "modifier_collaborateur") | {"fonction": "Entretien fictif", "a_completer": 0}, person)
    assert rows(project, "SELECT COUNT(*) FROM equipe_compte") == [(0,)]
    _, archive_person = client.expect(TEAM, 303, fields(client, TEAM, "collaborateur") | {"nom": "Personnel à archiver"})
    client.expect(TEAM, 303, fields(client, archive_person, "archiver_collaborateur"), archive_person)
    assert "Personnel à archiver" not in client.expect(TEAM)[0]
    assert "Personnel à archiver" in client.expect(TEAM + "?archives=1")[0]
    _, archive = client.expect(NEW, 303, fields(client, NEW, "enregistrer") | {"nom": "Monture à archiver"})
    client.expect(archive + "?piece=1", 404)
    report = coord["form"](client, coord["REPORT"], "signalement")
    client.expect(coord["REPORT"], 303, report | {"ressource": "equide:2", "details": "Observation historique fictive"})
    client.expect(archive + "/modifier", 303, fields(client, archive, "archiver"), archive)
    assert "Observation historique fictive" in client.expect(archive)[0]
    assert "Monture à archiver" not in client.expect("/admin/montures")[0]
    assert "Monture à archiver" in client.expect("/admin/montures?archives=1")[0]
    reader = coord["form"](client, TEAM, "collaborateur") | {"nom": "Lectrice de recette"}
    client.expect(TEAM, 303, reader, TEAM)
    client.expect(TEAM, 303, coord["form"](client, TEAM, "compte") | {
        "collaborateur_id": 3, "username": "lectrice.fictive", "password": coord["PASSWORD"]}, TEAM)
    worker = coord["login_colleague"](base, "lectrice.fictive")
    worker.expect(horse + "?piece=1", 403)
    worker.expect(person, 403)
    worker.expect(TEAM, 403, fields(client, person, "modifier_collaborateur"))
    assert rows(project, "PRAGMA foreign_key_check") == []
    print("Personnel n° 1 sans compte ; archives n° 2 cheval/personnel ; historique et pièces conservés ; lecture des pièces et écriture refusées au compte équipe.")


def rejouer_creation_v8(php, env):
    with TemporaryDirectory(prefix="kh-fiches-v8-") as target:
        project = Path(target)
        credentials = helpers["create_test_project"](project, php, env)
        key = secrets.token_hex(16)
        name, role = "Personnel historique de recette", "Accueil fictif"
        original = json.dumps([name, role, "", credentials[0]], separators=(",", ":"), ensure_ascii=False).encode()
        with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db:
            for version in range(1, 9):
                db.executescript(next((project / "migrations").glob(f"{version:03}-*.sql")).read_text(encoding="utf-8-sig"))
            db.execute("PRAGMA user_version=8")
            db.execute("INSERT INTO collaborateur(id,nom,fonction,responsabilites,cree_par,cree_le,cle_requete,empreinte_requete)"
                       " VALUES(27,?,?,?,?,?,?,?)", (name, role, "", credentials[0], "2026-12-01", key, hashlib.sha256(original).hexdigest()))
            db.commit()
        with helpers["serve"](project, php, env) as base:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            post = coord["form"](admin, TEAM, "collaborateur") | {"cle": key, "nom": name, "fonction": role}
            admin.expect(TEAM, 303, post, TEAM)
            admin.expect(TEAM, 409, post | {"nom": "Autre personne fictive"})
            assert rows(project, "SELECT id,nom FROM collaborateur") == [(27, name)]
            assert rows(project, "PRAGMA foreign_key_check") == []
        print("Réessai d’une création de personnel v8 après migration : fiche n° 27 retrouvée, contenu divergent refusé.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--conserver", metavar="NOM", help="crée une copie de preuve inédite sous .local/")
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    php = [str(args.php), "-n", "-d", f"extension_dir={args.php.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    migration()
    rejouer_creation_v8(php, env)
    if args.conserver:
        if not args.conserver.isascii() or not all(c.isalnum() or c in "-_" for c in args.conserver):
            parser.error("--conserver attend un nom simple")
        project = ROOT / ".local" / args.conserver
        project.mkdir(exist_ok=False)
        directory = nullcontext(project)
    else:
        directory = TemporaryDirectory(prefix="kh-fiches-")
    with directory as target:
        project = Path(target)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            exercise(project, base, credentials)
        with helpers["serve"](project, php, env) as base:
            client = helpers["Client"](base)
            client.login(*credentials)
            assert "Tango de démonstration" in client.expect("/admin/montures/1")[0]
            assert "Paul de démonstration" in client.expect("/admin/coordination/collaborateur?id=1")[0]
            assert rows(project, "SELECT COUNT(*) FROM equide_piece") == [(2,)]
        print("Redémarrage confirmé : les deux registres et leurs médias sont consultables.")
        if args.conserver:
            (project / ".local/acces-revue.txt").write_text("\n".join(credentials) + "\n", encoding="utf-8")
            shutil.copyfile(ROOT / "demarrer-local.ps1", project / "demarrer-local.ps1")
            print("Preuve conservée dans", project)


if __name__ == "__main__":
    main()
