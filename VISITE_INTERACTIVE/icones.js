const paths = {
  map: '<path d="m3 6 6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14m6-12v14"/>',
  sprout: '<path d="M12 20v-7m0 2c-5 0-8-3-8-8 5 0 8 3 8 8Zm0-2c0-5 3-8 8-8 0 5-3 8-8 8ZM8 20h8"/>',
  tools: '<path d="M4 20h16M6 17v-6h3v6m2 0V7h3v10m2 0V4h3v13"/>',
  expand: '<path d="M10 4H4v6m10-6h6v6M4 14v6h6m10-6v6h-6M4 4l5 5m11-5-5 5M4 20l5-5m11 5-5-5"/>',
  entry: '<path d="M4 19V5m16 14V5M2 19h20M4 7l12 5m-8-4 2-3M4 13h7m3 3h6"/>',
  stage: '<path d="M4 4h16v16H4zm0 0c1 6 3 9 8 11 5-2 7-5 8-11M8 20v-4m8 4v-4m-7 4h6"/>',
  horse: '<path d="M5 19c0-5 2-8 6-10V5l4 2 3-2-1 5 3 3-2 3-5-1-2 4H5Zm8-8h.1"/>',
  cabin: '<path d="m3 10 9-6 9 6m-2 0v9H5v-9m5 9v-6h4v6M7 10h10"/>',
  aid: '<path d="M8 4h8l4 4v8l-4 4H8l-4-4V8zm4 4v8m-4-4h8"/>',
  calendar: '<path d="M4 6h16v14H4zm4-2v4m8-4v4M4 10h16m-12 4h2m4 0h2m-8 3h2"/>',
  sun: '<path d="M3 19h18M6 16a6 6 0 0 1 12 0M12 3v3M4 7l2 2m14-2-2 2"/>',
  key: '<path d="M14 13a5 5 0 1 0-4-4L4 15v4h4v-2h3v-3z"/>',
  flow: '<path d="M4 20v-6a5 5 0 0 1 5-5h11m-4-4 4 4-4 4M10 19h8m-3-3 3 3-3 3"/>',
  lots: '<path d="M3 8l9-5 9 5-9 5-9-5Zm0 5 9 5 9-5M3 18l9 5 9-5"/>',
  person: '<circle cx="13" cy="4" r="2"/><path d="m7 13 3-4 3-1 2 4 4 1m-6-5-1 7 4 5m-4-5-5 5"/>',
  road: '<path d="m7 4-4 16M17 4l4 16M12 5v3m0 4v3m0 4v1"/>',
  arrow: '<path d="M3 12h17m-5-5 5 5-5 5"/>',
  locate: '<circle cx="12" cy="12" r="7"/><path d="M12 2v5m0 10v5M2 12h5m10 0h5"/>',
  cube: '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9zm-8 4.5 8 4.5 8-4.5M12 12v9"/>',
  relief: '<path d="M3 19 9 8l3 5 3-9 6 15M6 22h12M9 8l2 3m4-7 1 4"/>',
  structure: '<path d="M4 20h16M6 20V8l6-4 6 4v12M6 11h12M9 20v-9m6 9v-9"/>',
  play: '<path d="m8 5 11 7-11 7z"/>',
  document: '<path d="M6 3h8l4 4v14H6zm8 0v5h4M9 12h6m-6 4h6"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
};

export function icon(name, className = "ui-icon") {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.setAttribute("class", className);
  svg.setAttribute("viewBox", "0 0 24 24");
  svg.setAttribute("aria-hidden", "true");
  svg.innerHTML = paths[name];
  return svg;
}
