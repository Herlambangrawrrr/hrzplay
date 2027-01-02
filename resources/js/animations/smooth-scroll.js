import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/* =========================================================
   HRZPLAY — LENIS SMOOTH SCROLL
========================================================= */

let lenis = null;
let motionPreference = null;

function tick(time) {
    lenis?.raf(time * 1000);
}

function syncMotionPreference() {
    if (motionPreference.matches) {
        if (lenis) {
            gsap.ticker.remove(tick);
            lenis.destroy();
            lenis = null;
            window.hrzLenis = null;
        }
        return null;
    }

    return startSmoothScroll();
}

export function initSmoothScroll() {
    if (!motionPreference) {
        motionPreference = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        );
        motionPreference.addEventListener('change', syncMotionPreference);
    }

    return syncMotionPreference();
}

function startSmoothScroll() {
    if (lenis) return lenis;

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

    gsap.ticker.add(tick);

    gsap.ticker.lagSmoothing(0);

    /* Expose instance for debugging */

    window.hrzLenis = lenis;

    if (document.documentElement.classList.contains('hm-locked')) {
        lenis.stop();
    }

    console.log('[HRZPLAY] Lenis smooth scroll initialized.');

    return lenis;
}
