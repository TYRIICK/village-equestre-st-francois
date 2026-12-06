CREATE TABLE zone_plan (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    contour TEXT CHECK (contour IS NULL OR CASE WHEN json_valid(contour) THEN json_type(contour) = 'array' ELSE 0 END),
    revision INTEGER NOT NULL DEFAULT 1 CHECK (revision >= 1),
    cle_requete TEXT UNIQUE,
    empreinte_requete TEXT,
    CHECK ((cle_requete IS NULL) = (empreinte_requete IS NULL))
);

INSERT INTO zone_plan (nom) VALUES
    ('Grande carrière'),
    ('Petite carrière'),
    ('Rond de longe'),
    ('Grande serre'),
    ('Sellerie'),
    ('Box de soins'),
    ('Silo'),
    ('Billetterie'),
    ('Buvette / Bar Saloon'),
    ('Boutique'),
    ('Paddocks de visite (six premiers)'),
    ('Paddocks de visite (trois derniers)'),
    ('Prés et paddocks d’hébergement');

CREATE TABLE zone_plan_equide (
    zone_id INTEGER NOT NULL REFERENCES zone_plan(id) ON DELETE RESTRICT,
    equide_id INTEGER NOT NULL REFERENCES equide(id) ON DELETE RESTRICT,
    PRIMARY KEY (zone_id, equide_id)
);

CREATE TABLE zone_plan_equipement (
    zone_id INTEGER NOT NULL REFERENCES zone_plan(id) ON DELETE RESTRICT,
    equipement_id INTEGER NOT NULL REFERENCES equipement(id) ON DELETE RESTRICT,
    PRIMARY KEY (zone_id, equipement_id)
);

CREATE INDEX zone_plan_equide_ressource ON zone_plan_equide(equide_id);
CREATE INDEX zone_plan_equipement_ressource ON zone_plan_equipement(equipement_id);

-- Garder les anciennes clés et l’historique sous contrainte pendant la reconstruction.
CREATE TABLE tache_plan (
    id INTEGER PRIMARY KEY,
    signalement_id INTEGER REFERENCES signalement(id) ON DELETE RESTRICT,
    zone_id INTEGER REFERENCES zone_plan(id) ON DELETE RESTRICT,
    collaborateur_id INTEGER REFERENCES collaborateur(id) ON DELETE RESTRICT,
    titre TEXT NOT NULL CHECK (length(trim(titre)) > 0),
    consignes TEXT NOT NULL CHECK (length(trim(consignes)) > 0),
    echeance TEXT NOT NULL,
    priorite TEXT,
    statut TEXT NOT NULL CHECK (statut IN ('a_faire', 'en_cours', 'bloquee', 'terminee')),
    motif_blocage TEXT,
    compte_rendu TEXT,
    revision INTEGER NOT NULL CHECK (revision >= 1),
    cree_par TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    modifie_le TEXT NOT NULL,
    terminee_le TEXT,
    cle_requete TEXT NOT NULL,
    empreinte_requete TEXT NOT NULL,
    CHECK ((signalement_id IS NOT NULL) <> (zone_id IS NOT NULL)),
    CHECK ((statut = 'terminee') = (terminee_le IS NOT NULL)),
    CHECK (statut <> 'bloquee' OR length(trim(coalesce(motif_blocage, ''))) > 0),
    UNIQUE (cree_par, cle_requete)
);

INSERT INTO tache_plan (id, signalement_id, collaborateur_id, titre, consignes, echeance,
    priorite, statut, motif_blocage, compte_rendu, revision, cree_par, cree_le, modifie_le, terminee_le,
    cle_requete, empreinte_requete)
SELECT id, signalement_id, collaborateur_id, titre, consignes, echeance,
    priorite, statut, motif_blocage, compte_rendu, revision, cree_par, cree_le, modifie_le, terminee_le,
    cle_requete, empreinte_requete
FROM tache;

CREATE TABLE tache_evenement_plan (
    id INTEGER PRIMARY KEY,
    tache_id INTEGER NOT NULL REFERENCES tache_plan(id) ON DELETE RESTRICT,
    type TEXT NOT NULL CHECK (type IN ('creation', 'affectation', 'avancement')),
    statut TEXT NOT NULL CHECK (statut IN ('a_faire', 'en_cours', 'bloquee', 'terminee')),
    collaborateur_id INTEGER REFERENCES collaborateur(id) ON DELETE RESTRICT,
    collaborateur_nom TEXT,
    auteur TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    motif_blocage TEXT,
    compte_rendu TEXT,
    commentaire TEXT
);

INSERT INTO tache_evenement_plan (id, tache_id, type, statut, collaborateur_id, collaborateur_nom,
    auteur, cree_le, motif_blocage, compte_rendu, commentaire)
SELECT id, tache_id, type, statut, collaborateur_id, collaborateur_nom,
    auteur, cree_le, motif_blocage, compte_rendu, commentaire
FROM tache_evenement;

DROP TRIGGER tache_evenement_retrait_interdit;
DROP TRIGGER tache_evenement_modification_interdite;
DROP TABLE tache_evenement;
DROP TABLE tache;
ALTER TABLE tache_plan RENAME TO tache;
ALTER TABLE tache_evenement_plan RENAME TO tache_evenement;

CREATE INDEX tache_signalement ON tache(signalement_id);
CREATE INDEX tache_zone ON tache(zone_id);
CREATE INDEX tache_collaborateur_echeance ON tache(collaborateur_id, echeance);
CREATE INDEX tache_echeance ON tache(echeance);
CREATE INDEX tache_evenement_tache ON tache_evenement(tache_id, id);

CREATE TRIGGER tache_evenement_retrait_interdit
BEFORE DELETE ON tache_evenement
BEGIN
    SELECT RAISE(ABORT, 'Historique des tâches non supprimable');
END;

CREATE TRIGGER tache_evenement_modification_interdite
BEFORE UPDATE ON tache_evenement
BEGIN
    SELECT RAISE(ABORT, 'Historique des tâches non modifiable');
END;
