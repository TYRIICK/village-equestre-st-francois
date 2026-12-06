CREATE TABLE equide (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    type_equide TEXT,
    reference_identification TEXT
);
