ALTER TABLE equipe_compte ADD COLUMN saisie_demandes INTEGER NOT NULL DEFAULT 0
    CHECK (saisie_demandes IN (0, 1));

CREATE TABLE contact (
    id INTEGER PRIMARY KEY
);

-- Chaque dossier garde la version effectivement renseignée pendant son appel.
CREATE TABLE contact_version (
    id INTEGER PRIMARY KEY,
    contact_id INTEGER NOT NULL REFERENCES contact(id),
    nom TEXT,
    telephone TEXT,
    courriel TEXT,
    CHECK (nom IS NOT NULL OR telephone IS NOT NULL OR courriel IS NOT NULL)
);
CREATE INDEX contact_version_personne ON contact_version(contact_id, id);

CREATE TABLE reservation (
    id INTEGER PRIMARY KEY,
    contact_version_id INTEGER REFERENCES contact_version(id),
    canal TEXT NOT NULL,
    activite TEXT,
    date_souhaitee TEXT,
    heure_souhaitee TEXT,
    heure_arrivee TEXT,
    moniteur_id INTEGER REFERENCES collaborateur(id),
    statut TEXT NOT NULL DEFAULT 'demande' CHECK (statut = 'demande'),
    revision INTEGER NOT NULL DEFAULT 1 CHECK (revision >= 1),
    cree_par TEXT NOT NULL,
    cree_le TEXT NOT NULL,
    modifie_par TEXT NOT NULL,
    modifie_le TEXT NOT NULL,
    CHECK (date_souhaitee IS NOT NULL OR (heure_souhaitee IS NULL AND heure_arrivee IS NULL))
);
CREATE INDEX reservation_semaine ON reservation(date_souhaitee, heure_souhaitee, id);
CREATE INDEX reservation_moniteur ON reservation(moniteur_id, date_souhaitee);

CREATE TABLE participation (
    id INTEGER PRIMARY KEY,
    reservation_id INTEGER NOT NULL REFERENCES reservation(id),
    role TEXT NOT NULL,
    ordre_bloc INTEGER NOT NULL,
    nom TEXT,
    age_ans INTEGER CHECK (age_ans >= 0),
    poids_g INTEGER CHECK (poids_g > 0),
    taille_milli_cm INTEGER CHECK (taille_milli_cm > 0),
    niveau TEXT
);
CREATE INDEX participation_dossier ON participation(reservation_id, ordre_bloc, id);

-- Le reçu et les changements correspondants sont validés dans la même transaction.
CREATE TABLE reservation_ecriture (
    auteur TEXT NOT NULL,
    cle_requete TEXT NOT NULL,
    empreinte_requete TEXT NOT NULL,
    reservation_id INTEGER NOT NULL REFERENCES reservation(id),
    revision INTEGER NOT NULL,
    cree_le TEXT NOT NULL,
    PRIMARY KEY (auteur, cle_requete),
    UNIQUE (reservation_id, revision)
);
