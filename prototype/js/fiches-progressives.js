(() => {
  function showPage(html, url) {
    const next = new DOMParser().parseFromString(html, "text/html");
    const content = next.querySelector("main[data-fiche-page]");
    const current = document.querySelector("main[data-fiche-page]");
    if (!content || !current) throw new Error("La session a expiré ou la fiche est inaccessible. Vérifiez votre connexion.");
    current.replaceWith(content);
    const pageName = next.querySelector(".admin-session-name");
    const previousName = document.querySelector(".admin-session-name");
    if (pageName && previousName) previousName.textContent = pageName.textContent;
    document.title = next.title;
    if (location.href !== url) history.pushState({ fiche: true }, "", url);
    const heading = content.querySelector("h1");
    if (heading) {
      heading.tabIndex = -1;
      heading.focus();
    }
  }

  function original(field) {
    if (field.tagName === "SELECT") {
      return (Array.from(field.options).find(option => option.defaultSelected) || field.options[0]).value;
    }
    return field.defaultValue;
  }

  async function reconcile(form, status) {
    const action = form.elements.action?.value;
    if (!form.elements.revision || !["modifier_collaborateur", undefined].includes(action)) return;
    if (location.pathname.endsWith("/nouvelle")) return;
    const url = action === "modifier_collaborateur"
      ? "/admin/coordination/collaborateur?id=" + encodeURIComponent(form.elements.id.value) : form.action;
    const latest = await fetch(url, { signal: AbortSignal.timeout(10000) });
    if (!latest.ok) return;
    const page = new DOMParser().parseFromString(await latest.text(), "text/html");
    const fresh = Array.from(page.querySelectorAll("form[data-fiche-form]")).find(
      item => item.elements.nom && item.elements.revision
    );
    if (!fresh) return;
    const changes = [];
    const conflict = document.createElement("ul");
    for (const field of fresh.querySelectorAll("input:not([type=hidden]), textarea, select")) {
      const current = form.elements.namedItem(field.name);
      if (!current || field.value === original(current)) continue;
      const label = current.labels?.[0]?.firstChild?.textContent?.trim() || field.name;
      const item = document.createElement("li");
      item.textContent = label + " · enregistré : " + (field.value || "vide") + " · votre saisie : " + (current.value || "vide");
      conflict.append(item);
      changes.push([current, field.value, current.value !== original(current)]);
    }
    status.append(conflict);
    const resume = document.createElement("button");
    resume.type = "button";
    resume.className = "btn outline";
    resume.textContent = "Reprendre la version actuelle et garder mes corrections";
    resume.addEventListener("click", () => {
      for (const [field, value, edited] of changes) {
        const kept = edited ? field.value : value;
        if (field.tagName === "SELECT") {
          for (const option of field.options) option.defaultSelected = option.value === value;
        } else {
          field.defaultValue = value;
        }
        field.value = kept;
      }
      form.elements.revision.value = fresh.elements.revision.value;
      form.elements.cle.value = fresh.elements.cle.value;
      status.textContent = "Vérifiez les champs puis enregistrez vos corrections.";
    });
    status.append(resume);
  }

  document.addEventListener("submit", async event => {
    const form = event.target.closest("form[data-fiche-form]");
    if (!form) return;
    event.preventDefault();
    if (form.getAttribute("aria-busy") === "true") return;
    const status = form.querySelector("[data-fiche-status]");
    const data = new FormData(form);
    const controls = Array.from(form.elements).filter(field => !field.disabled);
    for (const field of controls) field.disabled = true;
    form.setAttribute("aria-busy", "true");
    status.textContent = "Enregistrement en cours…";
    try {
      const response = await fetch(form.getAttribute("action"), {
        method: "POST", body: data, headers: { "X-Fiche": "1" }, signal: AbortSignal.timeout(30000)
      });
      const html = await response.text();
      if (!response.ok) {
        status.textContent = response.headers.get("content-type")?.includes("text/plain") ? html : "Échec de l’enregistrement. Vérifiez votre saisie.";
        if (response.status === 409) await reconcile(form, status);
        return;
      }
      showPage(html, response.url);
    } catch (problem) {
      status.textContent = problem.message.includes("session") ? problem.message
        : "Résultat à vérifier. Réessayez avec cette même saisie pour retrouver l’enregistrement.";
    } finally {
      for (const field of controls) field.disabled = false;
      form.removeAttribute("aria-busy");
    }
  });

  document.addEventListener("click", async event => {
    const link = event.target.closest("a[data-fiche-lien]");
    if (!link || event.button || event.ctrlKey || event.shiftKey || event.metaKey || event.altKey) return;
    event.preventDefault();
    try {
      const res = await fetch(link.href, { signal: AbortSignal.timeout(10000) });
      if (!res.ok) throw new Error();
      showPage(await res.text(), res.url);
    } catch {
      location.assign(link.href);
    }
  });

  window.addEventListener("popstate", () => location.reload());
})();
