// Text Animate « blurInUp » par mots, adapté à la vitrine sans moteur de rendu client.
(() => {
  if (!("IntersectionObserver" in window) || !Element.prototype.animate) return;

  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)");
  const forcedColors = window.matchMedia("(forced-colors: active)");
  const canClipText = (CSS.supports("background-clip", "text") || CSS.supports("-webkit-background-clip", "text"))
    && CSS.supports("-webkit-text-fill-color", "transparent")
    && CSS.supports("color", "color-mix(in srgb, black, white)");
  const active = new Set();
  reduced.addEventListener("change", () => {
    if (reduced.matches) active.forEach(animation => animation.cancel());
  });

  function animateElement(target, frames, options) {
    const animation = target.animate(frames, options);
    active.add(animation);
    return animation.finished.catch(() => {}).finally(() => active.delete(animation));
  }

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
      return animateElement(group.firstElementChild, [
        { fontWeight: "710", opacity: .94, filter: "blur(.3px)", transform: "translateY(.06em)" },
        { fontWeight: "900", opacity: 1, filter: "blur(0px)", transform: "translateY(0)" },
      ], {
        duration: 540,
        delay: Math.min(index, 5) * 55,
        easing: "cubic-bezier(.22,.72,.24,1)",
        fill: "backwards",
      });
    });
    return Promise.all(animations).then(() => {
      for (const group of groups) {
        if (group.parentNode === emphasis) group.replaceWith(group.textContent);
      }
      emphasis.normalize();
    });
  }

  function reflectTitle(title) {
    if (!canClipText || reduced.matches || forcedColors.matches) return;
    let order = 0;
    for (const part of [...title.childNodes]) {
      const wrapText = part.nodeType === Node.TEXT_NODE && part.textContent.trim() !== "";
      const reflectInline = part.nodeType === Node.ELEMENT_NODE && part.matches("em, a") && !part.childElementCount;
      if (!wrapText && !reflectInline) continue;

      const surface = wrapText ? document.createElement("span") : part;
      if (wrapText) {
        part.replaceWith(surface);
        surface.append(part);
      }
      surface.classList.add("titre-reflet");
      animateElement(surface, [
        { backgroundPosition: "100% 50%" },
        { backgroundPosition: "0% 50%" },
      ], {
        duration: 1450,
        delay: 50 + order * 190,
        easing: "cubic-bezier(.35,.15,.55,.95)",
        fill: "backwards",
      }).then(() => {
        surface.classList.remove("titre-reflet");
        if (wrapText && surface.parentNode === title) surface.replaceWith(part);
      });
      order += 1;
    }
  }

  const observer = new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      observer.unobserve(target);
      if (reduced.matches) continue;
      const emphasis = Array.from(target.querySelectorAll("em"));
      const entrance = emphasis.length
        ? Promise.all(emphasis.map(reveal))
        : animateElement(target, [
          { opacity: .96, transform: "translateY(3px)" },
          { opacity: 1, transform: "translateY(0)" },
        ], { duration: 420, easing: "cubic-bezier(.22,.72,.24,1)" });
      entrance.then(() => reflectTitle(target));
    }
  }, { rootMargin: "0px 0px -2% 0px", threshold: .12 });

  const iconSelector = ".client-experience :is(.haras-picto, .carnet-menu-icon),"
    + " .public-visit :is(.ui-icon, #reset-view svg, .compass svg, .angle-compass, #zoom-in, #zoom-out, .walk-pad button)";

  const activeIcons = new WeakSet();

  function reflectIcon(icon) {
    if (reduced.matches || forcedColors.matches || activeIcons.has(icon)) return;
    activeIcons.add(icon);

    const gloss = icon.querySelector(".haras-picto-reflet");
    const animation = gloss
      ? animateElement(gloss, [
        { opacity: 0, clipPath: "polygon(-65% 0, -25% 0, -55% 100%, -95% 100%)" },
        { opacity: .98, clipPath: "polygon(65% 0, 100% 0, 55% 100%, 20% 100%)", offset: .62 },
        { opacity: 0, clipPath: "polygon(130% 0, 165% 0, 130% 100%, 95% 100%)" },
      ], { duration: 920, delay: 50, easing: "ease-in-out" })
      : animateElement(icon, [{ filter: "brightness(1)" }, { filter: "brightness(1.33)" }, { filter: "brightness(1)" }],
        { duration: 720, easing: "ease-in-out" });

    animation.then(() => activeIcons.delete(icon));
  }

  const icons = new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      icons.unobserve(target);
      reflectIcon(target);
    }
  }, { threshold: .55 });

  document.querySelectorAll(iconSelector).forEach(icon => {
    icons.observe(icon);
    const control = icon.closest("a, button, summary");
    control?.addEventListener("pointerenter", () => reflectIcon(icon));
    control?.addEventListener("focus", () => reflectIcon(icon));
  });

  const ready = document.fonts ? document.fonts.ready : Promise.resolve();
  ready.then(() => {
    const scope = ":is(.client-experience, .public-visit, .visite-publique) main";
    const observeTitles = () => {
      document.querySelectorAll(scope + " :is(h1, h2, h3:has(em), .carnet-recit-copy h3, .carnet-prologue-lieu),"
        + " .client-experience :is(.client-brand strong, .carnet-footer-identity strong), .public-visit .masthead .brand span")
        .forEach(title => observer.observe(title));
    };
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
