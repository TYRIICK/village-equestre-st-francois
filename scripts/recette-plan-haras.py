"""Vérifie la vue du haras sur une copie locale jetable."""

import argparse
from datetime import datetime, timedelta, timezone
from html import escape
import json
import os
from pathlib import Path
import re
import runpy
from tempfile import TemporaryDirectory


support = runpy.run_path(str(Path(__file__).with_name("recette-coordination.py")))
helpers = support["helpers"]
Client, csrf = support["Client"], support["csrf"]
rows, form = support["rows"], support["form"]

PLAN = "/admin/vue-haras"
BACKGROUND = PLAN + "/fond"
EQUINE, EQUIPMENT = support["EQUINE"], support["EQUIPMENT"]
REPORT, TASK, WORK, TODAY = (support[key] for key in ("REPORT", "TASK", "WORK", "TODAY"))
LOGIN = support["LOGIN"]


def create_resources(admin, project):
    equine_form, _ = admin.expect(EQUINE)
    _, equine_path = admin.expect(EQUINE, 303, {
        "csrf": csrf(equine_form), "cle": helpers["fiche_key"](equine_form), "nom": "Écume & Sable", "type_equide": "Poney",
    })
    assert equine_path is not None
    equine_id = int(equine_path.rsplit("/", 1)[-1])
    admin.expect(EQUIPMENT, 303, form(admin, EQUIPMENT, "equipement") | {
        "nom": "Licol de recette", "emplacement": "Sellerie",
    }, EQUIPMENT)
    [(equipment_id,)] = rows(project, "SELECT id FROM equipement")
    return equine_id, equipment_id


def create_zone(admin, project):
    listing, _ = admin.expect(PLAN)
    assert "À positionner" in listing and "Aucune zone positionnée" in listing
    assert "Grande carrière" in listing and "Sellerie" in listing and "fond aérien est indisponible" in listing
    assert rows(project, "SELECT COUNT(*), COUNT(contour) FROM zone_plan") == [(13, 0)]
    admin.expect(BACKGROUND, 404)
    admin.expect(PLAN + "?zone=99999", 404)

    name = "Zone & recette"
    payload = form(admin, PLAN, "creer_zone") | {"nom": name}
    admin.expect(PLAN, 403, payload | {"csrf": "invalide"})
    admin.expect(PLAN, 422, payload | {"nom": ""})
    _, detail = admin.expect(PLAN, 303, payload)
    assert detail is not None and re.fullmatch(PLAN + r"\?zone=[1-9][0-9]*", detail)
    admin.expect(PLAN, 303, payload, detail)
    admin.expect(PLAN, 409, payload | {"nom": "Nom différent avec la même clé"})
    zone_id = int(detail.rsplit("=", 1)[1])
    assert rows(project, "SELECT nom, contour, revision FROM zone_plan WHERE id = ?", (zone_id,)) == [(name, None, 1)]
    assert rows(project, "SELECT COUNT(*) FROM zone_plan") == [(14,)]
    return detail, zone_id, name


def position_zone(admin, project, detail, zone_id, name, equine, equipment):
    page, _ = admin.expect(detail)
    assert escape(name) in page and "Aucune ressource liée." in page
    points = [[0.1, 0.1], [0.6, 0.1], [0.6, 0.6], [0.1, 0.6]]
    payload = {
        "action": "modifier_zone", "csrf": csrf(page), "zone_id": zone_id, "revision": 1,
        "nom": name, "contour": json.dumps(points), "equides[]": equine, "equipements[]": equipment,
    }
    crossing = [[0.1, 0.1], [0.6, 0.6], [0.6, 0.1], [0.1, 0.6]]
    admin.expect(detail, 422, payload | {"contour": json.dumps(crossing)})
    admin.expect(detail, 422, payload | {"contour": "[[0,0],[1.1,0],[0,1]]"})
    admin.expect(detail, 422, payload | {"equipements[]": 999999})
    assert rows(project, "SELECT contour, revision FROM zone_plan WHERE id = ?", (zone_id,)) == [(None, 1)]

    admin.expect(detail, 303, payload, detail)
    admin.expect(detail, 409, payload | {"nom": "Édition périmée"})
    [(stored, revision)] = rows(project, "SELECT contour, revision FROM zone_plan WHERE id = ?", (zone_id,))
    assert json.loads(stored) == points and revision == 2
    assert rows(project, "SELECT equide_id FROM zone_plan_equide WHERE zone_id = ?", (zone_id,)) == [(equine,)]
    assert rows(project, "SELECT equipement_id FROM zone_plan_equipement WHERE zone_id = ?", (zone_id,)) == [(equipment,)]
    updated, _ = admin.expect(detail)
    assert "Contour enregistré" in updated and escape("Écume & Sable") in updated and "Licol de recette" in updated
    return points


def check_plan(project, php, env, admin_credentials):
    title = "Vérifier la zone de recette"
    report = "Tour de la zone réalisé et consigné"
    day = datetime.now(timezone(timedelta(hours=-4))).date().isoformat()

    with helpers["serve"](project, php, env) as base:
        anonymous = Client(base)
        anonymous.expect(PLAN, 303, location=LOGIN)
        anonymous.expect(BACKGROUND, 303, location=LOGIN)
        anonymous.expect(PLAN, 303, {"action": "creer_zone", "nom": "Zone anonyme"}, LOGIN)
        admin = Client(base)
        admin.login(*admin_credentials)
        assert PLAN in admin.expect("/admin")[0]
        assignee, _ = support["create_people"](admin, project)
        worker = support["login_colleague"](base, "manon.recette")
        outsider = support["login_colleague"](base, "theo.recette")
        worker.expect(PLAN, 403)
        worker.expect(BACKGROUND, 403)
        equine, equipment = create_resources(admin, project)
        detail, zone_id, name = create_zone(admin, project)
        worker.expect(detail, 403)
        points = position_zone(admin, project, detail, zone_id, name, equine, equipment)

        signal_text = "Usure du licol à contrôler"
        worker.expect(REPORT, 303, form(worker, REPORT, "signalement") | {
            "ressource": f"equipement:{equipment}", "details": signal_text,
        }, WORK)
        [(signal,)] = rows(project, "SELECT id FROM signalement WHERE equipement_id = ?", (equipment,))
        old_task_form = f"{TASK}?id={signal}"
        old_title = "Tâche existante liée au signalement"
        _, old_detail = admin.expect(old_task_form, 303, form(admin, old_task_form, "tache") | {
            "signalement_id": signal, "titre": old_title, "consignes": "Contrôler le licol.",
            "collaborateur_id": assignee, "echeance": day,
        })
        assert old_detail is not None and old_title in admin.expect(old_detail)[0]
        assert signal_text in admin.expect(detail)[0] and old_title in admin.expect(detail)[0]

        payload = form(admin, detail, "creer_tache") | {
            "zone_id": zone_id, "titre": title, "consignes": "Parcourir la zone et consigner le résultat.",
            "collaborateur_id": assignee, "echeance": day, "priorite": "",
        }
        worker.expect(detail, 403, payload)
        admin.expect(detail, 422, payload | {"collaborateur_id": ""})
        admin.expect(detail, 303, payload, detail)
        admin.expect(detail, 303, payload, detail)
        [(task_id, linked_signal, linked_person)] = rows(project,
            "SELECT id, signalement_id, collaborateur_id FROM tache WHERE zone_id = ?", (zone_id,))
        assert linked_signal is None and linked_person == assignee
        task = f"{TASK}?suivi={task_id}"
        assert task in worker.expect(WORK)[0]
        assert escape(name) in worker.expect(task)[0]
        assert title not in outsider.expect(WORK)[0]
        outsider.expect(task, 404)
        completion = form(worker, task, "suivi") | {
            "revision": 1, "statut": "terminee", "compte_rendu": report,
        }
        worker.expect(task, 303, completion, task)
        worker.expect(task, 409, completion)
        zone_page, _ = admin.expect(detail)
        assert title in zone_page and report in zone_page and "Terminée" in zone_page
        assert title in admin.expect(TODAY)[0]
        assert rows(project,
            "SELECT auteur, statut, compte_rendu FROM tache_evenement WHERE tache_id = ? ORDER BY id", (task_id,)) == [
                (admin_credentials[0], "a_faire", None), ("manon.recette", "terminee", report),
            ]

    with helpers["serve"](project, php, env) as base:
        admin = Client(base)
        admin.login(*admin_credentials)
        zone_page, _ = admin.expect(detail)
        assert "Contour enregistré" in zone_page and report in zone_page and old_title in zone_page
        assert json.loads(rows(project, "SELECT contour FROM zone_plan WHERE id = ?", (zone_id,))[0][0]) == points
        assert rows(project, "PRAGMA foreign_key_check") == []


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-plan-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        try:
            check_plan(project, php, env, credentials)
        except Exception:
            log = project / "php.log"
            if log.is_file():
                print(log.read_text(encoding="utf-8", errors="replace"))
            raise
    print("Vue du haras vérifiée : accès, fond indisponible, contours, ressources, tâches, historique et redémarrage.")


if __name__ == "__main__":
    main()
