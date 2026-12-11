import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { ScrollToPlugin } from "gsap/ScrollToPlugin";
import { animateNoel } from "./noel-mouvement.js";

gsap.registerPlugin(ScrollTrigger, ScrollToPlugin);
animateNoel(gsap);

const media = gsap.matchMedia();
const motionQueries = {
  motion: "(prefers-reduced-motion: no-preference)",
  wide: "(min-width: 860px) and (min-height: 560px)",
};
const header = document.querySelector(".client-header");
const prologue = document.querySelector(".carnet-prologue");

if (prologue && header) {
  const home = document.body;
  const stage = prologue.querySelector(".carnet-prologue-stage");
  const landscape = stage.querySelector(".carnet-prologue-image");
  const monogram = stage.querySelector(".carnet-prologue-monogram");
  const signature = stage.querySelector(".carnet-prologue-signature");
  const lieu = signature.querySelector(".carnet-prologue-lieu");
  const slot = header.querySelector(".carnet-logo-slot");
  let headerHeight = 0;
  function measureHeader() {
    const height = header.offsetHeight;
    if (headerHeight === height) return;
    headerHeight = height;
    home.style.setProperty("--carnet-nav-height", height + "px");
    requestAnimationFrame(() => ScrollTrigger.refresh());
  }
  measureHeader();
  new ResizeObserver(measureHeader).observe(header);

  media.add("(prefers-reduced-motion: no-preference) and (min-height: 480px)", () => {
    home.classList.add("carnet-logo-moving");
    // Le H d’ouverture rejoint le repère du menu, dont le logo reste ancré.
    const centerX = element => {
      const box = element.getBoundingClientRect();
      return box.left + box.width / 2;
    };
    const targetY = () => {
      const menuCenter = slot.getBoundingClientRect().top - header.getBoundingClientRect().top + slot.offsetHeight / 2;
      const introCenter = signature.getBoundingClientRect().top - stage.getBoundingClientRect().top
        + monogram.offsetTop + monogram.offsetHeight / 2;
      return menuCenter - headerHeight - introCenter;
    };
    gsap.timeline({
      scrollTrigger: {
        trigger: prologue,
        start: () => "top top+=" + headerHeight,
        end: () => "+=" + (prologue.offsetHeight - stage.offsetHeight),
        scrub: true,
        invalidateOnRefresh: true,
      },
    })
      .to(landscape, { scale: 1.15, duration: 1, ease: "none" }, 0)
      .to(lieu, { autoAlpha: 0, duration: .24, ease: "sine.inOut" }, .24)
      .to(monogram, {
        x: () => centerX(slot) - centerX(signature),
        y: targetY,
        scale: () => slot.offsetWidth / monogram.offsetWidth,
        duration: .58,
        ease: "sine.inOut",
      }, .3)
      .to(monogram, { autoAlpha: 0, duration: .15, ease: "sine.inOut" }, .7);

    return () => home.classList.remove("carnet-logo-moving");
  });
}

const opening = document.querySelector("[data-carnet-opening]");

if (opening) {
  const stage = opening.querySelector(".carnet-hero");
  const shot = opening.querySelector(".carnet-opening-shot");
  const picture = shot.querySelector("img");
  const copy = opening.querySelector(".carnet-hero-copy");
  const lines = copy.querySelectorAll(".client-kicker, h1, .client-lede");
  const entry = prologue?.querySelector(".carnet-prologue-enter");

  if (entry) {
    media.add(motionQueries.motion, () => {
      let scroll;
      const enter = event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();

        scroll?.kill();
        scroll = gsap.to(window, {
          duration: 1.55,
          ease: "power2.inOut",
          scrollTo: {
            y: opening,
            offsetY: parseFloat(getComputedStyle(opening).scrollMarginBlockStart) || 0,
            autoKill: true,
          },
          onComplete() {
            if (location.hash !== entry.hash) history.pushState(null, "", entry.hash);
            opening.focus({ preventScroll: true });
          },
        });
      };
      entry.addEventListener("click", enter);
      return () => {
        entry.removeEventListener("click", enter);
        scroll?.kill();
      };
    });
  }

  media.add(motionQueries, ({ conditions }) => {
    if (!conditions.motion) return;

    gsap.from(lines, {
      y: conditions.wide ? 26 : 16,
      opacity: .16,
      stagger: .13,
      ease: "power2.out",
      scrollTrigger: {
        trigger: opening,
        start: "top 94%",
        end: conditions.wide ? "top 30%" : "top 45%",
        scrub: .3,
      },
    });

    if (!conditions.wide) {
      gsap.to(picture, {
        scale: 1.09,
        ease: "none",
        scrollTrigger: { trigger: shot, start: "top 94%", end: "bottom 45%", scrub: .3 },
      });
      return;
    }

    opening.classList.add("is-scrubbed");
    gsap.timeline({
      scrollTrigger: {
        trigger: opening,
        start: () => "top top+=" + (header?.offsetHeight ?? 0),
        end: () => "+=" + (opening.offsetHeight - stage.offsetHeight),
        scrub: .42,
      },
    })
      .to(picture, { scale: 1.14, duration: 1, ease: "none" }, 0)
      .to(copy, { y: -18, duration: .72, ease: "power1.inOut" }, .18);

    return () => opening.classList.remove("is-scrubbed");
  });
}

media.add(motionQueries, ({ conditions }) => {
  if (!conditions.motion) return;

  const pictureFrame = document.querySelector(".carnet-activities .carnet-preview-media");
  if (pictureFrame) {
    // L’image reste couvrante à chaque position, y compris au retour.
    gsap.from(pictureFrame.querySelector(".carnet-activities-camera"), {
      scale: conditions.wide ? 1.12 : 1.06,
      ease: "power1.inOut",
      scrollTrigger: { trigger: pictureFrame, start: "top 98%", end: "top 52%", scrub: true },
    });
  }
});

const activities = document.querySelector(".carnet-activities");
const chimen = document.querySelector("#histoire");

if (activities && chimen) {
  media.add(motionQueries, ({ conditions }) => {
    if (!conditions.motion) return;

    gsap.from(chimen.querySelector(".carnet-grooming-shot img"), {
      scale: conditions.wide ? 1.05 : 1.025,
      ease: "power1.inOut",
      scrollTrigger: {
        id: "passage-chimen",
        trigger: activities,
        start: "bottom bottom",
        endTrigger: chimen,
        end: "top 26%",
        scrub: true,
      },
    });
  });
}
