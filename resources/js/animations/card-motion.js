import { animate, inView, hover } from 'motion';

/* =========================================================
   HRZPLAY — CARD MOTION
========================================================= */

const CARD_SELECTOR = [
    '.hp-tile',
    '.hp-story',
    '.game-card-modern',
    '.catalog-card',
    '.cg-card',
    '.hrz-newsroom__card'
].join(', ');

const ARTWORK_SELECTOR = [
    '.hp-art img',
    '.game-art-image img',
    '.catalog-game-icon',
    '.cg-poster',
    '.hrz-newsroom__card-media img'
].join(', ');

const EASE = [0.22, 1, 0.36, 1];

export function initCardMotion() {
    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    if (reducedMotion.matches) return;

    const cards = document.querySelectorAll(CARD_SELECTOR);

    let mounted = 0;

    cards.forEach((card, index) => {
        if (card.dataset.cardMotionMounted) return;

        card.dataset.cardMotionMounted = 'true';

        mounted++;

        const artwork = card.querySelector(ARTWORK_SELECTOR);

        if (artwork) {
            artwork.dataset.motionArtwork = 'true';
        }

        let entered = false;
        let hovered = false;
        let entrance = null;

        /* Viewport entrance */

        inView(card, () => {
            if (card.hidden || entered) return;

            entered = true;

            if (reducedMotion.matches) return;

            entrance = animate(
                card,
                {
                    opacity: [0, 1],
                    y: [14, 0]
                },
                {
                    duration: 0.48,
                    delay: (index % 4) * 0.045,
                    ease: EASE
                }
            );

            entrance.then(() => {
                entrance = null;

                if (hovered) {
                    animate(card, { y: -3 }, {
                        duration: 0.24,
                        ease: EASE
                    });
                }
            });

        }, {
            amount: 0.12
        });

        /* Pointer hover */

        hover(card, () => {
            if (reducedMotion.matches) return;

            hovered = true;

            if (!entrance) {
                animate(card, { y: -3 }, {
                    duration: 0.24,
                    ease: EASE
                });
            }

            if (artwork) {
                animate(artwork, { scale: 1.035 }, {
                    duration: 0.4,
                    ease: EASE
                });
            }

            return () => {
                hovered = false;

                if (!entrance) {
                    animate(card, { y: 0 }, {
                        duration: 0.3,
                        ease: EASE
                    });
                }

                if (artwork) {
                    animate(artwork, { scale: 1 }, {
                        duration: 0.4,
                        ease: EASE
                    });
                }
            };
        });
    });

    console.log(
        `[HRZPLAY] Motion initialized: ${mounted} cards.`
    );
}
