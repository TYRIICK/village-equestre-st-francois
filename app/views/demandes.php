<?php
$canWrite = $data['peut_ecrire'] ?? false;
$week = $data['semaine'];
$selectedDay = $data['jour'];
$activityNames = $data['activites'] ?? [];
$record = $data['dossier'] ?? [];
$values = $data['valeurs'] ?? [];
$recordId = (int) ($record['id'] ?? $data['id'] ?? $values['id'] ?? 0);
$url = static fn (string $target = 'agenda', ?int $id = null, ?string $period = null): string =>
    demandesUrl($target, $id, $period ?? $week, $period === null ? $selectedDay : null, $data['retour'] ?? '');
$agendaReturn = $url();
if ($recordId > 0) {
    $agendaReturn .= '&reperer=' . $recordId . '#demande-' . $recordId;
}
$activity = static fn (array $row): string => $activityNames[$row['activite'] ?? ''] ?? 'Activité à préciser';
$adultNames = static function (array $adults): array {
    $names = [];
    foreach ($adults as $index => $adult) {
        if (is_int($index) && is_array($adult) && is_string($adult['ref'] ?? null)) {
            $name = is_string($adult['nom'] ?? null) ? trim($adult['nom']) : '';
            $names[$adult['ref']] = 'Adulte ' . ($index + 1) . ' · ' . ($name === '' ? 'Nom à renseigner' : $name);
        }
    }
    return $names;
};
$staffLabel = static fn (array $entry): string => match ($entry['activite'] ?? null) {
    'balad' => 'Moniteur de la balade',
    default => 'Référent du dossier',
};
$dateLabel = static function (?string $value): string {
    if (!$value) {
        return 'Date à préciser';
    }
    return implode('/', array_reverse(explode('-', $value)));
};
$quantity = static fn (mixed $number, string $unit): string => str_replace('.', ',', (string) $number) . ' ' . $unit;
$riderFields = [
    'nom' => ['Nom du cavalier', '', 'Nom à renseigner'],
    'age' => ['Âge', 'ans', 'Âge à renseigner'],
    'poids' => ['Poids', 'kg', 'Poids à renseigner'],
    'taille' => ['Taille', 'cm', 'Taille à renseigner'],
    'niveau' => ['Niveau déclaré', '', 'Niveau à préciser'],
];
$title = match ($page) {
    'agenda' => 'Agenda des demandes',
    'jour' => 'Préparation du jour',
    'nouvelle' => 'Saisir une demande',
    'dictee' => 'Dictée de l’administration',
    'modifier' => 'Modifier la demande n° ' . $recordId,
    'fiche' => 'Demande n° ' . $recordId,
    default => 'Demandes',
};
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?> · Le Haras de Saint-François</title>
  <link rel="icon" href="/assets/marque.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <link rel="stylesheet" href="/styles.css">
  <link rel="stylesheet" href="/assets/coordination.css">
  <link rel="stylesheet" href="/assets/demandes.css">
  <script src="/js/demandes-formulaire.js"></script>
  <?php if (in_array($page, ['modifier','fiche'], true)): ?><script defer src="/js/reprise-locale.js"></script><?php endif; ?>
</head>
<body class="coordination demandes">
  <a class="skip" href="#contenu">Aller au contenu</a>
  <?php require __DIR__ . '/admin-header.php'; ?>
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main id="contenu" class="wrap coordination-main">
    <div class="demandes-heading">
      <h1><?= escape($title) ?></h1>
      <?php if (in_array($page, ['agenda', 'jour'], true) && $canWrite): ?>
        <a class="btn outline" href="<?= escape($url('dictee')) ?>">Préparer par dictée</a>
        <a class="btn solid" href="<?= escape($url('nouvelle')) ?>"><?= $page === 'jour' ? 'Saisir pour cette journée' : 'Saisir une demande' ?></a>
      <?php elseif (!in_array($page, ['agenda', 'jour'], true)): ?>
        <?php if (!empty($data['retour'])): ?><a class="btn outline" href="<?= escape($data['retour']) ?>"><?= parse_url($data['retour'], PHP_URL_PATH) === '/admin' ? 'Revenir au tableau de bord' : 'Revenir à Aujourd’hui' ?></a><?php endif; ?>
        <a class="btn outline" href="<?= escape($agendaReturn) ?>"><?= $selectedDay === null ? 'Retour à la semaine' : 'Retour à la journée' ?></a>
      <?php endif; ?>
    </div>
    <?php if ($notice !== ''): ?><p class="notice green" role="status"><?= escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice error-msg" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($page === 'agenda' || $page === 'jour'):
        $returnId = filter_var($_GET['reperer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($returnId && !in_array($returnId, array_column($data['evenements'], 'id'))
            && !in_array($returnId, array_column($data['sans_horaire'] ?? [], 'id'))): ?>
          <p class="notice" id="demande-<?= $returnId ?>" tabindex="-1">La demande n° <?= $returnId ?> ne figure plus dans cette vue de l’agenda.</p>
        <?php endif; ?>
      <?php require __DIR__ . ($page === 'agenda' ? '/demandes-agenda.php' : '/demandes-jour.php'); ?>
      <?php if (!empty($data['archives'])): ?><details class="paper-panel coordination-panel"><summary>Demandes archivées (<?= count($data['archives']) ?>)</summary><ul>
        <?php foreach ($data['archives'] as $entry): ?><li><a href="<?= escape($url('fiche', (int) $entry['id'])) ?>">Demande n° <?= (int) $entry['id'] ?><?= escape($entry['nom'] ? ' · ' . $entry['nom'] : '') ?></a></li><?php endforeach; ?>
      </ul></details><?php endif; ?>
    <?php elseif ($page === 'fiche'): ?>
      <?php if ($canWrite): ?><a class="btn outline" href="<?= escape($url('dictee') . '&depuis=' . $recordId) ?>">Dicter une nouvelle demande</a><?php endif; ?>
      <?php if ($canWrite && empty($record['archivee_le']) && !empty($record['capture_progressive']) && $record['statut'] === 'demande'): ?>
        <a class="btn solid" href="<?= escape($url('dictee') . '&dossier=' . $recordId) ?>">Compléter cette demande par dictée</a>
      <?php endif; ?>
      <?php require __DIR__ . '/demandes-fiche.php'; ?>
      <?php if (empty($record['archivee_le'])) require __DIR__ . '/demandes-depart.php'; ?>
      <?php if ($canWrite && empty($record['archivee_le'])): ?>
        <form method="post" data-reprise-locale action="<?= escape($url('fiche', $recordId)) ?>">
          <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
          <input type="hidden" name="revision" value="<?= (int) $record['revision'] ?>">
          <button class="btn outline" name="action" value="archiver">Archiver la demande</button>
        </form>
      <?php endif; ?>
    <?php elseif ($page === 'dictee' && isset($data['dictee'])): ?>
      <?php require __DIR__ . '/dictee.php'; ?>
    <?php elseif (in_array($page, ['modifier', 'nouvelle'], true)): ?>
      <?php require __DIR__ . '/demandes-formulaire.php'; ?>
    <?php endif; ?>
  </main>
</body>
</html>
