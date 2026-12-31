/* Server-rendered forms stay in their original DOM location. */
(() => {
    'use strict';
    const root = document.getElementById('hrzAccount');
    if (!root || root.hasAttribute('data-ha-dialog-ready')) return;
    root.setAttribute('data-ha-dialog-ready', '');
    if (window.HTMLDialogElement?.prototype.showModal) {
        for (const details of root.querySelectorAll('[data-ha-modal]')) {
            const trigger = details.querySelector(':scope > summary');
            const dialog = details.querySelector(':scope > dialog');
            const close = dialog?.querySelector('[data-ha-close]');
            if (!trigger || !dialog || !close) continue;
            // Server-open validation errors stay inline and visible until dismissed.
            if (!details.open) dialog.removeAttribute('open');
            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.addEventListener('click', event => {
                if (details.open && !dialog.matches(':modal')) {
                    event.preventDefault();
                    details.open = false;
                    dialog.removeAttribute('open');
                    return;
                }
                event.preventDefault();
                if (dialog.open) return;
                details.open = true;
                close.hidden = false;
                try { dialog.showModal(); }
                catch { close.hidden = true; dialog.setAttribute('open', ''); }
            });
            close.addEventListener('click', () => dialog.close());
            dialog.addEventListener('close', () => {
                if (dialog.open) return;
                for (const input of dialog.querySelectorAll('input[autocomplete="current-password"], input[autocomplete="new-password"]')) {
                    input.value = '';
                }
                details.open = false;
                close.hidden = true;
                trigger.focus();
            });
        }
    }
    for (const notice of root.querySelectorAll('.ha-settings > .hp-notice, .ha-saved > .ha-saved-notice')) {
        const wrapper = document.createElement('div');
        wrapper.className = 'ha-toast';
        notice.before(wrapper);
        wrapper.append(notice);
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = '×';
        close.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Dismiss notification' : 'Tutup notifikasi');
        wrapper.append(close);
        let timer;
        const stop = () => window.clearTimeout(timer);
        const visibility = () => document.hidden ? stop() : start();
        const dismiss = () => {
            stop();
            document.removeEventListener('visibilitychange', visibility);
            wrapper.remove();
        };
        const start = () => { stop(); timer = window.setTimeout(() => {
            if (!wrapper.matches(':hover, :focus-within') && !document.hidden) dismiss();
        }, 6000); };
        close.addEventListener('click', () => { dismiss(); const heading = root.querySelector('#haTitle'); if (heading) { heading.setAttribute('tabindex', '-1'); heading.focus({preventScroll: true}); } });
        wrapper.addEventListener('mouseenter', stop);
        wrapper.addEventListener('mouseleave', start);
        wrapper.addEventListener('focusin', stop);
        wrapper.addEventListener('focusout', start);
        document.addEventListener('visibilitychange', visibility);
        start();
    }
})();
