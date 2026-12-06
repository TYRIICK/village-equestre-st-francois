(() => {
  "use strict";
  const data = window.HARAS;
  const gapProbe = document.createElement("div");
  gapProbe.style.cssText =
    "position:absolute;visibility:hidden;display:flex;flex-direction:column;row-gap:1px";
  gapProbe.append(document.createElement("i"), document.createElement("i"));
  document.body.appendChild(gapProbe);
  if (gapProbe.scrollHeight !== 1) document.body.classList.add("no-flex-gap");
  gapProbe.remove();
  const q = (selector, where = document) => where.querySelector(selector);
  const qa = (selector, where = document) => Array.from(where.querySelectorAll(selector));
  const esc = v => String(v == null ? "" : v).replace(/[&<>"']/g, c => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  } [c]));
  const icon = name =>
    `<svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><use href="#i-${name}" xlink:href="#i-${name}"></use></svg>`;
  const euros = c => c == null ? "À préciser" : new Intl.NumberFormat("fr-FR", {
    style: "currency",
    currency: "EUR",
    minimumFractionDigits: c % 100 ? 2 : 0,
    maximumFractionDigits: 2
  }).format(c / 100);
  const decimal = v => /^\d+(?:[.,]\d{1,2})?$/.test(String(v).trim()) ? Math.round(Number(String(v).replace(
    ",", ".")) * 100) : null;
  const num = (v, min, max) => Number.isInteger(Number(v)) && String(v).trim() !== "" && Number(v) >= min &&
    Number(v) <= max;
  const chip = id =>
    `<button type="button" class="audit-chip" data-audit="${id}" aria-label="Ouvrir Audit #${id}">${icon("warning")} Audit #${id}</button>`;
  const time = t => t.slice(0, 2) + " h " + t.slice(3);
  const minutes = t => Number(t.slice(0, 2)) * 60 + Number(t.slice(3, 5));
  const hh = m => String(Math.floor(m / 60)).padStart(2, "0") + ":" + String(Math.round(m % 60)).padStart(2,
    "0");
  const dateLocal = () => {
    const d = new Date();
    return [d.getFullYear(), String(d.getMonth() + 1).padStart(2, "0"), String(d.getDate()).padStart(2,
      "0")].join("-");
  };
  const key = "haras-experience-v1" + (document.body.dataset.demoScope ? ":" + document.body.dataset.demoScope : "");
  const scope = location.pathname.replace(/[^/]+$/, "");
  const blank = () => ({
    occupation: {},
    cart: [],
    receipts: [],
    expenses: [],
    opening: null,
    count: null,
    remise: 0,
    quote: null,
    draft: null,
    animals: {},
    links: {},
    staff: {},
    requests: [],
    quotes: []
  });

  function state() {
    let saved;
    if (location.protocol === "file:") {
      try {
        const n = JSON.parse(window.name || "null");
        if (n && n.harasscope === scope) saved = n.state;
      } catch (_) {}
    }
    if (!saved) {
      try {
        saved = JSON.parse(sessionStorage.getItem(key) || "null");
      } catch (_) {}
    }
    return Object.assign(blank(), saved || {});
  }

  function save(s) {
    try {
      sessionStorage.setItem(key, JSON.stringify(s));
    } catch (_) {}
    if (location.protocol === "file:") {
      try {
        window.name = JSON.stringify({
          harasscope: scope,
          state: s
        });
      } catch (_) {}
    }
  }
  let toastTimer;

  function toast(t) {
    const n = q("#toast");
    n.textContent = t;
    n.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => n.hidden = true, 3700);
  }
  let returnFocus = null;
  const dialog = q("#drawer"),
    content = q("#drawer-content");

  function panel(body, from) {
    if (!dialog.open) {
      returnFocus = from || document.activeElement;
      if (typeof dialog.showModal === "function") dialog.showModal();
      else dialog.setAttribute("open", "");
      document.body.classList.add("body-lock");
    }
    content.innerHTML = body;
    dialog.scrollTop = 0;
    q("[data-close]", dialog).focus();
  }

  function close() {
    if (!dialog.open) return;
    if (typeof dialog.close === "function") dialog.close();
    else {
      dialog.removeAttribute("open");
      onClose();
    }
  }

  function onClose() {
    document.body.classList.remove("body-lock");
    if (returnFocus && document.contains(returnFocus)) returnFocus.focus();
  }
  dialog.addEventListener("close", onClose);
  dialog.addEventListener("click", ev => {
    if (ev.target === dialog) {
      const b = dialog.getBoundingClientRect();
      if (ev.clientX < b.left || ev.clientX > b.right) close();
    }
  });
  document.addEventListener("keydown", ev => {
    if (ev.key === "Escape" && dialog.open) {
      ev.preventDefault();
      close();
    }
    if (ev.key === "Tab" && dialog.open) {
      const a = qa(
        "button:not(:disabled),a[href],input:not(:disabled),select,textarea,summary,[tabindex='0']",
        dialog).filter(x => x.getClientRects().length);
      if (!a.length) return;
      if (ev.shiftKey && document.activeElement === a[0]) {
        ev.preventDefault();
        a[a.length - 1].focus();
      } else if (!ev.shiftKey && document.activeElement === a[a.length - 1]) {
        ev.preventDefault();
        a[0].focus();
      }
    }
  });

  function registry(from) {
    const list = (a, b) => '<div class="drawer-list">' + data.audits.slice(a, b).map(v =>
      `<button type="button" data-audit="${v.id}"><b>${String(v.id).padStart(2,"0")}</b>${esc(v.titre)}${icon("up-right")}</button>`
      ).join("") + '</div>';
    panel(
      '<h2 id="drawer-title">Le registre des arbitrages</h2><p>Consultez les passages du dossier et comparez leurs effets dans un aperçu isolé.</p><h3>Les 14 points initiaux</h3>' +
      list(0, 14) + '<h3>Les 3 constats complémentaires</h3>' + list(14, 17), from);
  }
  let currentAudit = 0,
    choice = 0;

  function audit(id, from) {
    const a = data.audits.find(v => v.id === id);
    if (!a) return;
    currentAudit = id;
    choice = 0;
    panel(
      `<button class="text-action" data-registre>${icon("back")} Tous les arbitrages</button><div class="source">AUDIT #${id} · ${id<=14?"AUDIT INITIAL":"CONSTAT COMPLÉMENTAIRE"}</div><h2 id="drawer-title">${esc(a.titre)}</h2><div class="source">${a.pages.map(p=>"[p. "+p+"]").join(" ")}</div><h3>Comparer les sources</h3><p>Le choix ci-dessous modifie seulement cet aperçu.</p><div class="sim-options">${a.options.map((v,i)=>`<button type="button" data-option="${i}" aria-pressed="${i===0}">${esc(v.label)}</button>`).join("")}</div><div id="sim-result" aria-live="polite"></div><details class="drawer-details"><summary>Constat complet et sources ${icon("chevron")}</summary><p>${esc(a.constat)}</p></details><details><summary>Impact sur le logiciel ${icon("chevron")}</summary><p>${esc(a.impact)}</p></details><h3>Question à la direction</h3><p>${esc(a.question)}</p>`,
      from);
    simulation();
  }

  function simulation() {
    const a = data.audits[currentAudit - 1],
      v = a.options[choice];
    q("#sim-result").innerHTML =
      `<div class="sim-card"><div class="eyebrow"><i></i>Aperçu documentaire</div><strong>${esc(v.headline)}</strong><p>${esc(v.detail)}</p>${v.meter?v.meter.map(x=>`<div class="money-row"><span>${esc(x[0])}</span><b>${euros(x[1]*100)}</b></div><span class="meter"><b style="width:${x[1]/450*100}%"></b></span>`).join(""):""}</div>`;
    const card = q(".sim-card", dialog);
    card.insertAdjacentHTML("beforeend", '<div class="sim-visual">' + v.reperes.map(t => '<span>' + esc(t) +
      '</span>').join("") + '</div>');
    if (v.calcul) {
      const c = v.calcul;
      card.insertAdjacentHTML("beforeend",
        '<div class="sim-calc"><h3>Chiffrer cette hypothèse</h3><label class="field">Enfants supplémentaires au forfait de dix<input id="sim-extra" type="number" min="0" step="1" value="0"></label>' +
        (choice === 1 ?
          '<label class="field">Tarif de la grille<select id="sim-membership"><option value="adherent">Adhérent</option><option value="nonAdherent">Non-adhérent</option></select></label>' :
          '') + '<div id="sim-money" aria-live="polite"></div></div>');

      function recalc() {
        const n = q("#sim-extra", dialog).value;
        if (!num(n, 0, Number.MAX_SAFE_INTEGER)) {
          q("#sim-money", dialog).textContent = "Indiquez un nombre entier positif ou nul.";
          return;
        }
        const base = choice === 0 ? c.forfait : c[q("#sim-membership", dialog).value],
          total = base + Number(n) * c.supplement;
        q("#sim-money", dialog).innerHTML = [
          ["Montant simulé", total],
          ["Acompte documenté", c.acompte],
          ["Solde simulé", c.acompte == null ? null : total - c.acompte]
        ].map(pair => '<div class="money-row"><span>' + pair[0] + '</span><b>' + euros(pair[1]) +
          '</b></div>').join("") + (+n ?
          '<p class="fine">Effectif supplémentaire soumis à consultation. Les places à poney sont à instruire.</p>' :
          '');
      }
      q("#sim-extra", dialog).oninput = recalc;
      if (choice === 1) q("#sim-membership", dialog).onchange = recalc;
      recalc();
    }
    qa("[data-option]", dialog).forEach(b => b.setAttribute("aria-pressed", String(+b.dataset.option ===
      choice)));
  }
  document.addEventListener("click", ev => {
    const b = ev.target.closest("button");
    if (!b) return;
    if (b.hasAttribute("data-close")) close();
    else if (b.hasAttribute("data-registre")) registry(b);
    else if (b.hasAttribute("data-audit")) audit(Number(b.dataset.audit), b);
    else if (b.hasAttribute("data-option")) {
      choice = Number(b.dataset.option);
      simulation();
    } else if (b.hasAttribute("data-menu")) {
      const x = q(".mobile-links");
      x.hidden = !x.hidden;
      b.setAttribute("aria-expanded", String(!x.hidden));
    }
  });
  window.UI = {
    data,
    q,
    qa,
    esc,
    icon,
    euros,
    decimal,
    num,
    chip,
    time,
    minutes,
    hh,
    state,
    save,
    panel,
    close,
    toast,
    dateLocal,
    audit
  };
})();
