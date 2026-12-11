(() => {
    'use strict';

    const header = document.querySelector('.carnet-navigation');
    if (!header) return;

    const menu = header.querySelector('.carnet-menu');
    const trigger = menu.querySelector('summary');
    const nav = menu.querySelector('nav');
    const compact = matchMedia('(max-width: 48rem)');

    function syncLayout() {
        const active = document.activeElement;
        menu.dataset.layout = compact.matches ? 'panel' : 'bar';
        menu.open = !compact.matches;
        if (compact.matches && nav.contains(active)) trigger.focus({ preventScroll: true });
        if (!compact.matches && active === trigger) {
            (nav.querySelector('[aria-current]') ?? nav.querySelector('a')).focus({ preventScroll: true });
        }
    }

    function closeMenu() {
        if (compact.matches) menu.open = false;
    }

    syncLayout();
    compact.addEventListener('change', syncLayout);

    const heightControl = document.querySelector('[data-plan-height]');
    if (heightControl) {
        const figure = heightControl.closest('[data-visite-cadre]');
        heightControl.hidden = false;
        heightControl.addEventListener('click', () => {
            const reduced = figure.toggleAttribute('data-plan-compact');
            heightControl.setAttribute('aria-pressed', String(reduced));
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !compact.matches || !menu.open) return;
        closeMenu();
        trigger.focus({ preventScroll: true });
    });
    document.addEventListener('pointerdown', (event) => {
        if (!compact.matches || !menu.open) return;
        const hit = event.pointerType === 'touch'
            ? document.elementFromPoint(event.clientX, event.clientY) : event.target;
        if (!menu.contains(hit)) closeMenu();
    });
    menu.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !menu.contains(event.relatedTarget)) closeMenu();
    });
    nav.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        closeMenu();
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) syncLayout();
    });
})();
