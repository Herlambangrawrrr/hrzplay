
/* =========================================================
   HRZPLAY — ANIMATED SEARCH PLACEHOLDER
   Supports homepage and game catalog
========================================================= */

export function initSearchMotion() {
    const inputs = document.querySelectorAll(
        '#hpQuery, #cgQuery, #catalogSearch, [data-search-motion]'
    );

    if (!inputs.length) return;

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    const games = [
        'Mobile Legends',
        'Free Fire',
        'PUBG Mobile',
        'Genshin Impact',
        'Roblox',
        'Valorant',
        'Honor of Kings',
        'Call of Duty Mobile'
    ];

    const config = {
        typingSpeed: 85,
        deletingSpeed: 42,
        holdDelay: 1800,
        nextDelay: 350,
        initialDelay: 700
    };

    let mounted = 0;

    inputs.forEach((input) => {
        if (input.dataset.searchMotionMounted) return;

        input.dataset.searchMotionMounted = 'true';

        mounted++;

        const originalPlaceholder =
            input.getAttribute('placeholder') || (document.documentElement.lang === 'en' ? 'Search games...' : 'Cari game...');
        const searchPrefix = document.documentElement.lang === 'en' ? 'Search' : 'Cari';

        let gameIndex = 0;
        let charIndex = 0;
        let deleting = false;
        let timer = null;

        const canAnimate = () => {
            return (
                !reducedMotion.matches &&
                !document.hidden &&
                document.activeElement !== input &&
                input.value.trim() === ''
            );
        };

        const stop = () => {
            clearTimeout(timer);
            timer = null;
        };

        const schedule = (delay) => {
            stop();
            timer = setTimeout(tick, delay);
        };

        function tick() {
            if (!canAnimate()) return;

            const game = games[gameIndex];

            if (deleting) {
                charIndex = Math.max(0, charIndex - 1);
            } else {
                charIndex = Math.min(
                    game.length,
                    charIndex + 1
                );
            }

            input.placeholder =
                `${searchPrefix} ${game.slice(0, charIndex)}|`;

            if (!deleting && charIndex === game.length) {
                deleting = true;
                schedule(config.holdDelay);
                return;
            }

            if (deleting && charIndex === 0) {
                deleting = false;
                gameIndex = (gameIndex + 1) % games.length;

                schedule(config.nextDelay);
                return;
            }

            schedule(
                deleting
                    ? config.deletingSpeed
                    : config.typingSpeed
            );
        }

        const reset = () => {
            stop();

            gameIndex = 0;
            charIndex = 0;
            deleting = false;

            input.placeholder = originalPlaceholder;
        };

        const start = () => {
            reset();

            if (canAnimate()) {
                schedule(config.initialDelay);
            }
        };

        /* Stop animation during user interaction */

        input.addEventListener('focus', reset);
        input.addEventListener('input', reset);
        input.addEventListener('blur', start);

        /* Pause when browser tab is inactive */

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stop();
            } else {
                start();
            }
        });

        /* Respect accessibility preferences */

        reducedMotion.addEventListener('change', start);

        start();
    });

    console.info(
        `[HRZPLAY] Search motion initialized: ${mounted} inputs.`
    );
}
