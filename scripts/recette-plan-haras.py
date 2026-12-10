"""Vérifie la vue du haras sur une copie locale jetable."""

import argparse
import base64
from contextlib import closing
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


def check_browser_conflict(project, base, credentials, admin, detail, zone_id):
    root = Path(__file__).resolve().parents[1]
    quality = runpy.run_path(str(root / "prototype/controle_qualite.py"))
    goto = runpy.run_path(str(root / "scripts/recette-client-chromium.py"))["goto"]
    with quality["browser_endpoint"](None) as endpoint:
        b = quality["Browser"](endpoint, base + "/")
        with closing(b.ws):
            goto(b, LOGIN)
            b.set("[name=username]", credentials[0])
            b.set("[name=password]", credentials[1])
            b.click("main button[type=submit]")
            b.until("location.pathname==='/admin'")
            background = project / ".local/plan-haras/fond-aerien-detail.jpg"
            background.parent.mkdir(exist_ok=True)
            jpeg = b.js("document.createElement('canvas').toDataURL('image/jpeg').split(',')[1]")
            background.write_bytes(base64.b64decode(jpeg))
            assert 'id="plan-brouillon"' in admin.expect(detail)[0], "Fond fictif absent du plan servi"
            goto(b, detail)
            editor = "form:has(input[value=modifier_zone])"
            b.set(editor + " [name=nom]", "Tracé proposé dans Chrome")
            contour = "[[0,0],[1,0],[1,1]]"
            b.set("#plan-points", contour)
            b.click(editor + " [name='equides[]']")
            b.click(editor + " [name='equipements[]']")
            server = {"action": "modifier_zone", "csrf": csrf(admin.expect(detail)[0]), "zone_id": zone_id,
                      "revision": 4, "nom": "Version concurrente", "contour": "[[0,0],[1,0],[0,1]]"}
            admin.expect(detail, 303, server, detail)
            b.click(editor + " button[type=submit]")
            b.until("!!document.querySelector('#plan-points[data-proposition]') && document.readyState==='complete'")
            b.check("document.querySelector('#plan-brouillon').getAttribute('points')==='0,0 1600,0 1600,1234'",
                    "Le calque affiche les trois sommets proposés")
            b.check("document.querySelector('.plan-zone.is-selected polygon').getAttribute('points').endsWith('0.000,1234.000')",
                    "Le calque enregistré garde le contour concurrent")
            b.check("document.querySelector('[name=\"equides[]\"]').checked && !document.querySelector('[name=\"equipements[]\"]').checked",
                    "Les deux sélections de ressources restent celles proposées")
            b.check("document.querySelector('#plan-points').value===" + json.dumps(contour),
                    "Le contour reste saisissable après le conflit")
            assert rows(project, "SELECT nom,revision FROM zone_plan WHERE id=?", (zone_id,)) == [("Version concurrente", 5)]
            b.click(editor + " button[type=submit]")
            b.until("document.querySelector('#titre-zone')?.textContent.includes('Tracé proposé dans Chrome')")
            assert rows(project, "SELECT nom,contour,revision FROM zone_plan WHERE id=?", (zone_id,)) == [
                ("Tracé proposé dans Chrome", contour, 6)]
            assert rows(project, "SELECT COUNT(*) FROM zone_plan_equide WHERE zone_id=?", (zone_id,)) == [(1,)]
            assert rows(project, "SELECT COUNT(*) FROM zone_plan_equipement WHERE zone_id=?", (zone_id,)) == [(0,)]
            print("Chrome · conflit de contour, deux calques, choix des ressources, reprise explicite et relecture SQLite.")


def check_plan(project, php, env, admin_credentials, browser=False):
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
        second = Client(base)
        second.login(*admin_credentials)
        second_page = second.expect(detail)[0]
        assert 'name="revision" value="2"' in second_page
        proposal = {"action": "modifier_zone", "csrf": csrf(second_page), "zone_id": zone_id, "revision": 2,
                    "nom": "Deuxième proposition", "contour": "[[0,0],[1,0],[1,1]]", "equipements[]": equipment}
        admin.expect(detail, 303, proposal | {"csrf": csrf(zone_page), "nom": "Premier nom retenu",
                                             "contour": json.dumps(points), "equides[]": equine}, detail)
        conflict = second.expect(detail, 409, proposal)[0]
        assert 'value="Deuxième proposition"' in conflict and proposal["contour"] in conflict, "Proposition perdue sur 409"
        assert "Premier nom retenu" in conflict and "Enregistrer sur la version 3" in conflict
        assert 'name="revision" value="3"' in conflict
        assert re.search(fr'name="equipements\[\]" value="{equipment}"\s+checked', conflict)
        assert not re.search(fr'name="equides\[\]" value="{equine}"\s+checked', conflict)
        assert rows(project, "SELECT nom,revision FROM zone_plan WHERE id=?", (zone_id,)) == [("Premier nom retenu", 3)]
        second.expect(detail, 303, proposal | {"csrf": csrf(conflict), "revision": 3}, detail)
        assert rows(project, "SELECT nom,contour,revision FROM zone_plan WHERE id=?", (zone_id,)) == [
            ("Deuxième proposition", proposal["contour"], 4)]
        assert not rows(project, "SELECT equide_id FROM zone_plan_equide WHERE zone_id=?", (zone_id,))
        assert rows(project, "PRAGMA foreign_key_check") == []
        if browser:
            check_browser_conflict(project, base, admin_credentials, admin, detail, zone_id)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--navigateur", action="store_true", help="Vérifier le conflit et sa reprise dans Chromium.")
    args = parser.parse_args()
    executable = args.php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-plan-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        try:
            check_plan(project, php, env, credentials, args.navigateur)
        except Exception:
            log = project / "php.log"
            if log.is_file():
                print(log.read_text(encoding="utf-8", errors="replace"))
            raise
    print("Vue du haras vérifiée : accès, fond indisponible, contours, ressources, tâches, historique et redémarrage.")


if __name__ == "__main__":
    main()
