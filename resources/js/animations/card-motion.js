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
        let movement = null;
        let artworkMotion = null;

        function moveCard(y, duration) {
            movement?.stop();
            movement = animate(card, { y }, { duration, ease: EASE });
        }

        function scaleArtwork(scale, duration) {
            if (!artwork) return;
            artworkMotion?.stop();
            artworkMotion = animate(artwork, { scale }, { duration, ease: EASE });
        }

        reducedMotion.addEventListener('change', () => {
            if (!reducedMotion.matches) return;

            const activeEntrance = entrance;
            entrance = null;
            activeEntrance?.stop();
            movement?.stop();
            artworkMotion?.stop();
            hovered = false;
            entered = true;

            movement = animate(card, { opacity: 1, y: 0 }, { duration: 0 });
            scaleArtwork(1, 0);
        });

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

            const activeEntrance = entrance;
            activeEntrance.then(() => {
                if (entrance !== activeEntrance) return;
                entrance = null;

                if (hovered && !reducedMotion.matches) {
                    moveCard(-3, 0.24);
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
                moveCard(-3, 0.24);
            }

            scaleArtwork(1.035, 0.4);

            return () => {
                hovered = false;
                if (reducedMotion.matches) return;

                if (!entrance) {
                    moveCard(0, 0.3);
                }

                scaleArtwork(1, 0.4);
            };
        });
    });

    console.log(
        `[HRZPLAY] Motion initialized: ${mounted} cards.`
    );
}
