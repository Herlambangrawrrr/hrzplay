(() => {
    'use strict';
    const form = document.getElementById('haSavedCreate');
    if (!form || form.dataset.mounted) return;
    form.dataset.mounted = 'true';
    const t = (id, en) => document.documentElement.lang === 'en' ? en : id;
    const el = id => document.getElementById(id);
    const game = el('haSavedGame'), lookup = el('haLookup'), save = el('haSaveVerified');
    const proof = el('haLookupProof'), status = el('haLookupStatus'), result = el('haLookupResult');
    let generation = 0, pending, expiry;
    function reset() {
        generation++; pending?.abort(); clearTimeout(expiry);
        proof.value = ''; save.disabled = true; result.hidden = true; status.textContent = '';
        lookup.disabled = !['roblox', 'mobile-legends'].includes(game.value);
    }
    function fields() {
        reset();
        form.querySelectorAll('[data-lookup-fields]').forEach(group => {
            group.hidden = group.dataset.lookupFields !== game.value;
            group.querySelectorAll('input').forEach(input => { input.disabled = group.hidden; });
        });
    }
    game.addEventListener('change', fields);
    ['haRbxName','haMlId','haMlZone'].forEach(id => el(id).addEventListener('input', reset));
    lookup.addEventListener('click', async () => {
        reset();
        const slug = game.value, token = generation;
        const username = el('haRbxName').value.trim(), user_id = el('haMlId').value.trim(), zone_id = el('haMlZone').value.trim();
        const roblox = slug === 'roblox';
        if (roblox ? !/^[A-Za-z0-9_]{3,20}$/.test(username) : !/^[0-9]{5,15}$/.test(user_id) || !/^[0-9]{3,6}$/.test(zone_id)) {
            status.textContent = t('Periksa kembali identitas pemain.', 'Check the player identity.'); return;
        }
        pending = new AbortController(); const controller = pending;
        lookup.disabled = true; status.textContent = t('Memeriksa akun…', 'Verifying account…');
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(roblox ? form.dataset.robloxUrl : form.dataset.mlbbUrl, {
                method:'POST', credentials:'same-origin', signal:controller.signal,
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':form.elements._token.value},
                body:JSON.stringify(roblox ? {username} : {user_id,zone_id})
            });
            if (token !== generation) return;
            if (!response.ok) { status.textContent = response.status === 429 ? t('Terlalu banyak percobaan. Tunggu sebentar.', 'Too many attempts. Please wait.') : response.status === 419 || response.status === 401 ? t('Sesi berakhir. Muat ulang halaman.', 'Session expired. Reload the page.') : response.status === 404 ? t('Akun tidak ditemukan.', 'Account not found.') : t('Verifikasi gagal. Periksa identitas atau coba lagi.', 'Verification failed. Check the identity or try again.'); return; }
            const data = await response.json();
            if (token !== generation) return;
            const name = roblox ? data.display : data.nickname;
            if (typeof name !== 'string' || !name.trim() || typeof data.proof !== 'string' || !/^[A-Za-z0-9]{48}$/.test(data.proof) || (roblox && (typeof data.id !== 'string' || typeof data.name !== 'string'))) throw new Error('Invalid response');
            el('haLookupName').textContent = name;
            el('haLookupIdentity').textContent = roblox ? '@' + data.name + ' · ID ' + data.id : 'ID ' + user_id + ' (' + zone_id + ')';
            proof.value = data.proof; result.hidden = false; save.disabled = false;
            status.textContent = t('Akun ditemukan. Pastikan identitas sudah benar.', 'Account found. Confirm the identity is correct.');
            expiry = setTimeout(() => { reset(); status.textContent = t('Verifikasi kedaluwarsa. Cek akun kembali.', 'Verification expired. Verify the account again.'); }, 590000);
        } catch (error) { if (token === generation) status.textContent = t('Verifikasi gagal atau waktu habis. Coba lagi.', 'Verification failed or timed out. Try again.'); }
        finally { clearTimeout(timeout); if (token === generation) lookup.disabled = false; }
    });
    form.addEventListener('submit', event => { if (!proof.value || save.disabled) { event.preventDefault(); return; } save.disabled = true; });
    window.addEventListener('pageshow', fields);
    fields();
})();
