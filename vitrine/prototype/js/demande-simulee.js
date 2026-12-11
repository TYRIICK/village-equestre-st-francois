import { createDemoRequestAdapter } from "/js/demande-adaptateur.js";

(() => {
  const page = document.querySelector("[data-sim-offer]");
  if (!page) return;

  const offer = page.dataset.simOffer;
  const day = page.dataset.simDay;
  const agendaAction = page.dataset.agendaAction;
  const adapter = createDemoRequestAdapter(offer);
  const key = (agendaAction ? "haras:agenda-essai:v1:" : "haras:demande-simulee:v1:") + offer;
  const find = id => document.getElementById("sim-" + id);
  const form = find("form");
  const steps = Array.from(form.querySelectorAll("[data-sim-step]"));
  const fields = Array.from(form.querySelectorAll("input, textarea, select:not(#sim-fault)"));
  const next = find("next");
  const previous = find("back");
  const error = find("error");
  const slot = find("slot");
  const level = find("niveau");
  const requestedSlot = slot.querySelector("option[selected]")?.value;
  const booker = find("booker");
  const role = find("role");
  const groupFields = Array.from(form.querySelectorAll("[data-sim-group-field]"));
  const groupCounts = groupFields.filter(field => field.type === "number");
  const comment = find("comment");
  const fault = find("fault");
  const verification = find("verify");
  const storedFields = fields.filter(field => field !== comment);
  let step = 0;
  let unavailable = [];
  let completed = null;
  let busy = false;
  let uncertain = false;
  let dateOffset = 0;

  function identifier() {
    const bytes = crypto.getRandomValues(new Uint8Array(12));
    return "DEMO-" + Array.from(bytes, n => n.toString(16).padStart(2, "0")).join("");
  }
  let id = identifier();

  function save() {
    try {
      sessionStorage.setItem(key, JSON.stringify({
        day, step, id, unavailable, dateOffset, uncertain,
        completed: completed && {
          identifiant: completed.identifiant, reference: completed.reference,
          avisDepose: completed.avisDepose, creneau: completed.creneau,
        },
        fields: Object.fromEntries(storedFields.map(field => [field.id, field.value])),
      }));
    } catch { /* The active simulation also works in memory. */ }
  }

  function restore() {
    try {
      const draft = JSON.parse(sessionStorage.getItem(key));
      if (!draft || !/^DEMO-[0-9a-f]{24}$/.test(draft.id)) return;
      if (draft.day !== day && !(agendaAction && draft.uncertain === true)) return;
      id = draft.id;
      step = Number.isInteger(draft.step) && steps[draft.step] ? draft.step : 0;
      unavailable = Array.isArray(draft.unavailable) ? draft.unavailable : [];
      dateOffset = Number.isSafeInteger(draft.dateOffset) && draft.dateOffset >= 0 ? draft.dateOffset : 0;
      for (const field of storedFields) {
        if (typeof draft.fields?.[field.id] === "string") field.value = draft.fields[field.id];
      }
      if (draft.completed?.identifiant === id) completed = draft.completed;
      uncertain = !completed && draft.uncertain === true;
      if (groupFields.length && typeof draft.fields?.["sim-riders"] === "string") {
        // The earlier form counted riders. Ask for the group headcount before reviewing it.
        if (["pied", "cavalier"].includes(draft.fields["sim-role"])) role.value = "present";
        if (!completed) step = Math.min(step, 2);
      }
    } catch { /* Ignore incomplete or unavailable session data. */ }
  }

  function showError(text) {
    error.textContent = text;
    error.hidden = !text;
  }

  function party() {
    const participants = {
      cavaliers: Number(find("riders").value),
      meneurs: Number(find("leaders")?.value || 0),
      accompagnateurs: Number(find("guests").value),
    };
    if (offer === "balad") {
      participants.adultes_a_cheval = Number(find("adults").value);
      participants.enfants_a_cheval = participants.cavaliers - participants.adultes_a_cheval;
    }
    return participants;
  }

  function partyError() {
    if (groupFields.length) {
      if (!groupCounts.every(field => Number.isSafeInteger(field.valueAsNumber))) return "Saisissez des effectifs entiers.";
      if (offer === "lekol" && role.value === "present" && find("accompagnateurs").valueAsNumber === 0) {
        return "Incluez le réservant parmi les accompagnateurs de l’établissement.";
      }
      if (offer === "seminaire" && find("non-montants").valueAsNumber > find("participants").valueAsNumber) {
        return "Le nombre de participants qui restent à pied doit être compris dans le total du groupe.";
      }
      return "";
    }

    const { cavaliers, meneurs, accompagnateurs } = party();
    if (![cavaliers, meneurs, accompagnateurs].every(Number.isSafeInteger)) return "Saisissez des effectifs entiers.";
    if (offer === "balad" && Number(find("adults").value) > cavaliers) return "Le nombre d’adultes à cheval doit être compris dans le total des cavaliers.";
    if (offer === "chimen" && meneurs !== cavaliers) return "Comptez un adulte meneur dédié par enfant. Ajoutez les autres adultes aux accompagnateurs à pied.";
    if (cavaliers + meneurs + accompagnateurs < 1) return "Ajoutez au moins une personne au groupe.";
    if (role.value === "cavalier" && cavaliers < 1) return "Incluez le réservant dans le nombre de cavaliers.";
    if (role.value === "pied" && meneurs + accompagnateurs < 1) return "Incluez le réservant parmi les personnes à pied.";
    return "";
  }

  function requestData() {
    const option = slot.selectedOptions[0];
    const request = {
      identifiant: id,
      statut: "À valider",
      simulation: true,
      offre: offer,
      creneau: {
        identifiant: agendaAction ? option.value : [offer, option.dataset.date, option.dataset.start].join("/"),
        date: option.dataset.date, debut: option.dataset.start, fin: option.dataset.end || null,
        fuseau: "America/Guadeloupe",
      },
      reservant: { profil: booker.value, participation: role.value },
      participants: groupFields.length
        ? Object.fromEntries(groupCounts.map(field => [field.dataset.simGroupField, field.valueAsNumber]))
        : party(),
      commentaire: comment.value.trim(),
    };
    const groupType = groupFields.find(field => field.tagName === "SELECT");
    if (groupType?.value) request.groupe = { [groupType.dataset.simGroupField]: groupType.value };
    if (level) request.niveau = level.value;
    return request;
  }

  function demoContract() {
    const { creneau, participants, groupe, commentaire } = requestData();
    const profile = booker.selectedOptions[0];
    const roleCode = { cavalier: "RIDER", pied: "WALKER", absent: "ABSENT", present: "GROUP_MEMBER" };
    return {
      offerId: offer,
      category: groupFields.length ? "GROUP_QUOTE" : offer === "chimen" ? "LED_RIDE" : "TRAIL_RIDE",
      slot: {
        slotId: creneau.identifiant, date: creneau.date, start: creneau.debut, end: creneau.fin,
        timeZone: creneau.fuseau,
      },
      booker: { role: roleCode[role.value], contact: { name: profile.textContent.trim(), email: profile.dataset.contact } },
      participants,
      group: groupe,
      level: find("aisance")?.value || undefined,
      comment: commentaire,
      idempotencyKey: id,
    };
  }

  function showBookerContact() {
    const address = booker.selectedOptions[0]?.dataset.contact;
    find("contact").textContent = address ? "Courriel fictif · " + address : "";
  }

  function renderFacts(target) {
    const option = slot.selectedOptions[0];
    const bookedSlot = agendaAction && completed ? completed.creneau : null;
    const slotLabel = bookedSlot
      ? bookedSlot.date.split("-").reverse().join("/") + " · " + bookedSlot.debut + (bookedSlot.fin ? " – " + bookedSlot.fin : "")
      : option?.textContent.trim() || "Créneau à choisir";
    const previousGroup = groupFields.length && Number.isSafeInteger(completed?.participants?.cavaliers);
    const participation = previousGroup ? completed.reservant.participation : role.value;
    const roleLabel = participation === "cavalier" && previousGroup ? "Monte à cheval"
      : participation === "pied" && previousGroup ? "Accompagne à pied" : role.selectedOptions[0].textContent;
    const rows = [
      ["Prestation", document.getElementById("titre-simulation").textContent],
      ["Créneau fictif", slotLabel],
      ["Réservant", booker.selectedOptions[0].textContent + " · " + roleLabel],
    ];
    const practice = find("aisance");
    const email = booker.selectedOptions[0]?.dataset.contact;
    if (email) rows.push(["Courriel fictif", email]);
    if (level?.value) rows.push(["Niveau déclaré", level.selectedOptions[0].textContent]);
    if (practice?.value) rows.push(["Aisance au pas", practice.selectedOptions[0].textContent]);
    if (offer === "balad" && !agendaAction) rows.push(["Encadrement fictif", "Avec un moniteur"]);
    if (previousGroup) {
      rows.push(["Cavaliers", completed.participants.cavaliers], ["Participants à pied", completed.participants.accompagnateurs]);
    } else if (groupFields.length) {
      for (const field of groupFields) {
        const value = field.tagName === "SELECT" ? field.selectedOptions[0].textContent : field.value;
        rows.push([field.labels[0].textContent, value]);
      }
    } else {
      rows.push([offer === "chimen" ? "Enfants à poney" : "Cavaliers", find("riders").value]);
      if (offer === "balad") rows.push(["Dont adultes à cheval", find("adults").value]);
      if (offer === "chimen") rows.push(["Adultes meneurs dédiés", find("leaders").value]);
      rows.push(["Autres participants à pied", find("guests").value]);
    }
    if (comment.value.trim()) {
      rows.push([offer === "ti" ? "Tranche d’âge et goûter" : offer === "seminaire" ? "Objectifs ou besoins du groupe" : "Commentaire", comment.value.trim()]);
    }
    target.replaceChildren(...rows.map(([name, value]) => {
      const item = document.createElement("div");
      const term = document.createElement("dt");
      const description = document.createElement("dd");
      term.textContent = name;
      description.textContent = value;
      item.append(term, description);
      return item;
    }));
  }

  function slotDate(offset) {
    const date = new Date(day + "T12:00:00Z");
    date.setUTCDate(date.getUTCDate() + offset);
    return date.toISOString().slice(0, 10);
  }

  function renderPlaces() {
    const info = find("places");
    if (!info) return;
    const option = slot.selectedOptions[0];
    if (level?.value && !slot.querySelector("option[data-start]:not(:disabled)")) {
      info.hidden = false;
      info.textContent = "Aucun créneau d’essai pour ce niveau.";
      return;
    }
    info.hidden = !option?.dataset.start;
    const count = Number(option?.dataset.places);
    info.textContent = info.hidden ? ""
      : option.disabled ? "Créneau indisponible."
      : count === 1 ? "1 place d’essai disponible." : count + " places d’essai disponibles.";
  }

  function render(focus = true) {
    for (const option of slot.options) {
      if (!option.dataset.start) continue;
      const date = agendaAction ? option.dataset.agendaDate : slotDate(dateOffset + Number(option.dataset.offset));
      option.dataset.date = date;
      option.hidden = Boolean(level?.value) && !option.dataset.niveaux.split(",").includes(level.value);
      option.disabled = option.hidden || unavailable.includes(option.value) || (agendaAction && option.dataset.places === "0");
      const end = option.dataset.end ? " – " + option.dataset.end : " · fin à préciser";
      option.textContent = date.split("-").reverse().join("/") + " · " + option.dataset.start + end
        + (option.disabled ? " · indisponible" : "");
    }
    if (slot.selectedOptions[0]?.hidden) slot.value = "";
    renderPlaces();
    const hasSlots = Array.from(slot.options).some(option => option.dataset.start && !option.disabled);
    find("more").hidden = Boolean(agendaAction) || hasSlots;
    find("empty").hidden = hasSlots;
    showBookerContact();
    const receipt = find("status");
    receipt.hidden = !completed;
    form.hidden = Boolean(completed);
    if (completed) {
      find("reference").textContent = completed.reference ?? id;
      if (agendaAction) {
        find("avis").textContent = completed.avisDepose
          ? "Avis déposé dans la boîte d’essai."
          : "L’avis d’essai est en attente de dépôt.";
      }
      renderFacts(find("receipt"));
      if (focus) receipt.querySelector("h2").focus();
      return;
    }
    steps.forEach((section, index) => {
      section.hidden = index !== step;
      section.querySelectorAll("select, input, textarea").forEach(field => { field.disabled = index !== step; });
    });
    find("progress").textContent = "Étape " + (step + 1) + " sur " + steps.length;
    previous.hidden = step === 0 || uncertain;
    previous.disabled = busy;
    next.hidden = uncertain;
    next.disabled = busy || (step === 0 && !hasSlots);
    verification.hidden = !uncertain;
    verification.disabled = busy;
    next.textContent = step < steps.length - 1 ? "Continuer"
      : agendaAction ? "Enregistrer la demande d’essai" : groupFields.length ? "Simuler la demande de devis" : "Simuler la demande";
    if (step === steps.length - 1) renderFacts(find("facts"));
    if (focus) steps[step].querySelector("h2").focus();
  }

  function navigate(target, push = true) {
    step = target;
    if (push) history.pushState({ demandeSimulee: id, etape: step }, "", "#etape-" + (step + 1));
    showError("");
    save();
    render();
  }

  async function submitDemo() {
    busy = true;
    next.disabled = previous.disabled = true;
    next.textContent = "Simulation en cours…";
    const incident = fault.value;
    fault.value = "";
    // The local adapter intentionally exchanges no network requests.
    await new Promise(resolve => setTimeout(resolve, 220));
    busy = false;
    if (incident === "indisponible") {
      unavailable.push(slot.value);
      slot.value = "";
      navigate(0);
      showError(find("more").hidden
        ? "Ce créneau fictif est devenu indisponible. Choisissez un autre horaire, votre saisie est conservée."
        : "Tous ces créneaux fictifs sont indisponibles. Consultez les autres dates, votre saisie est conservée.");
      return;
    }
    if (!navigator.onLine || incident === "reseau") {
      render(false);
      showError("Erreur réseau. Votre saisie est conservée. Réessayez lorsque la connexion est disponible.");
      return;
    }
    const result = adapter.submit(demoContract());
    if (incident === "reponse") {
      uncertain = true;
      save();
      render(false);
      showUncertainResponse();
      verification.focus();
      return;
    }
    finishDemo(result);
  }

  function finishDemo(result) {
    uncertain = false;
    completed = { identifiant: id, reference: result.requestId };
    showError("");
    save();
    render();
  }

  function showUncertainResponse() {
    showError(agendaAction
      ? "La réponse de l’agenda d’essai est inconnue. Vérifiez la demande avant de réessayer."
      : "La connexion a été coupée après l’envoi fictif. Vérifiez la demande avant de réessayer.");
  }

  verification.addEventListener("click", () => {
    if (busy || !uncertain) return;
    if (agendaAction) {
      verifyAgenda();
      return;
    }
    const result = adapter.check(id);
    if (result !== null) {
      finishDemo(result);
      return;
    }
    uncertain = false;
    save();
    render(false);
    showError("Aucune demande d’essai trouvée. Vous pouvez réessayer avec la même référence.");
    next.focus();
  });

  async function callAgenda(fields) {
    const response = await fetch(agendaAction, {
      method: "POST",
      body: new URLSearchParams({ csrf: page.dataset.agendaCsrf, ...fields }),
    });
    return { response, result: await response.json() };
  }

  function finishAgenda(result) {
    if (result?.statut !== "À valider" || !/^ESSAI-[0-9a-f]{12}$/.test(result.reference)
      || typeof result.creneau?.date !== "string") return false;
    uncertain = false;
    completed = {
      identifiant: id, reference: result.reference, avisDepose: result.avis_depose, creneau: result.creneau,
    };
    showError("");
    save();
    render();
    return true;
  }

  async function verifyAgenda() {
    busy = true;
    verification.disabled = true;
    try {
      const { response, result } = await callAgenda({ verifier: id });
      busy = false;
      if (response.ok && finishAgenda(result)) return;
      if (response.status === 404 && result.erreur === "demande_introuvable") {
        uncertain = false;
        const option = slot.selectedOptions[0];
        if (!option?.dataset.start || option.disabled) {
          slot.value = "";
          navigate(0);
        } else {
          save();
          render(false);
          next.focus();
        }
        showError("Aucune demande d’essai trouvée. Vous pouvez réessayer avec la même référence.");
        return;
      }
    } catch {
      // A failed lookup does not indicate whether the request was received.
    }
    busy = false;
    render(false);
    showError("Impossible de vérifier la demande pour le moment. Réessayez la vérification quand la connexion revient.");
    verification.focus();
  }

  async function submitAgenda() {
    const option = slot.selectedOptions[0];
    if (!option?.dataset.start || option.disabled) {
      slot.value = "";
      navigate(0);
      showError("Choisissez un créneau d’essai disponible.");
      return;
    }
    const request = requestData();
    busy = true;
    uncertain = true;
    save();
    next.disabled = previous.disabled = true;
    next.textContent = "Enregistrement…";
    try {
      const { response, result } = await callAgenda({ demande: JSON.stringify(request) });
      busy = false;
      if (response.ok && finishAgenda(result)) return;
      if (response.status >= 400 && response.status < 500 && result.erreur !== "demande_existante") {
        uncertain = false;
        if (result.erreur === "indisponible") {
          option.dataset.places = String(result.places);
          if (result.places === 0) unavailable.push(slot.value);
          slot.value = "";
          navigate(0);
        } else if (result.erreur === "niveau") {
          navigate(0);
        } else {
          save();
          render(false);
        }
        showError(result.message || "Vérifiez la demande avant de réessayer.");
        return;
      }
    } catch {
      // The response can fail after the request was recorded.
    }
    busy = false;
    render(false);
    showUncertainResponse();
    verification.focus();
  }

  restore();
  if (requestedSlot && !completed && !history.state?.demandeSimulee) {
    if (dateOffset !== 0) unavailable = [];
    dateOffset = 0;
    step = 0;
    const available = !unavailable.includes(requestedSlot);
    slot.value = available ? requestedSlot : "";
    save();
    if (!available) showError("Ce créneau d’essai est indisponible. Choisissez un autre horaire.");
  }
  history.replaceState({ demandeSimulee: id, etape: step }, "");
  render(false);
  if (uncertain) showUncertainResponse();
  booker.addEventListener("change", showBookerContact);
  find("more").addEventListener("click", () => {
    dateOffset += offer === "seminaire" ? 2 : 1;
    if (offer === "lekol") {
      while (![3, 4].includes(new Date(slotDate(dateOffset) + "T12:00:00Z").getUTCDay())) dateOffset++;
    }
    unavailable = [];
    navigate(0, false);
    slot.focus();
  });
  find("fallback").hidden = true;
  form.addEventListener("input", () => { showError(""); save(); });
  form.addEventListener("change", save);
  if (agendaAction) slot.addEventListener("change", renderPlaces);
  if (level) level.addEventListener("change", () => { render(false); save(); });
  form.addEventListener("submit", event => {
    event.preventDefault();
    if (busy || completed || uncertain) return;
    showError("");
    if (step === 0 && slot.selectedOptions[0]?.disabled) {
      showError("Sélectionnez un autre créneau disponible.");
      return;
    }
    if (step === 2) {
      const message = partyError();
      if (message) { showError(message); return; }
    }
    if (step < steps.length - 1) navigate(step + 1);
    else if (agendaAction) submitAgenda();
    else submitDemo();
  });
  previous.addEventListener("click", () => {
    if (!busy && step > 0) navigate(step - 1, false);
    history.replaceState({ demandeSimulee: id, etape: step }, "", "#etape-" + (step + 1));
  });
  window.addEventListener("popstate", event => {
    if (busy || completed || uncertain || event.state?.demandeSimulee !== id) return;
    // Forward navigation must revalidate each potentially edited step.
    const target = Math.min(step, event.state.etape);
    if (Number.isInteger(target) && steps[target]) navigate(target, false);
  });
  find("again").addEventListener("click", () => {
    completed = null;
    uncertain = false;
    unavailable = [];
    dateOffset = 0;
    id = identifier();
    form.reset();
    step = 0;
    history.replaceState({ demandeSimulee: id, etape: 0 }, "", location.pathname + location.search);
    navigate(0, false);
    if (agendaAction) location.replace(agendaAction);
  });
})();
