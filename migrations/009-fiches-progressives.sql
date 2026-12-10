-- Le changement de colonne conserve les tables, les identifiants et leurs clés étrangères.
ALTER TABLE equide ADD COLUMN nom_saisi TEXT CHECK (nom_saisi IS NULL OR length(trim(nom_saisi)) > 0);
UPDATE equide SET nom_saisi = nom;
ALTER TABLE equide DROP COLUMN nom;
ALTER TABLE equide RENAME COLUMN nom_saisi TO nom;
ALTER TABLE equide ADD COLUMN date_naissance TEXT;
ALTER TABLE equide ADD COLUMN age_declare INTEGER CHECK (age_declare >= 0);
ALTER TABLE equide ADD COLUMN age_reference TEXT;
ALTER TABLE equide ADD COLUMN poids_kg REAL CHECK (poids_kg > 0);
ALTER TABLE equide ADD COLUMN palmares TEXT;
ALTER TABLE equide ADD COLUMN a_completer INTEGER NOT NULL DEFAULT 0 CHECK (a_completer IN (0,1));
ALTER TABLE equide ADD COLUMN revision INTEGER NOT NULL DEFAULT 1;
ALTER TABLE equide ADD COLUMN archive_le TEXT;

ALTER TABLE collaborateur ADD COLUMN nom_saisi TEXT CHECK (nom_saisi IS NULL OR length(trim(nom_saisi)) > 0);
UPDATE collaborateur SET nom_saisi = nom;
ALTER TABLE collaborateur DROP COLUMN nom;
ALTER TABLE collaborateur RENAME COLUMN nom_saisi TO nom;
ALTER TABLE collaborateur ADD COLUMN a_completer INTEGER NOT NULL DEFAULT 0 CHECK (a_completer IN (0,1));
ALTER TABLE collaborateur ADD COLUMN revision INTEGER NOT NULL DEFAULT 1;
ALTER TABLE collaborateur ADD COLUMN archive_le TEXT;

CREATE TABLE fiche_operation (
    auteur TEXT NOT NULL,
    cle TEXT NOT NULL,
    empreinte TEXT NOT NULL,
    equide_id INTEGER REFERENCES equide(id),
    collaborateur_id INTEGER REFERENCES collaborateur(id),
    operation TEXT NOT NULL,
    effectue_le TEXT NOT NULL,
    CHECK ((equide_id IS NULL) <> (collaborateur_id IS NULL)),
    PRIMARY KEY (auteur, cle)
);
CREATE INDEX fiche_operation_equide ON fiche_operation(equide_id);
CREATE INDEX fiche_operation_collaborateur ON fiche_operation(collaborateur_id);

CREATE TABLE equide_piece (
    id INTEGER PRIMARY KEY,
    equide_id INTEGER NOT NULL REFERENCES equide(id),
    categorie TEXT NOT NULL CHECK (categorie IN ('photo','passeport','document')),
    nom_fichier TEXT NOT NULL,
    mime TEXT NOT NULL,
    contenu BLOB NOT NULL,
    ajoute_le TEXT NOT NULL
);
CREATE INDEX equide_piece_fiche ON equide_piece(equide_id, categorie, id);
