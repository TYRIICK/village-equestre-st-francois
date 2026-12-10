"""Vérifie les préparations de tâches et l'archivage des dossiers sur une copie fictive."""

import argparse
from contextlib import closing
from datetime import datetime, timedelta, timezone
import os
from pathlib import Path
import runpy
from tempfile import TemporaryDirectory
from urllib.parse import parse_qs, urlsplit

HERE = Path(__file__).resolve().parent
booking = runpy.run_path(str(HERE / "recette-demandes.py"))
coord = booking["coord"]
http = booking["helpers"]
TASK = coord["TASK"]
TODAY = coord["TODAY"]
DAY = datetime.now(timezone(timedelta(hours=-4))).date().isoformat()


def preparations(project, admin, worker, worker_id):
    rows = lambda query: coord["rows"](project, query)
    title = "Vérifier la clôture du rond fictif"
    payload = coord["form"](admin, TASK, "capturer") | {"titre": title, "collaborateur_id": str(worker_id)}
    _, link = admin.expect(TASK, 303, payload)
    admin.expect(TASK, 303, payload, link)
    admin.expect(TASK, 409, payload | {"titre": "Autre intervention"})
    assert rows("SELECT titre, consignes, echeance, preparation, revision FROM tache") == [
        (title, None, None, "a_completer", 1)]
    assert rows("SELECT count(*) FROM tache_evenement") == [(1,)]
    worker.expect(link, 404)
    assert title not in worker.expect(coord["WORK"])[0]
    for path in (TODAY + "?decision=completer", "/admin?decision=completer"):
        assert title in admin.expect(path)[0], path
    change = coord["form"](admin, link, "completer") | {"revision": "1", "titre": title,
              "collaborateur_id": str(worker_id), "consignes": "Vérification fictive", "echeance": DAY}
    admin.expect(link, 303, change, link)
    stale = "Consignes de la deuxième session"
    assert stale in admin.expect(link, 409, change | {"consignes": stale})[0]
    assert rows("SELECT preparation, revision FROM tache") == [("a_completer", 2)]
    assert title not in admin.expect("/admin?decision=jour")[0]
    assert title in admin.expect("/admin?decision=completer")[0]
    worker.expect(link, 403, change | {"csrf": http["csrf"](worker.expect(coord["WORK"])[0])})
    admin.expect(link, 303, change | {"action": "planifier", "revision": "2"}, link)
    assert title in worker.expect(coord["WORK"])[0]
    worker.expect(link, 303, coord["form"](worker, link, "suivi") |
                  {"revision": "3", "statut": "terminee", "compte_rendu": "Clôture vérifiée"}, link)
    assert title not in admin.expect("/admin?decision=jour")[0]
    assert title in admin.expect(TODAY + "?decision=resultats")[0]
    _, blank = admin.expect(TASK, 303, coord["form"](admin, TASK, "capturer"))
    assert "Tâche n°" in admin.expect(blank)[0]
    admin.expect(blank, 303, coord["form"](admin, blank, "archiver") | {"revision": "1"}, blank)
    assert "Tâche archivée" in admin.expect(blank)[0]
    assert rows("SELECT type FROM tache_evenement ORDER BY id") == [
        ("creation",), ("completer",), ("planifier",), ("avancement",), ("creation",), ("archiver",)]
    assert rows("PRAGMA foreign_key_check") == []
    return link


def archive_request(project, admin, worker):
    new = booking["NEW"]
    _, link = admin.expect(new, 303, booking["form"](admin, new) |
                          {"contact_nom": "Parent de recette ADM", "action": "enregistrer"})
    form = {"action": "archiver", "csrf": http["csrf"](admin.expect(link)[0]), "revision": "1"}
    worker.expect(link, 403, form)
    admin.expect(link, 403, form | {"csrf": ""})
    assert "Parent de recette ADM" in admin.expect("/admin?decision=demandes")[0]
    admin.expect(link, 303, form)
    archived = admin.expect(link)[0]
    assert "Archivée" in archived and "Parent de recette ADM" in archived
    assert "Modifier la demande" not in archived
    admin.expect(link.replace("/fiche?", "/modifier?"), 409)
    assert "Demandes archivées" in admin.expect("/admin/demandes")[0]
    assert "Parent de recette ADM" not in admin.expect("/admin?decision=demandes")[0]
    assert coord["rows"](project, """SELECT r.id, r.revision, v.nom, r.statut, r.archivee_le IS NOT NULL
                                FROM reservation r JOIN contact_version v ON v.id=r.contact_version_id""") == [
                                    (1, 2, "Parent de recette ADM", "demande", 1)]
    return link


def archiver_membre_depart(project, admin):
    new = booking["NEW"]
    plan = {"activite": "balad", "date_souhaitee": "2027-02-11", "heure_souhaitee": "09:10"}
    records = []
    for name in ("Appel A fictif", "Appel B fictif", "Appel C fictif"):
        _, url = admin.expect(new, 303, booking["form"](admin, new) | plan | {"contact_nom": name})
        records.append((url, int(parse_qs(urlsplit(url).query)["id"][0])))
    (left, _), (right, right_id), (third, _) = records
    fields = lambda path: booking["Fields"](admin.expect(path)[0]).payload
    admin.expect(left, 303, fields(left) | {"action": "regrouper", "cible": f"{right_id}:1", "equipe_verifiee": "1"})
    before = booking["DepartTargets"](admin.expect(third)[0]).options[0]
    admin.expect(right, 303, fields(right) | {"action": "archiver"})
    group = fields(third) | {"action": "regrouper", "cible": before, "equipe_verifiee": "1"}
    admin.expect(third, 409, group)
    after = booking["DepartTargets"](admin.expect(third)[0]).options[0]
    assert before != after
    frozen = lambda: coord["rows"](project, "SELECT revision,depart_id,archivee_le FROM reservation WHERE id=?", (right_id,))
    snapshot = frozen()
    admin.expect(third, 303, group | {"cible": after})
    admin.expect(third, 303, fields(third) | {"action": "quitter_depart"})
    assert frozen() == snapshot and snapshot[0][1] and snapshot[0][2]


def responsable_archive(project, admin):
    team = coord["TEAM"]
    admin.expect(team, 303, coord["form"](admin, team, "collaborateur") | {"nom": "Responsable historique fictif"})
    [(person_id,)] = coord["rows"](project, "SELECT id FROM collaborateur WHERE nom='Responsable historique fictif'")
    _, task = admin.expect(TASK, 303, coord["form"](admin, TASK, "capturer") | {"collaborateur_id": str(person_id)})
    person = f"/admin/coordination/collaborateur?id={person_id}"
    admin.expect(team, 303, coord["form"](admin, person, "archiver_collaborateur") | {"id": person_id, "revision": 1})
    page = admin.expect(task)[0]
    assert "Fiche archivée" in page and booking["Fields"](page).payload["collaborateur_id"] == str(person_id)
    change = coord["form"](admin, task, "completer") | {"titre": "Titre corrigé", "revision": 1}
    admin.expect(task, 303, change)
    assert coord["rows"](project, "SELECT collaborateur_id FROM tache WHERE titre='Titre corrigé'") == [(person_id,)]
    admin.expect(task, 422, change | {"action": "planifier", "revision": 2, "consignes": "Décrire la clôture", "echeance": DAY})
    admin.expect(TASK, 422, coord["form"](admin, TASK, "capturer") | {"collaborateur_id": str(person_id)})
    admin.expect(task, 303, change | {"action": "planifier", "revision": 2, "consignes": "Décrire la clôture",
                                      "echeance": DAY, "collaborateur_id": ""})


def reprise_navigateur(base, project, admin, credentials):
    support = runpy.run_path(str(HERE / "recette-fiches-navigateur.py"))
    quality = support["quality"]
    with quality["browser_endpoint"](None) as endpoint:
        browser = quality["Browser"](endpoint, base + "/")
        with closing(browser.ws):
            support["goto"](browser, "/admin/connexion")
            browser.set("[name=username]", credentials[0])
            browser.set("[name=password]", credentials[1])
            browser.click("main button[type=submit]")
            browser.until("location.pathname==='/admin'")
            support["goto"](browser, TASK)
            origin = browser.js("performance.timeOrigin")
            browser.set("main [name=titre]", "Tâche du navigateur")
            browser.click("main [value=capturer]")
            browser.until("location.search.includes('suivi=')")
            link = browser.js("location.pathname+location.search")
            admin.expect(link, 303, coord["form"](admin, link, "completer") | {"revision": 1, "consignes": "Saisie du bureau"})
            browser.set("main [name=consignes]", "Consigne corrigée dans le navigateur")
            browser.click("main [value=completer]")
            browser.until("!!document.querySelector('[name=reprendre_preparation]')")
            assert "Saisie du bureau" in browser.js("document.querySelector('main').innerText")
            assert browser.js("document.querySelector('[name=consignes]').value") == "Consigne corrigée dans le navigateur"
            browser.click("[name=reprendre_preparation]")
            browser.until("document.querySelector('main [name=revision]')?.value==='3'")
            assert browser.js("performance.timeOrigin") == origin
            assert coord["rows"](project, "SELECT consignes FROM tache WHERE titre='Tâche du navigateur'") == [
                ("Consigne corrigée dans le navigateur",)]
            print("Chrome : création puis correction en conflit avec le bureau, comparaison des valeurs et reprise sur le même document.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--navigateur", action="store_true", help="Vérifier la reprise AJAX dans Chrome")
    args = parser.parse_args()
    exe = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(exe), "-n", "-d", f"extension_dir={exe.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-adm01-") as directory:
        project = Path(directory)
        credentials = http["create_test_project"](project, php, env)
        with http["serve"](project, php, env) as base:
            admin = http["Client"](base)
            admin.login(*credentials)
            worker_id, _ = coord["create_people"](admin, project)
            worker = coord["login_colleague"](base, "manon.recette")
            task = preparations(project, admin, worker, worker_id)
            record = archive_request(project, admin, worker)
            if args.navigateur:
                reprise_navigateur(base, project, admin, credentials)
            archiver_membre_depart(project, admin)
            responsable_archive(project, admin)
        with http["serve"](project, php, env) as base:
            reader = http["Client"](base)
            reader.login(*credentials)
            assert "Clôture vérifiée" in reader.expect(task)[0]
            assert "Archivée" in reader.expect(record)[0]
        assert coord["rows"](project, "PRAGMA integrity_check") == [("ok",)]
        print("HTTP + SQLite : capture, double envoi, conflit, planification, avancement, archives, rôles,"
              " références et relecture après redémarrage vérifiés.")


if __name__ == "__main__":
    main()
