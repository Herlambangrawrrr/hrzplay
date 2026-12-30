import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { SplitText } from "gsap/SplitText";

gsap.registerPlugin(ScrollTrigger, SplitText);

/* =========================================================
   HRZPLAY — HOMEPAGE ANIMATIONS
   GSAP: Hero, headings and section reveals
   Motion: Game cards and news cards
   Lenis: Smooth scrolling
========================================================= */

function initStorefrontAnimations() {
    const homepage = document.querySelector("#homepage");

    if (!homepage || homepage.dataset.motionMounted) return;

    homepage.dataset.motionMounted = "true";

    const media = gsap.matchMedia();

    const select = (selector) =>
        homepage.querySelector(selector);

    const selectAll = (selector) =>
        homepage.querySelectorAll(selector);

    media.add("(prefers-reduced-motion: no-preference)", () => {

        const splits = [];

        /* =================================================
           1. HERO ENTRANCE
        ================================================= */

        const activeSlide = select(".hp-slide:not([hidden])");

        if (activeSlide) {
            const artwork = activeSlide.querySelector(".hp-cover");
            const content = activeSlide.querySelector(".hp-copy");

            const heroTimeline = gsap.timeline({
                defaults: {
                    ease: "power3.out"
                }
            });

            if (artwork) {
                heroTimeline.from(artwork, {
                    scale: 1.045,
                    duration: 1.1,
                    ease: "power2.out",
                    clearProps: "transform"
                }, 0);
            }

            if (content?.children.length) {
                heroTimeline.from(content.children, {
                    y: 14,
                    autoAlpha: 0,
                    duration: 0.65,
                    stagger: 0.065,
                    clearProps: "transform,opacity,visibility"
                }, 0.08);
            }

            const controls = selectAll(".hp-deck button");

            if (controls.length) {
                heroTimeline.from(controls, {
                    y: 8,
                    autoAlpha: 0,
                    duration: 0.42,
                    stagger: 0.035,
                    clearProps: "transform,opacity,visibility"
                }, 0.28);
            }
        }

        /* =================================================
           2. SECTION HEADINGS
        ================================================= */

        const headings = selectAll([
            "#hpTitle",
            "#homeNewsTitle",
            "#faq > h2"
        ].join(", "));

        headings.forEach((heading) => {

            if (!heading.textContent.trim()) return;

            const split = SplitText.create(heading, {
                type: "words",
                mask: "words",
                aria: "auto",

                onSplit(self) {
                    if (!self.words?.length) return;

                    return gsap.from(self.words, {
                        yPercent: 105,
                        autoAlpha: 0,
                        duration: 0.55,
                        stagger: 0.035,
                        ease: "power3.out",

                        scrollTrigger: {
                            trigger: heading,
                            start: "top 94%",
                            once: true
                        }
                    });
                }
            });

            splits.push(split);
        });

        /* =================================================
           3. REUSABLE SECTION REVEAL
        ================================================= */

        function revealGroup(
            selector,
            triggerSelector,
            options = {}
        ) {
            const elements = selectAll(selector);
            const trigger = select(triggerSelector);

            if (!elements.length || !trigger) return;

            return gsap.from(elements, {
                y: options.y ?? 12,
                autoAlpha: 0,

                duration: options.duration ?? 0.5,
                stagger: options.stagger ?? 0.045,

                ease: "power3.out",

                clearProps: "transform,opacity,visibility",

                scrollTrigger: {
                    trigger,
                    start: options.start ?? "top 92%",
                    once: true
                }
            });
        }

        /* =================================================
           4. SEARCH AND FILTER
        ================================================= */

        revealGroup(
            ".hp-search, #game .hp-row > .hp-link",
            "#game",
            {
                y: 10,
                stagger: 0.045
            }
        );

        revealGroup(
            ".hp-tabs, .hp-options",
            "#kategori",
            {
                y: 8,
                stagger: 0.035
            }
        );

        /* =================================================
           5. NEWSROOM
           News cards are handled by Motion.
        ================================================= */

        revealGroup(
            "#info-terbaru .hp-link",
            "#info-terbaru",
            {
                y: 8,
                stagger: 0
            }
        );

        revealGroup(
            ".hp-news > p",
            ".hp-news",
            {
                y: 8,
                stagger: 0
            }
        );

        /* =================================================
           6. ORDER GUIDE
        ================================================= */

        revealGroup(
            ".hp-guide li",
            ".hp-guide",
            {
                y: 14,
                duration: 0.55,
                stagger: 0.075
            }
        );

        /* =================================================
           7. ABOUT HRZPLAY
        ================================================= */

        revealGroup(
            "#tentang > p",
            "#tentang",
            {
                y: 10,
                stagger: 0.055
            }
        );

        /* =================================================
           8. FAQ
        ================================================= */

        revealGroup(
            "#faq details",
            "#faq",
            {
                y: 10,
                stagger: 0.045
            }
        );

        /* =================================================
           CLEANUP
        ================================================= */

        return () => {
            splits.forEach((split) => split.revert());
        };
    });

    /* Refresh ScrollTrigger after assets are ready */

    const refresh = () => ScrollTrigger.refresh();

    document.fonts?.ready.then(refresh);

    if (document.readyState === "complete") {
        refresh();
    } else {
        window.addEventListener("load", refresh, {
            once: true
        });
    }

    console.info(
        "[HRZPLAY] GSAP homepage initialized."
    );
}

/* =========================================================
   INITIALIZATION
========================================================= */

if (document.readyState === "loading") {
    document.addEventListener(
        "DOMContentLoaded",
        initStorefrontAnimations,
        { once: true }
    );
} else {
    initStorefrontAnimations();
}
