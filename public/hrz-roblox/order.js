(() => {
    'use strict';
    const el = id => document.getElementById('rb' + id);
    const form = el('Form');
    if (!form) return;
    const name = el('Name'), email = el('Email'), dialog = el('Confirm'), check = el('Check');
    const cards = [...form.querySelectorAll('.rbPack')], tabs = [...form.querySelectorAll('[data-tab]')];
    const fmt = n => Number(n).toLocaleString('id-ID');
    const money = n => 'Rp' + fmt(n);
    const set = (key, val) => document.querySelectorAll('[data-rb="' + key + '"]').forEach(node => node.textContent = val);
    const error = (id, msg = '') => { el(id).hidden = !msg; el(id).textContent = msg; };
    const hint = (msg, bad = false) => {
        el('Hint').hidden = !msg;
        el('Hint').textContent = msg;
        el('Hint').classList.toggle('bad', bad);
    };
    const post = async (url, data, signal) => {
        const response = await fetch(url, {
            method: 'POST', signal, credentials: 'same-origin',
            headers: {Accept: 'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.elements._token.value},
            body: JSON.stringify(data)
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            const fallback = response.status === 419 ? 'Sesi habis. Muat ulang halaman dan cek akun lagi.'
                : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.'
                : [422,409].includes(response.status) && result.message ? result.message
                : 'Layanan belum merespons. Coba lagi sebentar.';
            throw new Error(fallback);
        }
        return result;
    };
    let profile, pending, timer, selected, saving = false;
    function reset() {
        clearTimeout(timer);
        pending?.abort();
        pending = null;
        profile = null;
        check.disabled = false;
        check.textContent = 'Cek akun';
        el('Profile').hidden = true;
        el('To').textContent = 'Belum dicek';
        error('Message');
        hint('Gunakan username yang diawali @ di profil Roblox.');
    }
    const clean = () => name.value.trim().replace(/^@/, '');
    async function lookup() {
        const username = clean();
        reset();
        if (!/^[a-z0-9_]{3,20}$/i.test(username)) {
            hint('Isi 3–20 karakter berupa huruf, angka, atau garis bawah.', true);
            return;
        }
        const controller = new AbortController();
        pending = controller;
        check.textContent = 'Mengecek…';
        check.disabled = true;
        hint('Mencari profil Roblox…');
        try {
            const user = await post(form.dataset.check, {username}, controller.signal);
            if (pending !== controller) return;
            if (!user.proof || !user.name || !user.id) throw new Error('Periksa kembali username.');
            profile = {...user, checkedAt:Date.now()};
            name.value = user.name;
            hint('');
            el('Profile').hidden = false;
            el('Display').textContent = user.display;
            el('Handle').textContent = '@' + user.name + '  ·  ID ' + user.id;
            el('To').textContent = '@' + user.name;
            el('Avatar').textContent = Array.from(user.display || user.name)[0].toUpperCase();
            el('Visit').href = 'https://www.roblox.com/users/' + encodeURIComponent(user.id) + '/profile';
            check.textContent = 'Cek ulang';
        } catch (e) {
            if (pending === controller) {
                hint(e instanceof TypeError ? 'Koneksi terputus. Coba lagi.' : e.message,true);
                check.textContent = 'Coba lagi';
            }
        } finally {
            if (pending === controller) { check.disabled = false; pending = null; }
        }
    }
    name.addEventListener('input', () => {
        reset();
        if (name.value.startsWith('@')) name.value = name.value.slice(1);
        if (/^[a-z0-9_]{3,20}$/i.test(clean())) timer = setTimeout(lookup, 750);
    });
    name.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); lookup(); }
    });
    check.addEventListener('click', lookup);
    el('Help').onclick = () => el('Guide').showModal();
    document.querySelectorAll('#rbx [data-close]').forEach(b => b.onclick = () => b.closest('dialog').close());
    function choose(card) {
        selected = card.dataset;
        cards.forEach(c => c.setAttribute('aria-pressed',String(c === card)));
        const discount = selected.regular - selected.price;
        set('pack',fmt(selected.qty) + ' Robux');
        set('total',money(selected.price));
        el('Base').textContent = money(selected.regular);
        el('Saved').hidden = discount <= 0;
        el('Discount').textContent = '−' + money(discount);
    }
    const filters = {
        all: () => true, picks: p => p.pick === '1', small: p => +p.qty < 100,
        medium: p => +p.qty >= 100 && +p.qty < 1000, large: p => +p.qty >= 1000
    };
    cards.forEach(c => c.onclick = () => choose(c));
    tabs.forEach(tab => {
        const match = filters[tab.dataset.tab];
        tab.hidden = !cards.some(c => match(c.dataset));
        tab.onclick = () => {
            tabs.forEach(t => t.setAttribute('aria-pressed',String(t === tab)));
            cards.forEach(c => c.hidden = !match(c.dataset));
            el('None').hidden = cards.some(c => !c.hidden);
            tab.scrollIntoView({inline:'nearest',block:'nearest'});
        };
    });
    choose(cards.find(c => c.dataset.qty === '100') || cards.find(c => !c.hidden) || cards[0]);
    const dock = el('Dock');
    const alignDock = () => {
        const nav = [...document.querySelectorAll('nav, .mobile-bottom-nav, .storefront-bottom-nav')].find(n => {
            const box = n.getBoundingClientRect();
            return getComputedStyle(n).position === 'fixed' && box.height > 0 && box.height < 110 && box.bottom >= innerHeight-2;
        });
        dock.style.setProperty('--rbx-nav-offset',nav ? Math.ceil(nav.getBoundingClientRect().height) + 'px' : '0px');
    };
    alignDock();
    window.addEventListener('resize',alignDock);
    new IntersectionObserver(([entry]) => { dock.hidden = entry.isIntersecting || entry.boundingClientRect.top < 0; }).observe(el('Aside'));
    el('Summary').onclick = () => el('Aside').scrollIntoView({block:'start'});
    email.addEventListener('input', () => error('Message'));
    form.onsubmit = async e => {
        e.preventDefault();
        if (saving || dialog.open) return;
        error('Message'); error('Issue');
        if (!profile || profile.name !== clean() || Date.now() - profile.checkedAt > 570000) {
            name.focus();
            await lookup();
            if (!profile) return;
        }
        if (!email.validity.valid) {
            error('Message','Masukkan alamat email kontak yang valid.');
            email.focus();
            return;
        }
        el('Final').textContent = '@' + profile.name;
        el('Id').textContent = profile.id;
        el('Contact').textContent = email.value.trim();
        dialog.showModal();
    };
    dialog.oncancel = e => { if (saving) e.preventDefault(); };
    el('Submit').onclick = async () => {
        if (!profile || saving) return;
        saving = true;
        error('Issue');
        dialog.querySelectorAll('button').forEach(b => b.disabled = true);
        el('Submit').textContent = 'Membuat pesanan…';
        try {
            const response = await post(form.action, {
                username:profile.name, proof:profile.proof, product_id:selected.id,
                quote:selected.price, customer_email:email.value.trim(), confirmed:true
            });
            if (response.url) location.assign(response.url);
        } catch (e) {
            error('Issue',e instanceof TypeError ? 'Koneksi terputus. Coba lagi.' : e.message);
        } finally {
            saving = false;
            dialog.querySelectorAll('button').forEach(b => b.disabled = false);
            el('Submit').textContent = 'Buat pesanan';
        }
    };
    window.addEventListener('pageshow',e => {
        if (e.persisted) { dialog.close(); reset(); }
    });
})();
