(() => {
  const menu = document.querySelector('[data-admin-menu]');
  if (!menu) return;

  const demoBrand = document.querySelector('body[data-demo-scope] .mast .brand');
  if (demoBrand) {
    demoBrand.href = '/admin';
    demoBrand.setAttribute('aria-label', 'Le Haras, tableau de bord');
  }

  const wide = window.matchMedia('(min-width: 721px)');
  const syncLayout = () => {
    const restoreFocus = !wide.matches && menu.contains(document.activeElement);
    menu.toggleAttribute('data-expanded-layout', wide.matches);
    menu.open = wide.matches;
    if (restoreFocus) menu.querySelector('summary').focus();
  };

  syncLayout();
  wide.addEventListener('change', syncLayout);
})();
