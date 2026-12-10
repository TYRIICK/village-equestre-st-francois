(() => {
    'use strict';

    const frame = document.querySelector('#plan-cadre');
    const surface = document.querySelector('#plan-surface');
    const contours = document.querySelector('#plan-contours');
    if (!frame || !surface || !contours) return;
    document.documentElement.classList.add('plan-js');

    const zoomLabel = document.querySelector('#plan-zoom');
    const zoomButtons = document.querySelectorAll('[data-plan-zoom]');
    const panButtons = document.querySelectorAll('[data-plan-pan]');
    const drawingButtons = document.querySelectorAll('[data-plan-draw]');
    const pointsField = document.querySelector('#plan-points');
    const draft = document.querySelector('#plan-brouillon');
    const message = document.querySelector('#plan-message');
    const drawingAvailable = Boolean(pointsField && draft);
    const minScale = 1;
    const maxScale = 6;
    const zoomFactor = 1.25;
    const dragThreshold = 5;
    const maxVertices = 64;
    const viewportKey = 'karukera.plan.viewport.v1';
    let scale = minScale;
    let x = 0;
    let y = 0;
    let drawing = false;
    let dragged = false;
    let previousPinch = null;
    const pointers = new Map();
    const draftMarkers = drawingAvailable
        ? document.createElementNS('http://www.w3.org/2000/svg', 'g')
        : null;

    if (draftMarkers) {
        draftMarkers.setAttribute('class', 'plan-sommets');
        draftMarkers.setAttribute('aria-hidden', 'true');
        contours.append(draftMarkers);
    }

    function clamp(value, lower, upper) {
        return Math.max(lower, Math.min(upper, value));
    }

    function renderTransform() {
        x = clamp(x, frame.clientWidth * (1 - scale), 0);
        y = clamp(y, frame.clientHeight * (1 - scale), 0);
        surface.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
        if (zoomLabel) {
            const label = `${Math.round(scale * 100)} %`;
            if (zoomLabel.textContent.trim() !== label) zoomLabel.textContent = label;
        }
        for (const button of zoomButtons) {
            if (button.dataset.planZoom === 'in') button.disabled = scale >= maxScale;
            if (button.dataset.planZoom === 'out') button.disabled = scale <= minScale;
        }
        for (const button of panButtons) button.disabled = scale <= minScale;
    }

    function restoreViewport() {
        try {
            const view = JSON.parse(window.sessionStorage.getItem(viewportKey));
            if (!view || ![view.scale, view.x, view.y].every(Number.isFinite)) return;
            scale = clamp(view.scale, minScale, maxScale);
            x = view.x * frame.clientWidth;
            y = view.y * frame.clientHeight;
        } catch {
            // The map still works when browser storage is unavailable.
        }
    }

    function rememberViewport() {
        try {
            if (scale === minScale) {
                window.sessionStorage.removeItem(viewportKey);
            } else if (frame.clientWidth && frame.clientHeight) {
                window.sessionStorage.setItem(viewportKey, JSON.stringify({
                    scale,
                    x: x / frame.clientWidth,
                    y: y / frame.clientHeight,
                }));
            }
        } catch {
            // The viewport is optional and is never part of a saved contour.
        }
    }

    function zoomTo(requestedScale, fromX, fromY, toX = fromX, toY = fromY) {
        const nextScale = clamp(requestedScale, minScale, maxScale);
        const ratio = nextScale / scale;
        x = toX - (fromX - x) * ratio;
        y = toY - (fromY - y) * ratio;
        scale = nextScale;
        renderTransform();
    }

    function zoomAtCenter(requestedScale) {
        zoomTo(requestedScale, frame.clientWidth / 2, frame.clientHeight / 2);
    }

    function panBy(offsetX, offsetY) {
        x += offsetX;
        y += offsetY;
        renderTransform();
    }

    const directions = {
        left: [1, 0],
        right: [-1, 0],
        up: [0, 1],
        down: [0, -1],
    };

    function panDirection(direction) {
        const [offsetX, offsetY] = directions[direction];
        panBy(offsetX * frame.clientWidth / 5, offsetY * frame.clientHeight / 5);
    }

    function framePoint(clientX, clientY) {
        const bounds = frame.getBoundingClientRect();
        return {
            x: clientX - bounds.left - frame.clientLeft,
            y: clientY - bounds.top - frame.clientTop,
        };
    }

    frame.addEventListener('wheel', (event) => {
        if (event.deltaY === 0) return;
        event.preventDefault();
        const point = framePoint(event.clientX, event.clientY);
        const distance = event.deltaMode === 0 ? Math.abs(event.deltaY) : 100;
        const factor = Math.exp(-Math.sign(event.deltaY) * Math.min(distance, 160) / 420);
        zoomTo(scale * factor, point.x, point.y);
    }, { passive: false });

    for (const button of zoomButtons) {
        button.addEventListener('click', () => {
            switch (button.dataset.planZoom) {
                case 'in': zoomAtCenter(scale * zoomFactor); break;
                case 'out': zoomAtCenter(scale / zoomFactor); break;
                case 'reset': zoomAtCenter(minScale); break;
            }
        });
    }

    for (const button of panButtons) {
        button.addEventListener('click', () => {
            const direction = button.dataset.planPan;
            if (Object.hasOwn(directions, direction)) panDirection(direction);
        });
    }

    function pinchGeometry() {
        const [first, second] = pointers.values();
        if (!first || !second) return null;
        return {
            ...framePoint((first.x + second.x) / 2, (first.y + second.y) / 2),
            distance: Math.hypot(first.x - second.x, first.y - second.y),
        };
    }

    function capturePointer(id) {
        if (!frame.hasPointerCapture(id)) frame.setPointerCapture(id);
    }

    frame.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        pointers.set(event.pointerId, {
            x: event.clientX,
            y: event.clientY,
            startX: event.clientX,
            startY: event.clientY,
        });
        if (pointers.size === 1) {
            dragged = false;
        } else {
            dragged = true;
            previousPinch = pinchGeometry();
            for (const id of pointers.keys()) capturePointer(id);
        }
    });

    frame.addEventListener('pointermove', (event) => {
        const pointer = pointers.get(event.pointerId);
        if (!pointer) return;

        const offsetX = event.clientX - pointer.x;
        const offsetY = event.clientY - pointer.y;
        pointer.x = event.clientX;
        pointer.y = event.clientY;

        if (pointers.size >= 2) {
            const pinch = pinchGeometry();
            if (previousPinch.distance > 0) {
                zoomTo(scale * pinch.distance / previousPinch.distance,
                    previousPinch.x, previousPinch.y, pinch.x, pinch.y);
            }
            previousPinch = pinch;
            return;
        }
        if (dragged) {
            panBy(offsetX, offsetY);
        } else if (Math.hypot(pointer.x - pointer.startX, pointer.y - pointer.startY) >= dragThreshold) {
            dragged = true;
            frame.classList.add('plan-deplacement');
            capturePointer(event.pointerId);
            panBy(pointer.x - pointer.startX, pointer.y - pointer.startY);
        }
    });

    function endPointer(event) {
        if (!pointers.delete(event.pointerId)) return;
        previousPinch = pinchGeometry();
        if (pointers.size === 0) frame.classList.remove('plan-deplacement');
    }

    // Pointer capture begins with a gesture. A simple tap must keep its SVG link.
    window.addEventListener('pointerup', endPointer);
    window.addEventListener('pointercancel', endPointer);

    frame.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        const direction = event.key.startsWith('Arrow') ? event.key.slice(5).toLowerCase() : '';
        if (Object.hasOwn(directions, direction)) {
            event.preventDefault();
            panDirection(direction);
            return;
        }
        switch (event.key) {
            case '+':
            case '=':
                event.preventDefault();
                zoomAtCenter(scale * zoomFactor);
                break;
            case '-':
                event.preventDefault();
                zoomAtCenter(scale / zoomFactor);
                break;
            case 'Home':
                event.preventDefault();
                zoomAtCenter(minScale);
                break;
            case 'Escape':
                if (drawing) toggleDrawing(false);
                break;
        }
    });

    function readPoints() {
        if (!pointsField.value.trim()) return [];
        try {
            const values = JSON.parse(pointsField.value);
            if (!Array.isArray(values) || !values.every((point) =>
                Array.isArray(point) && point.length === 2
                && point.every((value) => Number.isFinite(value) && value >= 0 && value <= 1))) {
                return null;
            }
            return values;
        } catch {
            return null;
        }
    }

    function announce(text) {
        if (message) message.textContent = text;
    }

    function renderDraft(points) {
        const { width, height } = contours.viewBox.baseVal;
        const coordinates = (points ?? []).map(([u, v]) => [u * width, v * height]);
        draft.setAttribute('points', coordinates.map((point) => point.join(',')).join(' '));
        draftMarkers.replaceChildren(...coordinates.map(([cx, cy]) => {
            const marker = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            marker.setAttribute('cx', cx);
            marker.setAttribute('cy', cy);
            marker.setAttribute('r', 8);
            return marker;
        }));
    }

    function writePoints(points) {
        pointsField.value = points.length ? JSON.stringify(points) : '';
        renderDraft(points);
        const instruction = points.length > 0 && points.length < 3
            ? 'Ajoutez au moins trois sommets pour délimiter le lieu.'
            : 'Enregistrez le formulaire pour conserver le contour.';
        announce(`${points.length} sommet${points.length === 1 ? '' : 's'}. ${instruction}`);
    }

    function toggleDrawing(active) {
        drawing = active;
        frame.toggleAttribute('data-plan-dessin', active);
        for (const button of drawingButtons) {
            if (button.dataset.planDraw === 'start') button.setAttribute('aria-pressed', String(active));
        }
        if (active) {
            renderDraft(readPoints());
            frame.focus();
            announce('Touchez ou cliquez sur la photo pour ajouter des sommets. Faites glisser pour déplacer la vue.');
        } else {
            announce('Le dessin est arrêté. Enregistrez le formulaire pour conserver le contour.');
        }
    }

    frame.addEventListener('click', (event) => {
        if (event.detail === 0) return;
        if (dragged) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (!drawing) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        const points = readPoints();
        if (points === null) {
            announce('Corrigez la liste de coordonnées ou effacez-la avant de continuer.');
            return;
        }
        if (points.length >= maxVertices) {
            announce(`Le contour peut contenir jusqu’à ${maxVertices} sommets.`);
            return;
        }
        const bounds = surface.getBoundingClientRect();
        const u = clamp((event.clientX - bounds.left) / bounds.width, 0, 1);
        const v = clamp((event.clientY - bounds.top) / bounds.height, 0, 1);
        const point = [Number(u.toFixed(6)), Number(v.toFixed(6))];
        if (points.some(([xValue, yValue]) => xValue === point[0] && yValue === point[1])) {
            announce('Ce sommet est déjà présent. Utilisez « Terminer le tracé » pour fermer le contour.');
            return;
        }
        points.push(point);
        writePoints(points);
    }, { capture: true });

    if (drawingAvailable) {
        if (pointsField.hasAttribute('data-proposition')) renderDraft(readPoints());
        pointsField.addEventListener('input', () => renderDraft(readPoints()));
        for (const button of drawingButtons) {
            button.addEventListener('click', () => {
                switch (button.dataset.planDraw) {
                    case 'start':
                        toggleDrawing(true);
                        break;
                    case 'undo': {
                        const points = readPoints();
                        if (points?.length) writePoints(points.slice(0, -1));
                        break;
                    }
                    case 'clear':
                        writePoints([]);
                        break;
                    case 'finish':
                        toggleDrawing(false);
                        break;
                }
            });
        }
    }

    window.addEventListener('resize', renderTransform);
    window.addEventListener('pagehide', rememberViewport);
    restoreViewport();
    renderTransform();
})();
