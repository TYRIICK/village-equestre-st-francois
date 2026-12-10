-- Un projet de séance est une fiche interne. Aucun créneau n'est publié à la capture.
CREATE TABLE seance (
    id INTEGER PRIMARY KEY,
    titre TEXT,
    date_prevue TEXT,
    heure_debut TEXT,
    heure_fin TEXT,
    notes TEXT,
    statut TEXT NOT NULL DEFAULT 'brouillon' CHECK (statut = 'brouillon'),
    revision INTEGER NOT NULL DEFAULT 1 CHECK (revision > 0),
    cree_par TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    modifie_le TEXT NOT NULL,
    archive_le TEXT
);
CREATE INDEX seance_registre ON seance(archive_le, date_prevue, heure_debut, id);

CREATE TABLE seance_operation (
    acteur TEXT NOT NULL,
    cle TEXT NOT NULL,
    empreinte TEXT NOT NULL,
    seance_id INTEGER NOT NULL REFERENCES seance(id),
    PRIMARY KEY (acteur, cle)
);
