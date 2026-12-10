(() => {
  const dialog = document.querySelector("#adm-dictee");
  if (!dialog) return;
  const get = selector => dialog.querySelector(selector);
  const title = get("#adm-voix-titre");
  const saisie = get("[data-saisie]");
  const apercu = get("[data-apercu]");
  const statut = get("[data-statut]");
  const reprise = get("[data-reprise]");
  const texte = get("textarea");
  const edits = new Map();
  const deselection = new Set();
  const cleStockage = "karukera:confirmation:" + dialog.dataset.csrf;
  const cleAttente = "karukera:actions:" + dialog.dataset.csrf;
  const repere = document.querySelector("header [data-adm-dictee] span");
  let proposition, cycle, requete, occupe = false, incertain = false;
  let declencheur, selectionEnCours = [], commande;
  const cleCapture = "karukera:capture:" + dialog.dataset.csrf;
  const cleDossier = "karukera:dossier-dicte:" + dialog.dataset.csrf;
  async function ouvrirCycle() {
    const ouvert = await appeler("ouvrir");
    commande = ouvert.commande;
    return ouvert.cycle;
  }
  async function envoyerCapture() {
    if (!texte.value.trim()) throw new Error("Saisissez votre instruction.");
    if (!cycle) cycle = await ouvrirCycle();
    const pending = JSON.parse(sessionStorage.getItem(cleCapture) || "null");
    if (pending && pending.commande !== commande) throw new Error("Vérifiez la commande précédente avant la prochaine saisie.");
    sessionStorage.setItem(cleCapture,JSON.stringify({cycle,commande}));
    get("[data-recu-capture]").replaceChildren();
    const r = await appeler("capturer",{cycle,commande,texte:texte.value});
    sessionStorage.removeItem(cleCapture);
    if (r.canonical_id) sessionStorage.setItem(cleDossier,JSON.stringify({cycle,commande}));
    commande = r.next_command;
    texte.value = "";
    get("[type=file]").value = "";
    afficherCapture(r);
  }
  function afficherCapture(r) {
    const bloc = get("[data-recu-capture]");
    bloc.replaceChildren();
    if (r.canonical_id && ["created","updated"].includes(r.execution_status)) {
      const lien = element("a", "Ouvrir la demande n° " + r.canonical_id, bloc);
      lien.href = "/admin/demandes/fiche?id=" + Number(r.canonical_id);
      lien.dataset.ficheCapture = "";
      bouton(bloc,"Commencer une nouvelle demande",() => traiter("Ouverture de la dictée…", async () => {
        sessionStorage.removeItem(cleDossier);
        cycle=await ouvrirCycle(); bloc.replaceChildren(); texte.value=""; informer("Prêt à dicter.");
      }));
      informer(r.execution_status === "created" ? "Demande enregistrée." : "Demande mise à jour.");
    } else informer(r.message || "Aucune écriture effectuée.");
    if (r.next_question) element("p", r.next_question, bloc);
    if (r.choix_reservation) bouton(bloc, "Réservation client", () => {
      texte.value = "réservation client";
      traiter("Saisie de la demande…",envoyerCapture);
    });
  }
  let generation = 0, lecturePage = 0;

  function informer(message, erreur = false) {
    statut.textContent = message;
    statut.classList.toggle("erreur", erreur);
    if (repere) repere.textContent = message === "Enregistrement en cours." ? "Micro actif"
      : occupe && message.endsWith("…") ? "Traitement…" : "Dicter";
  }
  function element(tag, contenu, parent) {
    const node = document.createElement(tag);
    if (contenu != null) node.textContent = contenu;
    parent?.append(node);
    return node;
  }
  function bouton(parent, label, action, principal = false) {
    const node = element("button", label, parent);
    node.type = "button";
    node.className = principal ? "btn solid" : "btn outline";
    node.onclick = action;
    return node;
  }
  function note(parent, prefixe, valeurs) {
    if (valeurs?.length) element("p", prefixe + valeurs.join(" · "), parent);
  }
  function chiffre(value, options) {
    if (value == null || value === "") return "À renseigner";
    if (options && Object.hasOwn(options, value)) return options[value];
    if (typeof value === "string" && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
      const date = new Date(value + "T12:00:00Z");
      if (Number.isNaN(date.getTime()) || date.toISOString().slice(0,10) !== value) {
        return value + " (date à vérifier)";
      }
      return new Intl.DateTimeFormat("fr-FR", {dateStyle:"full", timeZone:"UTC"}).format(date);
    }
    return String(value);
  }
  async function appeler(operation, params = {}, fichier) {
    const data = new FormData();
    data.set("csrf", dialog.dataset.csrf);
    data.set("operation", operation);
    for (const [k,v] of Object.entries(params)) if (v != null) data.set(k, typeof v === "object" ? JSON.stringify(v) : v);
    if (fichier) data.set("audio", fichier, fichier.name || "dictee.webm");
    const controle = new AbortController();
    requete = controle;
    const timeout = setTimeout(() => controle.abort(), operation === "transcrire" ? 95000 : 15000);
    try {
      const response = await fetch("/admin/dictee", { method:"POST", body:data, signal:controle.signal, headers:{Accept:"application/json"} });
      if (response.redirected) throw new Error("Session expirée. Rouvrez l’administration.");
      const json = response.headers.get("content-type")?.includes("application/json");
      if (!json) throw new Error(response.ok ? "Réponse du service illisible." : (await response.text()).slice(0,250));
      const result = await response.json();
      if (!response.ok) throw Object.assign(new Error(result.erreur || "Service indisponible."), {status:response.status});
      return result;
    } finally {
      clearTimeout(timeout);
      if (requete === controle) requete = null;
    }
  }
  const ref = () => ({proposition:proposition.id, revision:proposition.revision});
  async function traiter(message, travail) {
    if (occupe) return;
    const active = generation;
    occupe = true;
    dialog.setAttribute("aria-busy","true");
    saisie.inert = apercu.inert = true;
    informer(message);
    try { await travail(); }
    catch (e) { if (dialog.open && generation === active) informer(e.name === "AbortError" ? "Délai dépassé. La saisie est conservée." : e.message, true); }
    finally { if (generation === active) { occupe = false; saisie.inert = apercu.inert = false; dialog.removeAttribute("aria-busy"); } }
  }
  async function preparer() {
    if (!texte.value.trim()) throw new Error("Saisissez votre demande avant de préparer l’aperçu.");
    if (proposition) {
      proposition = await appeler("reformuler",{...ref(),texte:texte.value});
      edits.clear(); deselection.clear();
    } else {
      if (!cycle) cycle = await ouvrirCycle();
      proposition = await appeler("preparer", {cycle, texte:texte.value});
    }
    cycle = null;
    afficher();
    informer("Aperçu prêt. Vérifiez les actions avant l’enregistrement.");
  }
  async function transcrire(fichier) {
    await traiter("Transcription en cours…", async () => {
      if (!fichier?.size) throw new Error("Le fichier audio est vide. Choisissez un audio ou saisissez votre demande.");
      if (!cycle) cycle = await ouvrirCycle();
      const reponse = await appeler("transcrire", {cycle}, fichier);
      const brouillon = texte.value.trimEnd();
      texte.value = brouillon ? brouillon + "\n" + reponse.texte : reponse.texte;
      informer("Transcription reçue. Relisez-la puis envoyez votre instruction.");
    });
  }
  const fermerMicro = window.installerMicroDictee(dialog, transcrire, informer, async () => {
    if (!cycle) cycle = await ouvrirCycle();
    await appeler("demarrer_micro", {cycle});
  });
  get("[data-form-audio]").onsubmit = e => { e.preventDefault(); fermerMicro(); transcrire(e.currentTarget.audio.files[0]); };
  get("[data-form-texte]").onsubmit = e => {
    e.preventDefault(); fermerMicro();
    traiter("Compréhension de l’instruction…",e.submitter?.matches("[data-preparer-apercu]") ? preparer : envoyerCapture);
  };

  function champsAffiches(parent, champs, a, modification) {
    const libelles = {contact_nom:"Nom du contact", telephone:"Téléphone", courriel:"Courriel", activite:"Activité",
      date_souhaitee:"Date souhaitée", heure_souhaitee:"Heure souhaitée", heure_arrivee:"Heure d’arrivée",
      effectif_declare:"Effectif déclaré", collaborateur_id:"Responsable (n° de fiche)", ...a.libelles};
    function ligne(label, valeur, avant, options) {
      const precedent = modification ? chiffre(avant,options) + " → " : "";
      element("p", label + " · " + precedent + chiffre(valeur,options), parent);
    }
    for (const [cle,valeur] of Object.entries(champs || {})) {
      const avant = a.avant?.[cle];
      if ((cle === "participants" || cle === "adultes") && Array.isArray(valeur)) {
        const precedent = Array.isArray(avant) ? avant : [];
        let dernierRang = precedent.length;
        for (const [index,personne] of valeur.entries()) {
          const position = personne.id == null ? -1 : precedent.findIndex(p => p.id === personne.id);
          let rang = index + 1;
          if (modification) rang = position < 0 ? ++dernierRang : position + 1;
          const titre = (cle === "adultes" ? "Adulte " : "Cavalier ") + rang;
          const champsPersonne = {nom:"Nom",age:"Âge (ans)",poids:"Poids (kg)",taille:"Taille (cm)",niveau:"Niveau"};
          for (const [champ,label] of Object.entries(champsPersonne)) {
            if (Object.hasOwn(personne,champ) && (modification || personne[champ] != null)) {
              ligne(titre + " · " + label, personne[champ], precedent[position]?.[champ]);
            }
          }
          if (personne.meneur_ref) {
            const adulte = (champs.adultes || a.avant?.adultes || []).find(p => p.ref === personne.meneur_ref);
            element("p", titre + " · Adulte meneur · " + (adulte?.nom || "Identité à compléter"), parent);
          }
        }
      } else if (cle === "mentions" && valeur) {
        const heures = {heure_souhaitee_sans_date:"Heure souhaitée sans date",heure_arrivee_sans_date:"Heure d’arrivée sans date"};
        for (const [champ,mention] of Object.entries(valeur)) {
          ligne(heures[champ] || libelles[champ] || "Mention à vérifier", mention, avant?.[champ]);
        }
      } else if (typeof valeur !== "object" || valeur === null) {
        ligne(libelles[cle] || "Information déclarée", valeur, avant, a.options?.[cle]);
      }
    }
  }
  function editeur(parent, a) {
    const details = element("details", null, parent);
    element("summary", "Corriger les champs ou choisir la fiche", details);
    const brouillon = edits.get(a.id) || {champs:{}};
    details.open = edits.has(a.id) || a.etat !== "prete" || (a.operation === "modifier" && !Object.keys(a.champs).length);
    const fields = element("fieldset", null, details);
    element("legend", "Informations de la fiche", fields);
    if (a.choix?.length) {
      const label = element("label", "Fiche cible", fields);
      const select = element("select", null, label);
      select.add(new Option("Sélectionner la fiche", ""));
      for (const opt of a.choix) select.add(new Option(opt.libelle, opt.id));
      select.value = brouillon.cible || a.cible || "";
      select.onchange = () => { brouillon.cible = select.value; edits.set(a.id,brouillon); verifierSelection(); };
    }
    for (const [k,label] of Object.entries(a.libelles)) {
      const initial = Object.hasOwn(a.valeurs_editeur || {},k) ? a.valeurs_editeur[k]
        : Object.hasOwn(a.champs,k) ? a.champs[k] : a.avant[k];
      if (Array.isArray(initial) || (initial && typeof initial === "object")) continue;
      const choix = a.options?.[k];
      const valeur = Object.hasOwn(brouillon.champs,k) ? brouillon.champs[k] ?? "" : initial ?? "";
      const champ = element(choix ? "select" : "input", null, element("label", label, fields));
      if (choix) {
        champ.add(new Option("À renseigner", ""));
        for (const [code,nom] of Object.entries(choix)) champ.add(new Option(nom, code));
        if (valeur !== "" && !Object.hasOwn(choix,valeur)) champ.add(new Option(valeur + " (à vérifier)", valeur));
      }
      champ.value = valeur;
      champ.addEventListener(choix ? "change" : "input", () => {
        if (champ.value === String(initial ?? "")) delete brouillon.champs[k];
        else brouillon.champs[k] = champ.value || null;
        if (Object.keys(brouillon.champs).length || brouillon.cible) edits.set(a.id,brouillon);
        else edits.delete(a.id);
        verifierSelection();
      });
    }
    bouton(details, "Vérifier la correction", () => traiter("Vérification de la correction…", async () => {
      proposition = await appeler("reviser", {...ref(), numero:a.id, champs:brouillon.champs, cible:brouillon.cible});
      edits.delete(a.id);
      afficher();
      informer("Version " + proposition.revision + " prête à relire.");
    }));
  }
  function verifierSelection() {
    const valider = apercu.querySelector("[data-confirmer]");
    if (!valider) return;
    const ids = [...apercu.querySelectorAll("input[type=checkbox]:checked")].map(check => Number(check.value));
    const dependanceManquante = proposition.actions.some(a => ids.includes(a.id) &&
      a.dependances.some(id => !ids.includes(id) && proposition.actions.find(item => item.id === id)?.etat !== "executee"));
    valider.disabled = !ids.length || ids.some(id => edits.has(id)) || dependanceManquante || incertain;
    valider.textContent = "Confirmer et enregistrer (" + ids.length + ")";
  }
  function afficher() {
    saisie.hidden = true;
    apercu.hidden = false;
    apercu.replaceChildren();
    const sauve = proposition.actions.some(a => a.resultat);
    title.textContent = sauve ? "Résultat de l’enregistrement" : "Modifications proposées";
    title.focus();
    element("p", "Version " + proposition.revision + " · Heure de Guadeloupe", apercu);
    for (const a of proposition.actions) {
      const article = element("article", null, apercu);
      const r = a.resultat;
      const nom = a.libelle + (r ? " n° " + r.id : a.cible ? " n° " + a.cible : "");
      element("h3", a.id + ". " + (r ? nom : (a.operation === "creer" ? "Créer · " : a.operation === "modifier" ? "Modifier · " : "") + nom), article);
      if (a.texte) element("p", "« " + a.texte + " »", article);
      const badge = element("span", r ? r.statut : a.statut_attendu, element("p", null, article));
      badge.className = "adm-badge";
      if (a.etat === "conflit" || a.etat === "erreur") badge.dataset.tone = "danger";
      else if (a.etat === "a_preciser" || (r ? r.manques : a.manques)?.length || (r?.statut || a.statut_attendu || "").includes("à compléter")) badge.dataset.tone = "warning";
      else if (r) badge.dataset.tone = "success";
      if (a.simulation) champsAffiches(article,a.simulation,a,false);
      champsAffiches(article, r ? r.champs : a.champs, a, !r && a.operation === "modifier");
      note(article, "Informations à compléter · ", r ? r.manques : a.manques);
      note(article, "À vérifier · ", a.avertissements);
      note(article, "Dépend de l’action · ", a.dependances);
      if (r) {
        const actions = element("div", null, article);
        actions.className = "adm-voix-actions";
        const lien = element("a", "Ouvrir la fiche", actions);
        lien.href = r.url;
        lien.className = "btn outline";
        const incomplete = r.completude === "À compléter";
        bouton(actions,incomplete ? "Compléter maintenant" : "Modifier la fiche", () => traiter("Lecture de la fiche…", async () => {
          proposition = await appeler("complement",{...ref(),numero:a.id});
          edits.clear(); deselection.clear();
          afficher(); informer(incomplete ? "Complétez la fiche puis vérifiez votre correction." : "Modifiez les champs puis vérifiez votre correction.");
        }));
      } else if (a.etat !== "indisponible") {
        if (a.etat === "prete") {
          const label = element("label", null, article);
          label.className = "adm-selection";
          const check = element("input", null, label);
          check.type = "checkbox"; check.value = a.id; check.checked = !deselection.has(a.id);
          label.append("Enregistrer cette action");
          check.onchange = () => { if (check.checked) deselection.delete(a.id); else deselection.add(a.id); verifierSelection(); };
        }
        editeur(article,a);
      }
    }
    const actions = element("div", null, apercu);
    actions.className = "adm-voix-actions";
    if (proposition.actions.some(a => a.etat === "prete")) {
      const valider = bouton(actions, "", confirmer, true);
      valider.dataset.confirmer = "";
      verifierSelection();
    }
    if (!sauve && proposition.actions.every(a => a.texte !== "Complément manuel")) {
      bouton(actions, "Corriger le texte", () => {
        // Garder le même instant pour « demain » et invalider l’ancienne version côté serveur.
        texte.value = proposition.actions.map(a => a.texte).join(". ");
        apercu.hidden = true; saisie.hidden = false;
        get(".adm-micro").hidden = true; get("[data-form-audio]").hidden = true;
        title.textContent = "Corriger votre demande";
        informer("Relisez le texte puis préparez un nouvel aperçu.");
        texte.focus();
      });
    }
    bouton(actions, sauve ? "Plus tard" : "Annuler la proposition", fermer);
  }

  async function rafraichir() {
    const main = document.querySelector("main");
    if (!main || main.hasAttribute("data-ouvrir-dictee") || location.pathname.endsWith(".html")) return;
    const chemin = location.href;
    const lecture = ++lecturePage;
    try {
      const response = await fetch(chemin, {signal:AbortSignal.timeout(6000)});
      if (!response.ok || response.redirected || location.href !== chemin || lecture !== lecturePage) return;
      const fresh = new DOMParser().parseFromString(await response.text(), "text/html").querySelector("main");
      if (!fresh || !main.isConnected || location.href !== chemin || lecture !== lecturePage) return;
      // Garder les saisies et leurs versions, même quand la liste voisine a changé.
      if (!main.querySelector("form[method=post i]")) {
        // La liste reflète le filtre appliqué dans l’URL. Le formulaire peut déjà
        // contenir la prochaine recherche : conserver ses contrôles et leurs écouteurs.
        const filtres = [...main.querySelectorAll("form")].filter(form => form.method === "get");
        for (const nouveau of fresh.querySelectorAll("form")) {
          if (nouveau.method !== "get") continue;
          const index = filtres.findIndex(form => form.id === nouveau.id
            && form.getAttribute("action") === nouveau.getAttribute("action"));
          if (index < 0) continue;
          const [filtre] = filtres.splice(index, 1);
          const ancienVolet = filtre.closest("details"), nouveauVolet = nouveau.closest("details");
          if (ancienVolet && nouveauVolet) nouveauVolet.open = ancienVolet.open;
          nouveau.replaceWith(filtre);
        }
        main.replaceChildren(...fresh.childNodes);
      }
      else {
        for (const selector of ["[data-adm-refresh]",".coordination-list",".role-grid"]) {
          const sources = [...fresh.querySelectorAll(selector)];
          main.querySelectorAll(selector).forEach((current,i) => {
            if (sources[i] && !current.querySelector("input:not([type=hidden]),textarea,select") && !current.closest("form")) current.replaceWith(sources[i]);
          });
        }
      }
      document.dispatchEvent(new CustomEvent("adm:actualise"));
    } catch { informer("Enregistrement vérifié. L’actualisation de la page est disponible à sa prochaine ouverture."); }
  }
  function preuveEnAttente() {
    incertain = true; reprise.hidden = false;
    sessionStorage.setItem(cleStockage, JSON.stringify({id:proposition.id, selection:selectionEnCours}));
    verifierSelection();
  }
  function preuveRecue() {
    incertain = false; reprise.hidden = true; sessionStorage.removeItem(cleStockage);
    const restantes = proposition.actions.filter(a => a.etat !== "executee" && a.etat !== "indisponible");
    const attentes = JSON.parse(sessionStorage.getItem(cleAttente) || "{}");
    delete attentes[proposition.id];
    if (restantes.length && proposition.actions.some(a => a.resultat)) {
      attentes[proposition.id] = {expire:proposition.expire, nombre:restantes.length, date:proposition.reference};
    }
    sessionStorage.setItem(cleAttente, JSON.stringify(attentes));
    afficher();
  }
  function montrerEnAttente() {
    const liste = get("[data-en-attente]");
    liste.replaceChildren();
    const attentes = JSON.parse(sessionStorage.getItem(cleAttente) || "{}");
    for (const [id,recap] of Object.entries(attentes)) {
      if (Date.now() >= recap.expire * 1000) { delete attentes[id]; continue; }
      const heure = new Intl.DateTimeFormat("fr-FR",{hour:"2-digit",minute:"2-digit",timeZone:"America/Guadeloupe"}).format(new Date(recap.date));
      bouton(liste,"Reprendre les actions en attente (" + recap.nombre + ") · " + heure,
        () => traiter("Lecture des actions en attente…",async () => {
          proposition = await appeler("resultat",{proposition:id});
          afficher(); informer("Choisissez les actions à reprendre.");
        }));
    }
    sessionStorage.setItem(cleAttente, JSON.stringify(attentes));
  }
  async function reconcilier() {
    proposition = await appeler("resultat", {proposition:proposition.id});
    preuveRecue();
    informer(selectionEnCours.every(id => proposition.actions.some(a => a.id === id && a.resultat))
      ? "Enregistrement vérifié. Les fiches sont accessibles ci-dessous."
      : "Vérification terminée. Relisez le résultat de chaque action avant de reprendre.");
    void rafraichir();
  }
  function confirmer() {
    traiter("Enregistrement des actions sélectionnées…", async () => {
      selectionEnCours = [...apercu.querySelectorAll("input[type=checkbox]:checked")].map(n => Number(n.value));
      preuveEnAttente();
      try {
        proposition = await appeler("confirmer", {...ref(),selection:selectionEnCours});
      } catch (e) {
        informer("Vérification de l’enregistrement…");
        try {
          await reconcilier();
          if (e.status && e.status < 500) informer(e.message,true);
        } catch { informer("Résultat encore inconnu. Vérifiez l’enregistrement.",true); }
        return;
      }
      preuveRecue();
      informer(selectionEnCours.every(id => proposition.actions.some(a => a.id === id && a.resultat))
        ? "Enregistrement vérifié." : "Certaines actions demandent une nouvelle vérification.");
      void rafraichir();
    });
  }
  reprise.querySelector("button").onclick = () => traiter("Vérification de l’enregistrement…",reconcilier);
  async function ouvrir(trigger) {
    if (dialog.open) return;
    declencheur = trigger;
    dialog.showModal();
    if (proposition && incertain) return;
    title.textContent = "Votre demande"; saisie.hidden = false; apercu.hidden = true;
    get(".adm-micro").hidden = false; get("[data-form-audio]").hidden = false;
    edits.clear(); deselection.clear(); fermerMicro();
    montrerEnAttente();
    const precedent = sessionStorage.getItem(cleStockage);
    if (precedent) {
      const sauvegarde = JSON.parse(precedent);
      proposition = {id:sauvegarde.id}; selectionEnCours = sauvegarde.selection;
      saisie.hidden = true; incertain = true; reprise.hidden = false;
      await traiter("Vérification de l’enregistrement…",reconcilier);
      return;
    }
    await traiter("Ouverture de la dictée…",async () => {
      const dernier = JSON.parse(sessionStorage.getItem(cleCapture) || sessionStorage.getItem(cleDossier) || "null");
      get("[data-recu-capture]").replaceChildren();
      if (dernier) {
        const r = await appeler("recu_capture", dernier);
        if (r.canonical_id) {
          sessionStorage.removeItem(cleCapture);
          sessionStorage.setItem(cleDossier,JSON.stringify(dernier));
          afficherCapture(r);
          if (r.cycle) { cycle=r.cycle; commande=r.next_command; }
          else {
            sessionStorage.removeItem(cleDossier);
            cycle=await ouvrirCycle();
            informer("Résultat retrouvé. Ouvrez la fiche pour la compléter.");
          }
        } else if (r.execution_status==='not_requested' && r.next_command) {
          sessionStorage.removeItem(cleCapture);
          cycle=r.cycle; commande=r.next_command; afficherCapture(r);
        } else {
          cycle=dernier.cycle; commande=dernier.commande;
          informer(r.cycle ? "Aucun reçu pour le moment. Renvoyez l’instruction initiale avec cette même commande." : "Résultat encore inconnu. Vérifiez le dossier dans l’agenda avant toute nouvelle saisie.",true);
        }
      } else { cycle=await ouvrirCycle(); informer("Prêt à dicter."); }
    });
    if (dialog.open) get("[data-micro]").focus();
  }
  async function fermer() {
    if (occupe && incertain) { informer("Vérification de l’enregistrement en cours."); return; }
    fermerMicro();
    requete?.abort();
    if (proposition && !incertain && proposition.actions?.every(a => !a.resultat) && !occupe) {
      try { await appeler("annuler",ref()); } catch { /* Une proposition sans confirmation expire. */ }
    }
    if (!incertain) { proposition = null; cycle = null; texte.value = ""; get("[type=file]").value = ""; }
    generation++;
    occupe = false; saisie.inert = apercu.inert = false; dialog.removeAttribute("aria-busy");
    if (repere) repere.textContent = "Dicter";
    dialog.close();
    if (declencheur?.isConnected) declencheur.focus({preventScroll:true});
  }
  get("[data-fermer]").onclick = fermer;
  dialog.addEventListener("cancel", e => { e.preventDefault(); fermer(); });
  document.addEventListener("click", e => {
    const trigger = e.target.closest("a[data-adm-dictee]");
    if (trigger && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey) { e.preventDefault(); ouvrir(trigger); }
  });
  if (document.querySelector("[data-ouvrir-dictee]")) ouvrir(document.querySelector("main [data-adm-dictee]"));
})();
