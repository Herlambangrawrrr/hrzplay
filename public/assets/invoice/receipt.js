/* UI only. Submission, Snap callbacks and status sync stay with their owners. */
(() => {
    'use strict';

    const root = document.getElementById('hrzInvoice');
    if (!root || root.dataset.mounted) return;
    root.dataset.mounted = 'true';

    const html = document.documentElement;
    const originalTitle = document.title;
    const english = () => /^en(?:-|$)/i.test(html.lang);
    const text = (id, en) => english() ? en : id;
    const labels = [...root.querySelectorAll('[data-hi-en]')].map(node => [node, node.textContent]);
    const names = [...root.querySelectorAll('[data-hi-label]')].map(node => [node, node.getAttribute('aria-label')]);
    const copy = root.querySelector('[data-hi-copy]');
    const code = root.querySelector('#orderCode');
    const live = root.querySelector('[data-hi-copied]');
    const form = root.querySelector('.od-pay-form');
    const submit = form?.querySelector('button[type="submit"]');
    let timer;
    let copied = false;

    function applyLanguage() {
        document.title = text(originalTitle, 'Order details — HRZPLAY');
        for (const [node, value] of labels) node.textContent = text(value, node.dataset.hiEn);
        for (const [node, value] of names) node.setAttribute('aria-label', text(value, node.dataset.hiLabel));
        if (copied) copy.querySelector('span').textContent = text('Tersalin', 'Copied');
        if (submit?.disabled) submit.querySelector('span').textContent = text('Menyiapkan pembayaran…', 'Preparing payment…');
    }

    function resetCopy() {
        clearTimeout(timer);
        copied = false;
        live.textContent = '';
        copy.querySelector('span').textContent = text('Salin', 'Copy');
    }

    if (copy && code && live) {
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            resetCopy();
            const value = code.textContent.trim();
            try {
                if (!window.isSecureContext || !navigator.clipboard?.writeText) throw new Error();
                await navigator.clipboard.writeText(value);
                copied = true;
            } catch {
                // Leave the real text selected if permission is denied.
                const selection = window.getSelection();
                if (selection) {
                    const range = document.createRange();
                    range.selectNodeContents(code);
                    selection.removeAllRanges();
                    selection.addRange(range);
                    try { copied = document.execCommand('copy'); } catch { copied = false; }
                    if (copied) selection.removeAllRanges();
                }
            }
            copy.querySelector('span').textContent = copied
                ? text('Tersalin', 'Copied') : text('Salin manual', 'Copy manually');
            live.textContent = copied
                ? text('Kode pesanan disalin.', 'Order code copied.')
                : text('Pilih kode dan salin secara manual.', 'Select the code and copy manually.');
            timer = window.setTimeout(resetCopy, 2400);
        });
    }

    const dismiss = root.querySelector('[data-hi-dismiss]');
    if (dismiss) {
        dismiss.hidden = false;
        dismiss.addEventListener('click', () => {
            dismiss.closest('.hi-feedback').remove();
            copy?.focus();
        });
    }

    if (form && submit) {
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            if (submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');
            submit.querySelector('span').textContent = text('Menyiapkan pembayaran…', 'Preparing payment…');
        });
    }

    const hideContact = () => root.querySelector('[data-hi-contact]')?.removeAttribute('open');
    document.addEventListener('visibilitychange', () => { if (document.hidden) hideContact(); });
    window.addEventListener('pagehide', hideContact);
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            // Re-authorize the invoice after back/forward cache restoration.
            window.location.reload();
            return;
        }
        if (submit) {
            submit.disabled = false;
            form.removeAttribute('aria-busy');
        }
        applyLanguage();
    });
    new MutationObserver(applyLanguage).observe(html, { attributes: true, attributeFilter: ['lang'] });
    applyLanguage();
})();
