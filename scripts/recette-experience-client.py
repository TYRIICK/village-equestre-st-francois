"""Vérifie les démarches publiques HTTP sur une copie locale jetable."""

import argparse
from datetime import datetime, timedelta, timezone
from html import escape
from html.parser import HTMLParser
import os
from pathlib import Path
import re
import runpy
from tempfile import TemporaryDirectory
from urllib.parse import parse_qs, urlsplit


helpers = runpy.run_path(str(Path(__file__).with_name("recette-montures.py")))
Client = helpers["Client"]
LOGIN = "/admin/connexion"
CATALOGUE = "/client-vitrine.html"
FAMILY = "/client-reservation.html?produit=chimen&public=famille"
GROUP = "/client-groupes.html?produit=lekol&public=groupe"
GROUP_ALIAS = "/admin-guichet-groupes.html?profil=organisateur&produit=lekol"


class ProjectForm(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.action = None
        self.inputs = {}
        self.options = {}
        self.active = False
        self.select = None
        self.feed(html)
        assert self.action and self.inputs, "Le formulaire de préparation est manquant."

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag == "form" and "client-form" in attributes.get("class", "").split():
            assert attributes.get("method") == "post", "La préparation doit utiliser un POST natif."
            self.action = attributes["action"]
            self.active = True
        if not self.active:
            return
        name = attributes.get("name")
        if tag == "input" and name:
            self.inputs[name] = attributes.get("value", "")
        elif tag == "select" and name:
            self.select = name
        elif tag == "option" and self.select is not None and "selected" in attributes:
            self.options[self.select] = attributes["value"]

    def handle_endtag(self, tag):
        if tag == "form":
            self.active = False
        elif tag == "select":
            self.select = None

    def credentials(self):
        token = self.inputs["csrf"]
        draft = self.inputs["brouillon"]
        assert token and draft and token != draft
        return {key: self.inputs[key] for key in ("csrf", "produit", "brouillon")}


class CataloguePreview(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.choices = {}
        self.images = []
        self.destinations = []
        self.in_title = False
        self.title = ""
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if tag == "a" and "data-carnet-choice" in attributes:
            self.choices[attributes["data-carnet-choice"]] = attributes
        if tag == "a" and "data-carnet-destination" in attributes:
            self.destinations.append(attributes["href"])
        if tag == "img" and "data-carnet-image" in attributes:
            self.images.append(attributes)
        if tag in {"h2", "h3"} and "data-carnet-title" in attributes:
            self.in_title = True

    def handle_endtag(self, tag):
        if tag in {"h2", "h3"}:
            self.in_title = False

    def handle_data(self, data):
        if self.in_title:
            self.title += data

    def assert_selection(self, code, destination, selection_route):
        expected = self.choices[code]
        assert [code for code, attrs in self.choices.items() if attrs.get("aria-current") == "true"] == [code]
        assert expected["href"] == selection_route + "#activites", f"Lien de sélection natif incorrect pour {code}."
        assert self.title.strip() == expected["data-title"]
        assert self.destinations == [destination] and expected["data-destination"] == destination
        assert len(self.images) == 1, "L’explorateur doit afficher une scène unique."
        image = self.images[0]
        assert image["alt"] == expected["data-alt"] and image["src"] == expected["data-image"]
        assert image["height"] == expected["data-height"] and image["srcset"] == expected["data-srcset"]


def assert_offer_presentation(client):
    home, _ = client.expect("/")
    assert "Le Haras de Saint-François" in home and "7PJF+2P" in home
    assert "Illustration d’ambiance générée" in home and "domaine-600.webp" in home
    assert 'href="/admin' not in home and 'src="/admin' not in home
    client.expect("/index.html")
    all_offers, _ = client.expect(CATALOGUE)
    assert all_offers.count('id="activite-') == 5
    groups, _ = client.expect(CATALOGUE + "?public=groupe")
    assert groups.count('id="activite-') == 3 and 'id="activite-chimen"' not in groups

    destinations = {
        "chimen": ("famille", FAMILY),
        "balad": ("cavalier", "/client-reservation.html?produit=balad&public=cavalier"),
        "ti": ("groupe", "/client-groupes.html?produit=ti&public=groupe"),
        "lekol": ("groupe", GROUP),
        "seminaire": ("groupe", "/client-groupes.html?produit=seminaire&public=groupe"),
    }
    for code, (audience, target) in destinations.items():
        home_selection = f"/?apercu={code}"
        home_page, _ = client.expect(home_selection)
        preview = CataloguePreview(home_page)
        assert set(preview.choices) == set(destinations), "Les cinq activités doivent rester accessibles sur l’accueil."
        preview.assert_selection(code, f"{CATALOGUE}?activite={code}", home_selection)

        catalogue_selection = f"{CATALOGUE}?public={audience}&apercu={code}"
        catalogue_page, _ = client.expect(catalogue_selection)
        preview = CataloguePreview(catalogue_page)
        expected_choices = {key for key, (kind, _) in destinations.items() if kind == audience}
        assert set(preview.choices) == expected_choices
        page, _ = client.expect(f"{CATALOGUE}?activite={code}&public={audience}")
        preview.assert_selection(code, f"{CATALOGUE}?activite={code}&public={audience}", catalogue_selection)
        return_to_list = f"{CATALOGUE}?public={audience}&apercu={code}#activite-{code}"
        assert f'href="{escape(return_to_list, quote=True)}"' in page
        returned, _ = client.expect(return_to_list)
        CataloguePreview(returned).assert_selection(code, f"{CATALOGUE}?activite={code}&public={audience}",
                                                    catalogue_selection)
        assert f'href="{escape(target, quote=True)}"' in page
        assert "conditions de l’activité restent à confirmer" in page
        assert not re.search(r"\d\s*€", page), f"Montant non adopté affiché pour {code}."
        assert 'href="/admin' not in page
    fallback, _ = client.expect(CATALOGUE + "?public=famille&apercu=lekol")
    CataloguePreview(fallback).assert_selection("chimen", CATALOGUE + "?activite=chimen&public=famille",
                                               CATALOGUE + "?public=famille&apercu=chimen")
    client.expect(CATALOGUE + "?activite=inconnue", 404)
    client.expect(CATALOGUE, 405, {"produit": "chimen"})


def assert_assets(client):
    expected = {
        "/styles.css": "text/css",
        "/assets/experience-client.css": "text/css",
        "/js/experience-client.js": "text/javascript",
        "/assets/carnet-haras.css": "text/css",
        "/js/carnet-haras.js": "text/javascript",
        "/assets/fonts/fraunces-carnet-normal.woff2": "font/woff2",
        "/assets/fonts/fraunces-carnet-italique.woff2": "font/woff2",
        "/assets/domaine-600.webp": "image/webp",
        "/assets/domaine-1000.webp": "image/webp",
        "/assets/famille-600.webp": "image/webp",
        "/assets/ecole-600.webp": "image/webp",
    }
    for resource, mime in expected.items():
        with client.opener.open(client.base + resource, timeout=5) as response:
            assert response.code == 200 and response.headers.get_content_type() == mime, resource
            assert response.read(), f"Fichier vide sur {resource}."


def assert_draft_location(url, path, product, audience):
    assert url is not None
    parsed = urlsplit(url)
    query = parse_qs(parsed.query, strict_parsing=True)
    assert not parsed.netloc and not parsed.fragment and parsed.path == path
    assert set(query) == {"produit", "public", "brouillon"}, "Une donnée de formulaire est exposée dans l’URL."
    assert query["produit"] == [product] and query["public"] == [audience]
    assert len(query["brouillon"]) == 1 and re.fullmatch(r"[a-f0-9]{32}", query["brouillon"][0])


def assert_separated_access(visitor):
    for private in ("/admin", "/admin/vue-haras", "/admin/vue-haras/fond", "/admin/coordination/mon-travail",
                    "/admin-guichet-groupes.html", "/admin-caisse.html"):
        visitor.expect(private, 303, location=LOGIN)
    for private_file in ("/.local/admin-auth.sqlite", "/admin-auth.sqlite", "/app/auth.php", "/README.md"):
        visitor.expect(private_file, 404)


def assert_flow(client, route, values, field_to_correct, invalid_value, recap_terms, edit_value):
    html, _ = client.expect(route)
    state = ProjectForm(html)
    assert state.action == route, f"Le formulaire ne renvoie pas vers sa démarche canonique sur {route}."
    assert all(f'name="{field}"' in html for field in values)
    assert all(f'name="{field}"' not in html for field in ("email", "telephone", "password", "nom"))
    assert "ne sont pas envoyées au haras" in html
    assert not re.search(r"\d\s*€", html)
    assert "KARUKERA_VISITE" in {cookie.name for cookie in client.cookies}

    payload = state.credentials() | values
    client.expect(route, 403, payload | {"csrf": "invalide"})
    error, _ = client.expect(route, 422, payload | {field_to_correct: invalid_value})
    error_form = ProjectForm(error)
    assert f'href="#client-{field_to_correct}"' in error and 'aria-invalid="true"' in error
    assert error_form.inputs["date"] == values["date"], "La date utile a été perdue après l’erreur."
    for field in set(values) - {field_to_correct, "date"}:
        assert (error_form.inputs | error_form.options).get(field) == values[field], field

    payload = error_form.credentials() | values
    _, review = client.expect(route, 303, payload)
    form_parameters = parse_qs(urlsplit(route).query)
    assert_draft_location(review, urlsplit(route).path, form_parameters["produit"][0], form_parameters["public"][0])
    client.expect(route, 303, payload, review)
    client.expect(route, 409, payload | {field_to_correct: edit_value})
    first, _ = client.expect(review)
    refreshed, _ = client.expect(review)
    assert first == refreshed, "Un rechargement a modifié le récapitulatif."
    assert "Détails de votre projet" in first and "Il n’a pas été transmis au haras" in first
    for term in recap_terms:
        assert term in first, f"Valeur ou rôle absent du récapitulatif {route}: {term}."
    assert f'href="{escape(review + "&modifier=1", quote=True)}"' in first

    private, _ = Client(client.base).expect(review)
    assert "indisponible dans cette session" in private and "Détails de votre projet" not in private
    assert ProjectForm(private).inputs["date"] == ""

    edit_page, _ = client.expect(review + "&modifier=1")
    edited = ProjectForm(edit_page)
    for field, value in values.items():
        assert (edited.inputs | edited.options).get(field) == value, f"Ce champ n’a pas été repris à la modification : {field}."
    edit_payload = edited.credentials() | values | {field_to_correct: edit_value}
    _, revised_review = client.expect(edited.action, 303, edit_payload)
    assert_draft_location(revised_review, urlsplit(route).path, form_parameters["produit"][0], form_parameters["public"][0])
    assert revised_review != review
    client.expect(edited.action, 303, edit_payload, revised_review)
    edited_page, _ = client.expect(revised_review + "&modifier=1")
    assert ProjectForm(edited_page).inputs[field_to_correct] == edit_value
    original_page, _ = client.expect(review + "&modifier=1")
    assert ProjectForm(original_page).inputs[field_to_correct] == values[field_to_correct]


def check_public_project(base, project, admin_credentials):
    database = project / ".local/admin-auth.sqlite"
    initial_database = database.read_bytes()
    visitor = Client(base)
    assert_offer_presentation(visitor)
    assert_assets(visitor)
    assert_separated_access(visitor)
    alias, _ = visitor.expect(GROUP_ALIAS)
    assert ProjectForm(alias).action == "/client-groupes.html?produit=lekol"
    visitor.expect(GROUP_ALIAS, 405, {"produit": "lekol"})

    day = datetime.now(timezone(timedelta(hours=-4))).date() + timedelta(days=30)
    family = {"date": day.isoformat(), "cavaliers": "2", "meneurs": "1", "visiteurs": "3"}
    group = {"date": day.isoformat(), "type_groupe": "maternelle", "enfants": "12",
             "accompagnateurs": "2", "moment": "matin"}
    assert_flow(visitor, FAMILY, family, "cavaliers", "-1",
                ("Cavaliers", "Adultes meneurs", "Autres visiteurs", day.strftime("%d/%m/%Y")), "4")
    assert_flow(visitor, GROUP, group, "enfants", "0",
                ("École maternelle", "Enfants", "Accompagnateurs de l’établissement", "Matin"), "14")
    assert_separated_access(visitor)
    assert database.read_bytes() == initial_database, "Une démarche publique a écrit dans SQLite."

    admin = Client(base)
    admin.login(*admin_credentials)
    admin.expect("/admin")
    admin.expect(CATALOGUE)
    visitor.expect("/admin", 303, location=LOGIN)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    executable = parser.parse_args().php.resolve()
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-experience-client-") as directory:
        project = Path(directory)
        admin_credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            check_public_project(base, project, admin_credentials)
    print("Recette HTTP réussie : catalogue, démarches famille et groupe, reprises, rejouabilité, séparation et médias.")


if __name__ == "__main__":
    main()
