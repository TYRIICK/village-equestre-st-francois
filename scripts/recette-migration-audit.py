"""Vérifie sur une base fictive v11 la restauration, le rollback et le rejeu de la migration."""

import argparse
from contextlib import closing
from hashlib import sha256
from pathlib import Path
import sqlite3
import subprocess
from tempfile import TemporaryDirectory


ROOT = Path(__file__).resolve().parents[1]
LINKS = """SELECT r.id, v.id, c.id, p.id, p.nom, p.poids_g, r.mentions_declarees
             FROM reservation r JOIN contact_version v ON v.id=r.contact_version_id
             JOIN contact c ON c.id=v.contact_id JOIN participation p ON p.reservation_id=r.id"""
MIGRATE = """
require 'app/database.php';
$db = new PDO('sqlite:' . $argv[1], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys=ON');
try {
    migrateLocalDatabase($db);
    if ($argv[2] === 'conflit') throw new RuntimeException('Migration acceptée malgré le conflit prévu.');
} catch (PDOException $e) {
    if ($argv[2] !== 'conflit' || !str_contains($e->getMessage(), 'reservation_file_ordre already exists')) throw $e;
}
if ((int)$db->query('PRAGMA foreign_keys')->fetchColumn() !== 1) exit(2);
"""


def create_v11(path):
    with closing(sqlite3.connect(path)) as db:
        db.execute("PRAGMA foreign_keys=ON")
        for version in range(1, 12):
            source, = (ROOT / "migrations").glob(f"{version:03d}-*.sql")
            db.executescript(source.read_text(encoding="utf-8-sig"))
        db.executescript("""
            PRAGMA user_version=11;
            INSERT INTO contact(id) VALUES(11);
            INSERT INTO contact_version(id,contact_id,nom) VALUES(12,11,'Contact historique fictif');
            INSERT INTO reservation(id,contact_version_id,canal,cree_par,cree_le,modifie_par,modifie_le,
                                    capture_progressive,mentions_declarees)
              VALUES(15,12,'telephone','accueil.test','2026-12-09','accueil.test','2026-12-09',
                     1,'{"participants_0_poids":"à peser"}');
            INSERT INTO participation(id,reservation_id,role,ordre_bloc,nom,poids_g)
              VALUES(37,15,'cavalier',1,'Second enfant fictif',26000);
        """)


def snapshot(path):
    with closing(sqlite3.connect(path.as_uri() + "?mode=ro", uri=True)) as db:
        assert db.execute("PRAGMA integrity_check").fetchall() == [("ok",)]
        assert not db.execute("PRAGMA foreign_key_check").fetchall()
        version = db.execute("PRAGMA user_version").fetchone()[0]
        links = db.execute(LINKS).fetchall()
        assert links == [(15,12,11,37,"Second enfant fictif",26000,'{"participants_0_poids":"à peser"}')]
        digest = sha256("\n".join(db.iterdump()).encode()).hexdigest()
        return version, digest


def copy_database(source, destination):
    with closing(sqlite3.connect(source.as_uri() + "?mode=ro", uri=True)) as src, closing(sqlite3.connect(destination)) as dst:
        src.backup(dst)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    php = parser.parse_args().php.resolve()
    command = [str(php), "-n", "-d", f"extension_dir={php.parent/'ext'}", "-d", "extension=pdo_sqlite", "-r", MIGRATE]
    with TemporaryDirectory(prefix="kh-reprise-v11-") as directory:
        original, backup, target = [Path(directory) / f"{name}.sqlite" for name in ("source", "sauvegarde", "reprise")]
        create_v11(original)
        before = snapshot(original)
        assert before[0] == 11
        copy_database(original, backup)
        copy_database(backup, target)
        assert before == snapshot(backup) == snapshot(target)
        with closing(sqlite3.connect(target)) as db:
            db.execute("CREATE INDEX reservation_file_ordre ON reservation(id)")
        conflict = snapshot(target)
        subprocess.run([*command, str(target), "conflit"], cwd=ROOT, check=True)
        assert conflict == snapshot(target)
        with closing(sqlite3.connect(target)) as db:
            db.execute("DROP INDEX reservation_file_ordre")
        assert snapshot(target) == before
        subprocess.run([*command, str(target), "migration"], cwd=ROOT, check=True)
        after = snapshot(target)
        assert after[0] == 24
        subprocess.run([*command, str(target), "rejeu"], cwd=ROOT, check=True)
        assert after == snapshot(target) and before == snapshot(backup) == snapshot(original)
        print("v11 restaurée, rollback intégral sur collision v24, migration v24 et rejeu identiques.")
        print("Demande 15, version 12, contact 11, participation 37 à 26 kg et déclaration historique conservés.")
        print(f"SHA-256 logique v11 {before[1]} · v24 {after[1]} · integrity_check ok, foreign_key_check vide.")


if __name__ == "__main__":
    main()
