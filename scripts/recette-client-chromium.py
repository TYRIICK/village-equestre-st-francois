"""Vérifie les parcours publics et produit des captures sur une copie jetable."""

import argparse
from datetime import datetime, timedelta, timezone
import json
import os
from pathlib import Path
import re
import runpy
import shutil
import subprocess
from tempfile import TemporaryDirectory
import time
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parents[1]
CATALOGUE = "/client-vitrine.html"
DETAIL = "/client-vitrine.html?activite=chimen&public=famille"
FAMILY = "/client-reservation.html?produit=chimen&public=famille"
GROUP = "/client-groupes.html?produit=lekol"
FILTERED = CATALOGUE + "?public=groupe&apercu=lekol#activites"
TRANSITION_PROBE = """
window.carnetTransitionProbe = {active: false, ready: false};
window.addEventListener('pagereveal', (event) => {
    const transition = event.viewTransition;
    window.carnetTransitionProbe = {active: Boolean(transition), ready: false};
    transition?.ready.then(() => { window.carnetTransitionProbe.ready = true; }, () => {});
});
"""


def goto(browser, path):
    previous = browser.js("performance.timeOrigin")
    target = browser.base + path.lstrip("/")
    browser.call("Page.navigate", {"url": target})
    try:
        browser.until(f"location.href==={json.dumps(target)} && performance.timeOrigin>{previous} && document.readyState==='complete'")
    except AssertionError:
        raise AssertionError(f"Navigation incomplète sur {urlsplit(path).path}.") from None


def keyboard(browser, key, code):
    for event in ("keyDown", "keyUp"):
        params = {"type": event, "key": key, "code": key, "windowsVirtualKeyCode": code}
        if event == "keyDown" and key == "Enter":
            params["text"] = "\r"
        browser.call("Input.dispatchKeyEvent", params)


def point(browser, selector, touch=False):
    hit = browser.js(f"""(async () => {{
        const n = document.querySelector({json.dumps(selector)});
        await document.fonts.ready;
        const deadline = performance.now() + 1800;
        let hit;
        do {{
            n.scrollIntoView({{block: 'center', behavior: 'instant'}});
            await new Promise(requestAnimationFrame);
            const first = n.getBoundingClientRect();
            await new Promise(requestAnimationFrame);
            const bounds = n.getBoundingClientRect();
            const x = bounds.x + bounds.width / 2, y = bounds.y + bounds.height / 2;
            const target = document.elementFromPoint(x, y);
            hit = {{x, y, clickable: target && n.contains(target) && Math.abs(first.y-bounds.y)<1,
                    hit: target?.tagName, classes: target?.className}};
            if (hit.clickable) break;
        }} while (performance.now() < deadline);
        return hit;
    }})()""", True)
    assert hit["clickable"], (selector, hit)
    x, y = hit["x"], hit["y"]
    if touch:
        browser.call("Input.dispatchTouchEvent", {"type": "touchStart", "touchPoints": [{"x": x, "y": y}]})
        browser.call("Input.dispatchTouchEvent", {"type": "touchEnd", "touchPoints": []})
    else:
        for event in ("mousePressed", "mouseReleased"):
            browser.call("Input.dispatchMouseEvent", {"type": event, "x": x, "y": y, "button": "left", "clickCount": 1})


def selection_matches(browser, code):
    selected = f'[data-carnet-choice="{code}"]'
    browser.check(f"""(() => {{
        const choice = document.querySelector({json.dumps(selected)});
        const value = (name) => document.querySelector(`[data-carnet-${{name}}]`).textContent.trim();
        const image = document.querySelector('[data-carnet-image]');
        const destination = document.querySelector('[data-carnet-destination]');
        return choice.getAttribute('aria-current') === 'true'
            && document.querySelectorAll('[data-carnet-choice][aria-current="true"]').length === 1
            && value('title') === choice.dataset.title && value('meta') === choice.dataset.meta
            && value('description') === choice.dataset.description
            && destination.getAttribute('href') === choice.dataset.destination
            && value('destination-label').includes(choice.dataset.title)
            && image.getAttribute('src') === choice.dataset.image && image.alt === choice.dataset.alt;
    }})()""", f"sélection et scène de {code} cohérentes")


def carnet_navigation(browser, project, report, axe_source):
    browser.dims(390, 844)
    goto(browser, "/index.html")
    start = browser.js("performance.timeOrigin")
    browser.js("document.querySelector('[data-carnet-choice=chimen]').focus()")
    keyboard(browser, "ArrowDown", 40)
    browser.check("document.activeElement.dataset.carnetChoice==='balad'", "navigation clavier réelle dans le sommaire")
    selection_matches(browser, "chimen")
    keyboard(browser, "Enter", 13)
    browser.check(f"performance.timeOrigin==={start} && location.search.includes('apercu=balad')", "activation clavier sans rechargement sur l’alias accueil")
    selection_matches(browser, "balad")
    browser.until("document.querySelector('.carnet-preview-media').dataset.carnetImageState==='ready'")
    point(browser, ".carnet-preview-jump", touch=True)
    browser.until("""location.hash==='#apercu-activite' && (() => {
        const cta = document.querySelector('[data-carnet-destination]').getBoundingClientRect();
        return cta.top >= 0 && cta.bottom <= innerHeight;
    })()""")
    selection_matches(browser, "balad")

    marker = project / ".local/ralentir-image-carnet"
    marker.touch()
    try:
        browser.js("window.imageCarnetPrecedente = document.querySelector('[data-carnet-image]')")
        point(browser, "[data-carnet-choice=ti]")
        selection_matches(browser, "ti")
        browser.check("""!window.imageCarnetPrecedente.isConnected
            && document.querySelector('.carnet-preview-media').dataset.carnetImageState==='loading'""",
            "image précédente retirée pendant le chargement")
        browser.js("window.imageCarnetLente = document.querySelector('[data-carnet-image]')")
        point(browser, "[data-carnet-choice=lekol]")
        selection_matches(browser, "lekol")
        browser.check("!window.imageCarnetLente.isConnected && performance.timeOrigin===" + str(start), "changement rapide sans réaffichage ni rechargement")
        browser.until("""document.querySelector('.carnet-preview-media').dataset.carnetImageState==='ready'
            && document.querySelector('[data-carnet-image]').currentSrc.includes('/ecole')""")
        selection_matches(browser, "lekol")
    finally:
        marker.unlink(missing_ok=True)

    browser.js("history.back()")
    browser.until("location.search.includes('apercu=ti') && document.querySelector('[data-carnet-choice=ti]').getAttribute('aria-current')==='true'")
    selection_matches(browser, "ti")
    browser.js("history.forward()")
    browser.until("location.search.includes('apercu=lekol') && document.querySelector('[data-carnet-choice=lekol]').getAttribute('aria-current')==='true'")
    selection_matches(browser, "lekol")

    browser.call("Network.enable")
    browser.call("Network.setCacheDisabled", {"cacheDisabled": True})
    browser.call("Network.setBlockedURLs", {"urls": ["*/assets/seminaire.webp*", "*/assets/seminaire-600.webp*"]})
    try:
        point(browser, "[data-carnet-choice=seminaire]")
        browser.until("document.querySelector('.carnet-preview-media').dataset.carnetImageState==='unavailable'")
        selection_matches(browser, "seminaire")
        browser.check("""!document.querySelector('[data-carnet-image-message]').hidden
            && getComputedStyle(document.querySelector('[data-carnet-image-message]')).display!=='none'
            && document.querySelector('[data-carnet-image]').naturalWidth===0""", "visuel absent explicite et fiche accessible")
    finally:
        browser.call("Network.setBlockedURLs", {"urls": []})
        browser.call("Network.setCacheDisabled", {"cacheDisabled": False})
    point(browser, "[data-carnet-choice=seminaire]")
    browser.until("""document.querySelector('.carnet-preview-media').dataset.carnetImageState==='ready'
        && document.querySelector('[data-carnet-image]').currentSrc.includes('/seminaire')""")
    browser.check("document.querySelector('[data-carnet-image-message]').hidden", "visuel rétabli après une nouvelle sélection")

    goto(browser, "/")
    point(browser, ".carnet-menu-trigger", touch=True)
    point(browser, ".client-nav a[href='/client-vitrine.html']", touch=True)
    browser.until("location.pathname==='/client-vitrine.html' && !!document.querySelector('.client-filters')")
    point(browser, ".client-filters a[href*='public=groupe']", touch=True)
    browser.until("location.search==='?public=groupe' && !!document.querySelector('[data-carnet-choice=ti]')")
    browser.check("document.querySelectorAll('[data-carnet-choice]').length===3", "navigation tactile vers le catalogue groupe")
    point(browser, "[data-carnet-choice=lekol]", touch=True)
    point(browser, "[data-catalogue-visite]", touch=True)
    browser.until("location.pathname==='/visite-village' && !!document.querySelector('.visit-header a')")
    point(browser, ".visit-header a", touch=True)
    browser.until("location.hash==='#parcours' && document.querySelector('[data-carnet-choice=lekol]')?.getAttribute('aria-current')==='true'")
    browser.check("location.search.includes('public=groupe') && !!document.querySelector('#parcours:target')", "retour à la section de départ avec filtre et aperçu")
    selection_matches(browser, "lekol")
    axe_check(browser, axe_source, report, "catalogue sélection filtrée")

    point(browser, "[data-carnet-destination]")
    browser.until("document.readyState==='complete' && location.search.includes('activite=lekol') && location.search.includes('public=groupe')")
    browser.check("document.querySelector('#titre-fiche').textContent.includes('Lékòl') && document.querySelector('.carnet-hero-media img').src.includes('/ecole')", "continuité photo et titre de la fiche groupe")
    browser.until("window.carnetTransitionProbe?.ready")
    browser.check("window.carnetTransitionProbe.active", "transition native Chromium observée de l’aperçu à la fiche")
    browser.js("history.back()")
    browser.until("location.search.includes('apercu=lekol') && document.readyState==='complete' && !!document.querySelector('[data-carnet-explorer]')")
    selection_matches(browser, "lekol")
    point(browser, "[data-carnet-destination]")
    browser.until("location.search.includes('activite=lekol') && !!document.querySelector('.client-breadcrumbs a')")
    point(browser, ".client-breadcrumbs a")
    browser.until("""location.search.includes('public=groupe') && location.search.includes('apercu=lekol')
        && !!document.querySelector('[data-carnet-choice=lekol][aria-current=true]')""")
    selection_matches(browser, "lekol")
    point(browser, "[data-carnet-destination]")
    browser.until("location.search.includes('activite=lekol') && !!document.querySelector('main a[href^=\"/client-groupes.html?produit=lekol\"]')")
    point(browser, "main a[href^='/client-groupes.html?produit=lekol']")
    browser.until("location.pathname==='/client-groupes.html' && !!document.querySelector('#client-enfants')")
    browser.check("location.search.includes('produit=lekol') && location.search.includes('public=groupe')", "formulaire groupe atteint depuis la fiche")

    goto(browser, "/")
    point(browser, "[data-carnet-destination]")
    browser.until("location.search.includes('activite=chimen') && !!document.querySelector('#titre-fiche')")
    point(browser, "main a[href^='/client-reservation.html?produit=chimen']")
    browser.until("location.pathname==='/client-reservation.html' && !!document.querySelector('#client-cavaliers')")
    browser.check("location.search.includes('produit=chimen')", "formulaire famille atteint depuis la vitrine")


def axe_check(browser, source, destination, name):
    browser.js(source + "\n;void 0;")
    result = browser.js("axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})", True)
    findings = [{"id": item["id"], "nodes": [node["target"] for node in item["nodes"]]} for item in result["violations"]]
    manual = [{"id": item["id"], "nodes": [node["target"] for node in item["nodes"]]} for item in result["incomplete"]]
    destination[name] = {"violations": findings, "incomplete": manual, "passes": len(result["passes"])}


def css_rgb(value):
    return [tuple(float(component) for component in match.split(",")) for match in re.findall(r"rgba?[(]([^)]*)[)]", value)]


def contrast_ratio(foreground, background):
    def luminance(rgb):
        def linear(value):
            return value / 12.92 if value <= 0.04045 else ((value + 0.055) / 1.055) ** 2.4

        return sum(weight * linear(value / 255) for weight, value in zip((0.2126, 0.7152, 0.0722), rgb))

    low, high = sorted((luminance(foreground), luminance(background)))
    return round((high + 0.05) / (low + 0.05), 2)


def field_contrast(browser, selector):
    foreground, background = browser.js(f"""(() => {{
        const style = getComputedStyle(document.querySelector({json.dumps(selector)}));
        return [style.color, style.backgroundColor];
    }})()""")
    return contrast_ratio(css_rgb(foreground)[0], css_rgb(background)[0])


def carnet_contrast(browser):
    ground, gradients, texts, button, arrow = browser.js("""(() => {
        const section = getComputedStyle(document.querySelector('.carnet-pause'));
        const text = [...document.querySelectorAll('.carnet-pause-media figcaption, .carnet-pause-copy :is(p,h2,em)')]
            .map(node => getComputedStyle(node).color);
        const link = document.querySelector('.carnet-opening .carnet-hero-copy a[href="/activites"]');
        return [section.backgroundColor, section.backgroundImage, text,
            getComputedStyle(link).backgroundColor, getComputedStyle(link.querySelector('span')).color];
    })()""")
    ground_rgb = css_rgb(ground)[0]
    stops = [color for color in css_rgb(gradients) if len(color) == 4 and color[3] > 0]
    assert stops and texts
    # Même si tous les arrêts les plus clairs se superposaient, ce fond resterait lisible.
    brightest = ground_rgb
    for stop in stops:
        brightest = tuple(max(base, base * (1 - stop[3]) + color * stop[3])
            for base, color in zip(brightest, stop[:3]))
    gradient_ratio = min(contrast_ratio(css_rgb(color)[0], brightest) for color in texts)
    arrow_ratio = contrast_ratio(css_rgb(arrow)[0], css_rgb(button)[0])
    assert gradient_ratio >= 4.5 and arrow_ratio >= 4.5, (gradient_ratio, arrow_ratio)
    return gradient_ratio, arrow_ratio


def all_offer_roundtrips(browser, date):
    family_form, group_form = "/client-reservation.html", "/client-groupes.html"
    cases = (
        ("chimen", "/la-rencontre", "&depuis=rencontre", "/la-rencontre#preparer-la-visite", family_form,
         {"cavaliers": "6", "meneurs": "2", "visiteurs": "4"}),
        ("balad", "/?apercu=balad#activites", "&depuis=accueil", "/?apercu=balad#activite-balad", family_form,
         {"cavaliers": "3", "moment": "fin-journee", "aisance": "au-pas"}),
        ("ti", "/activites", "&depuis=activites", "/activites#offre-ti", group_form,
         {"enfants": "7", "tranche_age": "4-12"}),
        ("lekol", "/groupes", "&depuis=groupes", "/groupes#offre-lekol", group_form,
         {"enfants": "16", "accompagnateurs": "3", "type_groupe": "centre-loisirs", "moment": "apres-midi"}),
        ("seminaire", CATALOGUE + "?public=groupe&apercu=seminaire#activites", "&public=groupe",
         CATALOGUE + "?public=groupe&apercu=seminaire#activite-seminaire", group_form,
         {"participants": "11", "non_montants": "4", "type_organisation": "association", "objectifs": "Rencontre fictive."}),
    )
    for width, height, native in ((1440, 960, False), (390, 844, True)):
        browser.call("Emulation.setDeviceMetricsOverride", {"width": width, "height": height, "deviceScaleFactor": 1, "mobile": native})
        browser.call("Network.setCacheDisabled", {"cacheDisabled": True})
        browser.call("Network.setBlockedURLs", {"urls": ["*/js/*"] if native else []})
        try:
            for code, entry, context, back, form, fields in cases:
                page = f"{CATALOGUE}?activite={code}{context}"
                target = f"{form}?produit={code}{context}"
                goto(browser, entry)
                point(browser, f'main a[href="{page}"]', touch=native)
                browser.until("!!document.querySelector('#titre-fiche')")
                point(browser, f'main a[href="{target}"]', touch=native)
                browser.until("!!document.querySelector('form[data-client-pending]') && document.readyState==='complete'")
                if native:
                    browser.check("document.querySelector('[data-client-status]').hidden", f"formulaire natif de {code}")
                else:
                    browser.until("!document.querySelector('[data-client-status]').hidden")
                values = {"date": date, **fields}
                for name, value in values.items():
                    selector = "#client-" + name
                    is_select = browser.js(f"document.querySelector({json.dumps(selector)}).tagName === 'SELECT'")
                    browser.set(selector, value, "change" if is_select else "input")
                if not native:
                    # Les choix structurés reviennent après rechargement. Le texte libre reste hors du stockage du navigateur.
                    other = browser.js("document.querySelector('.parcours-guide nav a:not([aria-current])').getAttribute('href')")
                    point(browser, '.parcours-guide nav a:not([aria-current])')
                    browser.until(f"location.pathname + location.search==={json.dumps(other)} && document.readyState==='complete'")
                    previous_product = f'.parcours-guide nav a[href="{target}"]'
                    point(browser, previous_product)
                    browser.until(f"location.pathname + location.search==={json.dumps(target)} && document.readyState==='complete'")
                    goto(browser, target)
                    for name, value in fields.items():
                        if name == "objectifs":
                            browser.check("document.querySelector('#client-objectifs').value===''", "texte libre hors du brouillon automatique")
                            browser.set("#client-objectifs", value)
                        else:
                            browser.check(f"document.querySelector('#client-{name}').value==={json.dumps(value)}", f"reprise de {code} après rechargement")
                point(browser, 'form button[type="submit"]', touch=native)
                browser.until("!!document.querySelector('[data-client-draft-clear]')")
                browser.check(f"document.querySelector('[data-client-draft-clear]').dataset.clientDraftClear==={json.dumps(code)}", f"récapitulatif de {code} à {width} px")
                browser.check("!document.querySelector('.demarche-photo')", "photo hors du récapitulatif imprimable")
                reviewed = browser.js("document.querySelector('.client-review dl').textContent")
                stamp = browser.js("performance.timeOrigin")
                browser.call("Page.reload")
                browser.until(f"performance.timeOrigin>{stamp} && !!document.querySelector('.client-review dl') && document.readyState==='complete'")
                assert browser.js("document.querySelector('.client-review dl').textContent") == reviewed
                point(browser, '.client-review a[href*="modifier=1"]', touch=native)
                browser.until("!!document.querySelector('form[data-client-pending]')")
                for name, value in values.items():
                    browser.check(f"document.querySelector('#client-{name}').value==={json.dumps(value)}", f"{code} : valeur reprise à la modification")
                point(browser, 'form .client-actions a', touch=native)
                try:
                    browser.until("!!document.querySelector('.client-review')")
                except AssertionError as error:
                    state = browser.js("({chemin: location.pathname, titre: document.title, action: document.activeElement?.textContent?.trim().slice(0,80)})")
                    raise AssertionError(f"Retour au récapitulatif de {code}, largeur {width} : {state}") from error
                point(browser, f'.client-review a[href="{page}"]', touch=native)
                browser.until("!!document.querySelector('#titre-fiche')")
                point(browser, f'.client-breadcrumbs a[href="{back}"]', touch=native)
                browser.until("!!location.hash && !!document.getElementById(location.hash.slice(1))")
                browser.check(f"location.pathname + location.search + location.hash==={json.dumps(back)}", f"retour au point de départ de {code}")
        finally:
            browser.call("Network.setBlockedURLs", {"urls": []})
            browser.call("Network.setCacheDisabled", {"cacheDisabled": False})


def scenarios(browser, captures, axe_source, project):
    date = (datetime.now(timezone(timedelta(hours=-4))) + timedelta(days=14)).date().isoformat()
    report = {}
    browser.dims(390, 844)
    goto(browser, "/")
    axe_check(browser, axe_source, report, "accueil")
    gradient, arrow = carnet_contrast(browser)
    report["accueil"].update(contraste_degrade_min=gradient, contraste_fleche=arrow)
    goto(browser, "/client-vitrine.html")
    axe_check(browser, axe_source, report, "catalogue")
    carnet_navigation(browser, project, report, axe_source)
    goto(browser, DETAIL)
    browser.shot(captures, "01-activite-mobile")
    axe_check(browser, axe_source, report, "activité")
    browser.js("document.querySelector('[data-client-dialog]').focus()")
    keyboard(browser, "Enter", 13)
    browser.until("!!document.querySelector('dialog[open]')")
    browser.check("document.activeElement.id==='titre-participants-famille'", "focus initial du dialogue")
    keyboard(browser, "Tab", 9)
    browser.check("document.activeElement.matches('[data-client-dialog-close]')", "fermeture accessible au clavier")
    keyboard(browser, "Escape", 27)
    browser.until("!document.querySelector('dialog[open]')")
    browser.check("document.activeElement.hasAttribute('data-client-dialog')", "retour du focus après Échap")
    browser.click("main a[href^='/client-vitrine.html?public=famille']")
    browser.until("location.search.includes('public=famille') && !location.search.includes('activite=')")
    browser.check("document.querySelectorAll('main article').length>0", "retour au catalogue filtré")

    goto(browser, FAMILY)
    axe_check(browser, axe_source, report, "formulaire famille")
    browser.set("#client-date", date)
    browser.set("#client-cavaliers", "2")
    browser.set("#client-meneurs", "1")
    browser.set("#client-visiteurs", "2")
    pending = browser.js("""(() => {
        const form = document.querySelector('form[data-client-pending]');
        const invalid = Array.from(form.elements).filter(field => field.validity && !field.validity.valid)
            .map(field => [field.name, field.validationMessage, field.value]);
        form.querySelector('button[type=submit]').click();
        const status = form.querySelector('[data-client-status]');
        status.scrollIntoView({block:'center',behavior:'instant'});
        return {invalid, active: form.hasAttribute('data-client-pending-active'),
                status: status.textContent};
    })()""")
    assert pending["active"] and "Préparation" in pending["status"], pending
    browser.shot(captures, "02-attente-mobile")
    browser.until("!!document.querySelector('.client-review') && document.readyState==='complete'")
    browser.check("document.querySelector('.client-review').textContent.includes('pas été transmis')", "récapitulatif famille")
    result_url = browser.js("location.pathname + location.search")
    browser.shot(captures, "03-recapitulatif-famille")
    axe_check(browser, axe_source, report, "récapitulatif famille")
    goto(browser, result_url)
    browser.click("main a[href*='modifier=1']")
    browser.until("location.search.includes('modifier=1') && !!document.querySelector('#client-cavaliers')")
    browser.check("document.querySelector('#client-cavaliers').value==='2' && document.querySelector('#client-meneurs').value==='1'", "modification sans ressaisie")

    goto(browser, GROUP)
    axe_check(browser, axe_source, report, "formulaire groupe")
    browser.set("#client-date", date)
    browser.set("#client-enfants", "18")
    browser.set("#client-accompagnateurs", "3")
    browser.set("#client-type_groupe", "elementaire", "change")
    browser.call("Network.enable")
    browser.call("Network.emulateNetworkConditions", dict(offline=True, latency=0, downloadThroughput=0, uploadThroughput=0))
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!document.querySelector('main') || location.origin==='null'")
    browser.call("Network.emulateNetworkConditions", dict(offline=False, latency=0, downloadThroughput=-1, uploadThroughput=-1))
    goto(browser, GROUP)
    browser.check("document.querySelector('#client-enfants').value==='18' && document.querySelector('#client-date').value!==''", "reprise des choix après coupure")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-review')")
    browser.check("document.querySelector('.client-review').textContent.includes('18') && document.querySelector('.client-review').textContent.includes('École élémentaire')", "récapitulatif du groupe")
    browser.shot(captures, "04-recapitulatif-groupe")
    axe_check(browser, axe_source, report, "récapitulatif groupe")

    goto(browser, "/client-groupes.html?produit=seminaire")
    browser.set("#client-date", date)
    browser.set("#client-participants", "2")
    browser.set("#client-non_montants", "3")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-error-summary')")
    browser.check("document.querySelector('#client-non_montants').getAttribute('aria-invalid')==='true' && document.querySelector('#client-participants').value==='2'", "erreur reliée au champ et autres informations conservées")
    browser.js("window.scrollTo(0,document.querySelector('.client-error-summary').offsetTop-25)")
    browser.shot(captures, "05-erreur-groupe")
    axe_check(browser, axe_source, report, "erreur groupe")
    contrast = field_contrast(browser, "#client-objectifs")
    report["erreur groupe"]["contraste_texte_objectifs"] = contrast
    assert contrast >= 4.5, contrast

    browser.call("Emulation.setEmulatedMedia", {"features": [{"name": "prefers-reduced-motion", "value": "reduce"}]})
    goto(browser, CATALOGUE)
    point(browser, "[data-carnet-choice=balad]")
    selection_matches(browser, "balad")
    browser.check("""matchMedia('(prefers-reduced-motion: reduce)').matches
        && document.querySelector('.carnet-preview-copy').getAnimations().length===0
        && getComputedStyle(document.querySelector('[data-carnet-image]')).transitionDuration==='0s'""",
        "changement de scène sans mouvement sous préférence réduite")
    point(browser, "[data-carnet-destination]")
    browser.until("location.search.includes('activite=balad') && document.readyState==='complete'")
    browser.check("!window.carnetTransitionProbe.active && !!document.querySelector('#titre-fiche')",
        "navigation native sans transition en mouvement réduit")
    for width, height in ((1440, 960), (834, 1112), (320, 720)):
        browser.dims(width, height)
        for path in ("/", CATALOGUE, DETAIL, FAMILY, GROUP):
            goto(browser, path)
            browser.check("document.documentElement.scrollWidth<=innerWidth+1", f"largeur sans débordement à {width} px sur {path}")
    browser.check("matchMedia('(prefers-reduced-motion: reduce)').matches", "mouvement réduit")
    browser.js("document.documentElement.style.fontSize='200%'")
    browser.check("document.documentElement.scrollWidth<=innerWidth+1", "texte agrandi sur 320 px")

    # Le navigateur reste utilisable quand la seule amélioration JavaScript ne charge pas.
    browser.call("Network.setCacheDisabled", {"cacheDisabled": True})
    browser.call("Network.setBlockedURLs", {"urls": ["*/js/experience-client.js*", "*/js/carnet-haras.js*"]})
    goto(browser, FILTERED)
    selection_matches(browser, "lekol")
    browser.check("!document.querySelector('.carnet-preview-media').hasAttribute('data-carnet-image-state')", "aperçu initial rendu par PHP sans script")
    previous = browser.js("performance.timeOrigin")
    point(browser, "[data-carnet-choice=ti]")
    browser.until(f"location.search.includes('public=groupe') && location.search.includes('apercu=ti') && performance.timeOrigin>{previous} && document.readyState==='complete'")
    selection_matches(browser, "ti")
    point(browser, "[data-carnet-destination]")
    browser.until("location.search.includes('activite=ti') && !!document.querySelector('#titre-fiche')")
    browser.check("document.querySelector('#titre-fiche').textContent.includes('Ti Cavalier')", "fiche native du choix filtré sans script")
    point(browser, ".client-breadcrumbs a")
    browser.until("""location.search.includes('public=groupe') && location.search.includes('apercu=ti')
        && !!document.querySelector('[data-carnet-choice=ti][aria-current=true]')""")
    selection_matches(browser, "ti")
    goto(browser, DETAIL)
    point(browser, "summary[data-client-dialog]")
    browser.until("!!document.querySelector('#roles-visite-famille[open] dl dd') && !document.querySelector('dialog[open]')")
    goto(browser, GROUP)
    browser.check("document.querySelector('[data-client-status]').hidden", "amélioration JavaScript indisponible")
    browser.set("#client-date", date)
    browser.set("#client-enfants", "12")
    browser.set("#client-accompagnateurs", "2")
    browser.click("form[data-client-pending] button[type=submit]")
    browser.until("!!document.querySelector('.client-review')")
    browser.check("document.querySelector('.client-review').textContent.includes('12')", "résultat natif sans script public")
    all_offer_roundtrips(browser, date)
    return report


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--axe", type=Path, required=True)
    parser.add_argument("--captures", type=Path, required=True)
    args = parser.parse_args()
    captures = args.captures.resolve()
    captures.mkdir(parents=True, exist_ok=True)
    axe_source = args.axe.read_text(encoding="utf-8")
    helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
    quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
    php = [str(args.php.resolve()), "-n"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="karukera-recette-client-", dir=captures.parent) as directory:
        project = Path(directory)
        profile = project / ".chromium"
        for name in ("app", "public", "prototype", "migrations"):
            shutil.copytree(ROOT / name, project / name)
        (project / ".local").mkdir()
        router = project / "public/index.php"
        source = router.read_text(encoding="utf-8")
        # Le serveur de recette exerce un délai perceptible, jamais le serveur de développement.
        delay = """
if ($_SERVER['REQUEST_METHOD'] === 'POST') { usleep(3000000); }
if (preg_match('~\\A/assets/anniversaire(?:-600)?\\.webp\\z~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))
    && is_file(dirname(__DIR__) . '/.local/ralentir-image-carnet')) { usleep(2200000); }
"""
        router.write_text(source.replace("declare(strict_types=1);", "declare(strict_types=1);" + delay, 1), encoding="utf-8")
        with helpers["serve"](project, php, env) as base, subprocess.Popen([
            os.environ["CHROME_EXECUTABLE"], "--headless", "--disable-gpu",
            "--remote-debugging-port=0", f"--user-data-dir={profile}", "about:blank",
        ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as chrome:
            try:
                marker = profile / "DevToolsActivePort"
                for _ in range(100):
                    if marker.is_file():
                        break
                    if chrome.poll() is not None:
                        raise RuntimeError(f"Chromium s’est arrêté avant le démarrage du contrôle ({chrome.returncode}).")
                    time.sleep(0.1)
                port = marker.read_text().splitlines()[0]
                browser = quality["Browser"](f"http://127.0.0.1:{port}", base + "/")
                try:
                    browser.call("Emulation.setTouchEmulationEnabled", {"enabled": True})
                    browser.call("Page.addScriptToEvaluateOnNewDocument", {"source": TRANSITION_PROBE})
                    report = scenarios(browser, captures, axe_source, project)
                    print(f"{browser.checks} contrôles Chromium.")
                finally:
                    browser.ws.close()
            finally:
                chrome.terminate()
    (captures / "axe.json").write_text(json.dumps(report, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(json.dumps(report, ensure_ascii=False))
    assert not any(result["violations"] for result in report.values()), "Violations axe à corriger."


if __name__ == "__main__":
    main()
