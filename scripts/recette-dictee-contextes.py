"""ADM-01. Vérifie les deux entrées vocales et leurs écritures dans une copie SQLite fictive."""
from pathlib import Path
import json
import os
import re
import runpy
import sqlite3
import time
from tempfile import TemporaryDirectory
from concurrent.futures import ThreadPoolExecutor
from contextlib import closing

ROOT = Path(__file__).resolve().parents[1]
R = runpy.run_path(str(ROOT / "scripts/recette-dictee.py"))
PATH, FORM, POST, ROWS = R["PATH"], R["HtmlForms"], R["send"], R["dbrows"]
HELPERS = R["HELPERS"]


def submit(client, html, action, values=None, path=PATH, expected=(200,)):
    return POST(client, FORM(html).action(action) | (values or {}), expected, path)[0]


def fresh(client, path=PATH):
    html = client.expect(path)[0]
    if any(f["fields"].get("action") == "recommencer" for f in FORM(html).forms):
        html = submit(client, html, "recommencer", path=path)
    return html


def prepare(client, utterance, path=PATH):
    return submit(client, fresh(client, path), "comprendre", {"text": utterance}, path=path)


def api(client, csrf, operation, values=None, expected=200):
    body = POST(client, {"csrf": csrf, "operation": operation, **(values or {})}, (expected,), "/admin/dictee")[0]
    return json.loads(body)


def main():
    php_bin = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(php_bin), "-n", "-d", f"extension_dir={php_bin.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_DICTEE_DEMO": "1",
           "KARUKERA_DICTEE_REFERENCE": "2026-12-09T10:00:00-04:00"}
    with TemporaryDirectory(prefix="kh-adm-voix-") as directory:
        project = Path(directory)
        credentials = HELPERS["create_test_project"](project, php, env)
        with HELPERS["serve"](project, php, env) as base:
            try:
                run(base, project, credentials)
            except Exception:
                for line in (project/"php.log").read_text(encoding="utf-8", errors="replace").splitlines():
                    if re.search(r"Fatal|Warning|Uncaught|SQLSTATE|Dictée ADM|Demandes SQLite", line):
                        print(line)
                raise


def run(base, project, credentials):
    client = HELPERS["Client"](base)
    client.login(*credentials)
    clerk_id, _ = R["COORD"]["create_people"](client, project)
    R["S01"]["grant"](client, clerk_id, True)
    before_team = ROWS(project,"SELECT count(*) FROM collaborateur")[0][0]
    before_accounts = ROWS(project,"SELECT count(*) FROM equipe_compte")
    page = fresh(client)
    csrf = HELPERS["csrf"](page)
    started = time.perf_counter()
    preview = submit(client, page, "comprendre", {"text": "Ajoute une monture Tango, elle a 8 ans et pèse 450 kilos. Puis ajoute Paul dans l’équipe, il s’occupe de l’entretien."})
    assert "450" in preview and "entretien" in preview and "Confirmer et enregistrer" in preview, preview[-1900:]
    assert ROWS(project, "SELECT (SELECT count(*) FROM equide),(SELECT count(*) FROM collaborateur)") == [(0, before_team)]
    correction = submit(client, preview, "reviser", {"choix[0]": "1", "choix[1]": "1", "champs[0][poids_kg]": "452"})
    stale = FORM(preview).action("confirmer")
    POST(client, stale, (409,))
    confirm = FORM(correction).action("confirmer")
    with ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(lambda _: POST(client, confirm)[0], range(2)))
    assert all("Création enregistrée" in html or "Opérations enregistrées" in html for html in results)
    assert ROWS(project, "SELECT nom,age_declare,age_reference,poids_kg,date_naissance FROM equide") == [("Tango", 8, "2026-12-09", 452, None)]
    assert ROWS(project, "SELECT nom,fonction FROM collaborateur WHERE nom='Paul'") == [("Paul", "entretien")]
    assert ROWS(project, "SELECT count(*) FROM equipe_compte") == before_accounts
    client.expect(f"{PATH}?suivi={confirm['confirmation']}")
    print(f"Multi-action · avant écriture, correction, ancienne version, 2 confirmations concurrentes, reçus et droits. {1000*(time.perf_counter()-started):.0f} ms aller-retour du scénario.")
    for phrase in ("Ne crée pas de monture Pirate.", "Si je crée une monture Pirate, puis ajoute un employé Bleu.", "Publie une séance demain.", "Crée un compte administrateur."):
        shown = prepare(client, phrase)
        assert not any(f["fields"].get("action") == "confirmer" for f in FORM(shown).forms), phrase
    clerk = R["COORD"]["login_colleague"](base, "manon.recette")
    reader = R["COORD"]["login_colleague"](base, "theo.recette")
    reader.expect(PATH, 403)
    denied = prepare(clerk, "Ajoute une monture Secrète.")
    assert "ne permet pas" in denied and not any(f["fields"].get("action") == "confirmer" for f in FORM(denied).forms)
    clerk.expect(f"{PATH}?suivi={confirm['confirmation']}",404)
    form = prepare(clerk, "Crée une réservation pour Lina Exemple samedi, c’est elle qui monte.")
    assert ROWS(project,"SELECT count(*) FROM reservation") == [(0,)]
    submit(clerk,form,"confirmer")
    rid, date, name = ROWS(project,"SELECT id,date_souhaitee,contact_nom_declare FROM reservation")[0]
    assert (date,name)==("2026-12-12","Lina Exemple")
    path = f"{PATH}?dossier={rid}"
    patch = prepare(clerk, "Elle pèse 72 kilos.",path)
    assert "72" in patch and f"Fiche n° {rid}" in patch
    assert ROWS(project,"SELECT poids_g FROM participation WHERE reservation_id=?", (rid,))==[(None,)]
    rival = prepare(client,"Son email est lina@example.test.",path)
    submit(client,rival,"confirmer",path=path)
    conflict = submit(clerk,patch,"confirmer",path=path,expected=(409,))
    assert ROWS(project,"SELECT poids_g FROM participation WHERE reservation_id=?", (rid,))==[(None,)]
    repaired = submit(clerk,conflict,"reviser",{"choix[0]":"1"},path)
    submit(clerk,repaired,"confirmer",path=path)
    assert ROWS(project,"SELECT poids_g FROM participation WHERE reservation_id=?", (rid,))==[(72000,)]
    assert ROWS(project,"SELECT courriel_declare FROM reservation WHERE id=?", (rid,))==[("lina@example.test",)]
    print("Rendez-vous incomplet, lecture écriture séparées, même participation après modification concurrente et relecture.")
    lina = ROWS(project, "SELECT id FROM participation WHERE reservation_id=?", (rid,))[0][0]
    hugo = prepare(clerk, "Cavalier Hugo Exemple, 42 kg.", path)
    hugo = submit(clerk, hugo, "reviser", {"choix[0]": "1", "champs[0][participants_1_poids]": "44"}, path)
    submit(clerk, hugo, "confirmer", path=path)
    submit(clerk, hugo, "confirmer", path=path)
    riders = ROWS(project, "SELECT id,nom,poids_g FROM participation WHERE reservation_id=? ORDER BY id", (rid,))
    assert len(riders) == 2 and riders[0] == (lina, "Lina Exemple", 72000) and riders[1][1:] == ("Hugo Exemple", 44000)
    print("Révision de l’ajout d’Hugo, seconde confirmation, identité et poids de Lina relus en SQLite.")
    for horse in ("Étoile", "Étoile de la Plaine"):
        submit(client, prepare(client, f"Crée une monture nommée {horse} de type poney."), "confirmer")
    names = "SELECT id,nom,poids_kg,type_equide FROM equide WHERE nom LIKE 'Étoile%' ORDER BY id"
    horses = ROWS(project, names)
    assert [row[1:] for row in horses] == [("Étoile", None, "poney"), ("Étoile de la Plaine", None, "poney")]
    target = prepare(client, "Modifie la monture Étoile de la Plaine, elle pèse 450 kilos.")
    assert f"Fiche n° {horses[1][0]}" in target and ROWS(project, names) == horses
    submit(client, target, "confirmer")
    assert ROWS(project, names) == [horses[0], (horses[1][0], "Étoile de la Plaine", 450, "poney")]
    unknown = prepare(client, "Modifie la monture Étoile de la Forêt, elle pèse 355 kilos.")
    assert not any(f["fields"].get("action") == "confirmer" for f in FORM(unknown).forms)
    alternate = prepare(client, "Modifie la monture Étoile, ou Étoile de la Plaine, elle pèse 355 kilos.")
    assert not any(f["fields"].get("action") == "confirmer" for f in FORM(alternate).forms)
    print("Monture au nom composé, attribut de type, poids distincts, nom inconnu et cibles alternatives.")
    popup = api(client,csrf,"ouvrir")
    proposal = api(client,csrf,"preparer",{"cycle":popup["cycle"],"texte":"Ajoute une monture Tango."})
    row = proposal["actions"][0]
    assert row["etat"]=="prete"
    result = api(client,csrf,"confirmer",{"proposition":proposal["id"],"revision":proposal["revision"],"selection":"[1]"})
    assert result["actions"][0]["etat"]=="executee"
    ambiguous=prepare(client,"Modifie la monture Tango, elle pèse 460 kilos.")
    assert "Choisir une fiche" in ambiguous
    offered=ROWS(project,"SELECT id FROM equide WHERE nom='Tango' ORDER BY id")
    chosen=submit(client,ambiguous,"reviser",{"cible[0]":str(offered[-1][0]),"choix[0]":"1"})
    submit(client,chosen,"confirmer")
    assert ROWS(project,"SELECT poids_kg FROM equide WHERE nom='Tango' ORDER BY id")==[(452,),(460,)]
    batch=prepare(client,"Ajoute une monture Delta puis modifie la monture Delta, elle pèse 500 kilos.")
    assert "opération 1" in batch
    submit(client,batch,"confirmer")
    assert ROWS(project,"SELECT count(*),poids_kg FROM equide WHERE nom='Delta'")==[(1,500)]
    missing=prepare(client,"Prends rendez-vous à 18 h.")
    submit(client,missing,"confirmer")
    assert ROWS(project,"SELECT date_souhaitee,heure_souhaitee,mentions_declarees FROM reservation ORDER BY id DESC LIMIT 1")[0][:2]==(None,None)
    assert "18:00" in ROWS(project,"SELECT mentions_declarees FROM reservation ORDER BY id DESC LIMIT 1")[0][0]
    # Aucun contrôle du transport HTML ne transforme un ancien ordre direct en autorisation.
    original=FORM(fresh(client)).action("comprendre") | {"text":"Crée une monture Pirate.","project":"ailleurs"}
    POST(client,original,(400,))
    POST(client,original | {"csrf":"autre"},(403,))
    assert ROWS(project,"SELECT count(*) FROM equide WHERE nom='Pirate'")==[(0,)]
    print("Point d’entrée JSON et point d’entrée historique sur les mêmes registres. Négations, homonymes, dépendances, 18 h sans date, permissions et enveloppe.")
    counts=R["totals"](project)
    seance=prepare(client,"Crée une séance Initiation demain de 9 h à 10 h 30.")
    assert "Séance" in seance and ROWS(project,"SELECT count(*) FROM seance")==[(0,)]
    submit(client,seance,"confirmer")
    assert ROWS(project,"SELECT titre,date_prevue,heure_debut,heure_fin FROM seance")==[("Initiation","2026-12-10","09:00","10:30")]
    second=prepare(client,"Prépare une séance à 18 h.")
    submit(client,second,"confirmer")
    assert ROWS(project,"SELECT titre,date_prevue,heure_debut,heure_fin FROM seance ORDER BY id DESC LIMIT 1")==[(None,None,"18:00",None)]
    uncertain=prepare(client,"Crée une séance Voltige à 14 h ou à 16 h.")
    submit(client,uncertain,"confirmer")
    assert ROWS(project,"SELECT titre,heure_debut,heure_fin,notes FROM seance WHERE titre='Voltige'")==[("Voltige",None,None,"À préciser · Voltige à 14 h ou à 16 h")]
    denied=prepare(clerk,"Crée une séance secrète.")
    assert "ne permet pas" in denied and R["totals"](project)==counts
    for text in ("Publie la séance Initiation.", "Confirme la séance Initiation."):
        proposal=prepare(client,text)
        assert not any(form["fields"].get("confirmation") and form["buttons"] for form in FORM(proposal).forms)
    old=prepare(client,"Ajoute une monture Ambre.")
    token=FORM(old).action("confirmer")["confirmation"]
    with closing(sqlite3.connect(project/".local/admin-auth.sqlite")) as db, db:
        db.execute("UPDATE dictee_proposition SET expire=1 WHERE id=?",(token,))
    expired=submit(client,old,"confirmer",expected=(409,))
    assert "Ambre" in expired and ROWS(project,"SELECT count(*) FROM equide WHERE nom='Ambre'")==[(0,)]
    new=submit(client,expired,"comprendre",{"text":"Ajoute une monture Ambre."})
    assert FORM(new).action("confirmer")["confirmation"]!=token
    api(client,csrf,"confirmer",{"proposition":token,"revision":"1","selection":"[1]"},409)
    submit(client,new,"confirmer")
    assert ROWS(project,"SELECT count(*) FROM equide WHERE nom='Ambre'")==[(1,)]
    print("Séances préparatoires, 18 h sans jour ni durée et deux heures alternatives conservées en note ; dossiers client inchangés. Publication et confirmation de séance refusées. Proposition expirée, texte relu, ancien jeton inutilisable.")

if __name__=="__main__":
    main()
