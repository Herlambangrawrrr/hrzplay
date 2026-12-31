/* HRZPLAY · Interaksi bersama untuk halaman akun. */
(() => {
    'use strict';

    const root = document.getElementById('hrzAccount');
    if (!root || root.hasAttribute('data-ha-ready')) return;
    root.setAttribute('data-ha-ready', '');
    // A restored account page may contain pre-rotation tokens and private data.
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });

    // Hanya label UI yang diberi penanda. Nama, email dan kode transaksi tetap apa adanya.
    const page = document.documentElement;
    const title = document.title;
    const labels = Array.from(root.querySelectorAll('[data-ha-en]'), node => ({
        node, id: node.getAttribute('data-ha-id') ?? node.textContent, en: node.getAttribute('data-ha-en')
    }));
    const descriptions = Array.from(root.querySelectorAll('[data-ha-aria-en]'), node => ({
        node, id: node.getAttribute('aria-label'), en: node.getAttribute('data-ha-aria-en')
    }));
    const english = () => /^en(?:-|$)/i.test(page.lang);
    const translate = (id, en) => english() ? en : id;

    // Masker hanya mengatur tampilan. Jangan simpan alamat atau pilihan ini di browser.
    const reveal = root.querySelector('[data-ha-reveal]');
    const masked = root.querySelector('[data-ha-masked]');
    const full = root.querySelector('#haEmail');
    if (reveal && masked && full) {
        const setVisible = show => {
            masked.hidden = show;
            full.hidden = !show;
            reveal.setAttribute('aria-pressed', String(show));
        };
        reveal.addEventListener('click', () => setVisible(full.hidden));
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) setVisible(false);
        });
        window.addEventListener('pagehide', () => setVisible(false));
        reveal.hidden = false;
    }

    // Delegasikan ke dialog yang sama agar aturan pencarian kode tetap di storefront.
    const trigger = document.getElementById('htTrack');
    const dialog = document.getElementById('htOrder');
    const guest = root.querySelector('[data-ha-guest]');
    const openGuest = guest?.querySelector('button[aria-controls="htOrder"]');
    if (openGuest && trigger && typeof dialog?.showModal === 'function' &&
        document.getElementById('hrzBar')?.dataset.ready === 'true') {
        openGuest.addEventListener('click', () => {
            if (!dialog.open) trigger.click();
        });
        guest.hidden = false;
    }

    function mountCopy(container) {
        const code = container.querySelector('[data-ha-code]');
        const button = container.querySelector('button[data-ha-copy]');
        const feedback = container.querySelector('[role="status"]');
        if (!code || !button || !feedback) return null;

        const canWrite = window.isSecureContext && typeof navigator.clipboard?.writeText === 'function';
        let state = 'idle';
        let reset;

        function render() {
            const copied = state === 'copied';
            button.toggleAttribute('data-copied', copied);
            const idle = canWrite ? translate('Salin', 'Copy') : translate('Pilih', 'Select');
            button.textContent = copied ? translate('Disalin', 'Copied') : idle;

            if (copied) {
                feedback.textContent = translate('Kode pesanan disalin.', 'Order code copied.');
            } else if (state === 'selected') {
                feedback.textContent = translate('Kode dipilih. Gunakan menu Salin.', 'Code selected. Use the Copy menu.');
            } else if (state === 'manual') {
                feedback.textContent = translate('Pilih kode dan salin secara manual.', 'Select the code and copy it manually.');
            } else {
                feedback.textContent = '';
            }
        }

        function selectCode() {
            try {
                const selection = window.getSelection();
                if (!selection) return 'manual';
                const range = document.createRange();
                range.selectNodeContents(code);
                selection.removeAllRanges();
                selection.addRange(range);
                return selection.toString() === code.textContent ? 'selected' : 'manual';
            } catch {
                return 'manual';
            }
        }

        button.addEventListener('click', async () => {
            if (state === 'pending') return;
            clearTimeout(reset);
            state = 'pending';
            try {
                if (canWrite) {
                    await navigator.clipboard.writeText(code.textContent);
                    state = 'copied';
                } else {
                    state = selectCode();
                }
            } catch {
                state = selectCode();
            }
            render();
            reset = setTimeout(() => {
                state = 'idle';
                render();
            }, state === 'copied' ? 2400 : 6500);
        });
        button.hidden = false;
        return render;
    }

    const updateButtons = Array.from(root.querySelectorAll('.ha-code'), mountCopy).filter(Boolean);

    // Scroll only the navigation strip; never move the page or steal focus.
    const navigation = root.querySelector('.ha-account-nav');
    const activeLink = navigation?.querySelector('[aria-current="page"]');
    function revealActiveLink() {
        if (!navigation || !activeLink) return;
        const bounds = navigation.getBoundingClientRect();
        const item = activeLink.getBoundingClientRect();
        if (item.left < bounds.left) navigation.scrollLeft += item.left - bounds.left;
        else if (item.right > bounds.right) navigation.scrollLeft += item.right - bounds.right;
    }

    function syncLanguage() {
        if (root.dataset.haTitleEn) document.title = translate(title, root.dataset.haTitleEn);
        for (const { node, id, en } of labels) {
            const text = translate(id, en);
            if (node.textContent !== text) node.textContent = text;
        }
        for (const { node, id, en } of descriptions) {
            node.setAttribute('aria-label', translate(id, en));
        }
        for (const update of updateButtons) update();
        revealActiveLink();
    }

    syncLanguage();
    // Storefront menangani penyimpanan preferensi. Cukup ikuti atribut lang di root.
    new MutationObserver(syncLanguage).observe(page, { attributes: true, attributeFilter: ['lang'] });
})();
