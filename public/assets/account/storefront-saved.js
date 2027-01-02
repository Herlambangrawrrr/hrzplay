(() => {
    const picker = document.querySelector('[data-hrz-saved]');
    if (!picker || picker.dataset.mounted) return;
    picker.dataset.mounted = '1';
    const t = JSON.parse(picker.dataset.copy);
    const select = picker.querySelector('#hrzSavedChoice');
    if (select) {
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'hrz-picker-trigger';
        const options = document.createElement('div'); options.className = 'hrz-picker-options'; options.id = 'hrzSavedOptions'; options.hidden = true; options.dataset.lenisPrevent = '';
        trigger.setAttribute('aria-controls', options.id); trigger.setAttribute('aria-expanded', 'false');
        const sync = () => { trigger.textContent = select.selectedOptions[0]?.textContent || ''; trigger.setAttribute('aria-label', t.saved + ': ' + trigger.textContent); for (const item of options.children) item.setAttribute('aria-pressed', String(item.dataset.value === select.value)); };
        const toggle = open => { options.hidden = !open; trigger.setAttribute('aria-expanded', String(open)); };
        for (const option of select.options) {
            const item = document.createElement('button'); item.type = 'button'; item.dataset.value = option.value; item.textContent = option.textContent;
            item.addEventListener('click', () => { select.value = option.value; sync(); toggle(false); trigger.focus(); select.dispatchEvent(new Event('change', {bubbles:true})); }); options.append(item);
        }
        select.after(trigger, options); select.hidden = true;
        picker.querySelector('label[for="hrzSavedChoice"]')?.addEventListener('click', event => { event.preventDefault(); trigger.focus(); });
        trigger.addEventListener('click', () => toggle(options.hidden));
        picker.addEventListener('keydown', event => { if (event.key === 'Escape' && !options.hidden) { event.stopPropagation(); toggle(false); trigger.focus(); } });
        document.addEventListener('click', event => { if (!picker.contains(event.target)) toggle(false); });
        picker.addEventListener('hrz:manual', sync);
        select.addEventListener('change', sync); window.addEventListener('pageshow', sync); sync();
    }
    const button = picker.querySelector('[data-hrz-save]');
    const status = picker.querySelector('[data-hrz-save-status]');
    let proof = '', busy = false, generation = 0;
    picker.addEventListener('hrz:verified', event => {
        const next = event.detail?.proof || '';
        if (next === proof) return;
        proof = next; generation++; status.textContent = '';
        button.hidden = !proof;
        button.disabled = busy || !proof;
    });
    button.addEventListener('click', async () => {
        if (!proof || busy) return;
        const current = generation, token = proof;
        busy = true; button.disabled = true; status.textContent = t.saving;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const csrf = picker.closest('form')?.querySelector('[name="_token"]')?.value;
            const response = await fetch(picker.dataset.store, {method:'POST', credentials:'same-origin', signal:controller.signal,
                headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf || ''},
                body:JSON.stringify({game:picker.dataset.game,proof:token})});
            const data = await response.json().catch(() => null);
            if (!response.ok || !data) throw new Error(response.status === 429 ? t.save_limit : t.save_failed);
            if (current === generation) { status.textContent = t.saved_ok; proof = ''; }
        } catch (error) {
            if (current === generation) status.textContent = error.name === 'AbortError' ? t.timeout : error.message === t.save_limit ? t.save_limit : t.save_failed;
        } finally { clearTimeout(timeout); busy = false; button.disabled = !proof; button.hidden = !proof; }
    });
})();
