(() => {
  "use strict";
  const {
    data,
    q,
    qa,
    esc,
    icon,
    chip,
    euros,
    decimal,
    state,
    save,
    toast,
    dateLocal
  } = UI;
  let day = dateLocal(),
    cartMode = new URLSearchParams(location.search).has("panier"),
    currentSale = "",
    op = "recette";
  const signatures = [null, null],
    colors = ["#28523d", "#b96a46", "#c39a52", "#80987a"];
  const uid = () => Date.now().toString(36) + "-" + Math.random().toString(36).slice(2, 9);
  const sum = a => a.reduce((t, v) => t + v.c, 0);

  function dayData(s) {
    return (s.days || {})[day] || {
      opening: null,
      count: null,
      remise: 0,
      remarks: ""
    };
  }
  const opt = (items, first) => `<option value="">${first}</option>` + items.map(v =>
    `<option>${esc(v)}</option>`).join("");

  function m(s) {
    const r = s.receipts.filter(x => x.date === day),
      d = s.expenses.filter(x => x.date === day),
      a = dayData(s),
      total = sum(r);
    const cashIn = sum(r.filter(x => x.mode === "Espèces")),
      cashOut = sum(d.filter(x => x.mode === "Espèces"));
    const expected = a.opening == null || d.some(x => !x.mode) ? null : a.opening + cashIn - cashOut - a
      .remise;
    return {
      r,
      d,
      a,
      total,
      expected,
      difference: expected == null || a.count == null ? null : a.count - expected
    };
  }
  const moneyInput = (id, label, c = null) =>
    `<label>${label}<input type="text" inputmode="decimal" id="${id}" autocomplete="off" value="${c==null?"":(c/100).toFixed(2).replace(".",",")}"></label>`;

  function form(s) {
    const sale = (s.sales || []).find(x => x.id === currentSale),
      useCart = cartMode && s.cart.length > 0 && !sale;
    const cartTotal = s.cart.reduce((t, v) => t + v.c * v.q, 0);
    const rest = sale ? sale.total - sum(s.receipts.filter(v => v.sale === sale.id)) : null;
    if (op === "depense")
    return `<h3>Consigner une dépense</h3><div class="form-grid cash-form">${moneyInput("movement-amount","Montant décaissé (€)")}<label>Mode utilisé<select id="movement-mode">${opt(data.modes,"Non renseigné")}</select></label><label class="span-all">Libellé observé<input id="movement-label" maxlength="85"></label></div>`;
    return `<h3>Consigner une perception</h3>${useCart?`<div class="notice green">Panier du guichet · ${s.cart.map(x=>esc(x.nom)+" × "+x.q).join(", ")} · <b>${euros(cartTotal)}</b></div>`:""}<div class="form-grid cash-form"><label class="span-all">Rattachement<select id="movement-sale"><option value="">${useCart?"Panier du guichet":"Perception indépendante"}</option>${(s.sales||[]).map(v=>`<option value="${esc(v.id)}" ${v.id===currentSale?"selected":""}>${esc(v.label)} · reste ${euros(v.total-sum(s.receipts.filter(x=>x.sale===v.id)))}</option>`).join("")}</select></label>${moneyInput("movement-amount","Somme perçue (€)",sale?rest:(useCart?cartTotal:null))}<label>Mode de règlement<select id="movement-mode">${opt(data.modes,"Choisir un mode")}</select></label><label>Nature du versement<select id="movement-nature">${data.natures.map(v=>`<option ${sale&&v==="Solde"?"selected":""}>${v}</option>`).join("")}</select></label><label>Rubrique attestée<select id="movement-category">${opt(data.rubriques,"À ventiler")}</select></label><label class="span-all">Libellé ou repère de pièce<input id="movement-label" maxlength="85" value="${esc(sale?sale.label:useCart?s.cart.map(x=>x.nom).join(" + "):"")}"></label></div>${sale?`<p class="fine">Reste connu avant perception · ${euros(rest)}</p>`:""}`;
  }

  function matrix(rows) {
    const row = (name, list) =>
      `<tr><th scope="row">${esc(name)}</th>${data.modes.map(mode=>`<td>${euros(sum(list.filter(x=>x.mode===mode)))}</td>`).join("")}<td>${euros(sum(list))}</td></tr>`;
    return `<div class="table-scroll" tabindex="0" aria-label="Feuille par rubrique et mode"><table class="fin-table"><thead><tr><th>Activité</th>${data.modes.map(v=>`<th>${v}</th>`).join("")}<th>Total</th></tr></thead><tbody>${data.rubriques.map(v=>row(v,rows.filter(x=>x.cat===v))).join("")}</tbody><tfoot>${row("Sous-totaux ventilés",rows.filter(x=>x.cat))}${row("À ventiler",rows.filter(x=>!x.cat))}${row("TOTAL",rows)}</tfoot></table></div>`;
  }

  function forms(s, x) {
    return `<section class="cash-section"><div class="status-head"><h2>Saisie de caisse</h2>${chip(13)}</div><div class="filters"><button data-op="recette" aria-pressed="${op==="recette"}">Encaissement</button><button data-op="depense" aria-pressed="${op==="depense"}">Dépense</button></div>${form(s)}<p class="error-msg" id="cash-error" role="alert"></p><button class="btn solid" id="movement-add">${icon("plus")} ${op==="recette"?"Consigner la perception":"Consigner la dépense"}</button></section>`;
  }

  function signaturesMarkup() {
    return [0, 1].map(i =>
      `<div class="sign-box"><label>Emplacement ${i+1} · repère de démo<input id="sign-name-${i}" maxlength="35" value="${esc(signatures[i]&&signatures[i].nom||"")}"></label><canvas width="440" height="144" data-sign="${i}" aria-label="Zone de tracé ${i+1}"></canvas><span class="fine" id="sign-state-${i}">${signatures[i]?"Repère consigné":"Zone disponible"}</span><div class="actions"><button data-sign-type="${i}">Valider le repère</button><button data-sign-clear="${i}">Effacer</button></div></div>`
      ).join("");
  }

  function draw() {
    const s = state(),
      x = m(s),
      sales = (s.sales || []).filter(v => v.date === day);
    const products = {};
    sales.forEach(v => v.lines.forEach(l => products[l.nom] = (products[l.nom] || 0) + l.q * l.c));
    q("#cash-app").innerHTML =
      `<div class="inline-fields day-picker"><label class="field">Journée de caisse<input type="date" id="cash-day" value="${day}"></label><div class="fine">Feuille de démonstration · [p. 25]</div></div><div class="cash-stats">${[["Recettes constatées",x.total],["Dépenses saisies",sum(x.d)],["Espèces théoriques après remise",x.expected]].map(([t,v])=>`<div class="cash-stat"><small>${t}</small><strong>${euros(v)}</strong></div>`).join("")}</div><div class="cash-columns"><div><section class="cash-section"><div class="eyebrow"><i></i>Feuille historique</div><h2>Recettes par activité</h2>${matrix(x.r)}</section>${forms(s,x)}<section class="cash-section"><h2>Journal de la journée</h2><div class="ledger-list">${x.r.concat(x.d).length?x.r.concat(x.d).slice().reverse().map(v=>`<div class="cash-item"><span><b>${esc(v.label)}</b><br>${esc(v.nature||"Dépense")} · ${esc(v.mode||"Mode inconnu")}</span><b>${euros(v.c)}</b></div>`).join(""):'<p class="plain-empty">Aucun mouvement consigné pour cette journée.</p>'}</div></section></div><div><section class="cash-section"><div class="eyebrow"><i></i>Règlements</div><h2>Répartition par mode</h2><div class="split-bar">${data.modes.map((v,i)=>`<span style="width:${x.total?100*sum(x.r.filter(a=>a.mode===v))/x.total:0}%;background:${colors[i]}"></span>`).join("")}</div><ul class="mode-list">${data.modes.map((v,i)=>`<li><i class="swatch" style="background:${colors[i]}"></i>${v}<b>${euros(sum(x.r.filter(a=>a.mode===v)))}</b></li>`).join("")}</ul><hr><h3>Nature des versements</h3>${data.natures.map(v=>`<div class="money-row"><span>${v}</span><b>${euros(sum(x.r.filter(a=>a.nature===v)))}</b></div>`).join("")}</section><section class="cash-section"><h2>Ventes par produit</h2><p>Les lignes du panier figurent une fois, y compris lorsqu’un solde est perçu un autre jour.</p>${Object.keys(products).length?Object.entries(products).map(([k,v])=>`<div class="money-row"><span>${esc(k)}</span><b>${euros(v)}</b></div>`).join(""):'<div class="plain-empty">Aucune vente détaillée issue du guichet.</div>'}</section></div></div><section class="cash-section"><div class="eyebrow"><i></i>Fin de service</div><h2>Comptage et clôture</h2><div class="form-grid cash-form">${moneyInput("open-cash","Fond de caisse observé (€)",x.a.opening)}${moneyInput("remit-cash","Remise d’espèces effectuée (€)",x.a.remise)}${moneyInput("count-cash","Espèces comptées après remise (€)",x.a.count)}<label>Remarques<textarea id="cash-remarks" rows="1" maxlength="350">${esc(x.a.remarks)}</textarea></label></div><p class="fine">Écart = espèces comptées après remise − espèces théoriques au même instant.</p><p class="error-msg" id="close-error" role="alert"></p><div class="actions"><button class="btn outline" id="count-save">Consigner le comptage</button><span class="status-pill">Écart · ${euros(x.difference)}</span></div><h3 style="margin:20px 0 8px">Deux emplacements de signature</h3><p class="fine">Utilisez un tracé fictif ou un repère saisi. La procédure et les signataires habilités restent à définir. ${chip(13)}</p><div class="signature-grid">${signaturesMarkup()}</div><div class="actions"><span class="source">[p. 10] [p. 16] [p. 25]</span><button class="btn solid" id="closure-preview">Préparer la clôture ${icon("arrow")}</button></div></section>`;
    bindPads();
  }

  function bindPads() {
    qa("canvas[data-sign]").forEach(c => {
      const i = +c.dataset.sign,
        ctx = c.getContext("2d"),
        record = signatures[i];
      let drawing = false;
      if (record && record.image) {
        const im = new Image();
        im.onload = () => ctx.drawImage(im, 0, 0);
        im.src = record.image;
      }
      const point = e => {
        const b = c.getBoundingClientRect();
        return [(e.clientX - b.left) * c.width / b.width, (e.clientY - b.top) * c.height / b.height];
      };
      c.onpointerdown = e => {
        drawing = true;
        if (e.isTrusted) c.setPointerCapture(e.pointerId);
        const [a, b] = point(e);
        ctx.beginPath();
        ctx.moveTo(a, b);
        ctx.strokeStyle = "#183e2b";
        ctx.lineWidth = 2.6;
        ctx.lineCap = "round";
        ctx.lineTo(a + .15, b + .15);
        ctx.stroke();
      };
      c.onpointermove = e => {
        if (!drawing) return;
        ctx.lineTo(...point(e));
        ctx.stroke();
      };
      const finish = () => {
        if (!drawing) return;
        drawing = false;
        signatures[i] = {
          nom: q("#sign-name-" + i).value,
          image: c.toDataURL()
        };
        q("#sign-state-" + i).textContent = "Tracé de démonstration consigné";
      };
      c.onpointerup = finish;
      c.onpointercancel = finish;
    });
  }

  function record() {
    const s = state(),
      amount = decimal(q("#movement-amount").value),
      mode = q("#movement-mode").value,
      label = q("#movement-label").value.trim(),
      er = q("#cash-error");
    if (!amount || amount <= 0 || !label || (op === "recette" && !data.modes.includes(mode))) {
      er.textContent = "Indiquez un montant positif, un libellé et, pour une perception, son mode.";
      return;
    }
    const key = uid();
    if (op === "depense") {
      s.expenses.push({
        id: key,
        date: day,
        c: amount,
        mode,
        label
      });
    } else {
      let sale = (s.sales || []).find(v => v.id === currentSale);
      const attached = !sale && cartMode && s.cart.length > 0;
      if (attached) {
        const total = s.cart.reduce((t, v) => t + v.q * v.c, 0);
        sale = {
          id: uid(),
          label,
          date: day,
          total,
          lines: s.cart.slice()
        };
      }
      if (sale && amount > sale.total - sum(s.receipts.filter(v => v.sale === sale.id))) {
        er.textContent = "La perception dépasse le reste connu de cette vente.";
        return;
      }
      if (attached) {
        s.sales = s.sales || [];
        s.sales.push(sale);
        s.cart = [];
        cartMode = false;
      }
      const nature = q("#movement-nature").value;
      s.receipts.push({
        id: key,
        date: day,
        c: amount,
        mode,
        label,
        nature,
        cat: q("#movement-category").value,
        sale: sale ? sale.id : null
      });
    }
    save(s);
    currentSale = "";
    draw();
    toast(op === "depense" ? "Dépense consignée." : "Perception consignée dans la feuille.");
  }

  function saveCount() {
    const s = state(),
      raw = [q("#open-cash").value, q("#remit-cash").value, q("#count-cash").value];
    const vals = raw.map(v => v.trim() === "" ? null : decimal(v));
    if (vals.some((v, i) => v === null && raw[i].trim() !== "")) {
      q("#close-error").textContent = "Vérifiez les montants du comptage.";
      return false;
    }
    s.days = s.days || {};
    s.days[day] = {
      opening: vals[0],
      remise: vals[1] || 0,
      count: vals[2],
      remarks: q("#cash-remarks").value
    };
    save(s);
    return true;
  }
  document.addEventListener("change", e => {
    if (e.target.id === "cash-day" && e.target.value) {
      day = e.target.value;
      signatures.fill(null);
      draw();
    }
    if (e.target.id === "movement-sale") {
      currentSale = e.target.value;
      draw();
    }
  });
  document.addEventListener("click", ev => {
    const b = ev.target.closest("button");
    if (!b) return;
    if (b.hasAttribute("data-op")) {
      op = b.dataset.op;
      draw();
    } else if (b.id === "movement-add") record();
    else if (b.id === "count-save") {
      if (saveCount()) {
        draw();
        toast("Comptage enregistré pour la journée.");
      }
    } else if (b.hasAttribute("data-sign-type")) {
      const i = +b.dataset.signType,
        n = q("#sign-name-" + i).value.trim();
      if (!n) {
        q("#sign-state-" + i).textContent = "Saisissez un repère de démonstration.";
        return;
      }
      signatures[i] = Object.assign(signatures[i] || {}, {
        nom: n
      });
      q("#sign-state-" + i).textContent = "Repère consigné";
    } else if (b.hasAttribute("data-sign-clear")) {
      const i = +b.dataset.signClear;
      signatures[i] = null;
      const c = q('[data-sign="' + i + '"]');
      c.getContext("2d").clearRect(0, 0, c.width, c.height);
      q("#sign-name-" + i).value = "";
      q("#sign-state-" + i).textContent = "Zone disponible";
    } else if (b.id === "closure-preview") {
      if (!saveCount()) return;
      const x = m(state());
      UI.panel(
        `<div class="eyebrow"><i></i>Clôture de démonstration</div><h2 id="drawer-title">Relevé de fin de service</h2><p>Journée du ${day.split("-").reverse().join("/")}.</p>${[["Recettes",x.total],["Dépenses",sum(x.d)],["Fond d’ouverture",x.a.opening],["Espèces comptées",x.a.count],["Écart après remise",x.difference]].map(([k,c])=>`<div class="money-row"><span>${k}</span><b>${euros(c)}</b></div>`).join("")}<p class="notice">${signatures.filter(Boolean).length} emplacement(s) renseigné(s). Cet aperçu peut être préparé sans présumer les habilitations de clôture.</p>${x.a.remarks?`<p>${esc(x.a.remarks)}</p>`:""}${chip(13)}<button class="btn solid" data-close>Revenir à la feuille</button>`,
        b);
    }
  });
  draw();
})();
