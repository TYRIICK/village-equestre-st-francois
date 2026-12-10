-- Même ordre que la file historique : date inconnue en fin, puis lien de fiche textuel.
CREATE INDEX reservation_file_ordre ON reservation(coalesce(date_souhaitee, '9999'), CAST(id AS TEXT))
    WHERE archivee_le IS NULL AND statut = 'demande';

-- Bornes UTC des dossiers reçus dans la période, hors archives.
CREATE INDEX reservation_active_creation ON reservation(cree_le, id) WHERE archivee_le IS NULL;
