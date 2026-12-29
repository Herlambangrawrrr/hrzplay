import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/* =========================================================
   HRZPLAY — LENIS SMOOTH SCROLL
========================================================= */

let lenis = null;

export function initSmoothScroll() {
    if (lenis) return lenis;

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    if (reducedMotion.matches) return null;

    lenis = new Lenis({
        autoRaf: false,

        duration: 1.05,
        lerp: 0.1,

        smoothWheel: true,
        syncTouch: false,

        wheelMultiplier: 1,
        touchMultiplier: 1,

        infinite: false,
        anchors: true,

        prevent: (node) => Boolean(
            node.closest?.(
                'dialog, #hrzMenu, #htResults, ' +
                '#storefrontSidebar, [data-lenis-prevent]'
            )
        )
    });

    /* Synchronize Lenis with GSAP */

    lenis.on('scroll', ScrollTrigger.update);

    gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
    });

    gsap.ticker.lagSmoothing(0);

    /* Expose instance for debugging */

    window.hrzLenis = lenis;

    console.log('[HRZPLAY] Lenis smooth scroll initialized.');

    return lenis;
}
