CREATE TABLE creneau_niveau (
    creneau TEXT NOT NULL REFERENCES creneau(identifiant),
    niveau TEXT NOT NULL,
    PRIMARY KEY (creneau, niveau)
);

ALTER TABLE demande ADD COLUMN niveau TEXT;
