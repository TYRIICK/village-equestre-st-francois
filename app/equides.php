<?php
declare(strict_types=1);

function listEquides(PDO $db): array
{
    return $db->query('SELECT id, nom, type_equide, reference_identification FROM equide ORDER BY nom, id')
        ->fetchAll(PDO::FETCH_ASSOC);
}

function findEquide(PDO $db, int $id): ?array
{
    $select = $db->prepare('SELECT id, nom, type_equide, reference_identification FROM equide WHERE id = ?');
    $select->execute([$id]);
    $equide = $select->fetch(PDO::FETCH_ASSOC);
    return $equide === false ? null : $equide;
}

function createEquide(PDO $db, array $values): int
{
    $insert = $db->prepare('INSERT INTO equide (nom, type_equide, reference_identification) VALUES (?, ?, ?)');
    $insert->execute([$values['nom'], $values['type_equide'], $values['reference_identification']]);
    return (int) $db->lastInsertId();
}

function updateEquide(PDO $db, int $id, array $values): void
{
    $update = $db->prepare('UPDATE equide SET nom = ?, type_equide = ?, reference_identification = ? WHERE id = ?');
    $update->execute([$values['nom'], $values['type_equide'], $values['reference_identification'], $id]);
}

function validateEquide(array $input): array
{
    $limits = ['nom' => 120, 'type_equide' => 80, 'reference_identification' => 120];
    $values = ['nom' => '', 'type_equide' => null, 'reference_identification' => null];
    $errors = [];

    foreach ($limits as $field => $limit) {
        $raw = $input[$field] ?? '';
        if (!is_string($raw) || preg_match('/\A[^\p{Cc}\p{Zl}\p{Zp}]*\z/u', $raw) !== 1) {
            $errors[$field] = 'Saisissez un texte sur une seule ligne.';
            continue;
        }

        $value = preg_replace('/\A\p{Z}+|\p{Z}+\z/u', '', $raw);
        if ($value === '') {
            if ($field === 'nom') {
                $errors[$field] = 'Indiquez le nom de la monture.';
            }
            continue;
        }
        if (preg_match('/\A.{1,' . $limit . '}\z/us', $value) !== 1) {
            $errors[$field] = "Saisissez au plus $limit caractères.";
        }
        $values[$field] = $value;
    }

    return [$values, $errors];
}
