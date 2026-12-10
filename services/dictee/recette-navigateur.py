"""Vérification Chrome + PHP + Ubuntu sur une copie SQLite fictive et un microphone synthétique."""
from contextlib import closing, contextmanager, ExitStack
import json
import os
from pathlib import Path
import runpy
import subprocess
from tempfile import TemporaryDirectory
import time


ROOT = Path(__file__).resolve().parents[2]
LOCAL = ROOT / ".local/dictee-dev"
PATH = "/admin/demandes/dictee"
TRANSCRIBE = "form:has(#dictee-audio) button[type=submit]"
PREPARE = "form:has(#texte-dictee) button[value=comprendre]"
CONFIRM = "#proposition [data-confirmation]"
helpers = runpy.run_path(str(ROOT / "scripts/recette-montures.py"))
coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
booking = runpy.run_path(str(ROOT / "scripts/recette-demandes.py"))
client = runpy.run_path(str(ROOT / "scripts/recette-client-chromium.py"))
quality = runpy.run_path(str(ROOT / "prototype/controle_qualite.py"))
activate = runpy.run_path(str(ROOT / "scripts/recette-demandes-navigateur.py"))["activate"]


@contextmanager
def synthetic_chrome():
    with TemporaryDirectory() as profile:
        port = quality["freeport"]()
        flags = ["--headless", "--disable-gpu", "--use-fake-device-for-media-stream", "--use-fake-ui-for-media-stream",
                 f"--use-file-for-fake-audio-capture={LOCAL / 'syn-03.wav'}%noloop", "--remote-debugging-address=127.0.0.1",
                 f"--remote-debugging-port={port}", f"--user-data-dir={profile}", "about:blank"]
        proc = subprocess.Popen([os.environ["CHROME_EXECUTABLE"], *flags], stdin=subprocess.DEVNULL,
                                stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            yield f"http://127.0.0.1:{port}"
        finally:
            try:
                proc.wait(timeout=2)
            except subprocess.TimeoutExpired:
                proc.terminate()
                proc.wait(timeout=10)


def choose_file(browser, name):
    root = browser.call("DOM.getDocument")["root"]["nodeId"]
    field = browser.call("DOM.querySelector", {"nodeId": root, "selector": "#dictee-audio"})["nodeId"]
    browser.call("DOM.setFileInputFiles", {"nodeId": field, "files": [str(LOCAL / name)]})


def new_cycle(browser):
    browser.click("form:has(input[value=recommencer]) button")
    browser.until("!!document.querySelector('#dictee-audio') && !document.querySelector('#proposition') && !document.querySelector('#texte-dictee').value")


def transcribe(browser, expected=None):
    """Attendre l’ASR réel (délai global de 90 s) et lire sa réponse accessible."""
    browser.click(TRANSCRIBE)
    deadline = time.perf_counter() + 100
    while time.perf_counter() < deadline and browser.js("document.querySelector('main').hasAttribute('aria-busy')"):
        time.sleep(.15)
    assert not browser.js("document.querySelector('main').hasAttribute('aria-busy')"), "La transcription est restée en cours."
    text = browser.js("document.querySelector('#texte-dictee').value")
    alert = browser.js("document.querySelector('main [role=alert]')?.textContent || document.querySelector('#statut-envoi-dictee')?.textContent")
    assert not browser.js("!!document.querySelector('#proposition')"), "La transcription seule a ouvert un aperçu."
    if expected:
        assert expected in (alert or ""), alert
    else:
        assert text.strip() and not browser.js("!!document.querySelector('#dictee-audio')"), (text, alert)
    return text


def prepare(browser):
    browser.click(PREPARE)
    browser.until("!!document.querySelector('#proposition')")


def confirm(browser):
    browser.click(CONFIRM)
    browser.until("!!document.querySelector('#proposition [data-record-id]')")
    return int(browser.js("document.querySelector('#proposition [data-record-id]').dataset.recordId"))


def check_no_booking(project):
    counts = coord["rows"](project, "SELECT (SELECT COUNT(*) FROM reservation), (SELECT COUNT(*) FROM contact)")
    assert counts == [(0, 0)], counts


def check_upload_limits(browser):
    browser.js("""(() => {
        const field = document.querySelector('#dictee-audio');
        const transfer = new DataTransfer();
        transfer.items.add(new File([new Uint8Array(16 * 1024 * 1024 + 1)], 'volume.wav'));
        field.files = transfer.files;
        field.dispatchEvent(new Event('change', {bubbles:true}));
    })()""")
    browser.check("""(() => {
        const field = document.querySelector('#dictee-audio');
        return !field.checkValidity() && field.validationMessage.includes('16 Mio');
    })()""", "validation navigateur au premier octet excédentaire")
    # Envoi multipart direct avec session et CSRF, même lorsqu'un client omet la validation du champ.
    for size, status in ((17, 422), (19, 413)):
        result = browser.js("""(async (size) => {
            const form = document.querySelector('#dictee-audio').form;
            const data = new FormData(form);
            data.set('draft_text',document.querySelector('#texte-dictee').value);
            data.set('audio', new Blob([new Uint8Array(size * 1024 * 1024)]), 'volume.wav');
            const res = await fetch(form.getAttribute('action'), {method:'POST', body:data});
            const page = new DOMParser().parseFromString(await res.text(), 'text/html');
            const message = res.status === 422 ? page.querySelector('[role=alert]') : page.body;
            return {status:res.status, message:message?.textContent.trim().slice(0, 1000),
                    draft:page.querySelector('#texte-dictee')?.value};
        })(""" + str(size) + ")", True)
        assert result["status"] == status and "16 Mio" in (result.get("message") or ""), (size, result)
        if status == 422:
            assert result["draft"] == browser.js("document.querySelector('#texte-dictee').value")
    print("Limite de 16 Mio au navigateur et sur PHP. Envois de 17 et 19 Mio refusés (422, 413).")


def main():
    executable = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_DICTEE_SERVICE_DIR": str(LOCAL),
           "KARUKERA_DICTEE_DEMO": "0", "KARUKERA_DICTEE_REFERENCE": "2026-12-09T10:00:00-04:00"}
    with TemporaryDirectory(prefix="kh-audio-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        (project / ".local/dictee-demo").write_text("Horloge de recette privée", encoding="utf-8")
        with helpers["serve"](project, php, env) as base, synthetic_chrome() as endpoint:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            clerk_id, _ = coord["create_people"](admin, project)
            booking["grant"](admin, clerk_id, True)
            monitor = coord["login_colleague"](base, "theo.recette")
            monitor.expect(PATH, 403, {"action": "audio", "csrf": helpers["csrf"](monitor.expect("/admin/demandes")[0])})
            admin.expect(PATH, 403, {"action": "audio", "csrf": "invalide"})
            browser = quality["Browser"](endpoint, base + "/")
            with closing(browser.ws), ExitStack() as cleanup:
                cleanup.callback(browser.call, "Browser.close")
                client["goto"](browser, "/admin/connexion")
                browser.set("[name=username]", "manon.recette")
                browser.set("[name=password]", coord["PASSWORD"])
                browser.click("main button[type=submit]")
                browser.until("!document.querySelector('[name=password]')")
                client["goto"](browser, PATH)
                browser.until("!!document.querySelector('#dictee-enregistreur button')")
                browser.check("""(() => {
                    const button = document.querySelector('#dictee-enregistreur button');
                    return button.checkVisibility() && !button.disabled
                        && button.textContent.trim() === 'Dicter au microphone';
                })()""", "bouton de dictée visible et actif à l’ouverture")
                original = "Contact Lina Exemple."
                browser.set("#texte-dictee", original)
                check_upload_limits(browser)
                browser.js("""(() => {
                    const transfer = new DataTransfer();
                    transfer.items.add(new File(["fichier factice illisible"], "invalide.wav", {type:"audio/wav"}));
                    const field = document.querySelector("#dictee-audio");
                    field.files = transfer.files;
                    field.dispatchEvent(new Event("change", {bubbles:true}));
                })()""")
                for fixture, message in ((None, "format audio"), ("syn-sans-audio.mp4", "piste audio"),
                                         ("syn-04-long.flac", "30 secondes")):
                    if fixture:
                        choose_file(browser, fixture)
                    remaining_text = transcribe(browser, message)
                    assert remaining_text == original, (fixture, remaining_text)
                    check_no_booking(project)
                assert not [e for e in browser.errors if "422" not in e and "413" not in e], browser.errors
                browser.errors.clear()

                assert 2 * 1024**2 < (LOCAL / "syn-04-stereo.wav").stat().st_size < 16 * 1024**2
                choose_file(browser, "syn-04-stereo.wav")
                start = time.perf_counter()
                words = transcribe(browser)
                assert words.startswith(original + "\n") and "balade en main" in words.lower() and ("11" in words or "onze" in words.lower()), words
                check_no_booking(project)
                print(f"WAV stéréo 96 kHz, 32 bits importé et relu dans Chrome en {time.perf_counter() - start:.2f} s.")

                new_cycle(browser)
                browser.set("#texte-dictee", original)
                browser.call("Emulation.setFocusEmulationEnabled", {"enabled": True})
                activate(browser, "#dictee-enregistreur button")
                browser.until("document.querySelector('#dictee-enregistreur button').textContent.includes('Arrêter')")
                time.sleep(6.6)  # La fixture parlée dure 5,77 s, sans microphone physique.
                browser.click("#dictee-enregistreur button")
                browser.until("document.querySelector('#dictee-audio').files[0]?.type==='audio/wav'")
                assert browser.js("!document.querySelector('#proposition')")
                assert browser.js("document.querySelector('#texte-dictee').value") == original
                words = transcribe(browser)
                assert words.startswith(original + "\n") and "samedi" in words.lower() and "accompagnateur" in words.lower(), words
                check_no_booking(project)
                prepare(browser)
                check_no_booking(project)
                print("Microphone synthétique démarré au clavier, transcription Ubuntu relue puis aperçu. Zéro demande créée.")
                print("Saisie conservée après fichier illisible, vidéo sans audio, extrait trop long et transcription réussie. "
                      "Refus du lecteur et du jeton CSRF invalide vérifiés.")

                new_cycle(browser)
                choose_file(browser, "syn-04.m4a")
                start = time.perf_counter()
                words = transcribe(browser)
                assert "balade en main" in words.lower() and ("11" in words or "onze" in words.lower()), words
                check_no_booking(project)
                print(f"M4A importé et relu dans Chrome en {time.perf_counter() - start:.2f} s.")
                reviewed = "Crée une réservation pour Lina Exemple samedi, c’est elle qui monte."
                browser.set("#texte-dictee", reviewed)
                prepare(browser)
                check_no_booking(project)
                booking_id = confirm(browser)
                assert coord["rows"](project, "SELECT id,canal,statut,date_souhaitee FROM reservation") == [
                    (booking_id, "dictee_operateur", "demande", "2026-12-12")]
                assert coord["rows"](project, "SELECT nom,poids_g FROM participation") == [("Lina Exemple", None)]

                # Un nouveau cycle ouvert explicitement depuis la fiche conserve son identifiant.
                client["goto"](browser, f"{PATH}?dossier={booking_id}")
                choose_file(browser, "syn-06.wav")
                spoken = transcribe(browser)
                assert "72" in spoken or "soixante" in spoken.lower(), spoken
                prepare(browser)
                assert coord["rows"](project,"SELECT poids_g FROM participation")==[(None,)]
                assert confirm(browser) == booking_id
                assert coord["rows"](project, "SELECT reservation_id,nom,poids_g FROM participation") == [
                    (booking_id, "Lina Exemple", 72000)]
                client["goto"](browser, f"/admin/demandes/fiche?id={booking_id}")
                assert "Lina Exemple" in browser.js("document.querySelector('main').innerText")
                browser.check("document.querySelector('main').innerText.includes('72')","poids confirmé sur la même fiche")
                print(f"Complément vocal dans un cycle distinct, même demande n° {booking_id}, 72 kg après confirmation.")

                client["goto"](browser, PATH)
                new_cycle(browser)
                choose_file(browser, "syn-05.wav")
                transcribed = transcribe(browser)
                assert "réservation" in transcribed.lower(), transcribed
                prepare(browser)
                assert coord["rows"](project, "SELECT count(*) FROM reservation") == [(1,)]
                voice_id = confirm(browser)
                new_cycle(browser)
                browser.set("#texte-dictee",transcribed)
                prepare(browser)
                assert coord["rows"](project, "SELECT count(*) FROM reservation") == [(2,)]
                text_id = confirm(browser)
                rows = coord["rows"](project, "SELECT contact_nom_declare,date_souhaitee,heure_souhaitee,statut,activite "
                                     "FROM reservation WHERE id IN (?,?)",(voice_id,text_id))
                assert len(rows) == 2 and rows[0] == rows[1] and rows[0][1] == "2026-12-12", rows
                assert coord["rows"](project, "SELECT count(*) FROM reservation") == [(3,)]
                print(f"Voix synthétique et même texte au clavier : demandes n° {voice_id} et n° {text_id}, mêmes valeurs après deux confirmations distinctes.")
                new_cycle(browser)
                browser.call("Page.addScriptToEvaluateOnNewDocument", {
                    "source": "Object.defineProperty(navigator.mediaDevices, 'getUserMedia', {value: undefined});",
                })
                client["goto"](browser, PATH)
                browser.check("""(() => {
                    const button = document.querySelector('#dictee-enregistreur button');
                    return button?.checkVisibility() && button.disabled
                        && document.querySelector('#dictee-audio') && document.querySelector('#texte-dictee')
                        && /(?:indisponible|incompatible|ne permet pas|ne prend pas)/i.test(document.querySelector('main').innerText);
                })()""", "microphone indisponible expliqué avec reprise par fichier ou texte")
                print("Microphone indisponible dans le navigateur simulé : bouton visible, explication, fichier et texte.")
                assert not browser.errors, browser.errors


if __name__ == "__main__":
    main()
