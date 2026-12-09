// Visite guidée et états cumulatifs inspirés du parcours AURUM f57770e.
// La maquette et ses coordonnées sont propres à cette démonstration.
(() => {
  const root = document.querySelector('[data-visit]');
  if (!root) return;
  const svg = root.querySelector('[data-visit-scene]');
  const drawing = svg.querySelector('[data-visit-drawing]');
  const stops = [...root.querySelectorAll('[data-visit-place]')];
  const views = [...root.querySelectorAll('[data-visit-view]')];
  const versions = [...root.querySelectorAll('[data-visit-version]')];
  const next = root.querySelector('[data-visit-next]');
  const previous = root.querySelector('[data-visit-prev]');
  const centers = { prairie: [-62, -18], carriere: [50, -19], abri: [20, 42] };
  let step = 0;
  let angle = -Math.PI / 6;

  function element(name, attributes) {
    const node = document.createElementNS(svg.namespaceURI, name);
    for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
    return node;
  }

  function draw() {
    const relief = root.dataset.view === '3d';
    const version = Number(root.dataset.version);
    const layers = [];
    const fragment = document.createDocumentFragment();
    const depth = (x, y) => x * Math.sin(angle) + y * Math.cos(angle);
    function project([x, y, z = 0]) {
      if (!relief) return [320 + x * 2.55, 226 + y * 2.55];
      return [
        320 + (x * Math.cos(angle) - y * Math.sin(angle)) * 2.28,
        243 + depth(x, y) * 1.31 - z * 2.28,
      ];
    }

    function polygon(points, color, outline, width = 1) {
      return element('polygon', {
        points: points.map(point => project(point).join(',')).join(' '),
        fill: color, stroke: outline || color, 'stroke-width': width, 'stroke-linejoin': 'round',
      });
    }
    function rectangle(x, y, w, h, z = 0) {
      return [[x,y,z], [x+w,y,z], [x+w,y+h,z], [x,y+h,z]];
    }
    function building(x, y, w, h, height, pitch) {
      const base = rectangle(x, y, w, h);
      const top = rectangle(x, y, w, h, height);
      const ridge = [[x,y+h/2,height+pitch], [x+w,y+h/2,height+pitch]];
      const faces = [
        [[base[0],base[1],top[1],top[0]], '#bc9061'],
        [[base[2],base[3],top[3],top[2]], '#aa7b51'],
        [[base[1],base[2],top[2],ridge[1],top[1]], '#c69a66'],
        [[base[3],base[0],top[0],ridge[0],top[3]], '#d3ab77'],
      ];
      const group = element('g', {});
      if (relief) {
        const faceDepth = face => face[0].reduce((sum, [a,b]) => sum + depth(a,b), 0) / face[0].length;
        faces.sort((a,b) => faceDepth(a) - faceDepth(b));
        for (const [points, color] of faces) group.append(polygon(points, color));
      }
      group.append(polygon([top[0],top[1],ridge[1],ridge[0]], '#aa644c'));
      group.append(polygon([ridge[0],ridge[1],top[2],top[3]], '#834934'));
      layers.push([depth(x+w/2, y+h/2), group]);
    }
    function tree(x, y, size) {
      const [cx, cy] = project([x, y]);
      const group = element('g', {});
      if (relief) {
        group.append(element('path', {d: 'M'+cx+' '+cy+'v-'+size, stroke:'#70563d', 'stroke-width':4}));
      }
      group.append(element('ellipse', {
        cx, cy: cy - (relief ? size * 1.35 : 0), rx: size, ry: size * (relief ? 1.12 : 0.88),
        fill:'#588260', stroke:'#476e50', 'stroke-width':1,
      }));
      layers.push([depth(x,y), group]);
    }

    fragment.append(polygon(rectangle(-106,-73,212,146), '#d4dfb9', '#99ad85', 2));
    fragment.append(polygon([[-95,-56],[-48,-64],[-20,-44],[-25,3],[-84,9],[-96,-16]], '#a2be82'));
    fragment.append(polygon(rectangle(12,-52,76,45), '#d3aa7a', '#805c40', 4));
    fragment.append(polygon(rectangle(15,-49,70,39), '#e3c69d', '#f3e0be', 2));
    fragment.append(polygon([[-106,28],[-29,11],[21,12],[88,25],[91,32],[17,19],[-31,18],[-106,35]], '#f1ddaf'));
    if (version >= 3) fragment.append(polygon(rectangle(58,36,32,21), '#b7c99a', '#886440', 3));
    for (const [x,y,size] of [[-89,-57,13],[-73,-62,10],[-36,-52,14],[-95,54,13],[-81,59,15],[87,-61,11]]) tree(x,y,size);
    if (version >= 1) {
      for (let x = -79; x <= -39; x += 8) tree(x, 6, 8);
    }
    building(5,32,30,18,8,4);
    if (version >= 2) building(35,32,12,18,5,1);
    layers.sort((a,b) => a[0] - b[0]);
    for (const [, node] of layers) fragment.append(node);
    for (const [index, stop] of stops.entries()) {
      const id = stop.dataset.visitPlace;
      const [x,y] = project([...centers[id], id === 'abri' ? 16 : 1]);
      const marker = element('g', {'data-marker':id, transform:'translate('+x+' '+y+')', 'aria-hidden':'true'});
      marker.append(element('circle', {r:16, fill: index === step ? '#82422e' : '#244535', stroke:'#fffbef', 'stroke-width':2.5}));
      const number = element('text', {y:5, 'text-anchor':'middle', fill:'white', 'font-size':15, 'font-weight':700});
      number.textContent = String(index + 1);
      marker.append(number);
      fragment.append(marker);
    }
    drawing.replaceChildren(fragment);
    svg.querySelector('title').textContent = (relief ? 'Vue 3D' : 'Plan') + ', scénario V' + version + ', étape ' + (step + 1) + ' : ' + stops[step].textContent + '.';
  }

  function update() {
    const current = stops[step];
    const place = current.dataset.visitPlace;
    const version = root.dataset.version;
    root.dataset.lieu = place;
    for (const stop of stops) stop.setAttribute('aria-pressed', String(stop === current));
    for (const button of views) button.setAttribute('aria-pressed', String(button.dataset.visitView === root.dataset.view));
    for (const button of versions) button.setAttribute('aria-pressed', String(button.dataset.visitVersion === version));
    previous.disabled = step === 0;
    next.disabled = step === stops.length - 1;
    root.querySelector('[data-visit-title]').textContent = current.textContent;
    root.querySelector('[data-visit-description]').textContent = root.querySelector('[data-place-description="'+place+'"]').textContent;
    root.querySelector('[data-visit-scenario]').textContent = root.querySelector('[data-version-description="'+version+'"]').textContent;
    root.querySelector('[data-visit-turn]').hidden = root.dataset.view !== '3d';
    draw();
    document.dispatchEvent(new CustomEvent('village:selection', {detail:{lieu:place, version:Number(version)}}));
  }

  root.addEventListener('click', event => {
    const button = event.target.closest('button');
    const marker = event.target.closest('[data-marker]');
    if (marker) step = stops.findIndex(stop => stop.dataset.visitPlace === marker.dataset.marker);
    else if (!button) return;
    else if (button === previous) step = Math.max(0, step - 1);
    else if (button === next) step = Math.min(stops.length - 1, step + 1);
    else if (button.hasAttribute('data-visit-place')) step = stops.indexOf(button);
    else if (button.hasAttribute('data-visit-view')) root.dataset.view = button.dataset.visitView;
    else if (button.hasAttribute('data-visit-version')) root.dataset.version = button.dataset.visitVersion;
    else if (button.hasAttribute('data-visit-rotate')) {
      angle += Number(button.dataset.visitRotate) * Math.PI / 6;
      draw();
      return;
    } else return;
    update();
  });
  update();
  root.dataset.ready = 'true';
})();
