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
MENU_ROUTES = {"/activites", "/la-rencontre", "/plan-et-acces", CATALOGUE, "/groupes"}


class ProjectForm(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.action = None
        self.inputs = {}
        self.options = {}
        self.active = False
        self.select = None
        self.textarea = None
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
        elif tag == "textarea" and name:
            self.textarea = name
            self.inputs[name] = ""
        elif tag == "option" and self.select is not None and "selected" in attributes:
            self.options[self.select] = attributes["value"]

    def handle_endtag(self, tag):
        if tag == "form":
            self.active = False
        elif tag == "select":
            self.select = None
        elif tag == "textarea":
            self.textarea = None

    def handle_data(self, data):
        if self.textarea:
            self.inputs[self.textarea] += data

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


class PublicLinks(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.ids = set()
        self.hrefs = set()
        self.menu = []
        self.breadcrumbs = []
        self.nav = None
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attributes = dict(attrs)
        if "id" in attributes:
            self.ids.add(attributes["id"])
        if tag == "nav":
            if attributes.get("id") == "navigation-haras":
                self.nav = "menu"
            elif "client-breadcrumbs" in attributes.get("class", "").split():
                self.nav = "breadcrumbs"
        elif tag == "a" and "href" in attributes:
            href = attributes["href"]
            if self.nav == "menu":
                self.menu.append((href, attributes.get("aria-current")))
            else:
                self.hrefs.add(href)
                if self.nav == "breadcrumbs":
                    self.breadcrumbs.append(href)

    def handle_endtag(self, tag):
        if tag == "nav":
            self.nav = None

    def assert_menu(self, current=None, kind="page"):
        assert len(self.menu) == len(MENU_ROUTES) and {href for href, _ in self.menu} == MENU_ROUTES
        active = [(href, state) for href, state in self.menu if state not in (None, "", "false")]
        assert active == ([(current, kind)] if current else []), (current, active)


def assert_public_navigation(client):
    PublicLinks(client.expect("/")[0]).assert_menu()
    pages = {}
    for path in sorted(MENU_ROUTES):
        pages[path] = PublicLinks(client.expect(path)[0])
        pages[path].assert_menu(path)

    for origin, area, codes in (
        ("/activites", "activites", ("chimen", "balad", "ti", "lekol", "seminaire")),
        ("/groupes", "groupes", ("ti", "lekol", "seminaire")),
        ("/la-rencontre", "rencontre", ("chimen",)),
    ):
        offers = {}
        for href in pages[origin].hrefs:
            target = urlsplit(href)
            query = parse_qs(target.query)
            if not target.netloc and target.path == CATALOGUE and query.get("depuis") == [area]:
                assert len(query.get("activite", [])) == 1, href
                offers[query["activite"][0]] = href
        assert set(offers) == set(codes), (origin, offers)
        for code in codes:
            offer_url = offers[code]
            offer = PublicLinks(client.expect(offer_url)[0])
            offer.assert_menu(origin, "location")
            anchor = "preparer-la-visite" if area == "rencontre" else f"offre-{code}"
            expected_back = f"{origin}#{anchor}"
            assert offer.breadcrumbs == [expected_back], (offer_url, offer.breadcrumbs)
            returned = PublicLinks(client.expect(offer.breadcrumbs[0])[0])
            returned.assert_menu(origin)
            assert anchor in returned.ids, expected_back
            if len(codes) > 1:
                following = codes[(codes.index(code) + 1) % len(codes)]
                assert offers[following] in offer.hrefs, (origin, code, following)
            else:
                assert "/activites" in offer.hrefs
            public_form = "/client-groupes.html" if code in {"ti", "lekol", "seminaire"} else "/client-reservation.html"
            request_url = f"{public_form}?produit={code}&depuis={area}"
            assert request_url in offer.hrefs, offer_url
            if area in {"rencontre", "groupes"}:
                assert request_url in pages[origin].hrefs, origin
            form_html, _ = client.expect(request_url)
            form_links = PublicLinks(form_html)
            form_links.assert_menu(origin, "location")
            assert form_links.breadcrumbs == [expected_back, offer_url]
            assert ProjectForm(form_html).action == request_url

    group_filter = f"{CATALOGUE}?public=groupe&apercu=lekol"
    filtered_html, _ = client.expect(group_filter)
    visit_url = next(href for href in PublicLinks(filtered_html).hrefs if href.startswith('/visite-village?'))
    assert group_filter + "#parcours" in PublicLinks(client.expect(visit_url)[0]).hrefs
    PublicLinks(filtered_html).assert_menu(CATALOGUE)
    preview = CataloguePreview(filtered_html)
    assert set(preview.choices) == {"ti", "lekol", "seminaire"}
    filtered_offer = PublicLinks(client.expect(preview.destinations[0])[0])
    filtered_offer.assert_menu(CATALOGUE, "location")
    assert filtered_offer.breadcrumbs == [group_filter + "#activite-lekol"]
    group_form = PublicLinks(client.expect(GROUP)[0])
    group_form.assert_menu(CATALOGUE, "location")
    for code in ("ti", "lekol", "seminaire"):
        switched = f"/client-groupes.html?produit={code}&public=groupe"
        assert switched in group_form.hrefs
        current = PublicLinks(client.expect(switched)[0])
        assert current.breadcrumbs == [
            f"{CATALOGUE}?public=groupe&apercu={code}#activite-{code}", f"{CATALOGUE}?activite={code}&public=groupe"
        ]
    assert "/groupes" in PublicLinks(filtered_html).hrefs
    for code in ("chimen", "balad"):
        switched = f"/client-reservation.html?produit={code}&depuis=rencontre"
        previous = "chimen" if code == "balad" else "balad"
        assert switched in PublicLinks(client.expect(f"/client-reservation.html?produit={previous}&depuis=rencontre")[0]).hrefs
        assert PublicLinks(client.expect(switched)[0]).breadcrumbs[0] == "/la-rencontre#preparer-la-visite"
    assert ProjectForm(client.expect("/client-reservation.html?produit=balad&public=groupe")[0]).action == "/client-reservation.html?produit=balad"

    plan = "/plan-et-acces"
    fallback = "/visite-village?depuis=pratique"
    assert fallback in pages[plan].hrefs
    assert not any(urlsplit(href).path == "/visite-aurum" for href in pages[plan].hrefs)
    visit = PublicLinks(client.expect(fallback)[0])
    assert plan in visit.hrefs
    PublicLinks(client.expect(plan)[0]).assert_menu(plan)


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
        home_offer = f"{CATALOGUE}?activite={code}&depuis=accueil"
        preview.assert_selection(code, home_offer, home_selection)
        home_detail = PublicLinks(client.expect(home_offer)[0])
        assert home_detail.breadcrumbs == [home_selection + f"#activite-{code}"]
        home_detail.assert_menu()
        home_form = target.split("&public=")[0] + "&depuis=accueil"
        assert home_form in home_detail.hrefs
        assert PublicLinks(client.expect(home_form)[0]).breadcrumbs == home_detail.breadcrumbs + [home_offer]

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


def assert_draft_location(url, route):
    assert url is not None
    parsed = urlsplit(url)
    query = parse_qs(parsed.query, strict_parsing=True)
    form = urlsplit(route)
    assert not parsed.netloc and not parsed.fragment and parsed.path == form.path
    reference = query.pop("brouillon")
    assert query == parse_qs(form.query), "Le récapitulatif a perdu son origine ou expose une valeur de formulaire."
    assert len(reference) == 1 and re.fullmatch(r"[a-f0-9]{32}", reference[0])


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
    assert any(cookie.name.startswith("KARUKERA_VISITE_") for cookie in client.cookies)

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
    assert_draft_location(review, route)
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
    assert_draft_location(revised_review, route)
    assert revised_review != review
    client.expect(edited.action, 303, edit_payload, revised_review)
    edited_page, _ = client.expect(revised_review + "&modifier=1")
    assert ProjectForm(edited_page).inputs[field_to_correct] == edit_value
    original_page, _ = client.expect(review + "&modifier=1")
    assert ProjectForm(original_page).inputs[field_to_correct] == values[field_to_correct]


def check_instance_isolation(base, second, credentials, other_credentials):
    profile = Client(base)
    profile.login(*credentials)
    original = ProjectForm(profile.expect(FAMILY)[0])
    profile.base = second
    profile.expect("/admin", 303, location=LOGIN)
    profile.login(*other_credentials)
    other = ProjectForm(profile.expect(FAMILY)[0])
    assert original.inputs["csrf"] != other.inputs["csrf"]
    profile.base = base
    profile.expect("/admin")
    assert ProjectForm(profile.expect(FAMILY)[0]).inputs["csrf"] == original.inputs["csrf"]
    profile.base = second
    profile.expect("/admin")
    assert ProjectForm(profile.expect(FAMILY)[0]).inputs["csrf"] == other.inputs["csrf"]


def check_retention(base, values):
    visitor = Client(base)
    receipts = []
    for i in range(11):
        body, _ = visitor.expect(FAMILY)
        assert "10 derniers récapitulatifs" in body and "30 minutes" in body
        form = ProjectForm(body)
        _, url = visitor.expect(FAMILY, 303, form.credentials() | values | {"visiteurs": str(i)})
        receipts.append(url)
    assert len(set(receipts)) == 11
    assert "indisponible dans cette session" in visitor.expect(receipts[0])[0]
    for url in receipts[1:]:
        receipt, _ = visitor.expect(url)
        assert "Détails de votre projet" in receipt and "efface le plus ancien" in receipt


def check_public_project(base, project, admin_credentials):
    database = project / ".local/admin-auth.sqlite"
    initial_database = database.read_bytes()
    visitor = Client(base)
    assert_public_navigation(visitor)
    assert_offer_presentation(visitor)
    assert_assets(visitor)
    assert_separated_access(visitor)
    alias, _ = visitor.expect(GROUP_ALIAS)
    assert ProjectForm(alias).action == "/client-groupes.html?produit=lekol"
    visitor.expect(GROUP_ALIAS, 405, {"produit": "lekol"})

    day = datetime.now(timezone(timedelta(hours=-4))).date() + timedelta(days=30)
    family = {"date": day.isoformat(), "cavaliers": "2", "meneurs": "1", "visiteurs": "3"}
    check_retention(base, family)
    from_family_page = "/client-reservation.html?produit=chimen&depuis=rencontre"
    form = ProjectForm(visitor.expect(from_family_page)[0])
    _, review = visitor.expect(form.action, 303, form.credentials() | family)
    assert parse_qs(urlsplit(review).query)["depuis"] == ["rencontre"]
    review_links = PublicLinks(visitor.expect(review)[0])
    review_links.assert_menu("/la-rencontre", "location")
    assert review_links.breadcrumbs == ["/la-rencontre#preparer-la-visite", CATALOGUE + "?activite=chimen&depuis=rencontre"]
    group = {"date": day.isoformat(), "type_groupe": "maternelle", "enfants": "12",
             "accompagnateurs": "2", "moment": "matin"}
    assert_flow(visitor, FAMILY, family, "cavaliers", "-1",
                ("Cavaliers", "Adultes meneurs", "Autres visiteurs", day.strftime("%d/%m/%Y")), "4")
    assert_flow(visitor, GROUP, group, "enfants", "0",
                ("École maternelle", "Enfants", "Accompagnateurs de l’établissement", "Matin"), "14")
    assert_flow(visitor, "/client-reservation.html?produit=balad&depuis=accueil",
                {"date": day.isoformat(), "cavaliers": "3", "moment": "fin-journee", "aisance": "au-pas"},
                "cavaliers", "0", ("Fin d’après-midi", "Les cavaliers sont à l’aise au pas"), "5")
    assert_flow(visitor, "/client-groupes.html?produit=ti&depuis=activites",
                {"date": day.isoformat(), "enfants": "7", "tranche_age": "4-12"},
                "enfants", "0", ("De 4 à 12 ans", ">7</dd>"), "9")
    assert_flow(visitor, "/client-groupes.html?produit=seminaire&depuis=groupes",
                {"date": day.isoformat(), "type_organisation": "association", "participants": "10",
                 "non_montants": "3", "objectifs": "Atelier fictif en équipe."},
                "non_montants", "11", ("Association", "Atelier fictif en équipe.", ">3</dd>"), "4")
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
            with TemporaryDirectory(prefix="kh-autre-instance-") as directory_b:
                second = Path(directory_b)
                other_credentials = helpers["create_test_project"](second, php, env)
                with helpers["serve"](second, php, env) as base_b:
                    check_instance_isolation(base, base_b, admin_credentials, other_credentials)
    print("Recette HTTP réussie : cinq démarches fictives, reprises et modification de chaque récapitulatif, navigation contextuelle, séparation des sessions et médias.")


if __name__ == "__main__":
    main()
