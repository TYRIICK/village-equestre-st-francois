CREATE TABLE depart (
    id INTEGER PRIMARY KEY,
    activite TEXT NOT NULL,
    date_souhaitee TEXT NOT NULL,
    heure_souhaitee TEXT NOT NULL,
    cree_par TEXT NOT NULL,
    cree_le TEXT NOT NULL
);

ALTER TABLE reservation ADD COLUMN depart_id INTEGER REFERENCES depart(id);
CREATE INDEX reservation_depart ON reservation(depart_id) WHERE depart_id IS NOT NULL;

CREATE TABLE depart_operation (
    id INTEGER PRIMARY KEY,
    depart_id INTEGER NOT NULL REFERENCES depart(id),
    reservation_id INTEGER NOT NULL REFERENCES reservation(id),
    cible_id INTEGER REFERENCES reservation(id),
    action TEXT NOT NULL CHECK (action IN ('regroupement', 'retrait')),
    equipe_verifiee INTEGER,
    auteur TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    cle_requete TEXT NOT NULL,
    empreinte_requete TEXT NOT NULL,
    UNIQUE (auteur, cle_requete),
    CHECK ((action = 'regroupement' AND cible_id IS NOT NULL AND cible_id <> reservation_id AND equipe_verifiee IS 1)
        OR (action = 'retrait' AND cible_id IS NULL AND equipe_verifiee IS NULL))
);

CREATE TRIGGER reservation_depart_coherent_insertion BEFORE INSERT ON reservation
WHEN NEW.depart_id IS NOT NULL AND NOT EXISTS (
    SELECT 1 FROM depart d WHERE d.id = NEW.depart_id AND d.activite = NEW.activite
        AND d.date_souhaitee = NEW.date_souhaitee AND d.heure_souhaitee = NEW.heure_souhaitee
)
BEGIN
    SELECT RAISE(ABORT, 'Le rendez-vous doit correspondre au départ choisi');
END;

CREATE TRIGGER reservation_depart_coherent_modification BEFORE UPDATE OF depart_id, activite, date_souhaitee, heure_souhaitee ON reservation
WHEN NEW.depart_id IS NOT NULL AND NOT EXISTS (
    SELECT 1 FROM depart d WHERE d.id = NEW.depart_id AND d.activite = NEW.activite
        AND d.date_souhaitee = NEW.date_souhaitee AND d.heure_souhaitee = NEW.heure_souhaitee
)
BEGIN
    SELECT RAISE(ABORT, 'Le rendez-vous doit correspondre au départ choisi');
END;

CREATE TRIGGER depart_rendez_vous_stable BEFORE UPDATE OF activite, date_souhaitee, heure_souhaitee ON depart
WHEN EXISTS (SELECT 1 FROM reservation WHERE depart_id = OLD.id)
BEGIN
    SELECT RAISE(ABORT, 'Ce départ comporte encore des demandes');
END;
