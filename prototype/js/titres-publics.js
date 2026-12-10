// Text Animate « blurInUp » par mots, adapté à la vitrine sans moteur de rendu client.
(() => {
  if (!("IntersectionObserver" in window) || !Element.prototype.animate) return;

  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)");
  const active = new Set();
  reduced.addEventListener("change", () => {
    if (reduced.matches) active.forEach(animation => animation.cancel());
  });

  function reveal(emphasis) {
    if (reduced.matches || emphasis.childElementCount) return;
    const words = emphasis.textContent.split(/([ \t\r\n\f]+)/u);
    const fragment = document.createDocumentFragment();
    const groups = [];
    for (const word of words) {
      if (!word) continue;
      if (/^[ \t\r\n\f]/u.test(word)) {
        fragment.append(word);
        continue;
      }
      const group = document.createElement("span");
      group.className = "titre-mot";
      group.dataset.mot = word;
      const ink = document.createElement("span");
      ink.textContent = word;
      group.append(ink);
      fragment.append(group);
      groups.push(group);
    }
    if (!groups.length) return;
    emphasis.replaceChildren(fragment);

    const animations = groups.map((group, index) => {
      const animation = group.firstElementChild.animate([
        { fontWeight: "700", opacity: .84, filter: "blur(1.6px)", transform: "translateY(.12em)" },
        { fontWeight: "900", opacity: 1, filter: "blur(0px)", transform: "translateY(0)" },
      ], {
        duration: 540,
        delay: Math.min(index, 5) * 55,
        easing: "cubic-bezier(.22,.72,.24,1)",
        fill: "backwards",
      });
      active.add(animation);
      return animation.finished.catch(() => {}).finally(() => active.delete(animation));
    });
    Promise.all(animations).then(() => {
      for (const group of groups) {
        if (group.parentNode === emphasis) group.replaceWith(group.textContent);
      }
      emphasis.normalize();
    });
  }

  const observer = new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      observer.unobserve(target);
      reveal(target);
    }
  }, { rootMargin: "0px 0px -2% 0px", threshold: .12 });

  const ready = document.fonts ? document.fonts.ready : Promise.resolve();
  ready.then(() => {
    const selector = ":is(.client-experience, .client-editorial, .public-visit) main :is(h1, h2, h3) em";
    const observeTitles = () => document.querySelectorAll(selector).forEach(emphasis => observer.observe(emphasis));
    const viewer = document.querySelector(".public-visit #viewer");
    if (!viewer) {
      observeTitles();
      return;
    }

    // Le premier rendu WebGL prend le fil principal. Le titre reste lisible pendant le chargement.
    const afterFirstRender = () => requestAnimationFrame(() => requestAnimationFrame(observeTitles));
    if (viewer.dataset.model) {
      afterFirstRender();
      return;
    }
    const model = new MutationObserver(() => {
      model.disconnect();
      afterFirstRender();
    });
    model.observe(viewer, { attributes: true, attributeFilter: ["data-model"] });
  });
})();
