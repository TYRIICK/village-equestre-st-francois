"""Vérifie le parcours de coordination HTTP sur une copie locale jetable."""

import argparse
from contextlib import closing
from datetime import datetime, timedelta, timezone
from html import escape
from pathlib import Path
import os
import re
import runpy
from secrets import token_hex
import sqlite3
from tempfile import TemporaryDirectory


helpers = runpy.run_path(str(Path(__file__).with_name("recette-montures.py")))
Client = helpers["Client"]
csrf = helpers["csrf"]

ROOT = "/admin/coordination/"
TODAY = ROOT + "aujourd-hui"
WORK = ROOT + "mon-travail"
AGENDA = ROOT + "agenda"
TEAM = ROOT + "equipe"
EQUIPMENT = ROOT + "equipements"
REPORT = ROOT + "signalement"
TASK = ROOT + "tache"
HISTORY = ROOT + "historique"
LOGIN = "/admin/connexion"
LOGOUT = "/admin/deconnexion"
EQUINE = "/admin/montures/nouvelle"
PASSWORD = "Recette-" + token_hex(16)


def rows(project, sql, args=()):
    uri = (project / ".local/admin-auth.sqlite").as_uri() + "?mode=ro"
    with closing(sqlite3.connect(uri, uri=True)) as connection:
        return connection.execute(sql, args).fetchall()


def form(client, path, action):
    page, _ = client.expect(path)
    key = re.search(r'name="cle" value="([a-f0-9]{32})"', page)
    assert key, f"Clé de formulaire introuvable sur {path}"
    return {"action": action, "csrf": csrf(page), "cle": key[1]}


def login_colleague(base, username):
    client = Client(base)
    page, _ = client.expect(LOGIN)
    client.expect(LOGIN, 303, {"username": username, "password": PASSWORD, "csrf": csrf(page)}, WORK)
    return client


def create_people(admin, project):
    people = [("Manon recette", "manon.recette"), ("Théo recette", "theo.recette")]
    for name, _ in people:
        payload = form(admin, TEAM, "collaborateur") | {
            "nom": name, "fonction": "Polyvalence", "responsabilites": "Référent de recette",
        }
        admin.expect(TEAM, 303, payload, TEAM)
        admin.expect(TEAM, 303, payload, TEAM)
    ids = {name: identifier for identifier, name in rows(project, "SELECT id, nom FROM collaborateur")}
    assert len(ids) == len(people)
    for name, username in people:
        payload = form(admin, TEAM, "compte") | {
            "collaborateur_id": ids[name], "username": username, "password": PASSWORD,
        }
        admin.expect(TEAM, 303, payload, TEAM)
    return [ids[name] for name, _ in people]


def check_archived_access(admin, base, project, person):
    worker = login_colleague(base, "manon.recette")
    capture = "/admin/demandes/nouvelle"
    access = {"action": "saisie_demandes", "collaborateur_id": person, "csrf": csrf(admin.expect(TEAM)[0])}
    admin.expect(TEAM, 303, access | {"autoriser": "1"}, TEAM)
    demandes = runpy.run_path(str(Path(__file__).with_name("recette-demandes.py")))
    open_form = demandes["form"](worker, capture)
    _, receipt = worker.expect(capture, 303, open_form | {"contact_nom": "Appel fictif sans attribution"})
    assert "Appel fictif sans attribution" in worker.expect(receipt)[0]
    open_form = demandes["form"](worker, capture)
    revision = rows(project, "SELECT revision FROM collaborateur WHERE id=?", (person,))[0][0]
    admin.expect(TEAM, 303, form(admin, TEAM, "archiver_collaborateur") | {"id": person, "revision": revision})
    worker.expect(capture)
    archives = TEAM + "?archives=1"
    page, _ = admin.expect(archives)
    assert "Retirer la saisie des demandes" in page, "Commande de retrait absente de la liste archivée"
    admin.expect(archives, 303, access | {"autoriser": "0"})
    assert rows(project, "SELECT actif,saisie_demandes FROM equipe_compte WHERE collaborateur_id=?", (person,)) == [(1, 0)]
    worker.expect(capture, 403)
    worker.expect(capture, 403, open_form)
    worker.expect(receipt, 404)
    assert rows(project, "SELECT COUNT(*) FROM reservation") == [(1,)]
    worker.expect(WORK)
    assert "Accorder la saisie des demandes" not in admin.expect(archives)[0]
    admin.expect(archives, 422, access | {"autoriser": "1"})
    assert rows(project, "SELECT saisie_demandes FROM equipe_compte WHERE collaborateur_id=?", (person,)) == [(0,)]


def check_coordination(project, php, env, admin_credentials):
    day = datetime.now(timezone(timedelta(hours=-4))).date().isoformat()
    title = "Contrôler le licol de recette"
    response = "Boucle vérifiée et intervention consignée"
    comment = "Pièce de rechange disponible dans la sellerie"

    with helpers["serve"](project, php, env) as base:
        anon = Client(base)
        anon.expect(WORK, 303, location=LOGIN)
        anon.expect(REPORT, 303, {"action": "signalement", "details": "Anonyme"}, LOGIN)
        admin = Client(base)
        admin.login(*admin_credentials)
        assignee, other = create_people(admin, project)

        payload = form(admin, EQUIPMENT, "equipement") | {"nom": "Licol & boucle", "emplacement": "Sellerie"}
        admin.expect(EQUIPMENT, 303, payload, EQUIPMENT)
        admin.expect(EQUIPMENT, 303, payload, EQUIPMENT)
        [(equipment_id,)] = rows(project, "SELECT id FROM equipement")
        equipment_ref = f"equipement:{equipment_id}"
        equine_form, _ = admin.expect(EQUINE)
        _, equine_path = admin.expect(EQUINE, 303, {
            "csrf": csrf(equine_form), "cle": helpers["fiche_key"](equine_form), "nom": "Écume de recette", "type_equide": "Poney",
        })
        assert equine_path is not None
        equine_id = int(equine_path.rsplit("/", 1)[-1])
        equine_ref = f"equide:{equine_id}"

        worker = login_colleague(base, "manon.recette")
        outsider = login_colleague(base, "theo.recette")
        worker.expect(TODAY, 403)
        worker.expect(TEAM, 403)
        worker.expect(EQUIPMENT, 403)
        worker.expect(HISTORY + f"?ressource={equipment_ref}", 403)
        worker.expect("/admin", 403)
        worker.expect("/admin/montures", 403)

        payload = form(worker, REPORT, "signalement") | {"ressource": equipment_ref, "details": "Licol à vérifier"}
        worker.expect(REPORT, 403, payload | {"csrf": "invalide"})
        worker.expect(REPORT, 422, payload | {"ressource": "equipement:999999"})
        worker.expect(REPORT, 303, payload, WORK)
        worker.expect(REPORT, 303, payload, WORK)
        worker.expect(REPORT, 409, payload | {"details": "Autre contenu avec la même clé"})
        [(signal_id, owner)] = rows(project, "SELECT id, auteur FROM signalement WHERE equipement_id IS NOT NULL")
        assert owner == "manon.recette"
        assert "Licol à vérifier" in admin.expect(TODAY)[0]
        assert f"{TASK}?id={signal_id}" in admin.expect(TODAY)[0]

        horse_report = form(admin, REPORT, "signalement") | {"ressource": equine_ref, "details": "Observation du pansage"}
        _, horse_plan = admin.expect(REPORT, 303, horse_report)
        assert horse_plan is not None and "Écume de recette" in admin.expect(horse_plan)[0]
        assert "Observation du pansage" in admin.expect(HISTORY + f"?ressource={equine_ref}")[0]
        assert "Suivi et historique" in admin.expect(equine_path)[0]

        plan = f"{TASK}?id={signal_id}"
        payload = form(admin, plan, "tache") | {
            "signalement_id": signal_id, "collaborateur_id": assignee, "titre": title,
            "consignes": "Vérifier la fermeture et consigner le résultat.", "echeance": day, "priorite": "À traiter",
        }
        admin.expect(plan, 422, payload | {"echeance": "2026-02-30"})
        admin.expect(plan, 422, payload | {"consignes": ""})
        _, detail = admin.expect(plan, 303, payload)
        assert detail is not None
        admin.expect(plan, 303, payload, detail)
        admin.expect(plan, 409, payload | {"titre": "Clé déjà utilisée"})
        [(task_id, linked_signal, linked_person)] = rows(project, "SELECT id, signalement_id, collaborateur_id FROM tache")
        assert (linked_signal, linked_person) == (signal_id, assignee)
        assert detail == f"{TASK}?suivi={task_id}"
        assert title in worker.expect(WORK)[0]
        assert title in worker.expect(AGENDA + f"?date_debut={day}&date_fin={day}")[0]
        assert title not in outsider.expect(WORK)[0]
        assert title not in outsider.expect(AGENDA + f"?date_debut={day}&date_fin={day}")[0]
        outsider.expect(detail, 404)
        outsider.expect(detail, 404, form(outsider, REPORT, "suivi") | {"revision": 1, "statut": "en_cours"})
        worker.expect(detail, 403, form(worker, detail, "affectation") | {"revision": 1, "collaborateur_id": other})
        admin.expect(detail, 403, form(admin, detail, "suivi") | {"revision": 1, "statut": "en_cours"})

        progress = form(worker, detail, "suivi") | {"revision": 1, "statut": "bloquee"}
        worker.expect(detail, 422, progress)
        worker.expect(detail, 303, progress | {"motif": "Recherche de la pièce"}, detail)
        worker.expect(detail, 409, progress | {"motif": "Ancienne version"})
        assert "Recherche de la pièce" in admin.expect(detail)[0]
        assert title in admin.expect(TODAY)[0]
        finish = form(worker, detail, "suivi") | {"revision": 2, "statut": "terminee", "commentaire": comment}
        worker.expect(detail, 422, finish)
        worker.expect(detail, 303, finish | {"compte_rendu": response}, detail)
        assert title in admin.expect(TODAY)[0]
        history = HISTORY + f"?ressource={equipment_ref}"
        history_page, _ = admin.expect(history)
        assert escape("Licol & boucle") in history_page
        assert "Licol à vérifier" in history_page and title in history_page and response in history_page
        assert comment in history_page and "manon.recette" in history_page
        assert rows(project, "SELECT auteur, statut, COALESCE(compte_rendu, ''), commentaire FROM tache_evenement ORDER BY id") == [
            (admin_credentials[0], "a_faire", "", None),
            ("manon.recette", "bloquee", "", None),
            ("manon.recette", "terminee", response, comment),
        ]

        horse_title = "Préparer le compte rendu du pansage"
        horse_payload = form(admin, horse_plan, "tache") | {
            "signalement_id": int(horse_plan.rsplit("=", 1)[-1]), "collaborateur_id": "",
            "titre": horse_title, "consignes": "Décrire les faits observés.", "echeance": day,
        }
        _, horse_detail = admin.expect(horse_plan, 303, horse_payload)
        assert horse_detail is not None
        assert "Sans responsable" in admin.expect(horse_detail)[0]
        assert horse_title in admin.expect(TODAY)[0]
        assert horse_title not in outsider.expect(WORK)[0]
        assignment = form(admin, horse_detail, "affectation") | {"revision": 1, "collaborateur_id": other}
        admin.expect(horse_detail, 303, assignment, horse_detail)
        admin.expect(horse_detail, 409, assignment)
        assert horse_title in outsider.expect(WORK)[0]
        assert horse_title not in worker.expect(WORK)[0]
        horse_task_id = int(horse_detail.rsplit("=", 1)[-1])
        assert rows(project, "SELECT auteur, collaborateur_id FROM tache_evenement WHERE tache_id = ? AND type = 'affectation'",
                    (horse_task_id,)) == [(admin_credentials[0], other)]
        detail_page, _ = worker.expect(detail)
        worker.expect(LOGOUT, 303, {"csrf": csrf(detail_page)}, LOGIN)
        worker.expect(detail, 303, location=LOGIN)

    with helpers["serve"](project, php, env) as base:
        admin = Client(base)
        admin.login(*admin_credentials)
        assert response in admin.expect(history)[0]
        assert title in login_colleague(base, "manon.recette").expect(WORK)[0]
        assert rows(project, "SELECT statut, revision, compte_rendu FROM tache WHERE id = ?", (task_id,)) == [
            ("terminee", 3, response),
        ]
        assert horse_title in login_colleague(base, "theo.recette").expect(WORK)[0]
        check_archived_access(admin, base, project, assignee)
        assert rows(project, "PRAGMA foreign_key_check") == []


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-coordination-") as directory:
        project = Path(directory)
        admin_credentials = helpers["create_test_project"](project, php, env)
        try:
            check_coordination(project, php, env, admin_credentials)
        except Exception:
            log = project / "php.log"
            if log.is_file():
                print(log.read_text(encoding="utf-8", errors="replace"))
            raise
    print("Coordination vérifiée : droits, signalements, affectation, agenda, blocage, compte rendu, historique et redémarrage.")


if __name__ == "__main__":
    main()
