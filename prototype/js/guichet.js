(() => {
  "use strict";
  const {
    q,
    esc,
    icon,
    chip,
    state,
    save,
    panel,
    close,
    euros,
    data,
    num,
    toast
  } = UI;
  const params = new URLSearchParams(location.search),
    publicMode = params.get("profil") === "organisateur";
  const products = ["lekol", "ti", "seminaire"],
    initial = params.get("produit");
  const f = {
    id: products.includes(initial) ? initial : "lekol",
    n: 15,
    adults: 0,
    date: "",
    org: "",
    notes: ""
  };

  function defaults() {
    f.n = f.id === "lekol" ? 15 : 10;
    f.adults = 0;
  }
  defaults();
  if (publicMode) {
    const nav = q(".fieldnav");
    if (nav) nav.hidden = true;
    document.body.dataset.audience = "organisateur";
    const current = q(".main-nav [aria-current]");
    if (current) current.removeAttribute("aria-current");
    q("#guichet-heading").innerHTML =
      '<header class="organizer-head"><img id="organizer-photo" alt="" src="assets/ecole.webp"><div><div class="eyebrow light"><i></i>Organisateurs de groupes</div><h1>Une journée ensemble.</h1><p>Préparez votre demande pour une école, un anniversaire ou une entreprise.</p></div></header>';
  }

  function quick() {
    if (publicMode) {
      q("#quick-panel").hidden = true;
      return;
    }
    const s = state(),
      sum = s.cart.reduce((t, v) => t + v.q * v.c, 0);
    q("#quick-panel").innerHTML =
      `<section class="paper-panel"><div class="eyebrow"><i></i>Billetterie immédiate · simulation</div><h2 style="margin:7px 0 14px">Accès rapides</h2><div class="quick-grid">${[["chimen","ticket","Billet Chimen","45 € · un cavalier"],["photo","camera","Photographie","12 € · un cliché"],["sachet","bag","Sachet de nourrissage","2 € sur la fiche · audit #8"],["tour","horse","Tour en main","Formule à arbitrer · audit #3"]].map(([id,ico,t,sub])=>`<button class="quick" data-quick="${id}"><span><strong>${t}</strong><small>${sub}</small></span>${icon(ico)}</button>`).join("")}</div>${chip(8)} ${chip(17)}<div class="box"><div class="status-head"><h3>Panier du guichet</h3><strong>${euros(sum)}</strong></div>${s.cart.length?s.cart.map(x=>`<div class="money-row"><span>${esc(x.nom)} × ${x.q}</span><span>${euros(x.q*x.c)} <button class="cart-remove" data-remove="${x.id}" aria-label="Retirer une unité de ${esc(x.nom)}">${icon("minus")}</button></span></div>`).join(""):'<p class="plain-empty">Choisissez un billet ou une photographie pour commencer.</p>'}<div class="actions"><a class="text-action" href="admin-caisse.html">Ouvrir la caisse ${icon("arrow")}</a><button id="to-cash" class="btn solid" ${s.cart.length?"":"disabled"}>Préparer l’encaissement</button></div></div></section>`;
  }
  const product = () => data.produits.find(x => x.id === f.id);
  const accepted = () => f.id === "ti" ? num(f.n, 1, Number.MAX_SAFE_INTEGER) : num(f.n, f.id === "lekol" ?
    15 : 10, f.id === "lekol" ? 30 : 20);

  function estimate() {
    return f.id !== "ti" && accepted() ? f.n * product().centimes : null;
  }

  function preview() {
    const p = product(),
      v = estimate();
    q("#quote-preview").innerHTML =
      `<div class="quote-preview-head"><div class="eyebrow"><i></i>Aperçu du devis</div><h2 style="margin:8px 0">${esc(p.nom)}</h2><p>${esc(f.org||"Organisme à renseigner")} · ${esc(f.date?f.date.split("-").reverse().join("/"):"Date à préciser")}</p></div><ul class="quote-lines"><li><span>${f.id==="seminaire"?"Participants":"Enfants"}</span><b>${esc(f.n)}</b></li>${f.id==="lekol"?`<li><span>Accompagnateurs de l’établissement</span><b>${esc(f.adults)} · gratuits</b></li>`:""}<li><span>Base documentaire</span><b>${esc(p.prix)}</b></li></ul><div class="money-row total-row"><b>Estimation</b><span class="big-price">${euros(v)}</span></div><p class="fine">${f.id==="ti"?"Forfait et acompte à arbitrer.":"Devis de démonstration, soumis aux conditions adoptées."}</p>${f.id==="ti"?chip(2):chip(1)}${f.notes?`<p class="box">${esc(f.notes)}</p>`:""}<p class="source">${p.p.map(x=>"[p. "+x+"]").join(" ")}</p>`;
  }

  function editor() {
    const p = product();
    if (publicMode) q("#organizer-photo").src = "assets/" + p.image + ".webp";
    q("#quote-editor").innerHTML =
      `<div class="eyebrow"><i></i>Votre groupe</div><h2 style="margin:8px 0">Composer la demande</h2><div class="form-grid"><label class="span-all">Prestation<select id="quote-product">${products.map(id=>`<option value="${id}" ${id===f.id?"selected":""}>${esc(data.produits.find(x=>x.id===id).nom)}</option>`).join("")}</select></label><label>Organisation ou groupe<input id="org" maxlength="75" value="${esc(f.org)}"></label><label>Date souhaitée<input type="date" id="quote-date" value="${esc(f.date)}"></label><label>${f.id==="seminaire"?"Participants":"Enfants, enfant fêté compris".replace(", enfant fêté compris",f.id==="ti"?", enfant fêté compris":"")}<input type="number" id="quote-count" min="1" step="1" value="${esc(f.n)}"></label>${f.id==="lekol"?`<label>Accompagnateurs scolaires<input type="number" id="quote-adults" min="0" value="${esc(f.adults)}"></label>`:""}<label class="span-all">${f.id==="seminaire"?"Objectifs et programme souhaité":"Précisions pour l’accueil"}<textarea id="quote-notes" rows="2" maxlength="550">${esc(f.notes)}</textarea></label></div><div class="notice green">${esc(p.details)}</div>${chip(f.id==="ti"?2:7)}<p class="error-msg" id="quote-error" role="alert"></p><div class="actions"><button type="button" id="print-quote" class="btn outline">${icon("printer")} Imprimer l’aperçu</button><button type="button" id="quote-save" class="btn solid">Consigner la demande ${icon("check")}</button></div>`;
    preview();
  }
  document.addEventListener("input", e => {
    const map = {
      org: "org",
      "quote-count": "n",
      "quote-adults": "adults",
      "quote-date": "date",
      "quote-notes": "notes"
    };
    if (map[e.target.id]) {
      f[map[e.target.id]] = e.target.value;
      q("#quote-error").textContent = "";
      preview();
    }
  });
  document.addEventListener("change", e => {
    if (e.target.id === "quote-product") {
      f.id = e.target.value;
      defaults();
      editor();
    }
  });
  document.addEventListener("click", e => {
    const b = e.target.closest("button");
    if (!b) return;
    const s = state();
    if (b.hasAttribute("data-quick")) {
      const t = b.dataset.quick;
      if (t === "sachet" || t === "tour") {
        UI.audit(t === "sachet" ? 8 : 3, b);
        return;
      }
      const ref = t === "photo" ? {
        id: "photo",
        nom: "Photographie imprimée",
        c: data.prix.photo
      } : {
        id: "chimen",
        nom: "Chimen a Chouval",
        c: data.produits[0].centimes
      };
      const prev = s.cart.find(x => x.id === ref.id);
      if (prev) prev.q++;
      else s.cart.push(Object.assign(ref, {
        q: 1
      }));
      save(s);
      quick();
      toast("Article ajouté au panier de démonstration.");
    } else if (b.hasAttribute("data-remove")) {
      const a = s.cart.find(x => x.id === b.dataset.remove);
      if (a) a.q--;
      s.cart = s.cart.filter(x => x.q > 0);
      save(s);
      quick();
    } else if (b.id === "to-cash") {
      if (!s.cart.length) return;
      location.href = "admin-caisse.html?panier=1";
    } else if (b.id === "print-quote") {
      document.body.classList.add("print-quote");
      window.print();
      document.body.classList.remove("print-quote");
    } else if (b.id === "quote-save") {
      const er = q("#quote-error");
      if (!f.org.trim() || !f.date) {
        er.textContent = "Renseignez un organisme et une date souhaitée.";
        return;
      }
      if (!num(f.n, 1, Number.MAX_SAFE_INTEGER) || f.id === "lekol" && !num(f.adults, 0, Number
          .MAX_SAFE_INTEGER)) {
        er.textContent = "Renseignez des effectifs entiers valides.";
        return;
      }
      const item = {
        produit: f.id,
        effectif: +f.n,
        date: f.date,
        estimation: estimate()
      };
      s.quotes.push(item);
      save(s);
      panel(
        `<div class="tile-icon">${icon("check")}</div><h2 id="drawer-title">Demande de groupe consignée</h2><p>${esc(product().nom)} · ${esc(f.n)} ${f.id==="seminaire"?"participants":"enfants"} · ${euros(estimate())}.</p><p class="notice">${estimate()===null?"L’équipe doit instruire cette formule ou cet effectif.":"Le devis reste un aperçu. La réservation et l’encaissement sont des opérations distinctes."}</p><button class="btn solid" data-close>Retour au devis</button>`,
        b);
    }
  });
  quick();
  editor();
})();
