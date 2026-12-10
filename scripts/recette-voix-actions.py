"""Recette du connecteur PHP réel et de l'interprétation Ubuntu sur une base SQLite jetable."""
from concurrent.futures import ThreadPoolExecutor
from html import unescape
import json
import os
from pathlib import Path
import runpy
import sqlite3
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parents[1]
R = runpy.run_path(str(ROOT / "scripts/recette-dictee.py"))
API = "/admin/dictee"
AGENDA = "/admin/demandes/dictee"
PHRASE = "Je veux prendre un rendez-vous le 16."

def panel(client, csrf, action, status=200, **args):
    body, _ = client.expect(API, status, {"csrf": csrf, "operation": action, **args})
    return json.loads(body) if status == 200 else body

def run():
    php = Path(os.environ.get("KARUKERA_PHP", "C:/wamp64/bin/php/php8.4.28/php.exe"))
    cmd = [str(php), "-n", "-d", f"extension_dir={php.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_DICTEE_REFERENCE": "2026-12-09T14:00:00-04:00"}
    env.setdefault("KARUKERA_DICTEE_SERVICE_DIR", str(ROOT / ".local/dictee-dev"))
    with TemporaryDirectory(prefix="kh-voix-int-") as work:
        root = Path(work)
        credentials = R["fixture"](root, cmd, env)
        rows = lambda query,args=(): R["dbrows"](root,query,args)
        with R["HELPERS"]["serve"](root, cmd, env) as base:
            client = R["Client"](base)
            client.login(*credentials)
            opening, _ = client.expect(AGENDA)
            form = R["HtmlForms"](opening).action("capturer") | {"text":PHRASE}
            csrf = form["csrf"]
            def submit(data, status=200):
                return client.expect(AGENDA,status,data)[0]
            # Deux clients réémettent la commande avant que l'opérateur ait lu la réponse.
            with ThreadPoolExecutor(max_workers=2) as pool:
                results = list(pool.map(submit, [form, form]))
            assert all('data-fiche-capture' in html for html in results), "Absence de reçu"
            receipt = panel(client, csrf, "recu_capture", commande=form["commande"])
            record = receipt["canonical_id"]
            assert receipt["saved_fields"] == {"day":16} and receipt["completion_status"] == "incomplete", receipt
            assert rows("SELECT count(*) FROM reservation") == [(1,)]
            submit(form | {"text":"Je veux un rendez-vous le 19."}, 409)
            for phrase in ("Le contact est Sophie Exemple", "À 15 h 30"):
                page = R["HtmlForms"](client.expect(AGENDA)[0]).action("capturer")
                html = submit(page | {"text":phrase})
                assert 'data-fiche-capture' in html
                last = panel(client,csrf,"recu_capture",commande=page["commande"])
                assert last["canonical_id"] == record
            assert last["saved_fields"] == {"day":16, "contact_name":"Sophie Exemple", "time":"15:30"}, last
            proof = unescape(client.expect(last["link"])[0])
            assert all(x in proof for x in ("Sophie Exemple", "Jour 16 · mois et année à préciser",
                                               "Heure souhaitée de l’activité</dt><dd>15:30</dd>"))
            assert "Préciser l’heure souhaitée" not in proof and "Renseigner la date souhaitée" not in proof
            assert rows("SELECT date_souhaitee,heure_souhaitee,statut,depart_id FROM reservation") == [(None,None,"demande",None)]
            assert rows("SELECT count(*) FROM reservation_ecriture") == [(3,)]
            print(f"Dossier {record} relu par HTTP et SQLite après création, deux compléments et double envoi.")
            # Clarification neutre, même sans champ extrait, puis instruction indépendante identique.
            for phrase, want in ((PHRASE,{"day":16}),("Je veux prendre un rendez-vous.",{})):
                cycle = panel(client,csrf,"ouvrir")
                arg = {"cycle":cycle["cycle"],"commande":cycle["commande"]}
                before = R["totals"](root)
                ambiguous = panel(client,csrf,"capturer",texte=phrase,**arg)
                assert ambiguous["choix_reservation"] and before == R["totals"](root), ambiguous
                again = panel(client,csrf,"recu_capture",**arg)
                assert again["choix_reservation"] and again["next_command"]==ambiguous["next_command"]
                chosen = panel(client,csrf,"capturer",cycle=cycle["cycle"],commande=ambiguous["next_command"],texte="réservation client")
                assert chosen["execution_status"] == "created" and chosen["saved_fields"]==want, chosen
                reread=panel(client,csrf,"recu_capture",commande=ambiguous["next_command"])
                assert reread["saved_fields"]==want
                assert chosen["canonical_id"] != record
            before = R["totals"](root)
            for phrase in ("Quels rendez-vous sont disponibles ?", "Ne supprime pas le rendez-vous", "Fais une simulation",
                           "Paul ne viendra pas travailler demain", "Ma monture est indisponible.", "Rappelle-moi de prendre rendez-vous"):
                c = panel(client,csrf,"ouvrir")
                response = panel(client,csrf,"capturer",texte=phrase,**c)
                assert not response["canonical_id"] and R["totals"](root)==before
            panel(client,csrf,"capturer",422,project="autre")
            panel(client,"mauvais","recu_capture",403,commande=form["commande"])
            # Deux vues légitimes du même dossier ont la même révision. La seconde reçoit un conflit.
            other = R["Client"](base)
            other.login(*credentials)
            url = f"{AGENDA}?dossier={record}"
            drafts = [R["HtmlForms"](c.expect(url)[0]).action("capturer") for c in (client, other)]
            client.expect(url,200,drafts[0] | {"text":"À 16 h"})
            other.expect(url,409,drafts[1] | {"text":"À 17 h"})
            # Refus réel après attribution puis retrait de la permission de saisir.
            clerk, _ = R["COORD"]["create_people"](client,root)
            R["S01"]["grant"](client,clerk,True)
            clerk_client=R["COORD"]["login_colleague"](base,"manon.recette")
            clerk_csrf=R["csrf"](clerk_client.expect(AGENDA)[0])
            scoped=panel(clerk_client,clerk_csrf,"recu_capture",commande=form["commande"])
            assert scoped["canonical_id"] is None
            R["S01"]["grant"](client,clerk,False)
            panel(clerk_client,clerk_csrf,"recu_capture",403,commande=form["commande"])
            assert not rows("PRAGMA foreign_key_check") and rows("PRAGMA integrity_check")==[("ok",)]
        # Nouvelle instance PHP, mêmes données fictives, connecteur absent : le reçu reste accessible,
        # une nouvelle instruction échoue sans créer une ligne.
        offline = env | {"KARUKERA_DICTEE_SERVICE_DIR":str(root / "absent")}
        with R["HELPERS"]["serve"](root,cmd,offline) as base:
            client = R["Client"](base)
            client.login(*credentials)
            form2 = R["HtmlForms"](client.expect(AGENDA)[0]).action("capturer")
            found = panel(client,form2["csrf"],"recu_capture",commande=form["commande"])
            assert found["canonical_id"]==record
            before=R["totals"](root)
            failure=client.expect(AGENDA,503,form2 | {"text":PHRASE})[0]
            assert "indisponible" in failure and R["totals"](root)==before
        print("Rejeu, conflit de contenu et révision, isolation, droits révoqués, redémarrage, indisponibilité vérifiés.")

if __name__ == "__main__":
    run()
