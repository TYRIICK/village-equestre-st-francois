(() => {
  const panel = document.querySelector("[data-carte-accueil]");
  if (!panel) return;

  const frame = panel.querySelector("iframe");
  const controls = panel.querySelectorAll("[data-carte-source]");
  controls.forEach(button => {
    button.hidden = false;
    button.addEventListener("click", () => {
      if (button.getAttribute("aria-pressed") === "true") return;
      frame.src = button.dataset.carteSource;
      controls.forEach(control => control.setAttribute("aria-pressed", String(control === button)));
    });
  });
})();
