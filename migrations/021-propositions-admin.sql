-- Un document technique est attaché au projet et au compte qui prépare les actions.
-- Chaque résultat est relu et inscrit dans la même transaction que sa fiche canonique.
CREATE TABLE dictee_proposition (
    id TEXT PRIMARY KEY CHECK(length(id) = 32),
    projet TEXT NOT NULL,
    auteur TEXT NOT NULL,
    perimetre TEXT NOT NULL,
    profil TEXT NOT NULL,
    revision INTEGER NOT NULL CHECK(revision > 0),
    reference TEXT NOT NULL,
    expire INTEGER NOT NULL,
    actions TEXT NOT NULL CHECK(json_type(actions) = 'array')
);
CREATE INDEX dictee_proposition_expiration ON dictee_proposition(expire);
