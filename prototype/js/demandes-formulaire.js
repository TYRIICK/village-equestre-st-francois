(() => {
  document.addEventListener("keydown", (event) => {
    const field = event.target;
    const form = field.closest(".demandes-form");
    if (!form) return;
    const save = form.querySelector('button[name="action"][value="enregistrer"]');
    if (event.key !== "Enter" || event.isComposing || event.defaultPrevented ||
        !(field instanceof HTMLInputElement) || field.name === "recherche_contact" ||
        !["text", "email", "tel"].includes(field.type)) return;

    // Dans un champ du dossier, Entrée doit éviter le premier bouton du formulaire (Rechercher).
    // En cas de conflit, seule une action explicite peut reprendre la correction.
    event.preventDefault();
    if (save && !event.repeat) form.requestSubmit(save);
  });
})();
