CREATE TABLE equipe_compte (
    collaborateur_id INTEGER PRIMARY KEY REFERENCES collaborateur(id),
    username TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    failures INTEGER NOT NULL DEFAULT 0 CHECK (failures >= 0),
    last_failure INTEGER NOT NULL DEFAULT 0
);
