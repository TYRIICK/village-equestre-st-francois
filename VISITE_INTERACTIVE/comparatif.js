const series = [
  { key: "revenue", label: "Recettes" },
  { key: "cost", label: "Coûts" },
  { key: "balance", label: "Solde" },
];

const euros = new Intl.NumberFormat("fr-FR", {
  style: "currency",
  currency: "EUR",
  maximumFractionDigits: 0,
});
const abbreviated = new Intl.NumberFormat("fr-FR", {
  notation: "compact",
  maximumFractionDigits: 1,
});

function element(tag, className, label) {
  const node = document.createElement(tag);
  node.className = className;
  if (label !== undefined) node.textContent = label;
  return node;
}

export function createComparison(container, phases, onSelect, revealBars) {
  const years = phases.slice(1);
  const peak = Math.max(...years.flatMap(phase => phase.finance));
  const ceiling = Math.max(10000, Math.ceil(peak / 10000) * 10000);
  const chart = element("div", "annual-comparison");
  chart.setAttribute("role", "group");
  chart.setAttribute("aria-label", "Comparatif des hypothèses annuelles du dossier, page 32");

  const legend = element("div", "annual-comparison__legend");
  legend.setAttribute("aria-hidden", "true");
  for (const { key, label } of series) {
    const item = element("span", "annual-comparison__key");
    const swatch = element("i", "annual-comparison__swatch");
    swatch.dataset.series = key;
    item.append(swatch, document.createTextNode(label));
    legend.append(item);
  }

  const plot = element("div", "annual-comparison__plot");
  const scale = element("div", "annual-comparison__scale");
  const grid = element("div", "annual-comparison__grid");
  scale.setAttribute("aria-hidden", "true");
  grid.setAttribute("aria-hidden", "true");
  for (const value of [ceiling, ceiling / 2, 0]) {
    scale.append(element("span", "annual-comparison__tick",
      value ? `${abbreviated.format(value)}€` : "0"));
    grid.append(element("span", "annual-comparison__line"));
  }
  plot.append(scale, grid);

  const buttons = years.map((phase, index) => {
    const button = element("button", "annual-comparison__year");
    button.type = "button";
    button.setAttribute("aria-pressed", "false");
    const amounts = series.map(({ label }, k) => `${label} ${euros.format(phase.finance[k])}`);
    const label = `${phase.date}, ${amounts.join(", ")}`;
    button.setAttribute("aria-label", label);
    button.title = label;
    button.addEventListener("click", () => onSelect(index + 1));

    const bars = element("span", "annual-comparison__bars");
    bars.setAttribute("aria-hidden", "true");
    for (const [k, { key }] of series.entries()) {
      const bar = element("span", "annual-comparison__bar");
      bar.dataset.series = key;
      bar.style.setProperty("--bar-height", `${phase.finance[k] / ceiling * 100}%`);
      bars.append(bar);
    }
    button.append(bars, element("span", "annual-comparison__date", phase.date));
    plot.append(button);
    return button;
  });

  chart.append(legend, plot);
  container.replaceChildren(chart);

  if (typeof revealBars === "function") {
    const reveal = () => revealBars(chart.querySelectorAll(".annual-comparison__bar"));
    if ("IntersectionObserver" in window) {
      const observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.intersectionRatio >= 0.15)) return;
        observer.disconnect();
        reveal();
      }, { threshold: 0.15 });
      observer.observe(chart);
    } else {
      reveal();
    }
  }

  return {
    setPhase(index) {
      buttons.forEach((button, yearIndex) => {
        button.setAttribute("aria-pressed", String(yearIndex + 1 === index));
      });
    },
  };
}
