CREATE TABLE dictee_confirmation (
    acteur TEXT NOT NULL,
    confirmation TEXT NOT NULL CHECK (length(confirmation) = 32),
    rang INTEGER NOT NULL,
    objet TEXT NOT NULL CHECK (objet IN ('equide','collaborateur','reservation','tache')),
    fiche_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    revision_creation INTEGER,
    date_execution TEXT NOT NULL,
    PRIMARY KEY (acteur, confirmation, rang)
);
