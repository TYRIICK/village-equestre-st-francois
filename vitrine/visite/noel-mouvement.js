export function animateNoel(gsap) {
  const panels = document.querySelectorAll("[data-noel-motion]");
  if (!panels.length) return;

  const motion = gsap.matchMedia();
  motion.add({
    animate: "(prefers-reduced-motion: no-preference) and (forced-colors: none)",
    compact: "(max-width: 50rem)",
  }, ({ conditions }) => {
    if (!conditions.animate) return;

    for (const panel of panels) {
      // Chaque angle reste fixe pendant que les branches s’étendent à l’intérieur du cadre.
      gsap.to(panel.querySelectorAll("[data-noel-branch]"), {
        scale: conditions.compact ? 1.17 : 1.23,
        ease: "none",
        scrollTrigger: {
          trigger: panel,
          start: "clamp(top 89%)",
          end: "clamp(bottom 24%)",
          scrub: .42,
        },
      });
    }
  });

  return () => motion.revert();
}
