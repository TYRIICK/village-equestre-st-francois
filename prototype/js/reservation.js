(() => {
  "use strict";
  const {
    data,
    q,
    qa,
    esc,
    icon,
    euros,
    num,
    chip,
    time,
    state,
    save,
    toast,
    dateLocal
  } = UI;
  const allowed = ["chimen", "balad"],
    asked = new URLSearchParams(location.search).get("produit");
  const next = new Date();
  while ([1, 2].includes(next.getDay())) next.setDate(next.getDate() + 1);
  const startDate = [next.getFullYear(), String(next.getMonth() + 1).padStart(2, "0"), String(next.getDate())
    .padStart(2, "0")
  ].join("-");
  const f = {
    id: allowed.includes(asked) ? asked : "chimen",
    date: startDate,
    slot: 0,
    period: "Matinée",
    count: 1,
    extra: 0,
    photos: 0,
    step: 0,
    riders: [],
    done: false
  };
  const rider = () => ({
    nom: "",
    age: "",
    meneur: "",
    poids: "",
    taille: "",
    unitePoids: "",
    uniteTaille: "",
    niveau: "",
    tel: "",
    partenaire: ""
  });
  const prod = () => data.produits.find(p => p.id === f.id);
  const max = () => f.id === "chimen" ? 8 : 6;
  const key = (i = f.slot) => [f.date, f.id, f.id === "chimen" ? i : f.period].join("/");
  const used = i => Number(state().occupation[key(i)] || 0);

  function total() {
    const known = f.id === "balad" || f.count <= 2;
    const base = f.id === "balad" ? f.count * prod().centimes : (f.count ? prod().centimes : 0) + (f.count >
      1 ? data.prix.second : 0);
    const ex = f.id === "chimen" ? f.extra * data.prix.adulte + f.photos * data.prix.photo : 0;
    return {
      base: known ? base : null,
      ex,
      total: known ? base + ex : null
    };
  }

  function summary() {
    const t = total();
    q("#booking-summary").innerHTML =
      `<div class="eyebrow"><i></i>Votre récapitulatif</div><h2 style="margin:9px 0">${esc(prod().nom)}</h2><p class="fine">Demande en ligne · simulation</p><div class="summary-list"><div><span>Date souhaitée</span><b>${esc(f.date.split("-").reverse().join("/"))}</b></div><div><span>${f.id==="chimen"?"Départ":"Période"}</span><b>${f.id==="chimen"?time(data.departs[f.slot].heure):f.period}</b></div><div><span>Cavaliers × ${f.count}</span><b>${euros(t.base)}</b></div>${f.id==="chimen"?`<div><span>Meneurs inclus</span><b>${f.count}</b></div><div><span>Accompagnateurs × ${f.extra}</span><b>${euros(f.extra*data.prix.adulte)}</b></div><div><span>Photos × ${f.photos}</span><b>${euros(f.photos*data.prix.photo)}</b></div>`:""}<div class="total-row"><b>Estimation</b><strong class="big-price">${euros(t.total)}</strong></div></div>${!t.total&&f.count>2?chip(8):""}<p class="fine">Acompte et solde exigibles à confirmer. Aucun règlement dans cette démonstration.</p>${chip(13)}<details id="deposit-help"><summary>Un anniversaire en groupe ? ${icon("chevron")}</summary><p>Le forfait et l’acompte dépendent de la fiche retenue. Comparez les deux chiffrages dans le simulateur.</p>${chip(2)}<a class="text-action" href="admin-guichet-groupes.html?profil=organisateur&amp;produit=ti#devis">Préparer la demande de groupe ${icon("arrow")}</a></details><div class="source">${prod().p.map(p=>"[p. "+p+"]").join(" ")}</div>`;
  }
  const mobile = document.createElement("a");
  mobile.className = "mobile-total";
  mobile.href = "#booking-summary";
  mobile.setAttribute("aria-label", "Voir le récapitulatif de la demande");
  document.body.appendChild(mobile);

  function mobileSummary() {
    mobile.textContent = "Voir le récapitulatif · " + euros(total().total);
  }

  function nav() {
    q("#step-nav").innerHTML = ["La sortie", "Les cavaliers", "La demande"].map((t, i) =>
      `<button type="button" data-step="${i}" ${i>f.step||f.done?"disabled":""} ${i===f.step?'aria-current="step"':""}><strong>${i+1}</strong>${t}</button>`
      ).join("");
  }

  function counter(k, label) {
    return `<div class="count-row"><b>${label}</b><span class="counter"><button type="button" data-count="${k}" data-change="-1" aria-label="Diminuer · ${label}" ${f[k]<=(k==="count"?1:0)?"disabled":""}>${icon("minus")}</button><output>${f[k]}</output><button type="button" data-count="${k}" data-change="1" aria-label="Augmenter · ${label}" ${k==="count"&&f[k]>=max()?"disabled":""}>${icon("plus")}</button></span></div>`;
  }

  function slots() {
    return data.departs.map((s, i) => {
      const n = 8 - used(i);
      return `<button type="button" class="slot" data-slot="${i}" aria-pressed="${i===f.slot}"><strong>${time(s.heure)}</strong><small>${n} place${n===1?"":"s"} sur 8 dans la simulation</small><span class="meter"><b style="width:${n/8*100}%"></b></span></button>`;
    }).join("");
  }

  function stepOne() {
    return `<div class="eyebrow"><i></i>Choix de la sortie</div><h2>Quand souhaitez-vous venir ?</h2><div class="form-grid"><label>Expérience<select id="booking-product">${allowed.map(id=>`<option value="${id}" ${id===f.id?"selected":""}>${esc(data.produits.find(a=>a.id===id).nom)}</option>`).join("")}</select></label><label>Date souhaitée<input type="date" id="booking-date" value="${esc(f.date)}" min="${dateLocal()}"></label></div>${f.id==="chimen"?`<h3>Choisir un départ</h3><div class="slot-grid" id="slot-grid">${slots()}</div><p class="fine">Jauge documentaire de huit cavaliers. Les places affichées appartiennent au scénario local. ${chip(7)}</p>`:`<label>Période souhaitée<select id="period"><option ${f.period==="Matinée"?"selected":""}>Matinée</option><option ${f.period==="Fin d’après-midi"?"selected":""}>Fin d’après-midi</option></select></label><p class="fine">Six cavaliers maximum dans la fiche. Horaire exact et délai de 48 h à vérifier avec l’accueil. ${chip(12)}</p>`}<details><summary>Modifier l’occupation simulée ${icon("chevron")}</summary><label>Places déjà occupées sur ce créneau<input id="occupation" type="number" min="0" max="${max()}" value="${used(f.slot)}"></label><p class="fine">Sans saisie, le scénario commence à zéro.</p></details>${counter("count","Cavaliers")}${f.id==="chimen"?counter("extra","Accompagnateurs supplémentaires")+counter("photos","Photographies imprimées"):""}<p class="error-msg" id="booking-error" role="alert"></p><div class="actions"><a class="text-action" href="client-vitrine.html">${icon("back")} Catalogue</a><button class="btn solid" type="button" id="next-step">Les cavaliers ${icon("arrow")}</button></div>`;
  }

  function input(i, k, t) {
    const v = f.riders[i];
    return `<label>${t}<input data-rider="${i}" data-field="${k}" value="${esc(v[k])}" ${k==="age"?'type="number" min="0" step="1"':k==="tel"?'type="tel"':""}></label>`;
  }

  function stepTwo() {
    while (f.riders.length < f.count) f.riders.push(rider());
    let out =
      '<div class="eyebrow"><i></i>Fiches cavaliers</div><h2>Qui participe ?</h2><p class="fine">Les noms et mesures restent dans cet écran. Utilisez des informations fictives pour la présentation.</p>';
    for (let i = 0; i < f.count; i++) {
      out +=
        `<fieldset><legend>Cavalier ${i+1}</legend><div class="form-grid">${input(i,"nom","Nom ou repère de démonstration")}${input(i,"age","Âge en années")}${f.id==="chimen"?input(i,"meneur","Adulte meneur (repère)"):[input(i,"poids","Poids relevé (facultatif)"),input(i,"unitePoids","Unité de poids, si connue"),input(i,"taille","Taille relevée (facultatif)"),input(i,"uniteTaille","Unité de taille, si connue"),input(i,"niveau","Niveau déclaré"),input(i,"tel","Téléphone (facultatif)"),input(i,"partenaire","Partenaire, transcription libre")].join("")}</div><span id="rider-status-${i}" class="field-complete"></span></fieldset>`;
    }
    return out +
      `<p class="error-msg" id="booking-error" role="alert"></p><div class="actions"><button type="button" class="btn outline" data-step="0">${icon("back")} Sortie</button><button type="button" class="btn solid" id="next-step">Relire la demande ${icon("arrow")}</button></div>`;
  }

  function indicators() {
    f.riders.slice(0, f.count).forEach((v, i) => {
      const node = q("#rider-status-" + i);
      if (node) {
        const keys = f.id === "chimen" ? ["nom", "age", "meneur"] : ["nom", "age", "poids", "taille",
          "niveau"
        ];
        node.innerHTML = keys.map(k => `<i class="dot ${v[k]?"set":""}"></i>`).join("") + " " + keys
          .filter(k => v[k]).length + " / " + keys.length + " repères renseignés";
      }
    });
  }

  function review() {
    return `<div class="eyebrow"><i></i>Relecture</div><h2>Votre demande est prête</h2><div class="box"><h3>${esc(prod().nom)}</h3><p>${esc(prod().details)}</p></div>${f.riders.slice(0,f.count).map((v,i)=>`<div class="money-row"><span>Cavalier ${i+1}</span><b>${esc(v.nom)} · ${esc(v.age)} ans</b></div>`).join("")}<div class="notice">L’enregistrement conserve une demande de démonstration. La confirmation, la disponibilité réelle et la perception d’un paiement sont distinctes. ${chip(12)}</div><div class="actions"><button data-step="1" class="btn outline">${icon("back")} Modifier</button><button id="record-request" class="btn solid">Consigner la demande ${icon("check")}</button></div>`;
  }

  function view(focus = false) {
    nav();
    summary();
    mobileSummary();
    q("#booking-content").innerHTML = f.done ?
      `<div class="tile-icon">${icon("check")}</div><h2>Demande consignée</h2><p>Le scénario conserve le produit, le créneau et l’effectif. Aucune place réelle n’a été engagée.</p><div class="actions"><a class="btn solid" href="client-vitrine.html">Revoir les expériences ${icon("arrow")}</a></div>` :
      [stepOne, stepTwo, review][f.step]();
    if (f.step === 1) indicators();
    if (focus) {
      const h = q("#booking-content h2");
      h.tabIndex = -1;
      h.focus();
    }
  }

  function validate() {
    let msg = "";
    if (f.step === 0) {
      const day = new Date(f.date + "T12:00:00").getDay();
      if (!f.date || f.date < dateLocal()) msg = "Choisissez une date à partir d’aujourd’hui.";
      else if (f.id === "chimen" && [1, 2].includes(day)) msg =
        "La grille Chimen se déroule du mercredi au dimanche. Choisissez un de ces jours.";
      else if (f.count > max() - used(f.slot)) msg =
        "Le nombre de cavaliers dépasse les places restantes dans cette simulation.";
    } else {
      for (const [i, v] of f.riders.slice(0, f.count).entries()) {
        if (!v.nom.trim() || !num(v.age, 0, Number.MAX_SAFE_INTEGER)) {
          msg = "Renseignez le repère et l’âge du cavalier " + (i + 1) + ".";
          break;
        }
        if (+v.age < (f.id === "chimen" ? 3 : 10)) {
          msg = "L’âge du cavalier " + (i + 1) + " est inférieur à celui de la fiche.";
          break;
        }
        if (f.id === "chimen" && !v.meneur.trim()) {
          msg = "Indiquez l’adulte qui mène le poney du cavalier " + (i + 1) + ".";
          break;
        }
        if (f.id === "balad" && !v.niveau.trim()) {
          msg = "Indiquez le niveau déclaré pour examiner l’aisance au pas.";
          break;
        }
      }
      if (!msg && f.id === "chimen") {
        const m = f.riders.slice(0, f.count).map(v => v.meneur.trim().toLocaleLowerCase("fr"));
        if (new Set(m).size !== m.length) msg = "Chaque poney doit avoir son propre adulte meneur.";
      }
    }
    if (msg) {
      q("#booking-error").textContent = msg;
      return false;
    }
    return true;
  }
  document.addEventListener("input", ev => {
    const n = ev.target;
    if (n.hasAttribute("data-rider")) {
      f.riders[+n.dataset.rider][n.dataset.field] = n.value;
      indicators();
    }
  });
  document.addEventListener("change", ev => {
    const n = ev.target;
    if (n.id === "booking-product") {
      f.id = n.value;
      f.slot = 0;
      f.count = Math.min(f.count, max());
      f.extra = f.photos = 0;
      view();
    } else if (n.id === "booking-date") {
      f.date = n.value;
      view();
    } else if (n.id === "period") {
      f.period = n.value;
      view();
    } else if (n.id === "occupation") {
      if (!num(n.value, 0, max())) {
        n.value = used(f.slot);
        toast("Occupation hors de la jauge documentaire.");
        return;
      }
      const s = state();
      s.occupation[key()] = +n.value;
      save(s);
      view();
    }
  });
  document.addEventListener("click", ev => {
    const b = ev.target.closest("button");
    if (!b || b.disabled || f.done) return;
    if (b.hasAttribute("data-slot")) {
      f.slot = +b.dataset.slot;
      view();
    } else if (b.hasAttribute("data-count")) {
      const k = b.dataset.count;
      f[k] += +b.dataset.change;
      view();
    } else if (b.hasAttribute("data-step")) {
      f.step = +b.dataset.step;
      view(true);
    } else if (b.id === "next-step" && validate()) {
      f.step++;
      view(true);
    } else if (b.id === "record-request") {
      const s = state();
      s.requests.push({
        produit: f.id,
        date: f.date,
        effectif: f.count,
        creneau: f.id === "chimen" ? data.departs[f.slot].heure : f.period
      });
      save(s);
      f.done = true;
      view(true);
    }
  });
  view();
})();
