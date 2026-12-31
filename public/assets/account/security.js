(() => {
    'use strict';
    const root = document.querySelector('#hrzAccount [data-security]');
    if (!root || root.hasAttribute('data-mounted')) return;
    root.setAttribute('data-mounted', '');
    const toggles = [...root.querySelectorAll('[data-hs-reveal]')];
    function reveal(button, show) {
        const field = document.getElementById(button.getAttribute('aria-controls'));
        field.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
    }
    for (const button of toggles) {
        button.hidden = false;
        button.addEventListener('click', () => reveal(button, button.getAttribute('aria-pressed') !== 'true'));
    }
    function hideAll() {
        for (const button of toggles) reveal(button, false);
    }
    root.addEventListener('toggle', event => {
        if (!event.target.open) hideAll();
    }, true);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) hideAll();
    });
    window.addEventListener('pagehide', () => {
        hideAll();
        for (const button of toggles) document.getElementById(button.getAttribute('aria-controls')).value = '';
    });
    root.querySelector('[data-hs-focus]')?.focus();
})();
