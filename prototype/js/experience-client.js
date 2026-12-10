(() => {
  const experience = document.querySelector(".client-experience");
  if (!experience) return;

  const forms = experience.querySelectorAll("form[data-client-pending]");
  const pending = new Map();
  const draftFields = "[data-client-draft-field]:is(input[type='date'], input[type='number'], select:not([multiple]))[name]";
  const draftLifetime = 30 * 60 * 1000;
  const draftKey = (name) => "karukera:client:brouillon:" + name;

  for (const print of experience.querySelectorAll("button[data-client-print]")) {
    print.hidden = false;
  }

  function clearDrafts() {
    try {
      for (const review of experience.querySelectorAll("[data-client-draft-clear]")) {
        sessionStorage.removeItem(draftKey(review.dataset.clientDraftClear));
      }
    } catch {
      // The server-rendered form also works when the browser restricts storage.
    }
  }

  for (const form of experience.querySelectorAll("form[data-client-draft]")) {
    try {
      const key = draftKey(form.dataset.clientDraft);
      const draft = JSON.parse(sessionStorage.getItem(key));
      if (!draft) continue;
      if (!Number.isFinite(draft.time) || Date.now() - draft.time > draftLifetime) {
        sessionStorage.removeItem(key);
        continue;
      }
      for (const field of form.querySelectorAll(draftFields)) {
        const value = draft.values?.[field.name];
        if (typeof value !== "string") continue;
        if (field.tagName === "SELECT" && !Array.from(field.options).some((option) => option.value === value)) continue;
        field.value = value;
      }
    } catch {
      // A stale or inaccessible tentative draft leaves the server defaults intact.
    }
  }
  clearDrafts();

  function rememberDraft(event) {
    const field = event.target;
    if (!(field instanceof Element) || !field.matches(draftFields)) return;
    if ((field.tagName === "SELECT") !== (event.type === "change")) return;
    const form = field.form;
    if (!form?.hasAttribute("data-client-draft")) return;
    const choices = Array.from(form.querySelectorAll(draftFields), (item) => [item.name, item.value]);
    try {
      sessionStorage.setItem(draftKey(form.dataset.clientDraft), JSON.stringify({
        time: Date.now(),
        values: Object.fromEntries(choices),
      }));
    } catch {
      // Native navigation and PHP submission do not depend on tentative storage.
    }
  }
  experience.addEventListener("input", rememberDraft);
  experience.addEventListener("change", rememberDraft);

  for (const form of forms) {
    const status = form.querySelector("[data-client-status]");
    if (status) status.hidden = false;
  }

  experience.addEventListener("submit", (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) ||
        !form.hasAttribute("data-client-pending") || form.method !== "post") return;
    if (pending.has(form)) {
      event.preventDefault();
      return;
    }

    const button = event.submitter;
    const disabled = button?.getAttribute("aria-disabled");
    const status = form.querySelector("[data-client-status]");
    form.setAttribute("data-client-pending-active", "");
    // Keep the native submitter eligible for inclusion in the POST payload.
    button?.setAttribute("aria-disabled", "true");
    if (status) {
      status.textContent = form.dataset.clientPending || "Traitement en cours…";
    }
    const timer = status ? window.setTimeout(() => {
      status.textContent = "L’opération prend plus de temps que prévu.";
    }, 6000) : null;
    pending.set(form, { button, disabled, status, timer });
  });

  window.addEventListener("pageshow", () => {
    clearDrafts();
    for (const [form, state] of pending) {
      window.clearTimeout(state.timer);
      form.removeAttribute("data-client-pending-active");
      if (state.button) {
        if (state.disabled === null) {
          state.button.removeAttribute("aria-disabled");
        } else {
          state.button.setAttribute("aria-disabled", state.disabled);
        }
      }
      if (state.status) state.status.textContent = "";
    }
    pending.clear();
  });

  experience.addEventListener("click", (event) => {
    if (event.defaultPrevented || !(event.target instanceof Element)) return;
    if (event.target.closest("[data-client-print]")) {
      window.print();
      return;
    }
    const close = event.target.closest("[data-client-dialog-close]");
    if (close) {
      const current = close.closest("dialog[open]");
      if (typeof current?.close === "function") current.close();
      return;
    }

    const link = event.target.closest("summary[data-client-dialog]");
    if (!link || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey ||
        event.shiftKey || (link.target && link.target !== "_self") ||
        link.hasAttribute("download")) return;
    const dialog = document.getElementById(link.dataset.clientDialog);
    if (dialog?.tagName !== "DIALOG" || !experience.contains(dialog) ||
        typeof dialog.showModal !== "function" || experience.querySelector("dialog[open]")) return;
    const inline = link.parentElement?.querySelector("dl");
    const body = dialog.querySelector("[data-client-dialog-body]");
    if (!inline || !body) return;
    try {
      if (!body.hasChildNodes()) body.append(inline.cloneNode(true));
      dialog.showModal();
    } catch {
      return;
    }
    event.preventDefault();

    dialog.querySelector("[data-client-dialog-focus]")?.focus({ preventScroll: true });
    dialog.addEventListener("close", () => link.focus({ preventScroll: true }), { once: true });
  });
})();
