CREATE TABLE collaborateur (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    fonction TEXT,
    responsabilites TEXT,
    cree_par TEXT,
    cree_le TEXT NOT NULL,
    cle_requete TEXT NOT NULL UNIQUE,
    empreinte_requete TEXT NOT NULL
);

CREATE TABLE equipement (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    emplacement TEXT,
    cree_par TEXT,
    cree_le TEXT NOT NULL,
    cle_requete TEXT NOT NULL UNIQUE,
    empreinte_requete TEXT NOT NULL
);

CREATE TABLE signalement (
    id INTEGER PRIMARY KEY,
    equide_id INTEGER REFERENCES equide(id) ON DELETE RESTRICT,
    equipement_id INTEGER REFERENCES equipement(id) ON DELETE RESTRICT,
    details TEXT NOT NULL CHECK (length(trim(details)) > 0),
    auteur TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    cle_requete TEXT NOT NULL,
    empreinte_requete TEXT NOT NULL,
    CHECK ((equide_id IS NOT NULL) <> (equipement_id IS NOT NULL)),
    UNIQUE (auteur, cle_requete)
);

CREATE INDEX signalement_equide ON signalement(equide_id);
CREATE INDEX signalement_equipement ON signalement(equipement_id);

CREATE TABLE tache (
    id INTEGER PRIMARY KEY,
    signalement_id INTEGER NOT NULL REFERENCES signalement(id) ON DELETE RESTRICT,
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
    CHECK ((statut = 'terminee') = (terminee_le IS NOT NULL)),
    CHECK (statut <> 'bloquee' OR length(trim(coalesce(motif_blocage, ''))) > 0),
    UNIQUE (cree_par, cle_requete)
);

CREATE INDEX tache_signalement ON tache(signalement_id);
CREATE INDEX tache_collaborateur_echeance ON tache(collaborateur_id, echeance);
CREATE INDEX tache_echeance ON tache(echeance);

CREATE TABLE tache_evenement (
    id INTEGER PRIMARY KEY,
    tache_id INTEGER NOT NULL REFERENCES tache(id) ON DELETE RESTRICT,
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
