const levels = .5;
const format = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 1 });
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

function cellIndex(axis, value) {
  let low = 0, high = axis.length - 1;
  while (high - low > 1) {
    const middle = Math.floor((high + low) / 2);
    if (axis[middle] <= value) low = middle;
    else high = middle;
  }
  return low;
}

export function heightAtGrid({ x: east, north, height }, x, z) {
  const y = -z;
  const i = cellIndex(east, x), j = cellIndex(north, y);
  const u = clamp((x - east[i]) / (east[i + 1] - east[i]), 0, 1);
  const v = clamp((y - north[j]) / (north[j + 1] - north[j]), 0, 1);
  const sw = height[j * east.length + i], se = height[j * east.length + i + 1];
  const nw = height[(j + 1) * east.length + i], ne = height[(j + 1) * east.length + i + 1];
  return u >= v ? sw + (se - sw) * u + (ne - se) * v : sw + (ne - nw) * u + (nw - sw) * v;
}

export function terrainContours(grid) {
  const { x, north, height } = grid;
  const contours = new Map();
  function collect(a, b, c) {
    const low = Math.min(a[2], b[2], c[2]);
    const high = Math.max(a[2], b[2], c[2]);
    for (let h = Math.ceil(low / levels) * levels; h < high; h += levels) {
      const points = [];
      for (const [from, to] of [[a, b], [b, c], [c, a]]) {
        if ((from[2] <= h) === (to[2] <= h)) continue;
        const ratio = (h - from[2]) / (to[2] - from[2]);
        points.push([from[0] + (to[0] - from[0]) * ratio, from[1] + (to[1] - from[1]) * ratio]);
      }
      if (points.length !== 2 || Math.hypot(points[0][0] - points[1][0], points[0][1] - points[1][1]) < .02) continue;
      if (!contours.has(h)) contours.set(h, []);
      contours.get(h).push(points);
    }
  }
  for (let row = 1; row < north.length; row++) {
    for (let col = 1; col < x.length; col++) {
      const sw = [x[col - 1], -north[row - 1], height[(row - 1) * x.length + col - 1]];
      const se = [x[col], sw[1], height[(row - 1) * x.length + col]];
      const nw = [sw[0], -north[row], height[row * x.length + col - 1]];
      const ne = [se[0], nw[1], height[row * x.length + col]];
      collect(sw, se, ne);
      collect(sw, ne, nw);
    }
  }
  return [...contours].sort(([low], [high]) => low - high);
}

function profileSamples(grid, points) {
  const samples = [{ distance: 0, elevation: heightAtGrid(grid, ...points[0]), point: points[0] }];
  for (let i = 1; i < points.length; i++) {
    const [x, z] = points[i - 1], [ex, ez] = points[i];
    const length = Math.hypot(ex - x, ez - z);
    const steps = Math.max(1, Math.ceil(length));
    const previous = samples.at(-1).distance;
    for (let sample = 1; sample <= steps; sample++) {
      const point = [x + (ex - x) * sample / steps, z + (ez - z) * sample / steps];
      samples.push({ point, distance: previous + length * sample / steps, elevation: heightAtGrid(grid, ...point) });
    }
  }
  return samples;
}

export function terrainProfile(grid, points) {
  const samples = profileSamples(grid, points);
  const first = samples[0], last = samples.at(-1);
  const low = Math.min(...samples.map(item => item.elevation));
  const high = Math.max(...samples.map(item => item.elevation));
  const rise = last.elevation - first.elevation;
  return { samples, first, last, low, high, rise, length: last.distance };
}

export function profileMetric(profile) {
  const sign = profile.rise >= 0 ? "+" : "−";
  return sign + format.format(Math.abs(profile.rise)) + " m sur " + Math.round(profile.length) + " m";
}

const svgNS = "http://www.w3.org/2000/svg";
function svg(tag, attributes = {}) {
  const element = document.createElementNS(svgNS, tag);
  for (const [key, value] of Object.entries(attributes)) element.setAttribute(key, value);
  return element;
}

export function profileChart(profile) {
  const chart = svg("svg", {
    viewBox: "0 0 300 94", role: "img", class: "terrain-profile",
    "aria-label": "Coupe de terrain, " + profileMetric(profile) + ". Altitudes " + format.format(profile.low) +
      " à " + format.format(profile.high) + " mètres.",
  });
  const min = Math.floor(profile.low * 2) / 2 - .25, max = Math.ceil(profile.high * 2) / 2 + .25;
  const x = distance => 34 + distance / Math.max(1, profile.length) * 251;
  const y = elevation => 68 - (elevation - min) / (max - min) * 53;
  const points = profile.samples.map(point => x(point.distance) + "," + y(point.elevation));
  for (const altitude of [min, (min + max) / 2, max]) {
    const left = svg("text", { x: 28, y: y(altitude) + 3, "text-anchor": "end" });
    left.textContent = format.format(altitude);
    chart.append(svg("line", { x1: 34, x2: 285, y1: y(altitude), y2: y(altitude) }), left);
  }
  chart.append(svg("polygon", {
    points: ["34,68", ...points, "285,68"].join(" "), class: "terrain-profile-fill",
  }), svg("polyline", { points: points.join(" "), class: "terrain-profile-line" }));
  for (const [position, label, align] of [[34, "0 m", "start"], [285, Math.round(profile.length) + " m", "end"]]) {
    const text = svg("text", { x: position, y: 87, "text-anchor": align });
    text.textContent = label;
    chart.append(text);
  }
  return chart;
}

export function facingGrade(ground, x, z, degrees) {
  const heading = degrees * Math.PI / 180;
  const floor = ground(x, z);
  const ahead = ground(x + Math.sin(heading) * 5, z - Math.cos(heading) * 5);
  const grade = Math.round((ahead - floor) * 20);
  const slope = Math.abs(grade);
  return { altitude: format.format(floor) + " m", slope: (grade > 0 ? "+" : grade < 0 ? "−" : "") + slope + " %" };
}
