<nav class="wrap actions" aria-label="Session administrateur">
  <a class="btn outline" href="/admin">Tableau de bord</a>
  <a class="btn outline" href="/admin/coordination/aujourd-hui">Aujourd’hui</a>
  <a class="btn outline" href="/admin/vue-haras">Vue du haras</a>
  <a class="btn outline" href="/admin/montures">Montures</a>
  <form action="/admin/deconnexion" method="post">
    <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
    <button class="btn outline" type="submit">Se déconnecter</button>
  </form>
</nav>
