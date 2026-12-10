"""Recette ADM-01 des fiches progressives sur la boucle locale et SQLite jetable."""

import argparse
from contextlib import closing
import os
from pathlib import Path
import runpy
from secrets import token_hex
import sqlite3
from tempfile import TemporaryDirectory
from time import perf_counter


fixtures = runpy.run_path(str(Path(__file__).with_name("recette-fiches-progressives.py")))
helpers = fixtures["helpers"]
NEW = "/admin/montures/nouvelle"
TEAM = "/admin/coordination/equipe"
TASK = "/admin/coordination/tache"


def multipart(client, path, fields, file_field, filename, content):
    return fixtures["upload"](client, path, fields, filename, content, 303, field=file_field)


def exercise(project, base, credentials):
    client = helpers["Client"](base)
    client.login(*credentials)
    form, _ = client.expect(NEW)
    token = helpers["csrf"](form)

    def fields(**values):
        return {"csrf": token, "cle": token_hex(16), **values}

    with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db:
        def one(sql, args=()):
            return db.execute(sql, args).fetchone()

        assert 'name="photo"' in form
        assert form.index("<summary>Informations complémentaires") < form.index('name="type_equide"')
        create = fields(age_declare="8", age_precision="estime", age_reference="2026-12-09",
                        poids_kg="illisible", passeport_note="Passeport à joindre")
        path = multipart(client, NEW, create, "photo", "photo.txt", b"Photo fictive absente")
        assert path == multipart(client, NEW, create, "photo", "photo.txt", b"Photo fictive absente")
        horse_id = int(path.rsplit("/", 1)[1])
        assert one("SELECT count(*) FROM equide") == (1,)
        assert one("SELECT nom, age_declare, age_precision, age_reference, date_naissance, poids_kg, passeport_note "
                   "FROM equide WHERE id=?", [horse_id]) == (None, 8, "estime", "2026-12-09", None, None, "Passeport à joindre")
        assert one("SELECT count(*) FROM equide_piece") == (0,)
        start = perf_counter()
        page, _ = client.expect(path)
        duration = (perf_counter() - start) * 1000
        assert "Estimé" in page and "À reprendre" in page and "poids" in page and "image" in page
        assert f"Monture n° {horse_id}" in client.expect("/admin/montures")[0]
        edit = path + "/modifier"
        image_bytes = (project / "prototype/assets/famille-600.webp").read_bytes()
        photo = fields(revision="1", nom="Tango Démonstration", poids_kg="343,5", poids_reference="2026-12-01",
                       disponibilite="exempte", disponibilite_le="2026-12-09", motif_disponibilite="Repos et suivi déclaré")
        assert multipart(client, edit, photo, "photo", "illustration.webp", image_bytes) == path
        assert multipart(client, edit, photo, "photo", "illustration.webp", image_bytes) == path
        assert one("SELECT age_declare, poids_kg, poids_reference, revision FROM equide") == (8, 343.5, "2026-12-01", 3)
        [(piece,)] = db.execute("SELECT id FROM equide_piece WHERE equide_id=?", [horse_id])
        with client.opener.open(base + path + "?piece=" + str(piece)) as response:
            assert response.headers["Content-Type"] == "image/webp" and response.read() == image_bytes
        anonymous = helpers["Client"](base)
        anonymous.expect(path + "?piece=" + str(piece), 303, location="/admin/connexion")
        pdf = fixtures["pdf_fictif"]()
        assert multipart(client, edit, fields(action="piece", categorie="passeport", revision=3),
                         "fichier", "passeport-fictif.pdf", pdf) == path
        [(passport,)] = db.execute("SELECT id FROM equide_piece WHERE categorie='passeport' AND equide_id=?", [horse_id])
        with client.opener.open(base + path + "?piece=" + str(passport)) as response:
            assert response.headers["Content-Type"] == "application/pdf" and response.read() == pdf
        _, other = client.expect(NEW, 303, fields(nom="Autre monture fictive"))
        client.expect(other + "?piece=" + str(passport), 404)
        result = fields(action="palmares", revision="4", evenement="Rencontre fictive", resultat="Deuxième")
        client.expect(edit, 303, result, path)
        client.expect(edit, 303, result, path)
        assert one("SELECT count(*), equide_id, date_evenement FROM equide_palmares") == (1, horse_id, None)
        assert "Deuxième" in client.expect(path)[0]
        client.expect(edit, 409, fields(revision="4", nom="Correction ancienne"))
        client.expect(edit, 303, fields(action="archiver", revision="5"), path)
        assert "Tango Démonstration" not in client.expect("/admin/montures")[0]
        assert "Deuxième" in client.expect(path)[0] and "Tango Démonstration" in client.expect("/admin/montures?archives=1")[0]
        print("Monture : création sans identité, âge estimé daté, poids illisible et photo refusée, "
              "même fiche complétée avec photo et passeport PDF vérifiés octet par octet, "
              "palmarès, rejeu, conflit et archive.")
        print(f"Ouverture HTTP authentifiée de la fiche : {duration:.1f} ms (une mesure locale, hors rendu).")

        _, person = client.expect(TEAM, 303, fields(action="collaborateur", fonction="Entretien", ouvrir_fiche="1"))
        person_id = int(person.split("id=")[1])
        assert "Entretien" in client.expect(person)[0]
        assert one("SELECT nom, fonction FROM collaborateur WHERE id=?", [person_id]) == (None, "Entretien")
        client.expect(TEAM, 303, fields(action="modifier_collaborateur", id=person_id, revision="1", nom="Paul Fictif",
                                        fonction="X" * 121), person)
        assert one("SELECT nom, fonction FROM collaborateur WHERE id=?", [person_id]) == ("Paul Fictif", "Entretien")
        assert one("SELECT count(*) FROM equipe_compte") == (0,)

        _, task = client.expect(TASK, 303, fields(action="capturer", titre="Vérifier la clôture", domaine="terrain",
                                                   collaborateur_id=person_id, echeance="décembre"))
        assert "Vérifier la clôture" in client.expect(task)[0]
        task_id = int(task.split("suivi=")[1])
        assert one("SELECT preparation, domaine, echeance, collaborateur_id FROM tache WHERE id=?", [task_id]) == (
            "a_completer", "terrain", None, person_id)
        client.expect(task, 303, fields(action="completer", revision="1", consignes="Vérification visuelle"), task)
        assert one("SELECT titre, consignes, domaine FROM tache") == ("Vérifier la clôture", "Vérification visuelle", "terrain")
        client.expect(task, 422, fields(action="planifier", revision="2"))
        client.expect(task, 303, fields(action="archiver", revision="2"), task)
        client.expect(TEAM, 303, fields(action="archiver_collaborateur", id=person_id, revision="2"), person)
        assert "Paul Fictif" not in client.expect(TEAM)[0] and "Paul Fictif" in client.expect(person)[0]
        assert one("SELECT archive_le IS NOT NULL FROM collaborateur") == (1,)
        assert one("SELECT preparation, collaborateur_id FROM tache") == ("archivee", person_id)
        assert one("SELECT count(*) FROM tache_evenement WHERE tache_id=?", [task_id]) == (3,)
        assert one("PRAGMA quick_check") == ("ok",) and not db.execute("PRAGMA foreign_key_check").fetchall()
        print("Équipe et entretien : fonction sans compte, correction partielle préservée, tâche avec "
              "domaine et responsable sur leurs ID canoniques, finalisation contrôlée, historiques conservés.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-adm-fiches-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            exercise(project, base, credentials)
