<div class="client-wrap events-page events-index">
  <header class="intro-centree events-heading">
    <h1>Événements <em>au Haras.</em></h1>
    <p>Les rendez-vous à Saint-François · Guadeloupe.</p>
  </header>
  <?php if ($programme === null): ?>
    <p class="events-empty">Les prochains rendez-vous seront annoncés ici.</p>
  <?php else:
    $archived = clientNoelArchive($programme);
    require __DIR__ . '/encart-noel.php';
  endif; ?>
</div>
