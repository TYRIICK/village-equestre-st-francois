-- Chaque version garde son identifiant, y compris les versions citées par une réservation.
CREATE TABLE contact_version_adm (
    id INTEGER PRIMARY KEY,
    contact_id INTEGER NOT NULL REFERENCES contact(id),
    nom TEXT,
    telephone TEXT,
    courriel TEXT
);
INSERT INTO contact_version_adm SELECT id, contact_id, nom, telephone, courriel FROM contact_version;
DROP TABLE contact_version;
ALTER TABLE contact_version_adm RENAME TO contact_version;
CREATE INDEX contact_version_personne ON contact_version(contact_id, id);
ALTER TABLE contact ADD COLUMN archive_le TEXT;
CREATE TABLE contact_operation (
    acteur TEXT NOT NULL,
    cle TEXT NOT NULL,
    empreinte TEXT NOT NULL,
    contact_id INTEGER NOT NULL REFERENCES contact(id),
    PRIMARY KEY (acteur, cle)
);
