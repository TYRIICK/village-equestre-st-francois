'use strict';

(() => {
  const status = document.querySelector('.adm-filter-feedback');
  if (!status || !window.fetch) return;
  let pending;

  async function display(url, push, focusUrl) {
    pending?.abort();
    const request = new AbortController();
    pending = request;
    const timer = setTimeout(() => request.abort('timeout'), 15000);
    const current = document.querySelector('main.dashboard');
    status.textContent = 'Chargement du tableau de bord…';
    current.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, {signal: request.signal, cache: 'no-store'});
      if (response.redirected) {
        window.location.assign(response.url);
        return;
      }
      if (!response.ok && response.status !== 422) throw new Error();
      const html = new DOMParser().parseFromString(await response.text(), 'text/html');
      const replacement = html.querySelector('main.dashboard');
      if (!replacement) throw new Error();
      if (request !== pending) return;
      current.replaceWith(replacement);
      if (push) history.pushState(null, '', url);
      const section = url.hash && document.getElementById(url.hash.slice(1));
      const link = focusUrl && Array.from(replacement.querySelectorAll('a[href]')).find(el => el.href === focusUrl);
      const target = section || link || replacement.querySelector('h2');
      if (target && !target.matches('a,button,input,[tabindex]')) target.setAttribute('tabindex', '-1');
      target?.focus({preventScroll: true});
      if (section) section.scrollIntoView({block: 'start', behavior: 'instant'});
      status.textContent = response.ok ? 'Tableau de bord actualisé.' : 'Vérifiez les dates de la période.';
    } catch (error) {
      if (request !== pending) return;
      const retry = document.createElement('a');
      retry.href = url.href;
      retry.textContent = 'Reprendre le chargement';
      status.replaceChildren('Le tableau de bord n’a pas pu être actualisé. ', retry);
    } finally {
      clearTimeout(timer);
      if (request === pending) {
        current.removeAttribute('aria-busy');
        pending = null;
      }
    }
  }
  document.addEventListener('click', event => {
    const link = event.target.closest('main.dashboard a[href]');
    if (!link || link.origin !== location.origin || link.pathname !== '/admin' || event.defaultPrevented
      || event.button !== 0 || event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) return;
    event.preventDefault();
    display(new URL(link.href), true, link.href);
  });
  document.addEventListener('submit', event => {
    if (!event.target.matches('.dash-custom form')) return;
    event.preventDefault();
    const url = new URL('/admin', location.origin);
    url.search = new URLSearchParams(new FormData(event.target));
    display(url, true);
  });
  window.addEventListener('popstate', () => display(new URL(location.href), false));
})();
