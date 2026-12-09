import { gsap } from "gsap";
import { SplitText } from "gsap/SplitText";

gsap.registerPlugin(SplitText);

export function createMotion(control) {
  const preference = matchMedia("(prefers-reduced-motion: reduce)");
  const running = new Set();
  let financeObserver;
  let requested = control.checked;

  const enabled = () => requested && !preference.matches;

  function applyPreference() {
    control.checked = enabled();
    control.disabled = preference.matches;
    document.documentElement.dataset.motion = enabled() ? "on" : "off";
    if (!enabled()) {
      financeObserver?.disconnect();
      for (const tween of running) tween.progress(1);
    }
  }

  control.addEventListener("change", () => {
    requested = control.checked;
    applyPreference();
  });
  preference.addEventListener("change", applyPreference);
  applyPreference();

  function track(tween, finish) {
    running.add(tween);
    tween.eventCallback("onComplete", () => {
      running.delete(tween);
      finish?.();
    });
    tween.eventCallback("onInterrupt", () => running.delete(tween));
  }

  // Text Animate · entrée floutée et décalage vertical, inspirés de Magic UI.
  function text(element, byWord = false) {
    if (!enabled()) return;
    const split = byWord ? SplitText.create(element, { type: "words", aria: "auto", tag: "span" }) : null;
    const target = split?.words || element;
    track(gsap.fromTo(target, { opacity: 0, y: byWord ? 10 : 5, filter: "blur(5px)" }, {
      opacity: 1, y: 0, filter: "blur(0px)", clearProps: "opacity,transform,filter",
      duration: byWord ? .48 : .27, stagger: byWord ? .045 : 0, ease: "power2.out", overwrite: true,
    }), () => split?.revert());
  }

  function lift(element) {
    if (!enabled()) return;
    track(gsap.fromTo(element, { opacity: .20, y: -5 }, {
      opacity: 1, y: 0, clearProps: "opacity,transform", duration: .22, ease: "power2.out", overwrite: true,
    }));
  }

  function phase(icon) {
    if (!enabled()) return;
    track(gsap.fromTo(icon, { scale: .80 }, {
      scale: 1, clearProps: "transform", transformOrigin: "50% 50%", duration: .34, ease: "back.out(1.7)", overwrite: true,
    }));
  }

  // Number Ticker · la valeur exacte est déjà disponible pour les lecteurs d’écran.
  function numbers(entries, anchor, format) {
    financeObserver?.disconnect();
    if (!enabled() || !entries.length) return;
    financeObserver = new IntersectionObserver(([entry], observer) => {
      if (!entry.isIntersecting) return;
      observer.disconnect();
      if (!enabled()) return;
      for (const [node, from, amount] of entries) {
        const cursor = { amount: from };
        track(gsap.to(cursor, {
          amount, duration: .68, ease: "power2.out",
          onUpdate: () => { if (node.isConnected) node.textContent = format(cursor.amount); },
        }), () => { node.textContent = format(amount); });
      }
    });
    financeObserver.observe(anchor);
  }

  function bars(nodes) {
    if (!enabled() || !nodes.length) return;
    track(gsap.fromTo(nodes, { scaleY: .06 }, {
      scaleY: 1, transformOrigin: "50% 100%", duration: .58, stagger: .033, ease: "power2.out", clearProps: "transform,transformOrigin",
    }));
  }

  return { enabled, text, lift, phase, numbers, bars };
}
