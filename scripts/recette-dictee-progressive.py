"""Recette HTTP/SQLite du dossier d'appel et du complément manuel après confirmation ADM-01."""
import argparse
from contextlib import closing, nullcontext
from datetime import datetime, timedelta
from html import unescape
import json
import os
from pathlib import Path
import runpy
import sqlite3
from tempfile import TemporaryDirectory
import time

ROOT = Path(__file__).resolve().parents[1]
R = runpy.run_path(str(ROOT / "scripts/recette-dictee.py"))
HELPERS, S01, COORD, ROWS = R["HELPERS"], R["S01"], R["COORD"], R["dbrows"]
PATH, AGENDA = "/admin/dictee", R["AGENDA"]


class Dictee:
    def __init__(self, client):
        self.client = client
        self.csrf = R["csrf"](client.expect(AGENDA)[0])
        self.mesures = {}

    def post(self, operation, status=200, **valeurs):
        data = {"csrf": self.csrf, "operation": operation}
        for key, value in valeurs.items():
            data[key] = json.dumps(value, ensure_ascii=False) if isinstance(value, (list, dict)) else value
        start = time.perf_counter_ns()
        body, _ = self.client.expect(PATH, status, data)
        self.mesures.setdefault(operation, []).append((time.perf_counter_ns() - start) / 1e6)
        return json.loads(body) if status == 200 else body

    def proposer(self, texte):
        return self.post("preparer", cycle=self.post("ouvrir")["cycle"], texte=texte)

    def confirmer(self, p, *ids):
        return self.post("confirmer", proposition=p["id"], revision=p["revision"], selection=list(ids))

    def corriger(self, p, champs):
        return self.post("reviser", proposition=p["id"], revision=p["revision"], numero=1, champs=champs)

    def fiche(self, id_fiche):
        return unescape(self.client.expect(f"{AGENDA}/fiche?id={id_fiche}")[0])


def exercise(project, php, env, keep):
    credentials = R["fixture"](project, php, env)
    with HELPERS["serve"](project, php, env) as base:
        admin = R["Client"](base)
        admin.login(*credentials)
        clerk_id, _ = COORD["create_people"](admin, project)
        S01["grant"](admin, clerk_id, True)
        accueil = Dictee(COORD["login_colleague"](base, "manon.recette"))
        lecteur = COORD["login_colleague"](base, "theo.recette")
        lecteur.expect(PATH, 403)
        p = accueil.proposer("Crée une réservation pour Lina Exemple demain, c’est elle qui monte.")
        assert R["totals"](project) == [0, 0, 0, 0]
        lendemain = (datetime.fromisoformat(p["reference"]).date() + timedelta(days=1)).isoformat()
        assert p["actions"][0]["champs"]["date_souhaitee"] == lendemain
        p = accueil.confirmer(p, 1)
        record = p["actions"][0]["resultat"]["id"]
        assert ROWS(project, "SELECT id,contact_nom_declare,date_souhaitee,statut,depart_id,moniteur_id,contact_version_id "
                    "FROM reservation") == [(record, "Lina Exemple", lendemain, "demande", None, None, None)]
        assert ROWS(project, "SELECT nom,poids_g FROM participation") == [("Lina Exemple", None)]
        assert "Lina Exemple" in accueil.fiche(record)
        accueil.confirmer(p, 1)
        assert R["totals"](project) == [1, 0, 1, 1]
        complement = accueil.post("complement", proposition=p["id"], numero=1)
        correction = accueil.corriger(complement, {"courriel": "lina@example.test", "participants_0_poids": "72"})
        accueil.post("confirmer", 409, proposition=correction["id"], revision=complement["revision"], selection=[1])
        accueil.confirmer(correction, 1)
        assert "lina@example.test" in accueil.fiche(record) and "72" in accueil.fiche(record) and R["totals"](project) == [1, 0, 1, 2]
        assert ROWS(project, "SELECT nom,poids_g FROM participation WHERE reservation_id=?", (record,)) == [("Lina Exemple",72000)]

        for texte in ("Ne crée pas de réservation.", "Recherche Lina Exemple.", "Si je réservais samedi ?",
                      "Elle m’a dit de créer une réservation.", "Simule une réservation pour Lina Exemple samedi."):
            assert all(a["etat"] == "indisponible" for a in accueil.proposer(texte)["actions"])
        blank = accueil.confirmer(accueil.proposer("Crée une réservation."), 1)
        empty_id = blank["actions"][0]["resultat"]["id"]
        assert ROWS(project, "SELECT contact_nom_declare,telephone_declare,courriel_declare,activite,date_souhaitee,"
                    "heure_souhaitee,contact_version_id FROM reservation WHERE id=?", (empty_id,)) == [(None,) * 7]
        assert R["assert_result"](accueil.client.expect(AGENDA + "?semaine=2027-01-04")[0], None, empty_id)
        ambiguous = accueil.proposer("Crée une réservation pour Iris Exemple, balade forêt demain vers neuf heures.")
        ambiguous = accueil.confirmer(ambiguous, 1)
        record_id = ambiguous["actions"][0]["resultat"]["id"]
        rows = ROWS(project, "SELECT contact_nom_declare,activite,heure_souhaitee,mentions_declarees FROM reservation WHERE id=?", (record_id,))
        assert rows[0][:3] == ("Iris Exemple", None, None) and "forêt" in accueil.fiche(record_id).lower()
        assert "neuf" in accueil.fiche(record_id).lower() or "vers 9" in accueil.fiche(record_id).lower()
        deux = accueil.proposer("Crée une réservation pour Nora Exemple demain. Cavalier Alice Exemple, 92 kg. Cavalier Hugo Exemple, 42 kg.")
        deux = accueil.confirmer(deux, 1)["actions"][0]["resultat"]["id"]
        assert ROWS(project, "SELECT nom,poids_g FROM participation WHERE reservation_id=? ORDER BY ordre_bloc", (deux,)) == [
            ("Alice Exemple", 92000), ("Hugo Exemple", 42000)]
        assert "90 kg" in accueil.fiche(deux)
        for mail in ("alice1@example.test", "alice2@example.test"):
            admin.expect(R["NEW"], 303, S01["form"](admin, R["NEW"]) | {"contact_nom": "Alice Exemple", "courriel": mail})
        alice = accueil.confirmer(accueil.proposer("Prends rendez-vous pour Alice Exemple demain."), 1)
        assert ROWS(project, "SELECT contact_version_id FROM reservation WHERE id=?", (alice["actions"][0]["resultat"]["id"],)) == [(None,)]

        balade = accueil.proposer("Crée une réservation pour Elio Exemple demain, c’est lui qui monte.")
        balade = accueil.corriger(balade, {"activite": "balade_main", "telephone": "000-DEMO",
            "heure_souhaitee": "10:00", "participants_0_age": "6", "participants_0_poids": "26",
            "participants_0_taille": "115", "participants_0_niveau": "Débutant"})
        manque = ["Adulte meneur à désigner pour le cavalier 1"]
        assert balade["actions"][0]["manques"] == manque
        recu = accueil.confirmer(balade, 1)["actions"][0]["resultat"]
        assert recu["completude"] == "À compléter" and recu["manques"] == manque
        assert f"/admin/demandes/fiche?id={recu['id']}" in admin.expect("/admin?decision=completer")[0]
        assert ROWS(project, "SELECT statut,meneur_id FROM reservation JOIN participation "
                    "ON reservation.id=participation.reservation_id WHERE reservation.id=?", (recu["id"],)) == [("demande", None)]
        print("Balade en main · même meneur manquant sur l’aperçu et le reçu, dossier provisoire présent dans la file.")

        # La réponse perdue se réconcilie aussi avec les mêmes identifiants après reconnexion.
        before = R["totals"](project)
        panne = accueil.proposer("Crée une réservation pour Elsa Exemple samedi, c’est elle qui monte.")
        with closing(sqlite3.connect(project / ".local/admin-auth.sqlite")) as db:
            db.execute("CREATE TRIGGER recette_rupture BEFORE INSERT ON participation BEGIN SELECT RAISE(ABORT, 'panne fictive'); END")
            db.commit()
            echec = accueil.confirmer(panne, 1)
            assert echec["actions"][0]["etat"] == "erreur" and R["totals"](project) == before
            db.execute("DROP TRIGGER recette_rupture")
            db.commit()
        panne = accueil.corriger(echec, {})
        assert accueil.confirmer(panne, 1)["actions"][0]["resultat"]["id"] > 0
        assert [x-y for x, y in zip(R["totals"](project), before)] == [1, 0, 1, 1]
        assert not ROWS(project, "PRAGMA foreign_key_check") and ROWS(project, "PRAGMA integrity_check") == [("ok",)]
        for operation in ("preparer", "confirmer", "reviser"):
            samples = sorted(accueil.mesures[operation])
            print(f"{operation} · {len(samples)} POST locaux, médiane {samples[len(samples)//2]:.1f} ms, maximum {samples[-1]:.1f} ms")
        if keep:
            demo = runpy.run_path(str(ROOT / "scripts/demo-demandes.py"))
            username = "accueil.preuve"
            aid, password = demo["create_account"](admin, project, "Accueil de la revue fictive", username)
            S01["grant"](admin, aid, True)
            (project / ".local/acces-revue.txt").write_text(f"{username}\n{password}\n", encoding="utf-8")
    with HELPERS["serve"](project, php, env) as base:
        accueil = Dictee(COORD["login_colleague"](base, "manon.recette"))
        before = R["totals"](project)
        retrouve = accueil.post("resultat", proposition=p["id"])
        assert retrouve["actions"][0]["resultat"]["id"] == record and "lina@example.test" in accueil.fiche(record)
        assert accueil.confirmer(p, 1)["actions"][0]["resultat"]["id"] == record and R["totals"](project) == before
        print(f"Aperçu, confirmations, reprise après panne et redémarrage vérifiés · dossier n° {record}.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--conserver", type=Path, help="Nouveau répertoire de la copie fictive à conserver.")
    args = parser.parse_args()
    exe = Path("C:/wamp64/bin/php/php8.4.28/php.exe")
    php = [str(exe), "-n", "-d", f"extension_dir={exe.parent/'ext'}", "-d", "extension=pdo_sqlite"]
    env = {**os.environ, "KARUKERA_ENV": "local"}
    if args.conserver:
        args.conserver.mkdir(parents=True, exist_ok=False)
    with (nullcontext(args.conserver) if args.conserver else TemporaryDirectory(prefix="kh-capture-")) as directory:
        exercise(Path(directory).resolve(), php, env, args.conserver is not None)


if __name__ == "__main__":
    main()
