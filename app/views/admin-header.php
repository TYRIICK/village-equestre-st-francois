<?php
$headerRole = $_SESSION['role'] ?? null;
$headerAdmin = $headerRole === LOCAL_ROLE;
$headerTeam = $headerRole === TEAM_ROLE;
$headerHome = $headerAdmin ? '/admin' : ($headerTeam ? '/admin/coordination/mon-travail' : '/');
$headerVoice = $headerAdmin || ($headerTeam && !empty(($user ?? $GLOBALS['user'] ?? [])['saisie_demandes']));
?>
<header class="mast admin-mast">
  <div class="wrap mast-inner">
    <a class="brand" href="<?= escape($headerHome) ?>">
      <img class="brand-mark" src="/assets/marque.svg" alt="">
      <span><b>Le Haras</b><small>SAINT-FRANÇOIS</small></span>
    </a>
    <div class="admin-session">
      <?php if ($headerAdmin || $headerTeam): ?>
        <span class="admin-session-name"><?= escape($title ?? 'Administration') ?></span>
      <?php endif; ?>
      <?php if ($headerVoice): ?>
        <a class="btn solid admin-voice" data-adm-dictee href="/admin/dictee"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10v1a7 7 0 0 0 14 0v-1M12 18v4m-4 0h8"/></svg><span>Dicter</span></a>
      <?php endif; ?>
    </div>
  </div>
</header>
