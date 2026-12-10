"""Recette S01 des demandes locales, sur une migration v4 et des comptes fictifs."""

import argparse
from contextlib import closing
from html.parser import HTMLParser
import os
from pathlib import Path
import re
import runpy
import sqlite3
from tempfile import TemporaryDirectory
from urllib.parse import parse_qs, urlsplit


ROOT = Path(__file__).resolve().parents[1]
coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
helpers = coord["helpers"]
Client, csrf = helpers["Client"], helpers["csrf"]
AGENDA = "/admin/demandes"
NEW = AGENDA + "/nouvelle"
WEEK = "?semaine=2027-01-04"
TEAM = coord["TEAM"]
CONTACT = "Contact fictif S01"
RIDER = "Cavalier fictif S01"
PHONE = "000-DEMO-S01"


class Fields(HTMLParser):
    """Valeurs des contrôles du formulaire de demande tel qu'il a été rendu."""

    def __init__(self, html):
        super().__init__()
        self.payload = {}
        self.main = self.form = False
        self.select = None
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "main":
            self.main = True
        if self.main and tag == "form":
            self.form = attrs.get("method", "").lower() == "post"
        if not self.form or "disabled" in attrs:
            return
        name = attrs.get("name")
        if attrs.get("type") == "checkbox" and "checked" not in attrs:
            return
        if name and tag == "input" and attrs.get("type") not in {"submit", "button"}:
            self.payload[name] = attrs.get("value", "")
        if name and tag == "select":
            self.select = name
            self.payload[name] = ""
        if tag == "option" and self.select and "selected" in attrs:
            self.payload[self.select] = attrs["value"]

    def handle_endtag(self, tag):
        if tag == "select":
            self.select = None
        if tag == "form":
            self.form = False
        if tag == "main":
            self.main = False


def form(client, path):
    fields = Fields(client.expect(path)[0]).payload
    assert fields.get("csrf") and fields.get("cle") and fields.get("fin_formulaire") == "1"
    return fields | {"action": "enregistrer"}


def participant(index, **fields):
    return {f"participants[{index}][{key}]": value for key, value in fields.items()}


def grant(admin, person, enabled):
    page = admin.expect(TEAM)[0]
    admin.expect(TEAM, 303, {"action": "saisie_demandes", "collaborateur_id": person,
                             "autoriser": str(int(enabled)), "csrf": csrf(page)}, TEAM)


def check_manual_capture(admin, clerk, rows):
    empty = form(admin, NEW)
    _, receipt = admin.expect(NEW, 303, empty)
    admin.expect(NEW, 303, empty, receipt)
    number = int(parse_qs(urlsplit(receipt).query)["id"][0])
    assert rows("SELECT statut,contact_version_id,date_souhaitee FROM reservation WHERE id=?", (number,)) == [("demande", None, None)]
    assert rows("SELECT COUNT(*) FROM participation WHERE reservation_id=?", (number,)) == [(0,)]
    assert "Contact à renseigner" in clerk.expect(receipt)[0]

    capture = form(admin, NEW) | {"heure_souhaitee": "18:00", "date_souhaitee": "2027-02-31",
              "contact_nom": "Accueil incomplet fictif", "telephone": "000-DEMO-PARTIEL", "courriel": "adresse-invalide"}
    capture |= participant(0, nom="Cavalier à compléter", poids="non mesuré")
    _, receipt = admin.expect(NEW, 303, capture)
    number = int(parse_qs(urlsplit(receipt).query)["id"][0])
    edit = receipt.replace("/fiche?", "/modifier?")
    saved = clerk.expect(receipt)[0]
    assert all(value in saved for value in ("adresse-invalide", "18:00", "Cavalier à compléter", "non mesuré", "2027-02-31"))
    assert rows("SELECT heure_souhaitee,date_souhaitee,courriel_declare FROM reservation WHERE id=?", (number,)) == [(None, None, None)]
    assert form(clerk, edit)["heure_souhaitee"] == "18:00"
    partial = {k: v for k, v in form(clerk, edit).items() if k in {"cle", "csrf", "fin_formulaire", "action", "revision"}}
    partial["date_souhaitee"] = "2027-02-03"
    clerk.expect(edit, 303, partial, receipt)
    verified = form(admin, edit)
    assert (verified["heure_souhaitee"], verified["telephone"], verified["participants[0][nom]"]) == (
        "18:00", "000-DEMO-PARTIEL", "Cavalier à compléter")
    assert "adresse-invalide" in admin.expect(receipt)[0]
    admin.expect(edit, 303, verified | {"courriel": "test@example.test"} | participant(0, poids="69"), receipt)
    clerk.expect(edit, 303, partial, receipt)
    admin.expect(NEW, 303, capture, receipt)
    assert rows("SELECT revision,heure_souhaitee,date_souhaitee,mentions_declarees FROM reservation WHERE id=?",
                (number,)) == [(3, "18:00", "2027-02-03", "{}")]
    assert rows("SELECT nom,poids_g FROM participation WHERE reservation_id=?", (number,)) == [("Cavalier à compléter", 69000)]
    stale = partial | {"cle": form(clerk, edit)["cle"], "telephone": "000-DEMO-CORRECTION"}
    conflict, _ = clerk.expect(edit, 409, stale)
    resumed = Fields(conflict).payload
    assert resumed["contact_nom"] == "Accueil incomplet fictif" and resumed["courriel"] == "test@example.test"
    assert resumed["heure_souhaitee"] == "18:00" and resumed["participants[0][poids]"] == "69"
    clerk.expect(edit, 303, resumed | {"reprendre_revision": "3"}, receipt)
    assert form(admin, edit)["telephone"] == "000-DEMO-CORRECTION"
    # Un bloc entièrement vide peut précéder deux vrais cavaliers, dont le premier n'a qu'une déclaration.
    initial = form(admin, NEW) | participant(1, poids="à peser") | participant(2, nom="Lina", poids="26")
    _, receipt = admin.expect(NEW, 303, initial)
    number = int(parse_qs(urlsplit(receipt).query)["id"][0])
    edit = receipt.replace("/fiche?", "/modifier?")
    saved = form(clerk, edit)
    first, second = (int(saved[f"participants[{i}][id]"]) for i in (0, 1))
    people = "SELECT id,nom,poids_g FROM participation WHERE reservation_id=? ORDER BY ordre_bloc"
    assert rows(people, (number,)) == [(first, None, None), (second, "Lina", 26000)]
    assert "Cavalier 1 · poids · à peser" in clerk.expect(receipt)[0]
    assert rows("SELECT json_extract(mentions_declarees, ?) FROM reservation WHERE id=?",
                (f"$.participation_{first}_poids", number)) == [("à peser",)]
    # Le second cavalier arrive en premier dans le POST d'un autre poste.
    clerk.expect(edit, 303, {k: v for k, v in saved.items() if not k.startswith("participants[")}
                 | participant(0, id=str(second), nom="Lina", poids="26")
                 | participant(1, id=str(first), poids="24"), receipt)
    assert rows(people, (number,)) == [(first, None, 24000), (second, "Lina", 26000)]
    assert "à peser" not in admin.expect(receipt)[0]
    print("Déclaration sans poids numérique, deux identités relues et correction sur l’ID après inversion du formulaire.")
    print("ADM-01 · demande manuelle vide, heure sans date, champs à revoir, correction partielle et réessais après modification.")


def legacy(database):
    with closing(sqlite3.connect(database)) as db:
        db.execute("PRAGMA foreign_keys=ON")
        for version in range(1, 5):
            path, = (ROOT / "migrations").glob(f"{version:03d}-*.sql")
            db.executescript(path.read_text(encoding="utf-8"))
        db.execute("PRAGMA user_version=4")
        db.execute("INSERT INTO equide(nom) VALUES ('Monture fictive antérieure')")
        db.commit()


def check_changed_edit_retry(admin):
    _, detail = admin.expect(NEW, 303, form(admin, NEW) | participant(0, nom="Premier cavalier fictif"))
    edit = detail.replace("/fiche?", "/modifier?")
    more, _ = admin.expect(edit, 200, form(admin, edit) | {"action": "ajouter_participant"})
    added = Fields(more).payload | {"action": "enregistrer"} | participant(1, nom="Cavalier ajouté fictif")
    admin.expect(edit, 303, added, detail)
    persisted = form(admin, edit)

    # L'accueil reste sur l'ancien formulaire et complète le niveau après l'envoi initial.
    changed = added | participant(1, niveau="Au pas")
    conflict, _ = admin.expect(edit, 409, changed)
    kept = Fields(conflict).payload
    assert kept["participants[1][niveau]"] == "Au pas"
    if 'name="reprendre_revision"' in conflict:
        # Suivre la reprise si l'écran la propose, pour observer le résultat en base.
        admin.expect(edit, 303, kept | {"reprendre_revision": persisted["revision"]}, detail)
    current = form(admin, edit)
    rider_names = [v for k, v in current.items() if k.startswith("participants[") and k.endswith("[nom]")]
    assert rider_names == ["Premier cavalier fictif", "Cavalier ajouté fictif"], rider_names
    assert current["revision"] == persisted["revision"] and current["participants[1][niveau]"] == ""
    assert 'name="reprendre_revision"' not in conflict and 'value="enregistrer"' not in conflict
    assert f'href="{detail.replace("&", "&amp;")}">Ouvrir la demande déjà enregistrée' in conflict
    admin.expect(edit, 303, current | participant(1, niveau="Au pas"), detail)
    corrected = form(admin, edit)
    assert corrected["participants[1][id]"] == persisted["participants[1][id]"]
    assert corrected["participants[1][niveau]"] == "Au pas" and "participants[2][id]" not in corrected
    print("R11/R12 · réessai modifié d’une correction, saisie conservée et cavalier corrigé sans doublon.")


def check_new_riders_during_edit(admin, clerk, edit, detail):
    stale = form(clerk, edit)
    group = form(admin, edit) | participant(2, nom="Troisième cavalier fictif") | participant(3, nom="Quatrième cavalier fictif")
    admin.expect(edit, 303, group, detail)
    conflict, _ = clerk.expect(edit, 409, stale | participant(0, niveau="À l’aise au pas"))
    merged = Fields(conflict).payload
    assert merged["participants[2][nom]"] == group["participants[2][nom]"]
    assert merged["participants[3][nom]"] == group["participants[3][nom]"]
    revision = form(admin, edit)["revision"]
    clerk.expect(edit, 303, merged | {"reprendre_revision": revision}, detail)
    page = admin.expect(detail)[0]
    assert "Quatrième cavalier fictif" in page and "À l’aise au pas" in page


def check_overlapping_calls(admin, clerk, contact_id, existing_detail):
    # L'appel B attend sur des coordonnées connues. A corrige le répertoire pendant cet appel.
    selected, _ = clerk.expect(NEW, 200, form(clerk, NEW) | {"choisir_contact": contact_id})
    waiting = Fields(selected).payload
    first_number = waiting["telephone"]
    edit = existing_detail.replace("/fiche?", "/modifier?")
    updated = form(admin, edit) | {"telephone": "000-DEMO-DERNIER"}
    admin.expect(edit, 303, updated)
    _, saved = clerk.expect(NEW, 303, waiting | {"activite": "ti", "action": "enregistrer",
                                               "date_souhaitee": "2027-01-11"})
    assert first_number in clerk.expect(saved)[0]
    # La nouvelle demande sans heure garde sa date dans la liste des brouillons.
    assert "11/01/2027" in clerk.expect(AGENDA + WEEK)[0]
    selected, _ = clerk.expect(NEW, 200, form(clerk, NEW) | {"choisir_contact": contact_id})
    assert Fields(selected).payload["telephone"] == "000-DEMO-DERNIER"


def check_pony_walk(clerk, monitor, monitor_id):
    start = form(clerk, NEW)
    assert "balade_main" in clerk.expect(NEW)[0]
    walk = start | {"activite": "balade_main", "contact_nom": "Accueil balade fictive",
                    "moniteur_id": monitor_id} | participant(0, nom="Enfant A fictif")
    first, _ = clerk.expect(NEW, 200, walk | {"action": "ajouter_adulte"})
    one = Fields(first).payload
    leader_a = one["adultes[0][ref]"]
    one["adultes[0][nom]"] = "Adulte A fictif"
    one["participants[0][meneur_ref]"] = leader_a
    second, _ = clerk.expect(NEW, 200, one | {"action": "ajouter_adulte"})
    two = Fields(second).payload
    leader_b = two["adultes[1][ref]"]
    assert leader_a != leader_b
    two["adultes[1][nom]"] = "Adulte B fictif"
    # Un enfant peut venir avec deux adultes, un seul tient son poney.
    _, detail = clerk.expect(NEW, 303, two | {"action": "enregistrer"})
    page = monitor.expect(detail)[0]
    assert all(value in page for value in ("Balade en main", "Enfant A fictif", "Adulte A fictif", "Adulte B fictif"))
    assert "Moniteur à désigner" not in page
    edit = detail.replace("/fiche?", "/modifier?")
    group = form(clerk, edit)
    more, _ = clerk.expect(edit, 200, group | {"action": "ajouter_participant"})
    pair = Fields(more).payload | {"action": "enregistrer"} | participant(1, nom="Enfant B fictif", meneur_ref=leader_a)
    refused, _ = clerk.expect(edit, 422, pair)
    assert "Enfant B fictif" in refused and "Enfant B fictif" not in monitor.expect(detail)[0]
    # Une demande incomplète peut être transmise. L'adulte B doit être désigné explicitement.
    clerk.expect(edit, 303, pair | participant(1, meneur_ref=""), detail)
    incomplete = form(clerk, edit)
    assert incomplete["participants[1][meneur_ref]"] == ""
    incomplete["participants[1][meneur_ref]"] = leader_b
    clerk.expect(edit, 303, incomplete, detail)
    complete = form(clerk, edit)
    assert complete["participants[0][meneur_ref]"] == leader_a
    assert complete["participants[1][meneur_ref]"] == leader_b
    assert "Enfant B fictif" in monitor.expect(detail)[0]
    print("Balade en main · 1 enfant/2 adultes, 2 enfants/1 meneur refusé, brouillon incomplet et 2 binômes distincts relus.")


def check_shared_departure(clerk, monitor, monitor_id):
    day, hour = "2027-02-11", "09:10"
    week = AGENDA + "?semaine=2027-02-08"
    plan = {"activite": "balad", "date_souhaitee": day, "heure_souhaitee": hour}
    def create(name, person):
        _, url = clerk.expect(NEW, 303, form(clerk, NEW) | plan | {"contact_nom": name, "moniteur_id": person})
        return url, int(parse_qs(urlsplit(url).query)["id"][0])

    left, first_id = create("Appel du matin A", monitor_id)
    right, second_id = create("Appel du matin B", "")
    third, third_id = create("Appel du matin C", "")
    before = clerk.expect(week)[0]
    assert before.count(hour) == 3 and "Départ commun n°" not in before
    fields = Fields(clerk.expect(left)[0]).payload
    group = {"csrf": fields["csrf"], "cle": fields["cle"], "revision": fields["revision"],
             "action": "regrouper", "cible": f"{second_id}:1"}
    clerk.expect(left, 422, group)
    assert clerk.expect(week)[0].count(hour) == 3
    monitor.expect(left, 403, group | {"csrf": csrf(monitor.expect(left)[0]), "equipe_verifiee": "1"})
    clerk.expect(left, 303, group | {"equipe_verifiee": "1"}, left)
    clerk.expect(left, 303, group | {"equipe_verifiee": "1"}, left)
    scope = monitor.expect(week)[0]
    assert "Départ commun n°" in scope and f"/fiche?id={first_id}&" in scope
    assert all(f"/fiche?id={identifier}&" not in scope for identifier in (second_id, third_id))
    assert "Appel du matin B" not in monitor.expect(left)[0]
    monitor.expect(right, 404)
    # La troisième demande rejoint le départ existant par un représentant proposé.
    candidate_page = clerk.expect(third)[0]
    candidates = DepartTargets(candidate_page)
    assert len(candidates.options) == 1
    opt = candidates.options[0]
    fields = Fields(candidate_page).payload
    clerk.expect(third, 303, {"action": "regrouper", "csrf": fields["csrf"], "cle": fields["cle"],
                             "revision": fields["revision"], "cible": opt, "equipe_verifiee": "1"}, third)
    agenda = clerk.expect(week)[0]
    assert agenda.count(hour) == 1 and agenda.count("Départ commun n°") == 1
    assert all(f"/fiche?id={identifier}&" in agenda for identifier in (first_id, second_id, third_id))
    for account, visible in ((clerk, [first_id, second_id, third_id]), (monitor, [first_id])):
        daily = account.expect(AGENDA + "?jour=" + day)[0]
        assert daily.count("Départ commun n°") == 1 and daily.count('class="demandes-day-slot"') == 1
        assert re.findall(r'<dd>(\d+)</dd>', daily) == [str(len(visible)), "0", "0"]
        assert all((f'id="demande-{identifier}"' in daily) == (identifier in visible)
                   for identifier in (first_id, second_id, third_id))
    edit = right.replace("/fiche?", "/modifier?")
    clerk.expect(edit, 422, form(clerk, edit) | {"heure_souhaitee": "09:45"})
    leave = Fields(clerk.expect(right)[0]).payload | {"action": "quitter_depart"}
    clerk.expect(right, 303, leave, right)
    clerk.expect(right, 303, leave, right)
    clerk.expect(edit, 303, form(clerk, edit) | {"heure_souhaitee": "09:45"}, right)
    assert "09:45" in clerk.expect(week)[0]
    print("B03/B19/B29 · trois appels, disponibilité explicite, un départ, périmètre lecteur et détachement avant report.")


class DepartTargets(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.options = []
        self.select = False
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "select":
            self.select = attrs.get("name") == "cible"
        if tag == "option" and self.select and attrs.get("value"):
            self.options.append(attrs["value"])

    def handle_endtag(self, tag):
        if tag == "select":
            self.select = False


def check_daily_preparation(clerk, monitor, monitor_id):
    day = "2027-05-04"
    query = "?jour=" + day
    agenda = AGENDA + query
    new = NEW + query
    start = form(clerk, new)
    assert start["date_souhaitee"] == day
    contact = "Contact privé de la journée fictive"
    call = start | {"activite": "balade_main", "moniteur_id": monitor_id,
                    "contact_nom": contact, "heure_arrivee": "08:40", "heure_souhaitee": "09:15"}
    _, detail = clerk.expect(new, 303, call | participant(0, nom="Enfant de recette"))
    assert parse_qs(urlsplit(detail).query)["jour"] == [day]
    identifier = parse_qs(urlsplit(detail).query)["id"][0]
    edit = detail.replace("/fiche?", "/modifier?")
    for other_date, name in ((day, "Horaire à rappeler"), ("2027-05-05", "Dossier du lendemain"),
                             ("", "Appel sans date de recette")):
        clerk.expect(new, 303, form(clerk, new) | {"date_souhaitee": other_date,
                                                  "contact_nom": name, "moniteur_id": monitor_id})
    page = clerk.expect(agenda)[0]
    assert contact in page and "Horaire à rappeler" in page and "Dossier du lendemain" not in page
    assert "Appel sans date de recette" not in page
    assert page.index("09:15") < page.index("Heure à préciser")
    scoped = monitor.expect(agenda)[0]
    assert re.findall(r'<dd>(\d+)</dd>', scoped) == ["2", "1", "1"]
    assert all(value in scoped for value in ("Arrivée 08:40", "1 poids à renseigner", "1 enfant sans adulte meneur"))
    assert contact not in scoped and "Horaire à rappeler" not in scoped
    assert f'jour={day}&amp;reperer={identifier}#demande-{identifier}' in monitor.expect(detail)[0]
    monitor.expect(edit, 403)
    clerk.expect(edit, 303, form(clerk, edit) | participant(0, poids="31,5"), detail)
    corrected = monitor.expect(agenda)[0]
    assert re.findall(r'<dd>(\d+)</dd>', corrected) == ["2", "1", "0"]
    clerk.expect(edit, 303, form(clerk, edit) | {"date_souhaitee": "2027-05-06"}, detail)
    origin = monitor.expect(agenda + "&reperer=" + identifier)[0]
    assert "ne figure plus dans cette vue" in origin and re.findall(r'<dd>(\d+)</dd>', origin) == ["1", "0", "0"]
    assert f'id="demande-{identifier}"' in monitor.expect(AGENDA + "?jour=2027-05-06")[0]
    assert "Aucune demande à consulter" in monitor.expect(AGENDA + "?jour=2027-05-07")[0]
    monitor.expect(AGENDA + "?jour=2027-02-30", 400)
    print("KH-001 · périmètre, ordre, poids, binômes, correction, report et retour à la journée.")


def exercise(project, base, credentials):
    database = project / ".local/admin-auth.sqlite"
    rows = lambda query, args=(): coord["rows"](project, query, args)
    anon = Client(base)
    anon.expect(AGENDA, 303, location=coord["LOGIN"])
    admin = Client(base)
    admin.login(*credentials)
    assert rows("PRAGMA user_version")[0][0] >= 11
    assert rows("SELECT nom FROM equide") == [("Monture fictive antérieure",)]
    assert AGENDA in admin.expect("/admin")[0]
    clerk_id, monitor_id = coord["create_people"](admin, project)
    clerk = coord["login_colleague"](base, "manon.recette")
    monitor = coord["login_colleague"](base, "theo.recette")
    clerk.expect(NEW, 403)
    grant(admin, clerk_id, True)
    assert "Aucune demande" in monitor.expect(AGENDA + WEEK)[0]
    clerk.expect(TEAM, 403)
    monitor.expect(NEW, 403)
    start = form(clerk, NEW)
    clerk.expect(NEW, 403, start | {"csrf": ""})
    clerk.expect(NEW, 422, start | {"fin_formulaire": ""})
    clerk.expect(NEW, 422, start | {"cle": "", "contact_nom": CONTACT})
    assert rows("SELECT COUNT(*) FROM reservation") == [(0,)]

    call = start | {"contact_nom": CONTACT, "telephone": PHONE, "activite": "balad",
                    "moniteur_id": monitor_id} | participant(0, nom=RIDER, age="12", taille="151", niveau="Au pas")
    _, draft = clerk.expect(NEW, 303, call)
    clerk.expect(NEW, 303, call, draft)
    conflict, _ = clerk.expect(NEW, 409, call | {"contact_nom": "Autre appel fictif"})
    assert 'href="/admin/demandes/fiche?id=' in conflict
    assert rows("SELECT count(*) FROM reservation") == [(1,)]
    assert rows("SELECT poids_g FROM participation") == [(None,)]
    assert rows("SELECT canal FROM reservation") == [("telephone",)]
    assert rows("SELECT role FROM participation") == [("cavalier",)]
    assert rows("SELECT date_souhaitee, heure_souhaitee FROM reservation") == [(None, None)]
    assert CONTACT in clerk.expect(AGENDA + WEEK)[0]
    assert "Poids à renseigner" in monitor.expect(draft)[0]
    (booking_id,), = rows("SELECT id FROM reservation")
    detail = f"{AGENDA}/fiche?id={booking_id}&semaine=2027-01-04"
    edit = detail.replace("/fiche?", "/modifier?")
    monitor.expect(edit, 403)
    monitor.expect(edit, 403, {"csrf": csrf(monitor.expect(detail)[0])})
    assert all(value not in monitor.expect(detail)[0] for value in (CONTACT, PHONE, "Modifier la demande"))
    assert PHONE not in monitor.expect(AGENDA + WEEK)[0]
    fields = form(clerk, edit)
    proposed = fields | {"date_souhaitee": "2027-01-10", "heure_arrivee": "23:20",
                         "heure_souhaitee": "23:55"} | participant(0, poids="89,9")
    more, _ = clerk.expect(edit, 200, proposed | {"action": "ajouter_participant"})
    full = Fields(more).payload | {"action": "enregistrer"} | participant(
        1, nom="Deuxième cavalier fictif", age="19", taille="168,5", poids="90", niveau="Débutant")
    assert full["participants[0][poids]"] == "89,9"
    assert rows("SELECT revision FROM reservation") == [(1,)]
    clerk.expect(edit, 303, full, detail)
    clerk.expect(edit, 303, full, detail)
    assert rows("SELECT poids_g FROM participation ORDER BY id") == [(89900,), (90000,)]
    assert rows("SELECT COUNT(*) FROM reservation_ecriture") == [(2,)]
    page = monitor.expect(detail)[0]
    assert all(text in page for text in (RIDER, "Deuxième cavalier fictif", "23:55", "23:20",
                                         "89,9 kg", "90 kg", "168,5 cm", "Cheval non affecté"))
    assert "supérieur à 90" not in page
    agenda = monitor.expect(AGENDA + WEEK)[0]
    assert "23:55" in agenda and "Balad a Chouval" in agenda
    assert f'id={booking_id}&amp;semaine=2027-01-04' in agenda
    assert f'href="{AGENDA}{WEEK}&amp;reperer={booking_id}#demande-{booking_id}"' in page
    assert "23:55" not in monitor.expect(AGENDA + "?semaine=2027-01-11")[0]
    print("R01–R05, R08–R10, R12 et R16 · appel, reprise, groupe, agenda, deux rôles et heure locale.")

    # Deux comptes ouvrent la même version. Le second revient à la version proposée après comparaison.
    current = form(admin, edit)
    stale = form(clerk, edit)
    admin.expect(edit, 303, current | participant(1, poids="90.1"), detail)
    conflict, _ = clerk.expect(edit, 409, stale | participant(0, age="13"))
    assert Fields(conflict).payload["participants[0][age]"] == "13"
    assert "90,1" in conflict or "90.1" in conflict
    assert rows("SELECT age_ans, poids_g FROM participation ORDER BY id") == [(12, 89900), (19, 90100)]
    assert "supérieur à 90" in monitor.expect(detail)[0]
    resumed = Fields(conflict).payload | {"reprendre_revision": "3"} | participant(1, poids="90,1")
    clerk.expect(edit, 303, resumed, detail)
    assert "13 ans" in monitor.expect(detail)[0]
    check_new_riders_during_edit(admin, clerk, edit, detail)
    # Un vieux lien perd sa portée dès la réattribution, même avec une session déjà ouverte.
    changed = form(admin, edit) | {"moniteur_id": clerk_id}
    admin.expect(edit, 303, changed, detail)
    monitor.expect(detail, 404)
    assert "23:55" not in monitor.expect(AGENDA + WEEK)[0]
    admin.expect(edit, 303, form(admin, edit) | {"moniteur_id": monitor_id}, detail)
    print("R06 (repère), R11, R18 (capture) · 89,9 / 90 / 90,1 kg, conflit, reprise et réattribution.")

    second = form(clerk, NEW)
    searched, _ = clerk.expect(NEW, 200, second | {"action": "chercher_contact", "recherche_contact": CONTACT})
    assert PHONE in searched
    (contact_id,), = rows("SELECT id FROM contact")
    chosen, _ = clerk.expect(NEW, 200, second | {"choisir_contact": contact_id})
    reused = Fields(chosen).payload
    assert reused["contact_nom"] == CONTACT and reused["telephone"] == PHONE
    copied, _ = clerk.expect(NEW, 200, reused | {"action": "contact_participe"})
    same = Fields(copied).payload
    assert same["participants[0][nom]"] == CONTACT and not same["participants[0][poids]"]
    _, second_detail = clerk.expect(NEW, 303, same | {"action": "enregistrer", "telephone": "000-DEMO-NOUVEAU"})
    assert "000-DEMO-NOUVEAU" in clerk.expect(second_detail)[0] and PHONE in clerk.expect(detail)[0]
    assert rows("SELECT count(*) FROM contact") == [(1,)]
    assert rows("SELECT count(*) FROM reservation") == [(2,)]
    before = rows("SELECT count(*) FROM contact_version")
    # Échec au milieu d'une création, après inscription du contact et avant le reçu.
    operation = form(clerk, NEW) | {"contact_nom": CONTACT, "telephone": PHONE} | participant(0, nom="Essai fictif")
    with closing(sqlite3.connect(database)) as db:
        db.execute("CREATE TRIGGER recette_echec BEFORE INSERT ON participation "
                   "BEGIN SELECT RAISE(ABORT, 'Essai de panne fictive'); END")
        db.commit()
    failed, _ = clerk.expect(NEW, 503, operation)
    retry = Fields(failed).payload | {"action": "enregistrer"}
    assert retry["contact_nom"] == CONTACT and retry["participants[0][nom]"] == "Essai fictif"
    assert before == rows("SELECT count(*) FROM contact_version")
    assert rows("SELECT count(*) FROM reservation") == [(2,)]
    with closing(sqlite3.connect(database)) as db:
        db.execute("DROP TRIGGER recette_echec")
        db.commit()
    clerk.expect(NEW, 303, retry)
    assert rows("SELECT count(*) FROM contact") == [(2,)]  # homonymes, même téléphone
    results = clerk.expect(NEW, 200, form(clerk, NEW) | {"action": "chercher_contact", "recherche_contact": CONTACT})[0]
    assert results.count('name="choisir_contact"') == 2
    check_overlapping_calls(admin, clerk, contact_id, second_detail)
    check_pony_walk(clerk, monitor, monitor_id)
    check_shared_departure(clerk, monitor, monitor_id)
    check_daily_preparation(clerk, monitor, monitor_id)
    check_manual_capture(admin, clerk, rows)
    grant(admin, clerk_id, False)
    clerk.expect(edit, 403, changed)
    clerk.expect(detail, 404)
    assert "23:55" not in clerk.expect(AGENDA + WEEK)[0]
    check_changed_edit_retry(admin)
    assert rows("PRAGMA foreign_key_check") == [] and rows("PRAGMA quick_check") == [("ok",)]
    print("R13, B07/B10/B14–B16 · échec atomique, réessai, homonymes, historique des coordonnées et révocation.")
    return detail


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-s01-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        legacy(project / ".local/admin-auth.sqlite")
        with helpers["serve"](project, php, env) as base:
            detail = exercise(project, base, credentials)
        with helpers["serve"](project, php, env) as base:
            reader = coord["login_colleague"](base, "theo.recette")
            assert "90,1 kg" in reader.expect(detail)[0]
    print("R22 · chaîne accueil → agenda → moniteur → correction relue après redémarrage.")


if __name__ == "__main__":
    main()
