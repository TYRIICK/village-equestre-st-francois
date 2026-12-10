-- La référence d'un adulte est propre au dossier et ne dépend jamais de son nom.
ALTER TABLE participation ADD COLUMN adulte_ref TEXT;
ALTER TABLE participation ADD COLUMN meneur_id INTEGER REFERENCES participation(id);
CREATE UNIQUE INDEX participation_adulte_ref ON participation(reservation_id, adulte_ref)
    WHERE adulte_ref IS NOT NULL;
CREATE UNIQUE INDEX participation_meneur_unique ON participation(meneur_id)
    WHERE meneur_id IS NOT NULL;

CREATE TRIGGER participation_meneur_insertion BEFORE INSERT ON participation
WHEN NEW.meneur_id IS NOT NULL AND (
    NEW.role <> 'cavalier' OR NOT EXISTS (
        SELECT 1 FROM participation m
        WHERE m.id = NEW.meneur_id AND m.reservation_id = NEW.reservation_id AND m.role = 'adulte_accompagnateur'
    )
)
BEGIN
    SELECT RAISE(ABORT, 'Le meneur doit être un adulte du même dossier');
END;

CREATE TRIGGER participation_meneur_modification BEFORE UPDATE OF meneur_id ON participation
WHEN NEW.meneur_id IS NOT NULL AND (
    NEW.role <> 'cavalier' OR NOT EXISTS (
        SELECT 1 FROM participation m
        WHERE m.id = NEW.meneur_id AND m.reservation_id = NEW.reservation_id AND m.role = 'adulte_accompagnateur'
    )
)
BEGIN
    SELECT RAISE(ABORT, 'Le meneur doit être un adulte du même dossier');
END;

CREATE TRIGGER participation_identite_stable BEFORE UPDATE OF reservation_id, role, adulte_ref ON participation
WHEN NEW.reservation_id IS NOT OLD.reservation_id OR NEW.role IS NOT OLD.role OR NEW.adulte_ref IS NOT OLD.adulte_ref
BEGIN
    SELECT RAISE(ABORT, 'L’identité et le rôle de cette participation sont attachés à son dossier');
END;
