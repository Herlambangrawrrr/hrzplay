(() => {
    'use strict';
    const root = document.querySelector('#hrzAccount [data-profile]');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = 'true';
    const nameForm = root.querySelector('[data-name-form]');
    const field = nameForm.elements.name;
    const revert = nameForm.querySelector('[data-revert]');
    const lang = document.getElementById('htLocale');
    const dialog = document.getElementById('htSettings');
    const english = () => document.documentElement.lang === 'en';

    if (lang && dialog?.showModal && document.getElementById('hrzBar')?.dataset.ready === 'true') {
        const open = root.querySelector('[data-open-language]');
        open.addEventListener('click', () => {
            if (!dialog.open) lang.click();
        });
        root.querySelector('[data-language]').hidden = false;
    }

    let dirty = false;
    function warn(event) {
        event.preventDefault();
        event.returnValue = '';
    }
    function update() {
        dirty = field.value !== field.dataset.savedName;
        revert.hidden = !dirty;
        if (dirty) window.addEventListener('beforeunload', warn);
        else window.removeEventListener('beforeunload', warn);
    }
    field.addEventListener('input', update);
    revert.addEventListener('click', () => {
        field.value = field.dataset.savedName;
        update();
        field.focus();
    });
    update();

    root.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        const form = event.target;
        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (form.hasAttribute('aria-busy')) {
            event.preventDefault();
            return;
        }
        if (dirty && form !== nameForm && !window.confirm(english()
            ? 'Discard the unsaved display name?' : 'Abaikan nama yang belum disimpan?')) {
            event.preventDefault();
            return;
        }
        window.removeEventListener('beforeunload', warn);
        form.setAttribute('aria-busy', 'true');
        if (button) {
            button.disabled = true;
            button.textContent = english() ? 'Please wait…' : 'Mohon tunggu…';
        }
    });
    function conceal() {
        root.querySelector('[data-contact]').open = false;
    }
    document.addEventListener('visibilitychange', () => { if (document.hidden) conceal(); });
    window.addEventListener('pagehide', conceal);
    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });
    root.querySelector('[data-profile-focus]')?.focus();
})();
