"""Vérifie le panneau partagé, la réconciliation et le répertoire sur une base fictive."""
import argparse
from contextlib import closing
import json
import os
from pathlib import Path
import runpy
import sqlite3
import time
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parents[1]
http = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
requests = runpy.run_path(str(ROOT / "scripts/recette-demandes.py"))
chrome = runpy.run_path(str(ROOT / "scripts/recette-client-chromium.py"))
quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))


def contacts(client, db):
    new = "/admin/contacts?nouveau=1"
    values = requests["Fields"](client.expect(new)[0]).payload | {"action": "enregistrer"}
    _, path = client.expect(new, 303, values)
    client.expect(new, 303, values, path)
    assert db.execute("SELECT nom FROM contact_version").fetchall() == [(None,)]
    assert path in client.expect("/admin/contacts")[0]
    correction = requests["Fields"](client.expect(path)[0]).payload | {
        "action": "enregistrer", "nom": "Contact de recette", "courriel": "a-revoir"}
    client.expect(path, 303, correction, path)
    page = client.expect(path)[0]
    assert "Courriel à vérifier" in page and "a-revoir" in page
    assert db.execute("SELECT nom,courriel FROM contact_version ORDER BY id DESC LIMIT 1").fetchone() == ("Contact de recette", None)
    form = requests["Fields"](page).payload
    client.expect(path, 409, correction | {"cle": "a" * 32})
    client.expect(path, 303, form | {"action": "archiver"}, path)
    assert path not in client.expect("/admin/contacts")[0] and path in client.expect("/admin/contacts?archives=1")[0]
    retry = requests["Fields"](client.expect(new)[0]).payload | {
        "action": "enregistrer", "nom": "Essai de rejeu", "courriel": "courriel-incomplet"}
    _, target = client.expect(new, 303, retry)
    for attempt in range(2):
        rendered = client.expect(target)[0]
        assert "Courriel à vérifier" in rendered and 'value="courriel-incomplet"' in rendered, attempt
        if attempt == 0:
            client.expect(new, 303, retry, target)
    assert db.execute("SELECT COUNT(*),COUNT(courriel) FROM contact_version WHERE nom=?", (retry["nom"],)).fetchone() == (1, 0)
    different = requests["Fields"](rendered).payload | {"action": "enregistrer", "telephone": "00000"}
    del different["courriel"]
    client.expect(target, 303, different, target)
    client.expect(new, 303, retry, target)
    rendered = client.expect(target)[0]
    assert 'value="courriel-incomplet"' in rendered and 'value="00000"' in rendered
    repaired = requests["Fields"](rendered).payload | {"action": "enregistrer", "courriel": "contact@example.test"}
    client.expect(target, 303, repaired, target)
    client.expect(new, 303, retry, target)
    result = client.expect(target)[0]
    assert 'value="contact@example.test"' in result and "Courriel à vérifier" not in result, "Correction légitime masquée par un ancien envoi"
    assert db.execute("SELECT COUNT(*),COUNT(courriel) FROM contact_version WHERE nom=?", (retry["nom"],)).fetchone() == (3, 1)
    client.expect(target, 303, requests["Fields"](result).payload | {"action": "archiver"}, target)
    client.expect(new, 303, retry, target)
    archived = client.expect(target)[0]
    assert 'value="contact@example.test"' in archived and 'Courriel à vérifier' not in archived and 'Archivé' in archived
    print("Contacts HTTP/SQLite · capture sans nom, réessai, correction partielle, conflit et archives.")


def exercise(b, credentials, db, captures, axe):
    chrome["goto"](b, "/admin/connexion")
    b.set("[name=username]", credentials[0])
    b.set("[name=password]", credentials[1])
    b.click("main button[type=submit]")
    b.until("location.pathname==='/admin' && document.readyState==='complete'")
    chrome["goto"](b, "/admin?periode=mois")
    b.dims(390, 844)
    b.js("document.querySelector('header [data-adm-dictee]').focus()")
    chrome["keyboard"](b, "Enter", 13)
    b.until("document.querySelector('#adm-dictee[open] [data-statut]').textContent.includes('Prêt')")
    b.check("document.querySelector('#adm-dictee').getBoundingClientRect().right<=innerWidth", "panneau mobile")
    b.check("document.activeElement.matches('[data-micro]')", "focus sur le micro")
    b.call("Browser.setPermission", {"permission":{"name":"microphone"}, "setting":"denied", "origin":b.base.rstrip("/")})
    b.click("[data-micro]")
    b.until("/refusé|indisponible/.test(document.querySelector('[data-statut]').textContent)")
    b.click("[data-form-audio] button")
    b.until("document.querySelector('[data-statut]').textContent.includes('vide')")
    b.set("#adm-dictee textarea","Ajoute une monture nommée Annulation")
    b.click("[data-preparer-apercu]")
    b.until("!!document.querySelector('[data-confirmer]')")
    b.js("[...document.querySelectorAll('#adm-dictee button')].find(n=>n.textContent==='Corriger le texte').click()")
    b.set("#adm-dictee textarea","Ajoute une monture nommée Annulation corrigée")
    b.click("[data-preparer-apercu]")
    b.until("document.querySelector('[data-apercu] article')?.textContent.includes('Annulation corrigée')")
    b.click("[data-fermer]")
    b.until("!document.querySelector('dialog[open]')")
    assert db.execute("SELECT count(*) FROM equide").fetchone()[0] == 0
    b.check("document.activeElement.matches('header [data-adm-dictee]')", "retour du focus")
    b.dims(1280, 900)
    b.js("document.querySelector('.dash-custom').open=true")
    b.set(".dash-custom [name=date_debut]", "2024-02-01")
    b.js("document.addEventListener('adm:actualise',()=>{window.filtreActualise=true},{once:true})")
    b.click("header [data-adm-dictee]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Prêt')")
    origin = b.js("performance.timeOrigin")
    b.set("#adm-dictee textarea","Ajoute une monture nommée Tango et ajoute Paul dans l’équipe, fonction entretien")
    b.click("[data-preparer-apercu]")
    b.until("document.querySelectorAll('#adm-dictee article').length===2")
    b.check("document.querySelectorAll('#adm-dictee input[type=checkbox]:checked').length===2","deux actions sélectionnées")
    b.shot(captures,"apercu")
    if axe:
        rapport = {}
        chrome["axe_check"](b,axe.read_text(encoding="utf-8"),rapport,"aperçu")
        assert not rapport["aperçu"]["violations"], rapport
    b.click("#adm-dictee article:nth-of-type(2) input[type=checkbox]")
    b.click("#adm-dictee article details summary")
    b.set("#adm-dictee article fieldset input","Tango de recette")
    b.check("document.querySelector('[data-confirmer]').disabled", "correction non vérifiée")
    b.click("#adm-dictee article details button")
    b.until("document.querySelector('[data-statut]').textContent.includes('Version 2')")
    assert db.execute("SELECT count(*) FROM equide").fetchone()[0] == 0
    # L'écriture serveur termine normalement. Seule sa réponse est perdue par le navigateur.
    b.js("""window.fetchReelle=window.fetch; window.fetch=async (...args)=>{
      const response=await window.fetchReelle(...args);
      if(args[1]?.body?.get?.('operation')==='confirmer'){
        window.fetch=window.fetchReelle; await response.text(); throw new TypeError('Réponse perdue (recette)');
      }
      return response;
    }""")
    b.click("[data-confirmer]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Enregistrement vérifié')")
    b.until("document.querySelector('#adm-dictee').getAttribute('aria-busy')!=='true'")
    assert db.execute("SELECT id,nom FROM equide").fetchall() == [(1,"Tango de recette")]
    assert db.execute("SELECT COUNT(*) FROM collaborateur").fetchone() == (0,)
    b.check("location.search==='?periode=mois' && performance.timeOrigin===" + str(origin), "même page et filtres")
    b.until("window.filtreActualise===true")
    b.check("document.querySelector('.dash-custom').open && document.querySelector('.dash-custom [name=date_debut]').value==='2024-02-01'",
            "dates du prochain filtre conservées sans appliquer la recherche")
    b.shot(captures,"resultat")
    b.js("[...document.querySelectorAll('#adm-dictee button')].find(n=>n.textContent==='Compléter maintenant').click()")
    b.until("document.querySelector('[data-statut]').textContent.includes('Complétez')")
    b.js("""const inputAge=[...document.querySelectorAll('#adm-dictee fieldset label')].find(n=>n.textContent.includes('Âge (années)')).querySelector('input');
      inputAge.value='8'; inputAge.dispatchEvent(new Event('input',{bubbles:true}));""")
    b.click("#adm-dictee article details button")
    b.until("document.querySelector('[data-statut]').textContent.includes('Version')")
    b.click("[data-confirmer]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Enregistrement vérifié')")
    assert db.execute("SELECT id,nom,age_declare,date_naissance FROM equide").fetchall() == [(1,"Tango de recette",8,None)]
    b.check("document.querySelector('#adm-dictee article a')?.getAttribute('href')==='/admin/montures/1'", "fiche canonique")
    b.click("[data-fermer]")
    b.until("!document.querySelector('dialog[open]')")
    b.click("header [data-adm-dictee]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Prêt')")
    b.click("[data-en-attente] button")
    b.until("document.querySelector('[data-statut]').textContent.includes('actions à reprendre')")
    b.check("document.querySelectorAll('#adm-dictee article').length===2 && document.querySelectorAll('#adm-dictee input[type=checkbox]').length===1", "opération en attente retrouvée")
    b.click("[data-confirmer]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Enregistrement vérifié')")
    assert db.execute("SELECT nom,fonction FROM collaborateur").fetchall() == [("Paul","entretien")]
    assert db.execute("SELECT count(*) FROM equide").fetchone() == (1,)
    assert db.execute("SELECT count(*) FROM equipe_compte").fetchone() == (0,)
    assert not b.errors, b.errors
    print("Chromium · micro refusé, audio vide, annulation, sélection, révision, réponse perdue, complément sur monture n° 1.")


def audio_reel(b, db, fichier):
    chrome["goto"](b, "/admin/dictee")
    b.until("document.querySelector('[data-statut]').textContent.includes('Prêt')")
    doc = b.call("DOM.getDocument")["root"]["nodeId"]
    field = b.call("DOM.querySelector", {"nodeId":doc,"selector":"#adm-dictee [type=file]"})["nodeId"]
    b.call("DOM.setFileInputFiles", {"nodeId":field,"files":[str(fichier.resolve())]})
    debut = time.perf_counter()
    b.click("[data-form-audio] button")
    b.until("document.querySelector('[data-statut]').textContent.includes('Transcription reçue')")
    b.click("[data-preparer-apercu]")
    while time.perf_counter() - debut < 100 and not b.js("!!document.querySelector('[data-confirmer]') || document.querySelector('[data-statut]').classList.contains('erreur') || document.querySelector('[data-statut]').textContent.includes('Aperçu prêt')"):
        time.sleep(0.1)
    assert b.js("!!document.querySelector('[data-confirmer]')"), b.js("document.querySelector('[data-statut]').textContent")
    assert db.execute("SELECT COUNT(*) FROM reservation").fetchone() == (0,)
    print(f"Audio de synthèse · transcription et aperçu réels en {time.perf_counter()-debut:.2f} s.")
    b.click("[data-confirmer]")
    b.until("document.querySelector('[data-statut]').textContent.includes('Enregistrement vérifié')")
    assert db.execute("SELECT id,statut FROM reservation").fetchall() == [(1,"demande")]
    print("Audio de synthèse · demande n° 1 relue dans SQLite après confirmation.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php",type=Path,default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    parser.add_argument("--captures",type=Path)
    parser.add_argument("--axe",type=Path)
    parser.add_argument("--audio",type=Path,help="Fichier de voix fictive pour tester également le service ASR configuré.")
    args = parser.parse_args()
    php = [str(args.php), "-n","-d",f"extension_dir={args.php.parent / 'ext'}","-d","extension=pdo_sqlite"]
    env = {**os.environ,"KARUKERA_ENV":"local"}
    if args.audio:
        env.setdefault("KARUKERA_DICTEE_SERVICE_DIR",str(ROOT / ".local/dictee-dev"))
    with TemporaryDirectory(prefix="kh-panneau-") as directory:
        project = Path(directory)
        credentials = http["create_test_project"](project,php,env)
        with http["serve"](project,php,env) as base, closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db:
            admin = http["Client"](base)
            admin.login(*credentials)
            contacts(admin,db)
            with quality["browser_endpoint"](None) as endpoint:
                browser = quality["Browser"](endpoint, base + "/")
                with closing(browser.ws):
                    try:
                        exercise(browser,credentials,db,args.captures,args.axe)
                        if args.audio:
                            audio_reel(browser,db,args.audio)
                    except Exception:
                        print(browser.js("({page:location.pathname,texte:document.querySelector('#adm-dictee')?.innerText.slice(0,1700)})"))
                        print(json.dumps(browser.errors,ensure_ascii=False))
                        raise


if __name__ == "__main__":
    main()
