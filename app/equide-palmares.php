<?php
declare(strict_types=1);

function equideAjouterResultat(PDO $db, int $id, int $revision, string $acteur, string $cle, array $champs): int
{
    $evenement = coordinationText($champs, 'evenement', 'Événement', 240);
    $resultat = coordinationText($champs, 'resultat', 'Résultat', 600);
    $date = ($champs['date_evenement'] ?? '') === '' ? null : coordinationDate($champs['date_evenement']);
    if ($evenement === '' && $resultat === '' && $date === null) {
        throw new InvalidArgumentException('Renseignez un événement, une date ou un résultat.');
    }
    return ficheOperation($db, 'equide', 'Ajout au palmarès', $acteur, $cle, [$id, $revision, $evenement, $date, $resultat],
        function () use ($db, $id, $revision, $evenement, $date, $resultat): int {
            ficheCourante($db, 'equide', $id, $revision);
            coordinationQuery($db, 'INSERT INTO equide_palmares (equide_id, evenement, date_evenement, resultat) VALUES (?, ?, ?, ?)',
                [$id, $evenement === '' ? null : $evenement, $date, $resultat === '' ? null : $resultat]);
            coordinationQuery($db, 'UPDATE equide SET revision = revision + 1 WHERE id = ?', [$id]);
            return $id;
        });
}
