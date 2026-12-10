<?php
declare(strict_types=1);

require_once __DIR__ . '/fiches-progressives.php';

function listEquides(PDO $db, bool $archives = false): array
{
    $filter = $archives ? 'IS NOT NULL' : 'IS NULL';
    return $db->query("SELECT id, coalesce(nom, 'Monture n° ' || id) AS nom, type_equide,
        reference_identification, archive_le, a_completer FROM equide WHERE archive_le $filter ORDER BY nom, id")->fetchAll();
}

function findEquide(PDO $db, int $id): ?array
{
    return coordinationQuery($db, 'SELECT * FROM equide WHERE id = ?', [$id])->fetch() ?: null;
}

function equidePieceJointe(array $file, mixed $category): array
{
    if (!in_array($category, ['photo','passeport','document'], true)) {
        throw new InvalidArgumentException('Choisissez le type de pièce.');
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Le fichier n’a pas été reçu. Sélectionnez-le à nouveau et vérifiez sa taille.');
    }
    if (filesize($file['tmp_name']) > 4 * 1024 * 1024) {
        throw new InvalidArgumentException('Le fichier dépasse la limite de 4 Mio.');
    }
    $bytes = file_get_contents($file['tmp_name']);
    if (!$bytes) {
        throw new InvalidArgumentException('Le fichier est vide ou illisible.');
    }
    if ($category === 'photo') {
        $size = @getimagesizefromstring($bytes);
        $mime = $size['mime'] ?? '';
        if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)
            || $size[0] * $size[1] > 40000000) {
            throw new InvalidArgumentException('Choisissez une image JPEG, PNG ou WebP de moins de 40 mégapixels.');
        }
    } else {
        $mime = 'application/pdf';
        if (!str_starts_with($bytes, '%PDF-') || !str_contains(substr($bytes, -1024), '%%EOF')) {
            throw new InvalidArgumentException('Choisissez un document PDF complet.');
        }
    }
    $name = basename(str_replace(chr(92), '/', (string) $file['name']));
    if (!preg_match('/\A[^\p{Cc}]{1,200}\z/u', $name)) {
        throw new InvalidArgumentException('Renommez le fichier, puis réessayez.');
    }
    return ['categorie' => $category, 'nom' => $name, 'mime' => $mime, 'contenu' => $bytes];
}

function ajouterPieceEquide(PDO $db, int $id, int $revision, string $actor, string $key, array $piece): int
{
    return ficheOperation($db, 'equide', 'Ajout de pièce', $actor, $key,
        [$id, $revision, $piece['categorie'], $piece['nom'], hash('sha256', $piece['contenu'])],
        function () use ($db, $id, $revision, $piece) {
            ficheCourante($db, 'equide', $id, $revision);
            $stmt = $db->prepare('INSERT INTO equide_piece (equide_id, categorie, nom_fichier, mime, contenu, ajoute_le)
                VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bindValue(1, $id, PDO::PARAM_INT);
            $stmt->bindValue(2, $piece['categorie']);
            $stmt->bindValue(3, $piece['nom']);
            $stmt->bindValue(4, $piece['mime']);
            $stmt->bindValue(5, $piece['contenu'], PDO::PARAM_LOB);
            $stmt->bindValue(6, coordinationTimestamp());
            $stmt->execute();
            coordinationQuery($db, 'UPDATE equide SET revision = revision + 1 WHERE id = ?', [$id]);
            return $id;
        });
}

function servirPieceEquide(PDO $db, int $id, string $method): void
{
    $piece = coordinationQuery($db, 'SELECT mime, categorie, nom_fichier, contenu FROM equide_piece WHERE equide_id = ? AND id = ?',
        [$id, filter_var($_GET['piece'], FILTER_VALIDATE_INT) ?: 0])->fetch();
    if (!$piece) {
        abortRequest(404, 'Pièce introuvable.');
    }
    header('Content-Type: ' . $piece['mime']);
    header("Content-Security-Policy: sandbox; default-src 'none'");
    header('Content-Length: ' . strlen($piece['contenu']));
    $mode = $piece['categorie'] === 'photo' ? 'inline' : 'attachment';
    header("Content-Disposition: $mode; filename*=UTF-8''" . rawurlencode($piece['nom_fichier']));
    if ($method !== 'HEAD') {
        echo $piece['contenu'];
    }
}
