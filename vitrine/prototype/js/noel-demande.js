(() => {
  const page = document.querySelector("[data-noel-demande]");
  const form = page?.querySelector("#noel-demande-form");
  if (!form) return;

  const formula = page.querySelector("#noel-formule");
  const workshopField = page.querySelector("#noel-atelier-field");
  const workshop = page.querySelector("#noel-atelier");
  const combined = page.querySelector("#noel-atelier-combine");
  const dateField = page.querySelector("#noel-dates");
  const instruction = page.querySelector("#noel-dates-consigne");
  const counter = page.querySelector("#noel-dates-compteur");
  const dates = [...dateField.querySelectorAll("input[type=checkbox]")];
  const profile = page.querySelector("#noel-profil");
  const error = page.querySelector("#noel-demande-erreur");
  const review = page.querySelector("#noel-demande-recapitulatif");
  const details = page.querySelector("#noel-detail-demande");
  const reviewError = page.querySelector("#noel-confirmation-erreur");
  const confirmation = page.querySelector("#noel-demande-confirmee");
  const expiresAt = Date.parse(page.dataset.expiration);

  function selection() {
    const option = formula.selectedOptions[0];
    if (!formula.value) return null;
    const { name, sessions, perDay, hours, price } = option.dataset;
    const dayCount = Number(sessions) / Number(perDay);
    return { name, sessions, hours, price, dayCount, combined: Number(perDay) > 1, allDates: dayCount === dates.length };
  }

  function selectedDates() {
    return dates.filter(date => date.checked);
  }

  function updateCounter() {
    const choice = selection();
    if (choice) counter.textContent = selectedDates().length + " sur " + choice.dayCount + (choice.dayCount === 1 ? " date sélectionnée" : " dates sélectionnées");
  }

  function setError(target, message = "") {
    target.textContent = message;
    target.hidden = !message;
  }

  function configure() {
    const choice = selection();
    const chooseWorkshop = Boolean(choice && !choice.combined);
    workshopField.hidden = !chooseWorkshop;
    workshop.disabled = !chooseWorkshop;
    workshop.required = chooseWorkshop;
    combined.hidden = !choice?.combined;
    dateField.hidden = !choice;
    for (const date of dates) {
      date.checked = Boolean(choice?.allDates);
      date.disabled = !choice || choice.allDates;
    }
    if (choice) {
      instruction.textContent = choice.allDates ? "Toutes les dates d’atelier sont incluses."
        : choice.dayCount === 1 ? "Choisissez une date." : "Choisissez " + choice.dayCount + " dates d’atelier.";
      updateCounter();
    }
    setError(error);
  }

  function expired() {
    return Date.now() >= expiresAt;
  }

  function showPanel(panel) {
    for (const section of [form, review, confirmation]) {
      section.hidden = section !== panel;
    }
    (panel === form ? formula : panel.querySelector("h2")).focus();
  }

  function renderDetails(choice, chosenDates) {
    const workshopLabels = choice.combined
      ? [...workshop.options].filter(option => option.value).map(option => option.dataset.label)
      : [workshop.selectedOptions[0].dataset.label];
    const rows = [
      ["Formule", choice.name],
      ["Ateliers", workshopLabels.join(" · ")],
      ["Dates", chosenDates.map(date => date.closest("label").querySelector("time").textContent).join(" · ")],
      ["Séances", choice.sessions + (choice.sessions === "1" ? " séance" : " séances") + " · " + choice.hours + " h"],
      ["Tarif de la formule", choice.price],
      ["Profil fictif", profile.selectedOptions[0].textContent],
    ];
    details.replaceChildren();
    for (const [label, value] of rows) {
      const term = document.createElement("dt");
      const content = document.createElement("dd");
      term.textContent = label;
      content.textContent = value;
      details.append(term, content);
    }
  }

  formula.addEventListener("change", configure);
  dateField.addEventListener("change", event => {
    const date = event.target;
    if (!dates.includes(date)) return;
    const choice = selection();
    if (choice.dayCount === 1 && date.checked) {
      dates.filter(other => other !== date).forEach(other => { other.checked = false; });
    }
    updateCounter();
    setError(error);
  });

  form.addEventListener("submit", event => {
    event.preventDefault();
    if (expired()) {
      setError(error, "Cette édition est terminée.");
      error.scrollIntoView({ block: "nearest" });
      return;
    }
    const choice = selection();
    const chosenDates = selectedDates();
    if (!choice || chosenDates.length !== choice.dayCount) {
      setError(error, choice?.dayCount === 1 ? "Choisissez une date d’atelier." : "Sélectionnez le nombre de dates demandé.");
      dates[0].focus();
      return;
    }
    renderDetails(choice, chosenDates);
    setError(reviewError);
    showPanel(review);
  });

  page.querySelector("#noel-modifier-demande").addEventListener("click", () => showPanel(form));
  page.querySelector("#noel-confirmer-demande").addEventListener("click", () => {
    if (expired()) {
      setError(reviewError, "Cette édition est terminée.");
      return;
    }
    showPanel(confirmation);
  });

  form.reset();
  configure();
  form.hidden = false;
})();
