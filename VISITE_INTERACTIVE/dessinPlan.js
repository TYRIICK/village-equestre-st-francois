import { statusColors, statusLabels } from "./suiviDonnees.js";

const namespace = "http://www.w3.org/2000/svg";
const minimumPoints = { line: 2, polygon: 3 };
const hints = {
  point: "Placez le point sur le plan.", cross: "Placez la croix sur le plan.",
  circle: "Faites glisser depuis le centre pour tracer le cercle.",
  line: "Placez les points du trait, puis validez.",
  polygon: "Placez les sommets de la surface, puis validez.",
};

function svg(tag, attributes = {}) {
  const shape = document.createElementNS(namespace, tag);
  for (const [name, value] of Object.entries(attributes)) shape.setAttribute(name, value);
  return shape;
}

function outline(record, preview = false) {
  const { shape, points, radius, kind, status } = record;
  const [x, z] = points[0];
  const color = kind === "remove" ? "#9b412f" : statusColors[status] || "#226346";
  const geometry = {
    stroke: color, "stroke-width": "2.1", fill: "none", "stroke-linecap": "round",
    "stroke-linejoin": "round", "vector-effect": "non-scaling-stroke",
  };
  if (preview || status === "todo") geometry["stroke-dasharray"] = "4 3";
  if (shape === "point") return svg("circle", { ...geometry, cx: x, cy: z, r: 2, fill: color });
  if (shape === "cross") return svg("path", { ...geometry, d: `M${x - 3},${z - 3}l6,6m0,-6l-6,6` });
  const fill = shape === "line" || kind === "remove" ? "none" : color;
  if (shape === "circle") return svg("circle", { ...geometry, cx: x, cy: z, r: radius, fill, "fill-opacity": .23 });
  return svg(shape === "line" ? "polyline" : "polygon", {
    ...geometry, points: points.map(point => point.join(",")).join(" "), fill, "fill-opacity": .23,
  });
}

export function planDrawing(plan, surface, toolbar, onDone, onEdit) {
  const records = svg("g", { class: "drawn-records" });
  const preview = svg("g", { "pointer-events": "none", "aria-hidden": "true" });
  const hint = toolbar.querySelector("p");
  const finish = toolbar.querySelector("[data-finish]");
  const back = toolbar.querySelector("[data-back]");
  const cancel = toolbar.querySelector("[data-cancel]");
  let shape;
  let points = [];
  let cursor;
  let radius = 0;
  let drag;
  plan.append(records, preview);

  const limit = ([x,z]) => [Math.max(-230, Math.min(230, x)), Math.max(-285, Math.min(285, z))];
  function world(event) {
    const matrix = plan.getScreenCTM();
    if (!matrix) return cursor;
    const position = new DOMPoint(event.clientX, event.clientY).matrixTransform(matrix.inverse());
    return limit([position.x, position.y]);
  }

  function circleRadius(at) {
    const [x,z] = points[0];
    return Math.min(Math.hypot(at[0] - x, at[1] - z), 230 - Math.abs(x), 285 - Math.abs(z));
  }

  function render() {
    preview.replaceChildren();
    if (!shape) return;
    toolbar.hidden = false;
    finish.hidden = !minimumPoints[shape];
    finish.disabled = points.length < minimumPoints[shape];
    back.hidden = !minimumPoints[shape];
    back.disabled = !points.length;
    hint.textContent = hints[shape];
    if (points.length) {
      const visible = minimumPoints[shape] && points.length < 500 ? [...points, cursor] : points;
      preview.append(outline({ shape, points: visible, radius }, true));
    }
    preview.append(outline({ shape: "cross", points: [cursor] }, true));
  }

  function stop(clearPreview = true) {
    shape = undefined;
    points = [];
    radius = 0;
    drag = undefined;
    surface.dataset.drawing = "false";
    plan.removeAttribute("tabindex");
    toolbar.hidden = true;
    if (clearPreview) preview.replaceChildren();
  }

  function complete() {
    const form = { shape, points: [...points] };
    if (shape === "circle") form.radius = radius;
    stop(false);
    preview.replaceChildren(outline(form, true));
    onDone(form);
  }

  function abort() {
    if (!shape) return;
    stop();
    onDone(null);
  }

  function commit(at) {
    if (shape === "circle") {
      if (!points.length) points.push(at);
      else if ((radius = circleRadius(at)) >= .5) complete();
      return;
    }
    if (points.length >= 128) return;
    const last = points.at(-1);
    if (last && Math.hypot(at[0] - last[0], at[1] - last[1]) < .16) return;
    points.push(at);
    if (shape === "point" || shape === "cross") complete();
  }

  plan.addEventListener("pointerdown", event => {
    if (!shape || event.button !== 0 || drag) return;
    event.stopImmediatePropagation();
    event.preventDefault();
    cursor = world(event);
    if (shape === "circle") {
      drag = event.pointerId;
      points = [cursor];
      radius = 0;
      plan.setPointerCapture(drag);
    } else commit(cursor);
    if (shape) render();
  }, true);
  plan.addEventListener("pointermove", event => {
    if (!shape) return;
    cursor = world(event);
    if (shape === "circle" && points.length) radius = circleRadius(cursor);
    render();
  });
  plan.addEventListener("pointerup", event => {
    if (drag !== event.pointerId) return;
    drag = undefined;
    radius = circleRadius(world(event));
    if (radius >= .5) complete();
    else {
      points = [];
      render();
    }
  });
  plan.addEventListener("pointercancel", event => {
    if (drag !== event.pointerId) return;
    drag = undefined;
    points = [];
    render();
  });
  plan.addEventListener("keydown", event => {
    if (!shape) return;
    const keys = { ArrowLeft: [-1,0], ArrowRight: [1,0], ArrowUp: [0,-1], ArrowDown: [0,1] };
    if (Object.hasOwn(keys, event.key)) {
      cursor = limit(cursor.map((coordinate, i) => coordinate + keys[event.key][i] * (event.shiftKey ? 5 : 1)));
      if (shape === "circle" && points.length) radius = circleRadius(cursor);
    } else if (event.key === "Enter") commit(cursor);
    else if (event.key === "Escape") abort();
    else return;
    event.preventDefault();
    if (shape) render();
  });

  finish.addEventListener("click", () => { if (shape && points.length >= minimumPoints[shape]) complete(); });
  back.addEventListener("click", () => { points.pop(); render(); });
  cancel.addEventListener("click", abort);

  return {
    start(tool) {
      if (!Object.hasOwn(hints, tool)) return;
      stop();
      shape = tool;
      const { x, y, width, height } = plan.viewBox.baseVal;
      cursor = limit([x + width / 2, y + height / 2]);
      surface.dataset.drawing = "true";
      plan.tabIndex = 0;
      plan.focus({ preventScroll: true });
      render();
    },
    stop, abort,
    update(items) {
      records.replaceChildren(...items.map(record => {
        const area = outline(record);
        area.setAttribute("data-project-id", record.id);
        const title = svg("title");
        title.textContent = `${record.title} · ${statusLabels[record.status]}`;
        area.append(title);
        area.addEventListener("pointerdown", event => { if (!shape) event.stopPropagation(); });
        area.addEventListener("click", event => { if (!shape && event.detail) onEdit(record.id); });
        return area;
      }));
    },
  };
}
