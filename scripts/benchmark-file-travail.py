"""Chronomètre des GET authentifiés sur deux copies jetables du projet et compare les lignes visibles."""

import argparse
from contextlib import ExitStack, closing
from datetime import datetime, timedelta, timezone
from difflib import unified_diff
import json
import os
from pathlib import Path
import platform
import re
import runpy
import sqlite3
import statistics
import subprocess
from tempfile import TemporaryDirectory
from time import perf_counter
from urllib.parse import urlencode


ROOT = Path(__file__).resolve().parents[1]
SIZES = (100, 1000, 5000, 10000, 50000)
TODAY = "/admin/coordination/aujourd-hui"


def insert_requests(db, start, end):
    """Un tiers de dossiers renseignés, un tiers sans poids, un tiers sans cavalier ni date."""
    for i in range(start, end + 1):
        date = None if i % 3 == 2 else f"2027-01-{i % 28 + 1:02d}"
        db.execute("""INSERT INTO reservation(id, canal, capture_progressive, contact_nom_declare,
            telephone_declare, activite, date_souhaitee, heure_souhaitee, cree_par, modifie_par, cree_le, modifie_le)
            VALUES (?, 'telephone', 1, ?, '00000', 'balad', ?, ?, 'test', 'test', ?, ?)""",
                   (i, f"Contact fictif {i}", date, "09:00" if date else None,
                    "2026-12-09T12:00:00Z", "2026-12-09T12:00:00Z"))
        if date:
            db.execute("""INSERT INTO participation(reservation_id, role, ordre_bloc, nom, age_ans,
                poids_g, taille_milli_cm, niveau) VALUES (?, 'cavalier', 0, 'Camille', 15, ?, 150000, 'debutant')""",
                       (i, None if i % 3 == 1 else 45000))
    db.commit()


def instance(stack, source, php):
    helpers = runpy.run_path(str(source / "scripts/recette-montures.py"))
    project = Path(stack.enter_context(TemporaryDirectory(prefix="kh-benchmark-file-")))
    env = {**os.environ, "KARUKERA_ENV": "local"}
    credentials = helpers["create_test_project"](project, php, env)
    # Mesurer le pic de la requête PHP, y compris le rendu, dans la seule copie jetable.
    router = project / "public/index.php"
    code = router.read_text(encoding="utf-8").replace("declare(strict_types=1);",
        """declare(strict_types=1);
        register_shutdown_function(static function (): void {
            file_put_contents(dirname(__DIR__) . '/peak.txt', (string)memory_get_peak_usage(true));
        });""", 1)
    router.write_text(code, encoding="utf-8")
    # Recueillir le plan réellement préparé par la version PHP mesurée, hors chronométrage.
    queries = project / "app/coordination-data.php"
    code = queries.read_text(encoding="utf-8").replace("$query = $db->prepare($sql);", """
        if (is_file(dirname(__DIR__) . '/observer-sql') && str_contains($sql, 'FROM reservation r')) {
            $explain = $db->prepare('EXPLAIN QUERY PLAN ' . $sql);
            $explain->execute($parameters);
            file_put_contents(dirname(__DIR__) . '/plan.json', json_encode(array_column($explain->fetchAll(), 'detail')));
        }
        $query = $db->prepare($sql);""", 1)
    queries.write_text(code, encoding="utf-8")
    base = stack.enter_context(helpers["serve"](project, php, env))
    client = helpers["Client"](base)
    client.login(*credentials)
    client.expect("/admin")
    database = stack.enter_context(closing(sqlite3.connect(project / ".local/admin-auth.sqlite")))
    database.execute("PRAGMA foreign_keys=ON")
    return client, database, project / "peak.txt"


def measure(instance_data, path):
    client, _, peak = instance_data
    before = perf_counter()
    html, _ = client.expect(path)
    elapsed_ms = (perf_counter() - before) * 1000
    head, tail = html.split('id="travail">', 1)[1].split('</ul>', 1)
    panel = (head + '</ul>' + tail.split('</div>', 1)[0]).replace("\r\n", "\n")
    return round(elapsed_ms, 2), int(peak.read_text()), panel


def mixed_fixtures(db):
    insert_requests(db, 1, 37)
    day = datetime.now(timezone(timedelta(hours=-4))).date()
    now = f"{day}T16:00:00Z"
    db.execute("UPDATE reservation SET archivee_le=? WHERE id=7", (now,))
    db.execute("UPDATE reservation SET activite='balade_main' WHERE id=3")
    db.execute("UPDATE reservation SET mentions_declarees=? WHERE id=6", ('{"contact":"à revoir"}',))
    db.execute("INSERT INTO contact(id) VALUES(1)")
    db.execute("INSERT INTO contact_version(id,contact_id,nom,telephone) VALUES(1,1,'Contact historique','00000')")
    db.execute("UPDATE reservation SET capture_progressive=0,contact_version_id=1 WHERE id=9")
    db.execute("INSERT INTO equide(id,nom,a_completer) VALUES(1,'Monture fictive',1)")
    db.execute("""INSERT INTO signalement(equide_id,details,auteur,cree_le,cle_requete,empreinte_requete)
        VALUES(1,'Signalement fictif','test',?,'sig','sig')""", (now,))
    db.execute("""INSERT INTO collaborateur(id,nom,cree_le,cle_requete,empreinte_requete,a_completer)
        VALUES(1,'Collaborateur fictif',?,'coll','coll',1)""", (now,))
    db.execute("""INSERT INTO seance(titre,cree_par,cree_le,modifie_le) VALUES('Séance fictive','test',?,?)""", (now, now))
    for i, (domain, status, prep, priority, delta, person) in enumerate((
            ('chevaux', 'a_faire', 'planifiee', 'Urgente', 0, None),
            ('terrain', 'bloquee', 'planifiee', None, -1, 1),
            ('materiel', 'a_faire', 'planifiee', None, 1, 1),
            ('chevaux', 'terminee', 'planifiee', None, 0, 1),
            ('terrain', 'a_faire', 'a_completer', None, 0, None),
            ('materiel', 'a_faire', 'archivee', None, 0, None))):
        db.execute("""INSERT INTO tache(domaine,statut,preparation,priorite,echeance,collaborateur_id,
            titre,consignes,cree_par,cree_le,modifie_le,revision,cle_requete,empreinte_requete,motif_blocage,terminee_le)
            VALUES(?,?,?,?,?,?,'Tâche fictive','Préparer','test',?,?,1,?,'empreinte',?,?)""",
                   (domain, status, prep, priority, str(day + timedelta(days=delta)), person, now, now,
                    f"tache-{i}", "Bloquée" if status == "bloquee" else None, now if status == "terminee" else None))
    db.commit()
    assert db.execute('PRAGMA integrity_check').fetchone() == ('ok',)
    assert not db.execute('PRAGMA foreign_key_check').fetchall()


def equivalence(copies):
    coord = runpy.run_path(str(ROOT / "scripts/recette-coordination.py"))
    for admin, db, _ in copies.values():
        mixed_fixtures(db)
        team = coord["TEAM"]
        create = coord["form"](admin, team, "compte")
        admin.expect(team, 303, create | {"collaborateur_id": 1, "username": "agent.fictif", "password": coord["PASSWORD"]})
        worker = coord["login_colleague"](admin.base, "agent.fictif")
        guest = coord["Client"](admin.base)
        paths = ("/admin?decision=demandes&liste=2", TODAY + "?decision=completer")
        for path in paths:
            guest.expect(path, 303, location=coord["LOGIN"])
            worker.expect(path, 403)
        admin.expect(team, 303, {"action": "saisie_demandes", "collaborateur_id": 1, "autoriser": "1",
                                 "csrf": coord["csrf"](admin.expect(team)[0])})
        for path in paths:
            worker.expect(path, 403)
    checked = 0
    for route in ("/admin", TODAY):
        for decision in ("", "urgences", "retards", "blocages", "jour", "affecter", "signalements",
                         "demandes", "completer", "attente", "resultats", "inconnu"):
            for domain in ("", "chevaux", "materiel", "terrain"):
                page = 1
                while True:
                    path = route + "?" + urlencode({"decision": decision, "entretien": domain, "liste": page})
                    panels = [measure(instance_data, path)[2] for instance_data in copies.values()]
                    assert panels[0] == panels[1], path
                    checked += 1
                    if "Suivante" not in panels[0]:
                        break
                    page += 1
        path = route + "?decision[]=ignore&entretien[]=ignore&liste=999999"
        assert measure(copies["reference"], path)[2] == measure(copies["candidat"], path)[2], path
        checked += 1
    return checked


def query_plan(instance_data):
    _, _, peak = instance_data
    (peak.parent / "observer-sql").touch()
    measure(instance_data, "/admin")
    return json.loads((peak.parent / "plan.json").read_text(encoding="utf-8"))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--reference", type=Path, help="Checkout du commit de référence, en lecture seule.")
    parser.add_argument("--candidat", type=Path, default=ROOT)
    parser.add_argument("--repetitions", type=int, default=5)
    parser.add_argument("--json", type=Path, required=True)
    parser.add_argument("--equivalence", action="store_true", help="Comparer chaque filtre, domaine et page sur un jeu mixte.")
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    if args.repetitions < 1:
        parser.error("--repetitions doit être positif")
    if args.equivalence and not args.reference:
        parser.error("--equivalence nécessite le checkout --reference")
    php = [str(args.php), "-n", "-d", f"extension_dir={args.php.parent / 'ext'}",
           "-d", "extension=pdo_sqlite", "-d", "memory_limit=512M"]
    variants = {"reference": args.reference} if args.reference else {}
    variants["candidat"] = args.candidat
    result = {"machine": platform.platform(), "php_sqlite": subprocess.check_output(
        [*php, "-r", "echo PHP_VERSION, ' / ', (new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn();"],
        text=True), "repetitions": args.repetitions, "series": []}
    with ExitStack() as stack:
        copies = {key: instance(stack, src.resolve(), php) for key, src in variants.items()}
        if args.equivalence:
            result = {"panneaux_identiques": equivalence(copies), "controles_acces_par_variante": 6}
            args.json.write_text(json.dumps(result, indent=2) + "\n", encoding="utf-8")
            print(result)
            return
        start = 1
        for n in SIZES:
            for _, db, _ in copies.values():
                insert_requests(db, start, n)
            start = n + 1
            for path in ("/admin", TODAY + "?decision=completer&liste=2"):
                samples = {key: [] for key in copies}
                peaks = {key: [] for key in copies}
                expected_panel = None
                for run in range(args.repetitions + 1):
                    order = list(copies) if run % 2 == 0 else list(reversed(copies))
                    for key in order:
                        elapsed, peak, panel = measure(copies[key], path)
                        if expected_panel is None:
                            expected_panel = panel
                        if panel != expected_panel:
                            diff = "\n".join(unified_diff(expected_panel.splitlines(), panel.splitlines(), n=1))
                            raise AssertionError(f"{key} {n} {path}\n{diff[:4000]}")
                        if run:
                            samples[key].append(elapsed)
                            peaks[key].append(peak)
                for key in copies:
                    row = {"variante": key, "demandes": n, "route": path, "ms": samples[key],
                           "mediane_ms": statistics.median(samples[key]), "pic_php_octets": max(peaks[key]),
                           "lignes": len(re.findall('class="adm-work-title"', expected_panel))}
                    print(row, flush=True)
                    result["series"].append(row)
        result["plans_page"] = {key: query_plan(data) for key, data in copies.items()}
    args.json.write_text(json.dumps(result, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")


if __name__ == "__main__":
    main()
