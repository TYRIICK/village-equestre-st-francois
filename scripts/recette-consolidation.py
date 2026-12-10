"""Vérifie trois parcours de navigation avec des données de recette jetables."""

import argparse
from datetime import datetime, timedelta, timezone
from html.parser import HTMLParser
import os
from pathlib import Path
import runpy
from tempfile import TemporaryDirectory
from urllib.parse import parse_qs, urlencode, urlsplit


support = runpy.run_path(str(Path(__file__).with_name("recette-plan-haras.py")))
coordination = support["support"]
helpers = support["helpers"]
Client, rows = support["Client"], support["rows"]
PLAN, EQUIPMENT, REPORT, TASK, WORK, TODAY = (support[key] for key in
    ("PLAN", "EQUIPMENT", "REPORT", "TASK", "WORK", "TODAY"))
AGENDA, TEAM, HISTORY = (coordination[key] for key in ("AGENDA", "TEAM", "HISTORY"))
COLLEAGUE = "/admin/coordination/collaborateur"
EQUIPMENT_FILE = "/admin/coordination/equipement"
MOUNTS = "/admin/montures"
LOGIN = support["LOGIN"]


class Page(HTMLParser):
    def __init__(self, html):
        super().__init__(convert_charrefs=True)
        self.html = html
        self.links = []
        self.selected = set()
        self.navigation = set()
        self.active_navigation = set()
        self.brand = None
        self.forms = []
        self.in_navigation = False
        self.form = None
        self.feed(html)

    def handle_starttag(self, tag, attributes):
        attrs = dict(attributes)
        if tag == "nav":
            self.in_navigation = "admin-navigation" in attrs.get("class", "").split()
        if tag == "a" and "href" in attrs:
            self.links.append(attrs["href"])
            if "brand" in attrs.get("class", "").split():
                self.brand = attrs["href"]
            if self.in_navigation:
                self.navigation.add(attrs["href"])
                if "aria-current" in attrs:
                    self.active_navigation.add(attrs["href"])
        if tag == "option" and "selected" in attrs:
            self.selected.add(attrs.get("value"))
        if tag == "form" and attrs.get("method", "").lower() == "post":
            self.form = (attrs.get("action", ""), {})
        if tag == "input" and self.form and attrs.get("type") == "hidden" and "name" in attrs:
            self.form[1][attrs["name"]] = attrs.get("value", "")

    def handle_endtag(self, tag):
        if tag == "nav":
            self.in_navigation = False
        if tag == "form" and self.form:
            self.forms.append(self.form)
            self.form = None

    def link(self, path, **fields):
        for href in self.links:
            target, values = target_parts(href)
            if target == path and all(values.get(key) == str(value) for key, value in fields.items()):
                return href
        raise AssertionError(f"Lien {path} {fields!r} absent.")

    def post(self, action):
        for destination, values in self.forms:
            if values.get("action") == action:
                assert values.get("csrf"), f"Jeton CSRF absent pour {action}."
                return destination, values
        raise AssertionError(f"Formulaire {action} absent.")


def target_parts(url):
    target = urlsplit(url)
    if target.scheme or target.netloc:
        return "", {}
    return target.path, {key: values[0] for key, values in parse_qs(target.query).items()}


def url(path, **query):
    return path + ("?" + urlencode(query) if query else "")


def check_target(actual, path, **fields):
    target, values = target_parts(actual)
    assert target == path and all(values.get(key) == str(value) for key, value in fields.items()), actual
    return values


def get(client, path):
    return Page(client.expect(path)[0])


def check_contextual_navigation(admin, horse, equipment):
    dashboard = get(admin, "/admin")
    assert dashboard.brand == "/admin" and "#contenu" in dashboard.links
    today = get(admin, url(TODAY, retour="/admin"))
    today.link(TODAY, decision="blocages", retour="/admin")

    registry = url(MOUNTS, retour=PLAN)
    listing = get(admin, registry)
    horse_file = listing.link(f"{MOUNTS}/{horse}", retour=registry)
    horse_detail = get(admin, horse_file)
    assert horse_detail.brand == "/admin" and horse_detail.active_navigation == {MOUNTS}
    horse_detail.link(MOUNTS, retour=PLAN)
    listing.link(f"{MOUNTS}/nouvelle", retour=registry)
    for resource, section in [(f"equide:{horse}", MOUNTS), (f"equipement:{equipment}", EQUIPMENT)]:
        assert get(admin, url(HISTORY, ressource=resource)).active_navigation == {section}


def submit(client, page, action, status=303, **fields):
    destination, values = page.post(action)
    html, redirect = client.expect(destination, status, values | fields)
    if status == 303:
        assert redirect is not None, destination
    return Page(html), redirect


def assign_observation(admin, report_url, resource, observation, assignee, title, day, origin):
    report_page = get(admin, report_url)
    assert resource in report_page.selected, "La ressource d’origine doit être présélectionnée."
    _, task_form = submit(admin, report_page, "signalement", ressource=resource, details=observation)
    form_query = check_target(task_form, TASK, retour=origin)
    _, task_url = submit(admin, get(admin, task_form), "tache",
        signalement_id=form_query["id"], collaborateur_id=assignee, titre=title,
        consignes="Vérifier et consigner le résultat sur la fiche.", echeance=day,
    )
    task_query = check_target(task_url, TASK, retour=origin)
    assert origin in get(admin, task_url).links
    return int(task_query["suivi"])


def finish_task(worker, work_url, task_id, report, revision):
    task_url = get(worker, work_url).link(TASK, suivi=task_id)
    assert target_parts(task_url)[1].get("retour") == work_url, task_url
    task_page = get(worker, task_url)
    assert work_url in task_page.links
    _, saved = submit(worker, task_page, "suivi", revision=revision, statut="terminee", compte_rendu=report)
    check_target(saved, TASK, suivi=task_id, retour=work_url)
    saved_page = get(worker, saved)
    assert report in saved_page.html and work_url in saved_page.links


def horse_journey(admin, worker, project, day, horse_id, assignee):
    origin = f"{MOUNTS}/{horse_id}"
    horse = get(admin, origin)
    report_link = horse.link(REPORT, ressource=f"equide:{horse_id}", retour=origin)
    report = "Pansage effectué et observation consignée."
    task_id = assign_observation(admin, report_link, f"equide:{horse_id}", "Légère saleté au pansage",
        assignee, "Contrôler le pansage", day, origin)
    finish_task(worker, WORK, task_id, report, revision=1)
    history_link = get(admin, origin).link(HISTORY, ressource=f"equide:{horse_id}", retour=origin)
    history = get(admin, history_link)
    assert report in history.html and "Contrôler le pansage" in history.html and origin in history.links
    assert rows(project, """SELECT s.equide_id,t.compte_rendu FROM tache t
        JOIN signalement s ON s.id=t.signalement_id WHERE t.id=?""", (task_id,)) == [(horse_id, report)]
    return report


def equipment_journey(admin, other, project, day, equipment_id, assignee, replacement):
    origin = get(admin, EQUIPMENT).link(EQUIPMENT_FILE, id=equipment_id, retour=EQUIPMENT)
    equipment = get(admin, origin)
    assert "Licol de recette" in equipment.html and "Aucune tâche liée" in equipment.html
    report_link = equipment.link(REPORT, ressource=f"equipement:{equipment_id}", retour=origin)
    task_id = assign_observation(admin, report_link, f"equipement:{equipment_id}", "La boucle demande un contrôle",
        assignee, "Vérifier le licol", day, origin)

    staff = get(admin, TEAM).link(COLLEAGUE, id=assignee, retour=TEAM)
    colleague = get(admin, staff)
    assert "Manon recette" in colleague.html and "Vérifier le licol" in colleague.html
    staff_agenda = colleague.link(AGENDA, collaborateur_id=assignee, retour=staff)
    assert "Vérifier le licol" in get(admin, staff_agenda).html

    # L’ordre des paramètres suit la normalisation du contrôleur.
    filtered = url(AGENDA, collaborateur_id=assignee, date_debut=day, date_fin=day, statut="a_faire", retour=staff)
    agenda = get(admin, filtered)
    assert {"a_faire", str(assignee)} <= agenda.selected
    assert "Contrôler le pansage" not in agenda.html
    task_url = agenda.link(TASK, suivi=task_id, retour=filtered)
    task_view = get(admin, task_url)
    assert filtered in task_view.links
    _, saved = submit(admin, task_view, "affectation", revision=1, collaborateur_id=replacement)
    check_target(saved, TASK, suivi=task_id, retour=filtered)
    assert filtered in get(admin, saved).links and "Vérifier le licol" not in get(admin, filtered).html

    # Un contexte extérieur ou sa variante codée ne doit modifier ni le lien ni la redirection.
    for bad_return in ("https://retour.invalid/out", "%2F%2Fretour.invalid%2Fout"):
        invalid_context = get(admin, url(TASK, suivi=task_id, retour=bad_return))
        assert all("retour.invalid" not in link for link in invalid_context.links)
        _, safe = submit(admin, invalid_context, "affectation", revision=2, collaborateur_id=replacement)
        assert safe == url(TASK, suivi=task_id), safe

    report = "Boucle testée et compte rendu enregistré."
    finish_task(other, WORK, task_id, report, revision=2)
    final = get(admin, origin)
    assert report in final.html and "La boucle demande un contrôle" in final.html
    assert rows(project, """SELECT s.equipement_id,t.collaborateur_id,t.compte_rendu FROM tache t
        JOIN signalement s ON s.id=t.signalement_id WHERE t.id=?""", (task_id,)) == [(equipment_id, replacement, report)]
    assert "Vérifier le licol" in get(admin, url(COLLEAGUE, id=replacement)).html
    return report


def zone_journey(admin, worker, project, day, assignee):
    [(zone_id,)] = rows(project, "SELECT id FROM zone_plan WHERE nom='Sellerie'")
    plan = get(admin, PLAN)
    admin.expect(PLAN + "/fond", 404)
    zone = plan.link(PLAN, zone=zone_id)
    zone_page = get(admin, zone)
    assert "Sellerie" in zone_page.html and "À positionner" in zone_page.html
    _, saved = submit(admin, zone_page, "creer_tache", zone_id=zone_id, titre="Contrôler la sellerie",
       collaborateur_id=assignee, echeance=day, consignes="Contrôler puis ajouter un compte rendu.")
    check_target(saved, PLAN, zone=zone_id)
    [(task_id,)] = rows(project, "SELECT id FROM tache WHERE zone_id=? AND signalement_id IS NULL", (zone_id,))
    report = "Sellerie vérifiée et compte rendu enregistré."
    finish_task(worker, WORK, task_id, report, revision=1)

    result = get(admin, zone)
    assert report in result.html and "Contrôler la sellerie" in result.html
    task_link = result.link(TASK, suivi=task_id, retour=zone)
    assert zone in get(admin, task_link).links
    results = get(admin, TODAY).link(TODAY, decision="resultats")
    results_task = get(admin, results).link(TASK, suivi=task_id, retour=results)
    assert report in get(admin, results_task).html
    return report


def check_consolidation(project, php, env, credentials):
    day = datetime.now(timezone(timedelta(hours=-4))).date().isoformat()
    with helpers["serve"](project, php, env) as base:
        admin = Client(base)
        admin.login(*credentials)
        assignee, replacement = coordination["create_people"](admin, project)
        horse, equipment = support["create_resources"](admin, project)
        check_contextual_navigation(admin, horse, equipment)
        worker = coordination["login_colleague"](base, "manon.recette")
        other = coordination["login_colleague"](base, "theo.recette")
        anonymous = Client(base)
        for location in (url(COLLEAGUE, id=assignee), url(EQUIPMENT_FILE, id=equipment)):
            anonymous.expect(location, 303, location=LOGIN)
            worker.expect(location, 403)
        admin_nav = get(admin, "/admin").navigation
        assert {AGENDA, REPORT, TODAY, TEAM, EQUIPMENT, PLAN, MOUNTS} <= admin_nav
        assert WORK not in admin_nav
        assert get(worker, WORK).navigation == {WORK, AGENDA, REPORT, "/admin/demandes"}

        reports = [
            horse_journey(admin, worker, project, day, horse, assignee),
            equipment_journey(admin, other, project, day, equipment, assignee, replacement),
            zone_journey(admin, worker, project, day, assignee),
        ]
        for client in (anonymous, admin, worker):
            for path in ("/", "/client-reservation.html", "/admin-guichet-groupes.html?profil=organisateur"):
                page = get(client, path)
                assert not page.navigation and all(report not in page.html for report in reports), path
        assert rows(project, "PRAGMA foreign_key_check") == []


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-consolidation-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        try:
            check_consolidation(project, php, env, credentials)
        except Exception:
            log = project / "php.log"
            if log.is_file():
                print(log.read_text(encoding="utf-8", errors="replace"))
            raise
    print("Trois parcours vérifiés : cheval, équipement et collaborateur, plan et zone.")
    print("Navigation par rôle, retour filtré, accès aux fiches et séparation publique vérifiés.")


if __name__ == "__main__":
    main()
