"""Vérifie l'accès à la dictée depuis la connexion sur une copie locale jetable."""
import os
from pathlib import Path
import runpy
from tempfile import TemporaryDirectory


def main():
    recette = runpy.run_path(str(Path(__file__).with_name("recette-dictee.py")))
    helpers, coord = recette["HELPERS"], recette["COORD"]
    login, dictee = helpers["LOGIN"], recette["PATH"]
    exe = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(exe), "-n", "-d", f"extension_dir={exe.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    with TemporaryDirectory(prefix="kh-connexion-dictee-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            admin = helpers["Client"](base)
            admin.login(*credentials)
            clerk_id, _ = coord["create_people"](admin, project)
            recette["S01"]["grant"](admin, clerk_id, True)

            def connect(username, password, destination, expected, direct=False):
                client = helpers["Client"](base)
                if direct:
                    client.expect(dictee, 303, location=login)
                form, _ = client.expect(login)
                assert "Se connecter et ouvrir la dictée vocale" in form
                assert 'name="destination" value="dictee"' in form
                assert "dictee-audio" not in form
                payload = {"username": username, "password": password, "csrf": helpers["csrf"](form)}
                if destination is not None:
                    payload["destination"] = destination
                client.expect(login, 303, payload, expected)
                return client

            clerk = connect("manon.recette", coord["PASSWORD"], "dictee", dictee)
            assert 'id="texte-dictee"' in clerk.expect(dictee)[0]
            connect("manon.recette", coord["PASSWORD"], None, dictee, direct=True)
            connect("manon.recette", coord["PASSWORD"], None, coord["WORK"])
            connect(*credentials, "dictee", dictee)
            reader = connect("theo.recette", coord["PASSWORD"], "dictee", coord["WORK"])
            assert "La dictée vocale est réservée" in reader.expect(coord["WORK"])[0]
            reader.expect(dictee, 403)
            assert coord["rows"](project, "SELECT count(*) FROM reservation") == [(0,)]
    print("Connexion, bouton vocal, lien direct, accès par rôle et absence d’écriture vérifiés.")


if __name__ == "__main__":
    main()
