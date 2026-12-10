"""Ouvre une démonstration R22 sur une copie locale temporaire, avec deux comptes fictifs."""

import argparse
from datetime import date, datetime, timedelta, timezone
import os
from pathlib import Path
import runpy
from secrets import token_urlsafe
from tempfile import TemporaryDirectory


demandes = runpy.run_path(str(Path(__file__).with_name("recette-demandes.py")))
coord = demandes["coord"]
helpers = demandes["helpers"]


def create_account(admin, project, name, username):
    team = coord["TEAM"]
    admin.expect(team, 303, coord["form"](admin, team, "collaborateur") | {
        "nom": name, "fonction": "Équipe de démonstration",
    }, team)
    [(person_id,)] = coord["rows"](project, "SELECT id FROM collaborateur WHERE nom = ?", (name,))
    password = token_urlsafe(21)
    admin.expect(team, 303, coord["form"](admin, team, "compte") | {
        "collaborateur_id": person_id, "username": username, "password": password,
    }, team)
    return person_id, password


def prepare_demo(project, base, credentials, day):
    admin = helpers["Client"](base)
    admin.login(*credentials)
    clerk_id, clerk_password = create_account(admin, project, "Accueil de démonstration", "accueil.demo")
    reader_id, reader_password = create_account(admin, project, "Référent de démonstration", "referent.demo")
    demandes["grant"](admin, clerk_id, True)

    new = demandes["NEW"]
    fields = demandes["form"](admin, new) | {
        "contact_nom": "Parent de démonstration", "courriel": "parent@example.invalid",
        "activite": "balade_main", "date_souhaitee": day.isoformat(),
        "heure_souhaitee": "09:30", "moniteur_id": reader_id,
    } | demandes["participant"](0, nom="Camille de démonstration", age="9", taille="135", niveau="Première balade")
    page, _ = admin.expect(new, 200, fields | {"action": "contact_accompagne"})
    fields = demandes["Fields"](page).payload
    fields["participants[0][meneur_ref]"] = fields["adultes[0][ref]"]
    admin.expect(new, 303, fields | {"action": "enregistrer"})
    return clerk_password, reader_password


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--jour", type=date.fromisoformat, metavar="AAAA-MM-JJ",
                        default=datetime.now(timezone(timedelta(hours=-4))).date(),
                        help="jour de la balade fictive (par défaut, aujourd’hui en Guadeloupe)")
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"),
                        help="chemin du programme PHP de WampServer")
    args = parser.parse_args()
    executable = args.php.resolve()
    if not executable.is_file():
        parser.error("PHP introuvable. Indiquez son chemin avec --php.")
    php = [str(executable), "-n", "-d", f"extension_dir={executable.parent / 'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local", "KARUKERA_DICTEE_DEMO": "1"}
    env.setdefault("KARUKERA_DICTEE_SERVICE_DIR", str(Path(__file__).resolve().parents[1] / ".local/dictee-dev"))
    with TemporaryDirectory(prefix="karukera-revue-r22-") as directory:
        project = Path(directory)
        credentials = helpers["create_test_project"](project, php, env)
        with helpers["serve"](project, php, env) as base:
            clerk, reader = prepare_demo(project, base, credentials, args.jour)
            print("Revue R22 · Comptes et dossiers fictifs de cette démonstration")
            print(f"Connexion : {base}/admin/connexion")
            print(f"Accueil : accueil.demo / {clerk}")
            print(f"Référent : referent.demo / {reader}")
            print("Dans Chrome, utilisez un profil dédié pour le référent et une fenêtre privée pour l’accueil.")
            print(f"Après connexion, ouvrez la journée : {base}/admin/demandes?jour={args.jour.isoformat()}")
            print("Ouvrez la balade en main de 09:30. À l’accueil, indiquez 31,5 kg pour Camille.")
            print("Depuis le profil référent, actualisez la fiche pour retrouver la correction.")
            print("Vous pouvez saisir d’autres appels à l’accueil et leur désigner le référent de démonstration.")
            print(f"Dictée volontaire et enregistrement après relecture : {base}/admin/demandes/dictee")
            try:
                input("Appuyez sur Entrée pour arrêter le serveur et effacer la démonstration.\n")
            except EOFError:
                pass
    print("Démonstration arrêtée et copie temporaire supprimée.")


if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        print("\nDémonstration interrompue.")
