import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";

gsap.registerPlugin(ScrollTrigger);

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
  const seal = stage.querySelector(".carnet-prologue-seal");
  const slot = header.querySelector(".carnet-logo-slot");
  const mark = slot.querySelector("picture");
  const fragment = document.getElementById(location.hash.slice(1));
  if (fragment && (prologue.compareDocumentPosition(fragment) & Node.DOCUMENT_POSITION_FOLLOWING)) {
    // Au premier affichage, le navigateur peut atteindre l’ancre après le calcul de la scène.
    home.classList.add("carnet-direct-entry");
    const showScrollPosition = () => requestAnimationFrame(() => {
      ScrollTrigger.update();
      home.classList.remove("carnet-direct-entry");
    });
    if (document.readyState === "complete") showScrollPosition();
    else window.addEventListener("pageshow", showScrollPosition, { once: true });
  }
  let headerHeight = 0;
  let sealObserver;
  function measureHeader() {
    const height = header.offsetHeight;
    if (headerHeight === height) return;
    headerHeight = height;
    home.style.setProperty("--carnet-nav-height", height + "px");
    sealObserver?.disconnect();
    sealObserver = new IntersectionObserver(([entry]) => {
      home.classList.toggle("carnet-seal-in-view", entry.isIntersecting);
    }, { rootMargin: `-${height}px 0px 0px` });
    sealObserver.observe(seal);
    requestAnimationFrame(() => ScrollTrigger.refresh());
  }
  measureHeader();
  new ResizeObserver(measureHeader).observe(header);

  media.add("(prefers-reduced-motion: no-preference) and (min-height: 480px)", () => {
    home.classList.add("carnet-logo-moving");
    let appearance;
    // Le même emblème va du centre de la scène à son emplacement réel dans la navigation.
    const centerX = element => {
      const box = element.getBoundingClientRect();
      return box.left + box.width / 2;
    };
    const centerY = (element, parent) => {
      const box = element.getBoundingClientRect();
      return box.top - parent.getBoundingClientRect().top + box.height / 2;
    };
    gsap.timeline({
      scrollTrigger: {
        trigger: prologue,
        start: () => "top top+=" + headerHeight,
        end: () => "+=" + (prologue.offsetHeight - stage.offsetHeight),
        scrub: true,
        invalidateOnRefresh: true,
        onLeave: () => appearance?.progress(1),
      },
    })
      .to(stage.querySelector(".carnet-prologue-landscape img"), { scale: 1.15, duration: 1, ease: "none" }, 0)
      .to(stage.querySelector(".carnet-prologue-signature"), { y: -11, opacity: .42, duration: .32, ease: "power1.in" }, .68)
      // Rejoindre la colonne de l’icône avant de monter dans le bandeau garde le nom lisible.
      .fromTo(mark, {
        x: () => centerX(seal) - centerX(slot),
        scale: () => seal.offsetWidth / slot.offsetWidth,
      }, { x: 0, scale: 1, duration: .44, ease: "sine.inOut", immediateRender: true }, .34)
      .fromTo(mark, {
        y: () => headerHeight + centerY(seal, stage) - centerY(slot, header),
      }, { y: 0, duration: .45, ease: "sine.inOut", immediateRender: true }, .47);

    if (!location.hash && window.scrollY < 2) {
      appearance = gsap.fromTo(mark.querySelector("img"), { opacity: .24 }, {
        opacity: 1, duration: 1.6, ease: "sine.inOut", clearProps: "opacity",
      });
    }
    return () => home.classList.remove("carnet-logo-moving");
  });
}

const opening = document.querySelector("[data-carnet-opening]");

if (opening) {
  const stage = opening.querySelector(".carnet-hero");
  const shot = opening.querySelector(".carnet-opening-shot");
  const picture = shot.querySelector("img");
  const copy = opening.querySelector(".carnet-hero-copy");

  media.add(motionQueries, ({ conditions }) => {
    if (!conditions.motion) return;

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
      .to(shot, { clipPath: "inset(0% 0% 0% 0% round 0px)", duration: .7, ease: "power2.inOut" }, 0)
      .to(picture, { scale: 1.17, duration: 1, ease: "none" }, 0)
      .to(copy, { y: -18, duration: .72, ease: "power1.inOut" }, .18);

    return () => opening.classList.remove("is-scrubbed");
  });
}

media.add(motionQueries, ({ conditions }) => {
  if (!conditions.motion) return;

  const pictureFrame = document.querySelector(".carnet-activities .carnet-preview-media");
  if (pictureFrame) {
    // Le cadre reste le même quand la personne choisit une nouvelle activité.
    const reveal = gsap.timeline({
      defaults: { duration: 1, ease: "power1.inOut" },
      scrollTrigger: { trigger: pictureFrame, start: "top 98%", end: "top 52%", scrub: true },
    });
    reveal.fromTo(pictureFrame.querySelector(".carnet-activities-camera"),
      { scale: conditions.wide ? 1.16 : 1.07 }, { scale: 1 }, 0);
    if (conditions.wide) {
      reveal.fromTo(pictureFrame.querySelector(".carnet-activities-panorama"),
        { clipPath: "polygon(0% 0%, 94% 0%, 77% 100%, 0% 100%)" },
        { clipPath: "polygon(0% 0%, 100% 0%, 100% 100%, 0% 100%)" }, 0);
    }
  }
});

const activities = document.querySelector(".carnet-activities");
const chimen = document.querySelector("#histoire");

if (activities && chimen) {
  media.add(motionQueries, ({ conditions }) => {
    if (!conditions.motion) return;

    const edge = chimen.querySelector(".carnet-pause-lisiere");
    const photo = chimen.querySelector(".carnet-grooming-shot img");
    const trail = chimen.querySelector(".carnet-trait-pause path");
    // Le papier se retire pendant que le cadrage passe de la scène au geste.
    gsap.timeline({
      defaults: { ease: "power1.inOut" },
      scrollTrigger: {
        id: "passage-chimen",
        trigger: activities,
        start: "bottom bottom",
        endTrigger: chimen,
        end: "top 26%",
        scrub: true,
      },
    })
      .from(edge, { scaleY: 1, duration: .9 }, 0)
      .from(photo, { scale: conditions.wide ? 1.22 : 1.85, duration: .92 }, .08)
      .fromTo(trail, { attr: { "stroke-dasharray": 1, "stroke-dashoffset": 1 } }, {
        attr: { "stroke-dashoffset": 0 },
        duration: .68,
        ease: "none",
      }, .32);
  });
}

const arrival = document.querySelector("#infos-pratiques");
const mapPrint = arrival?.querySelector(".carnet-plan-print");

if (chimen && mapPrint) {
  media.add(motionQueries, ({ conditions }) => {
    if (!conditions.motion) return;

    // Du détail de pansage à la vue d’ensemble du terrain. Le lien garde sa place.
    gsap.timeline({
      defaults: { ease: "power1.inOut" },
      scrollTrigger: {
        id: "passage-vers-plan",
        trigger: chimen,
        start: "bottom bottom",
        endTrigger: arrival,
        end: "top 25%",
        scrub: true,
      },
    })
      .fromTo(mapPrint, { clipPath: conditions.wide ? "inset(0% 17% 0% 8%)" : "inset(0% 5% 0% 3%)" },
        { clipPath: "inset(0% 0% 0% 0%)", duration: .84 }, 0)
      .from(mapPrint.querySelector("img"), { scale: conditions.wide ? 1.32 : 1.1, duration: 1 }, 0);
  });
}
