(() => {
    'use strict';

    for (const explorer of document.querySelectorAll('[data-carnet-explorer]')) {
        const choices = [...explorer.querySelectorAll('a[data-carnet-choice]')];
        const title = explorer.querySelector('[data-carnet-title]');
        const description = explorer.querySelector('[data-carnet-description]');
        const meta = explorer.querySelector('[data-carnet-meta]');
        const destination = explorer.querySelector('[data-carnet-destination]');
        const destinationLabel = explorer.querySelector('[data-carnet-destination-label]') ?? destination;
        const media = explorer.querySelector('.carnet-preview-media');
        const imageMessage = explorer.querySelector('[data-carnet-image-message]');
        const copy = explorer.querySelector('.carnet-preview-copy');
        const status = explorer.querySelector('[data-carnet-status]');
        let image = explorer.querySelector('img[data-carnet-image]');
        if (!choices.length || !title || !description || !meta || !destination || !media || !image) continue;

        const byId = new Map(choices.map((choice) => [choice.dataset.carnetChoice, choice]));
        const visitLink = document.querySelector('[data-catalogue-visite]');
        const defaultChoice = byId.get(explorer.dataset.carnetDefault) ?? choices[0];
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const homeHeader = explorer.classList.contains('carnet-activities')
            ? document.querySelector('.client-header') : null;
        const imageFrame = {
            className: image.className,
            width: image.getAttribute('width'),
            height: image.getAttribute('height'),
            sizes: image.getAttribute('sizes'),
        };
        let active = choices.find((choice) => choice.getAttribute('aria-current') === 'true') ?? defaultChoice;
        let copyMotion;

        function pagePath(path) {
            return path === '/index.html' ? '/' : path;
        }

        function choiceFromAddress() {
            const url = new URL(window.location.href);
            const fragmentCode = url.hash.startsWith('#activite-') ? url.hash.slice('#activite-'.length) : null;
            return byId.get(url.searchParams.get('apercu') ?? fragmentCode) ?? defaultChoice;
        }

        function setMediaState(state) {
            media.dataset.carnetImageState = state;
            if (imageMessage) imageMessage.hidden = state !== 'unavailable';
        }

        function watchImage(node) {
            const settle = (state) => {
                if (image === node) setMediaState(state);
            };
            node.addEventListener('load', () => settle('ready'), { once: true });
            node.addEventListener('error', () => settle('unavailable'), { once: true });
            return () => {
                if (node.complete) settle(node.naturalWidth ? 'ready' : 'unavailable');
            };
        }

        function setImage(choice) {
            const data = choice.dataset;
            const next = document.createElement('img');
            next.setAttribute('data-carnet-image', '');
            next.className = imageFrame.className;
            if (imageFrame.width) next.setAttribute('width', imageFrame.width);
            const height = data.height || imageFrame.height;
            if (height) next.setAttribute('height', height);
            next.loading = 'eager';
            next.decoding = 'async';
            next.alt = data.alt ?? '';

            setMediaState('loading');
            image.replaceWith(next);
            image = next;
            const syncImageState = watchImage(next);
            if (data.srcset) {
                const sizes = data.sizes || imageFrame.sizes;
                if (sizes) next.sizes = sizes;
                next.srcset = data.srcset;
            }
            if (data.image) next.src = data.image;
            syncImageState();
        }

        function select(choice, animate = true) {
            if (choice === active) return;
            const data = choice.dataset;
            active.removeAttribute('aria-current');
            active = choice;
            active.setAttribute('aria-current', 'true');
            title.textContent = data.title;
            description.textContent = data.description ?? '';
            meta.textContent = data.meta ?? '';
            destination.href = data.destination;
            if (visitLink) {
                const url = new URL(visitLink.href);
                url.searchParams.set('apercu', data.carnetChoice);
                visitLink.href = url.href;
            }
            destinationLabel.textContent = data.destinationLabel || `Découvrir ${data.title}`;
            if (status) status.textContent = `Aperçu de ${data.title}.`;
            setImage(choice);

            copyMotion?.cancel();
            if (animate && !reducedMotion.matches && copy?.animate) {
                copyMotion = copy.animate(
                    [{ transform: 'translateY(4px)' }, { transform: 'translateY(0)' }],
                    { duration: 320, easing: 'cubic-bezier(.2,.7,.25,1)' },
                );
            }
        }

        function keepPreviewInView() {
            if (!homeHeader) return;
            const inset = Math.max(0, homeHeader.getBoundingClientRect().bottom) + 12;
            const titleTop = title.getBoundingClientRect().top;
            const actionBottom = destination.getBoundingClientRect().bottom;
            const distance = titleTop < inset
                ? titleTop - inset
                : Math.min(Math.max(0, actionBottom - window.innerHeight + 12), titleTop - inset);
            if (Math.abs(distance) > 2) {
                window.scrollBy({top: distance, behavior: reducedMotion.matches ? 'instant' : 'smooth'});
            }
        }

        for (const [index, choice] of choices.entries()) {
            choice.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey
                    || event.metaKey || event.shiftKey || choice.target && choice.target !== '_self'
                    || choice.hasAttribute('download') || !choice.dataset.title || !choice.dataset.destination) {
                    return;
                }

                const nextUrl = new URL(choice.href, window.location.href);
                if (nextUrl.origin !== window.location.origin || pagePath(nextUrl.pathname) !== pagePath(window.location.pathname)
                    || nextUrl.searchParams.get('apercu') !== choice.dataset.carnetChoice) return;

                if (choice !== active) {
                    try {
                        window.history.pushState(null, '', nextUrl);
                    } catch {
                        return;
                    }
                    select(choice);
                } else if (media.dataset.carnetImageState === 'unavailable') {
                    setImage(choice);
                }
                event.preventDefault();
                requestAnimationFrame(keepPreviewInView);
            });

            choice.addEventListener('keydown', (event) => {
                if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
                let focus;
                switch (event.key) {
                    case 'ArrowDown':
                    case 'ArrowRight':
                        focus = (index + 1) % choices.length;
                        break;
                    case 'ArrowUp':
                    case 'ArrowLeft':
                        focus = (index + choices.length - 1) % choices.length;
                        break;
                    case 'Home':
                        focus = 0;
                        break;
                    case 'End':
                        focus = choices.length - 1;
                        break;
                    default:
                        return;
                }
                event.preventDefault();
                choices[focus].focus();
            });
        }

        const syncAddress = () => select(choiceFromAddress(), false);
        window.addEventListener('popstate', syncAddress);
        window.addEventListener('hashchange', syncAddress);
        reducedMotion.addEventListener?.('change', () => {
            if (reducedMotion.matches) copyMotion?.cancel();
        });

        setMediaState('loading');
        watchImage(image)();
        syncAddress();
    }
})();
