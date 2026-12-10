-- Les déclarations sont attachées à la demande. Le répertoire des contacts reste indépendant.
ALTER TABLE reservation ADD COLUMN capture_progressive INTEGER NOT NULL DEFAULT 0 CHECK (capture_progressive IN (0, 1));
ALTER TABLE reservation ADD COLUMN contact_nom_declare TEXT;
ALTER TABLE reservation ADD COLUMN telephone_declare TEXT;
ALTER TABLE reservation ADD COLUMN courriel_declare TEXT;
ALTER TABLE reservation ADD COLUMN effectif_declare INTEGER CHECK (effectif_declare > 0);
ALTER TABLE reservation ADD COLUMN mentions_declarees TEXT NOT NULL DEFAULT '{}' CHECK (json_type(mentions_declarees) = 'object');
ALTER TABLE reservation_ecriture ADD COLUMN commande_capture TEXT CHECK (commande_capture IN ('created', 'updated'));
ALTER TABLE reservation_ecriture ADD COLUMN empreinte_instruction TEXT CHECK (length(empreinte_instruction) = 64);
