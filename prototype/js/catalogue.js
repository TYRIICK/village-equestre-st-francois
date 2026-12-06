(() => {
  "use strict";
  const {
    data,
    q,
    qa,
    esc,
    icon,
    panel,
    chip
  } = UI;
  qa("[data-filter]").forEach(b => b.addEventListener("click", () => {
    qa("[data-filter]").forEach(v => v.setAttribute("aria-pressed", String(v === b)));
    qa("[data-family]").forEach(c => c.hidden = b.dataset.filter !== "Toutes" && c.dataset.family !== b
      .dataset.filter);
  }));

  function compare() {
    const a = data.produits.find(v => v.id === q("#compare-a").value),
      b = data.produits.find(v => v.id === q("#compare-b").value);
    const row = (label, f) =>
      `<tr><th scope="row">${label}</th><td>${esc(a[f])}</td><td>${esc(b[f])}</td></tr>`;
    q("#comparison").innerHTML =
      `<table class="compare-table"><thead><tr><th>Critère</th><td><b>${esc(a.nom)}</b></td><td><b>${esc(b.nom)}</b></td></tr></thead><tbody>${row("Public","repere")}${row("Durée","duree")}${row("Effectif","capacite")}${row("Référence","prix")}</tbody></table><div>${Array.from(new Set(a.a.concat(b.a))).map(chip).join("")}</div>`;
  }
  q("#compare-open").addEventListener("click", ev => {
    const options = id => data.produits.map(a =>
      `<option value="${a.id}" ${a.id===id?"selected":""}>${esc(a.nom)}</option>`).join("");
    panel(
      `<h2 id="drawer-title">Comparer deux offres</h2><div class="compare-selects"><label class="field">Première offre<select id="compare-a">${options("chimen")}</select></label><label class="field">Seconde offre<select id="compare-b">${options("balad")}</select></label></div><div id="comparison" aria-live="polite"></div>`,
      ev.currentTarget);
    q("#compare-a").onchange = compare;
    q("#compare-b").onchange = compare;
    compare();
  });
})();
