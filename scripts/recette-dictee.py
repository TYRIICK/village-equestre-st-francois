"""Exerce les points d'entrée vocaux ADM-01 sur 127.0.0.1 et leurs objets canoniques."""
import argparse
from contextlib import closing
from html.parser import HTMLParser
import json
import os
from pathlib import Path
import runpy
import sqlite3
from tempfile import TemporaryDirectory
import time
from urllib.error import HTTPError
from urllib.parse import parse_qs, urlencode, urlsplit

ROOT = Path(__file__).resolve().parents[1]
S01 = runpy.run_path(str(ROOT / "scripts/recette-demandes.py"))
HELPERS, COORD = S01["helpers"], S01["coord"]
Client, csrf = HELPERS["Client"], HELPERS["csrf"]
PATH = "/admin/demandes/dictee"
NEW, AGENDA = S01["NEW"], S01["AGENDA"]

class HtmlForms(HTMLParser):
    """Rejouer les champs transmis par le bouton effectivement affiché."""
    def __init__(self, html):
        super().__init__()
        self.forms, self.links, self.current = [], [], None
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "a":
            self.links.append(a.get("href", ""))
        if tag == "form":
            self.current = {"fields": {}, "buttons": [], "url": a.get("action")}
            self.forms.append(self.current)
        if self.current is None or "disabled" in a or not a.get("name"):
            return
        if tag == "input" and a.get("type") == "hidden":
            self.current["fields"][a["name"]] = a.get("value", "")
        if tag == "button" or (tag == "input" and a.get("type") == "submit"):
            self.current["buttons"].append((a["name"], a.get("value", "")))

    def handle_endtag(self, tag):
        if tag == "form":
            self.current = None

    def action(self, action):
        for form in self.forms:
            fields = form["fields"]
            if fields.get("action") == action or ("action", action) in form["buttons"]:
                return fields | {"action": action}
        raise AssertionError(f"Commande {action} absente de la réponse.")


def send(client, payload, expected=(200,), path=PATH):
    start = time.perf_counter_ns()
    try:
        response = client.opener.open(client.base + path, data=urlencode(payload).encode(), timeout=8)
    except HTTPError as error:
        response = error
    with response:
        body = response.read().decode("utf-8")
        ms = (time.perf_counter_ns() - start) / 1e6
        assert response.code in expected, f"POST {path} {payload.get('action')}: {response.code}, attendu {expected}"
        return body, response.headers.get("Location"), ms


def dbrows(project, statement, params=()):
    dbfile = (project / ".local/admin-auth.sqlite").as_uri() + "?mode=ro"
    with closing(sqlite3.connect(dbfile, uri=True)) as db:
        return db.execute(statement, params).fetchall()


def totals(project):
    return [dbrows(project, f"SELECT count(*) FROM {table}")[0][0]
            for table in ("reservation", "contact", "participation", "reservation_ecriture")]


def fixture(project, php, env):
    credentials = HELPERS["create_test_project"](project, php, env)
    (project / ".local/dictee-demo").write_text("Fixture jetable\n", encoding="utf-8")
    return credentials


def assert_result(body, location, record_id):
    links = HtmlForms(body).links + ([location] if location else [])
    for link in links:
        url = urlsplit(link)
        if url.path == AGENDA + "/fiche" and parse_qs(url.query).get("id") == [str(record_id)]:
            return link
    raise AssertionError("Le résultat ne donne pas accès à la fiche attendue.")


def browser_checks(base, credentials, axe, project):
    ui = runpy.run_path(str(ROOT / "scripts/recette-demandes-navigateur.py"))
    quality, client, activate = ui["quality"], ui["client"], ui["activate"]
    with quality["browser_endpoint"](None) as endpoint:
        browser = quality["Browser"](endpoint, base + "/")
        with closing(browser.ws):
            browser.call("Emulation.setFocusEmulationEnabled", {"enabled": True})
            client["goto"](browser, "/admin/connexion")
            browser.set("[name=username]", credentials[0])
            browser.set("[name=password]", credentials[1])
            browser.click("main button[type=submit]")
            browser.until("location.pathname==='/admin'")
            client["goto"](browser, PATH)
            origin = browser.js("performance.timeOrigin")
            report = {}
            source = axe.read_text(encoding="utf-8")
            ui["check_page"](browser, source, report, "saisie dictée")
            contrasts=[client["field_contrast"](browser, "#texte-dictee")]
            ui["tab_to"](browser, "textarea[name=text]")
            browser.call("Input.insertText", {"text":"Ajoute une monture Mauve, elle pèse 405 kilos."})
            activate(browser, "form:has(textarea[name=text]) button[value=comprendre]")
            browser.until("!!document.querySelector('[data-confirmation]')")
            ui["check_page"](browser, source, report, "aperçu dictée")
            contrasts.append(client["field_contrast"](browser, "#texte-dictee"))
            browser.check("document.querySelector('#titre-proposition') === document.activeElement", "focus sur l'aperçu")
            assert dbrows(project,"SELECT count(*) FROM equide WHERE nom='Mauve'")==[(0,)]
            # La transaction aboutit, mais PHP retient la réponse au-delà du délai réel de fetch.
            (project / ".local/retarder-confirmation").touch()
            activate(browser, "button[data-confirmation]")
            deadline=time.monotonic()+22
            while time.monotonic()<deadline and not browser.js("document.querySelector('#statut-envoi-dictee').textContent.includes('Délai de réponse dépassé')"):
                time.sleep(.15)
            browser.check("document.querySelector('#statut-envoi-dictee').textContent.includes('Délai de réponse dépassé') && !!document.querySelector('button[data-confirmation]')","expiration réelle du délai client et conservation de l'aperçu")
            assert dbrows(project,"SELECT count(*) FROM equide WHERE nom='Mauve'")==[(1,)]
            browser.click("button[data-confirmation]")
            browser.until("!!document.querySelector('[data-completer-manuel]')")
            ui["check_page"](browser, source, report, "résultat dictée")
            browser.check("getComputedStyle(document.querySelector('.dictee-suivi')).textDecorationLine.includes('underline')","lien de suivi souligné")
            assert min(contrasts)>=4.5, contrasts
            activate(browser, "a[data-completer-manuel]")
            browser.until("!!document.querySelector('dialog[open] [name=nom]')")
            browser.set("dialog[open] [name=nom]","Mauve Exemple")
            browser.click("dialog[open] form[data-fiche-form] button[type=submit]")
            browser.until("document.querySelector('dialog[open]').innerText.includes('Mauve Exemple') && !document.querySelector('dialog[open] [name=nom]')")
            client["keyboard"](browser,"Escape",27)
            browser.until("!document.querySelector('dialog[open]') && document.activeElement.matches('a[data-completer-manuel]')")
            assert browser.js("performance.timeOrigin")==origin
            assert dbrows(project,"SELECT poids_kg FROM equide WHERE nom='Mauve Exemple'")==[(405,)]
            # Connecteur volontairement absent de cette fixture. Le vrai POST audio échoue.
            client["goto"](browser,"/admin/dictee")
            browser.until("!!document.querySelector('#adm-dictee[open] [data-form-texte] textarea') && !document.querySelector('#adm-dictee').hasAttribute('aria-busy')")
            browser.set("#adm-dictee textarea","Saisie fictive à préserver")
            browser.js("""(() => {
                const form=document.querySelector('#adm-dictee [data-form-audio]');
                const transfer=new DataTransfer();
                transfer.items.add(new File(['fixture'], 'synthetique.wav', {type:'audio/wav'}));
                form.audio.files=transfer.files;
                form.requestSubmit();
            })()""")
            browser.until("document.querySelector('#adm-dictee [data-statut]').textContent.includes('indisponible')")
            browser.check("document.querySelector('#adm-dictee textarea').value==='Saisie fictive à préserver'","saisie préservée lorsque le service ASR est indisponible")
            # Le 503 attendu est le seul échec de transport de ce dernier scénario.
            browser.errors=[e for e in browser.errors if '503' not in e]
            assert not browser.errors, browser.errors
            assert all(not row["violations"] for row in report.values()), report
            print(f"Chromium, {browser.checks} contrôles, même document jusqu’au complément manuel, clavier et retour de focus. Contrastes {contrasts}. Axe",json.dumps(report,ensure_ascii=False))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--axe",type=Path,help="Inclure Chrome, clavier, petits écrans et axe.")
    args=parser.parse_args()
    exe=args.php.resolve()
    php=[str(exe),"-n","-d",f"extension_dir={exe.parent/'ext'}","-d","extension=pdo_sqlite"]
    env={**os.environ,"KARUKERA_ENV":"local","KARUKERA_DICTEE_DEMO":"1","KARUKERA_DICTEE_REFERENCE":"2026-12-09T10:00:00-04:00"}
    with TemporaryDirectory(prefix="kh-adm-dictee-") as directory:
        project=Path(directory)
        credentials=fixture(project,php,env)
        with HELPERS["serve"](project,php,env) as base:
            runpy.run_path(str(ROOT/"scripts/recette-dictee-contextes.py"))["run"](base,project,credentials)
        if args.axe:
            prepend=project/".local/retard-recette.php"
            prepend.write_text("""<?php
$flag=__DIR__.'/retarder-confirmation';
if (($_POST['action'] ?? '')==='confirmer' && is_file($flag)) {
    unlink($flag);
    ob_start(static function ($out) { usleep(16500000); return $out; });
}
""",encoding="utf-8")
            env["KARUKERA_DICTEE_SERVICE_DIR"]=str(project/".local/asr-indisponible")
            with HELPERS["serve"](project,[*php,"-d","auto_prepend_file=.local/retard-recette.php"],env) as base:
                browser_checks(base,credentials,args.axe,project)


if __name__=="__main__":
    main()
