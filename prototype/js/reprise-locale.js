// Les formulaires restent utilisables en navigation HTML lorsque JavaScript est désactivé.
document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (!form.matches('form[data-reprise-locale]') || event.defaultPrevented) return;
  event.preventDefault();
  if (form.getAttribute('aria-busy') === 'true') return;
  const fields = new FormData(form, event.submitter);
  const notice = document.createElement('p');
  notice.className = 'notice';
  notice.setAttribute('role', 'status');
  notice.textContent = 'Enregistrement en cours…';
  form.querySelector('[data-etat-envoi]')?.remove();
  notice.dataset.etatEnvoi = '1';
  form.prepend(notice);
  form.setAttribute('aria-busy', 'true');
  const controls = Array.from(form.elements).filter(node => !node.disabled);
  controls.forEach(node => { node.disabled = true; });
  try {
    const response = await fetch(form.getAttribute('action'), {method: 'POST', body: fields, signal: AbortSignal.timeout(30000)});
    const path = new URL(response.url);
    if (path.pathname === '/admin/connexion') throw new Error('La session a expiré. Gardez cette page ouverte et reconnectez-vous dans un autre onglet.');
    if (!response.ok && ![409, 422].includes(response.status)) throw new Error('Résultat à vérifier. Votre saisie est conservée pour la reprise.');
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const main = page.querySelector('main#contenu');
    if (!main) throw new Error('Réponse incomplète. Votre saisie est conservée.');
    document.querySelector('main#contenu').replaceWith(main);
    document.title = page.title;
    if (location.href !== response.url) history.pushState({repriseLocale: true}, '', response.url);
    pageAffichee = location.pathname + location.search;
    const focus = main.querySelector('[role=alert], [role=status]') || main.querySelector('h1');
    if (focus) { focus.tabIndex = -1; focus.focus(); }
  } catch (error) {
    controls.forEach(node => { node.disabled = false; });
    form.removeAttribute('aria-busy');
    notice.setAttribute('role', 'alert');
    notice.textContent = error.name === 'TimeoutError' || error instanceof TypeError ?
      'Le serveur n’a pas confirmé le résultat. Votre saisie est conservée. Vérifiez la fiche avant de réessayer.' : error.message;
  }
});
let pageAffichee = location.pathname + location.search;
window.addEventListener('popstate', () => {
  if (location.pathname + location.search !== pageAffichee) location.reload();
});
