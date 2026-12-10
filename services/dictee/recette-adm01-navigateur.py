"""Dicter un ordre fictif dans Chrome, utiliser le connecteur ASR configuré et relire le reçu."""

import argparse
from contextlib import closing, nullcontext
import os
from pathlib import Path
import runpy
import subprocess
from tempfile import TemporaryDirectory
import time
import wave

ROOT = Path(__file__).resolve().parents[2]
SCRIPTS = ROOT / "scripts"
fixtures = ROOT / ".local/dictee-dev"
client = runpy.run_path(str(SCRIPTS / "recette-client-chromium.py"))
coord = runpy.run_path(str(SCRIPTS / "recette-coordination.py"))
helpers = coord["helpers"]
quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))


def wait_preview(browser):
    deadline = time.monotonic() + 100
    while time.monotonic() < deadline:
        if browser.js("document.querySelector('[data-statut]').classList.contains('erreur')"):
            raise RuntimeError(browser.js("document.querySelector('[data-statut]').textContent"))
        if browser.js("!!document.querySelector('[data-confirmer]:not(:disabled)')"):
            return
        time.sleep(0.1)
    raise AssertionError(browser.js("document.querySelector('[data-statut]').textContent"))


def exercise(project, base, credentials, endpoint, fixture):
    browser = quality["Browser"](endpoint, base + "/")
    with closing(browser.ws):
        client["goto"](browser, "/admin/connexion")
        browser.set("[name=username]", credentials[0])
        browser.set("[name=password]", credentials[1])
        browser.click("main button[type=submit]")
        browser.until("location.pathname === '/admin' && document.readyState === 'complete' && !!document.querySelector('.admin-voice')")
        origin = browser.js("performance.timeOrigin")
        browser.click(".admin-voice")
        browser.until("document.querySelector('[data-statut]').textContent.includes('Prêt')")
        with wave.open(str(fixture), "rb") as sound:
            duration = sound.getnframes() / sound.getframerate()
        browser.click("[data-micro]")
        browser.until("document.querySelector('[data-micro]').getAttribute('aria-pressed') === 'true'")
        time.sleep(min(29, duration + 1))
        start = time.perf_counter()
        browser.click("[data-micro]")
        browser.until("document.querySelector('[data-statut]').textContent.includes('Transcription reçue')")
        browser.click("[data-preparer-apercu]")
        wait_preview(browser)
        cost = time.perf_counter() - start
        transcript = browser.js("document.querySelector('#adm-dictee textarea').value")
        assert "samedi" in transcript.lower(), transcript
        # Le nom propre de la fixture n'est pas garanti par l'ASR. Corriger la valeur métier dans l'aperçu.
        browser.click("[data-apercu] details summary")
        browser.js("""(() => {
            const labels = [...document.querySelectorAll('[data-apercu] fieldset label')];
            const champ = labels.find(label => label.textContent.trim() === 'Nom du contact').querySelector('input');
            champ.value = 'Lina de la recette audio';
            champ.dispatchEvent(new Event('input',{bubbles:true}));
        })()""")
        assert browser.js("document.querySelector('[data-confirmer]').disabled")
        browser.click("[data-apercu] details button")
        browser.until("document.querySelector('[data-statut]').textContent.includes('prête à relire')")
        assert coord["rows"](project, "SELECT count(*) FROM reservation") == [(0,)]
        assert coord["rows"](project, "SELECT count(*) FROM participation") == [(0,)]
        browser.click("[data-confirmer]")
        browser.until("!!document.querySelector('[data-apercu] a[href*=fiche]')")
        assert browser.js("performance.timeOrigin") == origin, browser.js("location.pathname")
        rows = coord["rows"](project, "SELECT id, statut, date_souhaitee, contact_nom_declare FROM reservation")
        assert len(rows) == 1 and rows[0][1] == "demande" and rows[0][2] and rows[0][3] == 'Lina de la recette audio', rows
        print(f"Chrome, entrée audio synthétique ({duration:.1f} s), PHP, ASR et aperçu : {cost:.2f} s après arrêt.")
        print(f"Transcription synthétique : {transcript}")
        print(f"Zéro réservation avant confirmation ; demande n° {rows[0][0]} pour le {rows[0][2]}, contact corrigé {rows[0][3]}.")
        verifier_rejeu_audio(browser, fixture)


def verifier_rejeu_audio(browser, fixture):
    root = browser.call("DOM.getDocument")["root"]["nodeId"]
    field = browser.call("DOM.querySelector", {"nodeId": root, "selector": "#adm-dictee input[type=file]"})["nodeId"]
    browser.call("DOM.setFileInputFiles", {"nodeId": field, "files": [str(fixture)]})
    # Même session et même cycle, en simulant la perte de la première réponse de transcription.
    result = browser.js("""(async () => {
        const dialog = document.querySelector('#adm-dictee');
        const post = async (operation, cycle, audio) => {
            const body = new FormData();
            body.set('operation',operation); body.set('csrf',dialog.dataset.csrf);
            if (cycle) body.set('cycle',cycle);
            if (audio) body.set('audio',audio,'exemple.wav');
            const response = await fetch('/admin/dictee',{method:'POST',body});
            return {status:response.status, data:await response.json()};
        };
        const {cycle} = (await post('ouvrir')).data;
        const fichier = dialog.querySelector('input[type=file]').files[0];
        const first = await post('transcrire',cycle,fichier);
        const replay = await post('transcrire',cycle,fichier);
        const autre = await post('transcrire',cycle,new Blob(['exemple fictif distinct']));
        return [first.status, replay.status, Boolean(first.data.texte) && first.data.texte === replay.data.texte, autre.status];
    })()""", True)
    assert result == [200, 200, True, 409], result
    print("Réessai du même fichier transcrit : même texte ; autre fichier dans ce cycle : HTTP 409.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--preuve-fiches", action="store_true", help="Conserver le dossier dans la copie fictive ADM-01 déjà préparée")
    args = parser.parse_args()
    exe = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(exe), "-n", "-d", f"extension_dir={exe.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_DICTEE_SERVICE_DIR": str(fixtures)}
    fixture = fixtures / "syn-05.wav"
    directory_chooser = (nullcontext(ROOT / ".local/preuve-adm-fiches-20261209") if args.preuve_fiches
                         else TemporaryDirectory(prefix="kh-audio-adm01-"))
    with directory_chooser as directory, TemporaryDirectory() as profile:
        project = Path(directory)
        if args.preuve_fiches:
            credentials = (project / ".local/acces-revue.txt").read_text(encoding="utf-8").splitlines()
            if coord["rows"](project, "SELECT count(*) FROM reservation") != [(0,)]:
                parser.error("Cette copie contient déjà des demandes. Le test ordinaire utilise une nouvelle copie jetable.")
        else:
            credentials = helpers["create_test_project"](project, php, env)
        port = quality["freeport"]()
        flags = ["--headless", "--disable-gpu", "--use-fake-device-for-media-stream", "--use-fake-ui-for-media-stream",
                 f"--use-file-for-fake-audio-capture={fixture}%noloop", "--remote-debugging-address=127.0.0.1",
                 f"--remote-debugging-port={port}", f"--user-data-dir={profile}", "about:blank"]
        with helpers["serve"](project, php, env) as base, subprocess.Popen(
            [os.environ["CHROME_EXECUTABLE"], *flags], stdin=subprocess.DEVNULL,
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        ) as process:
            try:
                exercise(project, base, credentials, f"http://127.0.0.1:{port}", fixture)
            finally:
                process.terminate()
                process.wait(timeout=10)


if __name__ == "__main__":
    main()
