-- ADM-D04. La préparation, la planification et l'avancement ont des effets distincts.
CREATE TABLE tache_adm (
    id INTEGER PRIMARY KEY,
    signalement_id INTEGER REFERENCES signalement(id) ON DELETE RESTRICT,
    zone_id INTEGER REFERENCES zone_plan(id) ON DELETE RESTRICT,
    collaborateur_id INTEGER REFERENCES collaborateur(id) ON DELETE RESTRICT,
    titre TEXT,
    consignes TEXT,
    echeance TEXT,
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
    preparation TEXT NOT NULL DEFAULT 'planifiee' CHECK (preparation IN ('a_completer','planifiee','archivee')),
    CHECK (signalement_id IS NULL OR zone_id IS NULL),
    CHECK (preparation <> 'planifiee' OR (titre IS NOT NULL AND length(trim(titre)) > 0
        AND consignes IS NOT NULL AND length(trim(consignes)) > 0 AND echeance IS NOT NULL)),
    CHECK (preparation = 'planifiee' OR statut = 'a_faire'),
    CHECK ((statut = 'terminee') = (terminee_le IS NOT NULL)),
    CHECK (statut <> 'bloquee' OR length(trim(coalesce(motif_blocage, ''))) > 0),
    UNIQUE (cree_par, cle_requete)
);

INSERT INTO tache_adm (id, signalement_id, zone_id, collaborateur_id, titre, consignes, echeance,
    priorite, statut, motif_blocage, compte_rendu, revision, cree_par, cree_le, modifie_le,
    terminee_le, cle_requete, empreinte_requete)
SELECT id, signalement_id, zone_id, collaborateur_id, titre, consignes, echeance,
    priorite, statut, motif_blocage, compte_rendu, revision, cree_par, cree_le, modifie_le,
    terminee_le, cle_requete, empreinte_requete FROM tache;

CREATE TABLE tache_evenement_adm (
    id INTEGER PRIMARY KEY,
    tache_id INTEGER NOT NULL REFERENCES tache_adm(id) ON DELETE RESTRICT,
    type TEXT NOT NULL CHECK (type IN ('creation', 'affectation', 'avancement', 'completer', 'planifier', 'archiver')),
    statut TEXT NOT NULL CHECK (statut IN ('a_faire', 'en_cours', 'bloquee', 'terminee')),
    collaborateur_id INTEGER REFERENCES collaborateur(id) ON DELETE RESTRICT,
    collaborateur_nom TEXT,
    auteur TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    motif_blocage TEXT,
    compte_rendu TEXT,
    commentaire TEXT
);

INSERT INTO tache_evenement_adm (id, tache_id, type, statut, collaborateur_id, collaborateur_nom,
    auteur, cree_le, motif_blocage, compte_rendu, commentaire)
SELECT id, tache_id, type, statut, collaborateur_id, collaborateur_nom,
    auteur, cree_le, motif_blocage, compte_rendu, commentaire
FROM tache_evenement;

DROP TRIGGER tache_evenement_retrait_interdit;
DROP TRIGGER tache_evenement_modification_interdite;
DROP TABLE tache_evenement;
DROP TABLE tache;
ALTER TABLE tache_adm RENAME TO tache;
ALTER TABLE tache_evenement_adm RENAME TO tache_evenement;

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

CREATE INDEX tache_preparation ON tache(preparation, id);
ALTER TABLE reservation ADD COLUMN archivee_le TEXT;
