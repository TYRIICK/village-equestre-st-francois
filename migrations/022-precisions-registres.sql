-- ADM-01 : les observations descriptives conservent leur précision et leur date.
ALTER TABLE equide ADD COLUMN age_precision TEXT CHECK (age_precision IN ('declare', 'estime'));
UPDATE equide SET age_precision = 'declare' WHERE age_declare IS NOT NULL;
ALTER TABLE equide ADD COLUMN poids_reference TEXT;
ALTER TABLE equide ADD COLUMN disponibilite TEXT CHECK (disponibilite IN ('disponible','exempte','indisponible','repos'));
ALTER TABLE equide ADD COLUMN disponibilite_le TEXT;
ALTER TABLE equide ADD COLUMN motif_disponibilite TEXT;
ALTER TABLE equide ADD COLUMN passeport_note TEXT;
ALTER TABLE tache ADD COLUMN domaine TEXT CHECK (domaine IN ('chevaux','materiel','terrain','equipe','autre'));
CREATE TABLE equide_palmares (
    id INTEGER PRIMARY KEY,
    equide_id INTEGER NOT NULL REFERENCES equide(id),
    evenement TEXT,
    date_evenement TEXT,
    resultat TEXT,
    CHECK (evenement IS NOT NULL OR date_evenement IS NOT NULL OR resultat IS NOT NULL)
);
CREATE INDEX equide_palmares_fiche ON equide_palmares(equide_id, date_evenement);
