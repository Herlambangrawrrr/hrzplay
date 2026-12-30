(() => {
    'use strict';
    const root = document.getElementById('hrzRx');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = 'yes';
    const el = id => root.querySelector('#rx' + id);
    const info = el('About');
    const form = el('Form');
    let posting = false;

    root.querySelectorAll('[data-info]').forEach(btn => btn.addEventListener('click', () => {
        info.showModal();
        info.scrollTop = 0;
        const target = document.getElementById(btn.dataset.info);
        if (target !== info) {
            target.focus({preventScroll:true});
            target.scrollIntoView({block:'start'});
        }
    }));
    root.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', () => {
        if (!posting) btn.closest('dialog').close();
    }));
    if (!form) return;

    const cfg = JSON.parse(form.dataset.settings);
    const name = el('Name'), qty = el('Qty'), mail = el('Mail'), phone = el('Phone');
    const code = el('Code'), review = el('Review'), dock = el('Dock');
    const confirmAccount = el('Account');
    let pendingAccount = null;
    const picker = form.querySelector('[data-hrz-saved]');
    const savedChoice = picker?.querySelector('select');
    let expectedPlayer = '';
    const notifySaved = proof => picker?.dispatchEvent(new CustomEvent('hrz:verified', {detail:{proof}}));
    el('AccountClose').addEventListener('click', () => {
    el('Edit').click();
});
    const fmt = new Intl.NumberFormat('id-ID', {maximumFractionDigits:0});
    const number = n => fmt.format(n);
    const rp = n => 'Rp' + number(n);
    const write = (key, value) => {
        root.querySelectorAll('[data-sum="' + key + '"]').forEach(node => node.textContent = value);
    };
    function message(node, value, kind = '') {
        node.hidden = !value;
        node.dataset.state = kind;
        node.textContent = value;
    }

    // Harga biasa dihitung sinkron setiap ketikan. Kode opsional dan order diperiksa Laravel.
    async function post(url, payload) {
        const response = await fetch(url, {
            method:'POST', credentials:'same-origin',
            headers:{
                'Content-Type':'application/json', 'Accept':'application/json',
                'X-CSRF-TOKEN':form.elements.namedItem('_token').value
            },
            body:JSON.stringify(payload)
        }).catch(() => { throw new Error('Koneksi terputus. Coba lagi.'); });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            let msg = 'Layanan belum tersedia. Coba kembali sebentar lagi.';
            if (response.status === 429) msg = 'Terlalu banyak percobaan. Tunggu sebentar.';
            if (response.status === 419) msg = 'Sesi berakhir. Muat ulang halaman dan cek akun lagi.';
            if ([409, 422].includes(response.status)) {
                msg = Object.values(data?.errors || {}).flat()[0] || data?.message || 'Periksa kembali datamu.';
            }
            throw new Error(msg);
        }
        return data;
    }

    const choices = cfg.allowed?.map(Number).sort((a,b) => a-b);
    function amount() {
        const raw = qty.value.trim();
        if (!/^[0-9]{1,9}$/.test(raw)) return 0;
        return Number(raw);
    }
    function available(n) {
        return n >= cfg.min && n <= cfg.max && (!choices || choices.includes(n));
    }
    function phoneValue() {
        const raw = phone.value.trim();
        if (!raw) return null;
        const digits = raw.replace(/[\s()-]/g,'').replace(/^(?:\+?62|0)/,'');
        return /^8[0-9]{8,11}$/.test(digits) ? '+62' + digits : false;
    }
    let account = null, discount = null, checking = false, applying = false;
    let timer, expiry, currentLookup = 0, frozen = null;
    const namePattern = /^[A-Za-z0-9_]{3,20}$/;
    const discountLabel = el('Discount').querySelector('span');
    const discountInitial = discountLabel.textContent;
    const emptyName = 'Akun belum dicek';
    const baseText = cfg.rate < cfg.normal ? 'Harga peluncuran' : 'Harga satuan';
    const allowedHint = cfg.allowed ? 'Pilih salah satu jumlah yang tertera.' :
        'Masukkan ' + number(cfg.min) + ' sampai ' + number(cfg.max) + ' Robux.';
    let showMinimum = false;
    let nearSummary = false, dockWanted = false, pastPrice = false;
    function showDock() { dock.hidden = !dockWanted || !pastPrice || nearSummary || review.open || info.open || confirmAccount.open; }
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            pastPrice = !entry.isIntersecting && entry.boundingClientRect.bottom <= 68;
            showDock();
        }, {rootMargin:'-68px 0px 0px 0px'}).observe(el('Price'));
        new IntersectionObserver(([entry]) => {
            nearSummary = entry.isIntersecting || entry.boundingClientRect.bottom <= 0;
            showDock();
        }, {rootMargin:'0px 0px 25px 0px'}).observe(el('Summary'));
    } else nearSummary = true;

function showPendingAccount() {
    if (
        !pendingAccount ||
        info.open ||
        review.open ||
        confirmAccount.open
    ) return;

    const user = pendingAccount;
    const avatar = el('Avatar');
    const fallback = el('AvatarFallback');

    /* Reset previous player avatar */
    avatar.onload = null;
    avatar.onerror = null;
    avatar.hidden = true;
    avatar.removeAttribute('src');
    fallback.hidden = false;

    /* Player identity */
    el('DisplayName').textContent = user.display || user.name;
    el('Username').textContent = '@' + user.name;
    el('PlayerId').textContent = String(user.id ?? '—');

    /* Dynamic Roblox avatar */
    if (typeof user.avatar === 'string' && user.avatar) {
        avatar.onload = () => {
            avatar.hidden = false;
            fallback.hidden = true;
        };

        avatar.onerror = () => {
            avatar.hidden = true;
            fallback.hidden = false;
        };

        avatar.src = user.avatar;
    }

    /* Open confirmation dialog */
    confirmAccount.showModal();
    showDock();
}

    info.addEventListener('close',() => { showPendingAccount(); showDock(); });
    confirmAccount.addEventListener('cancel', e => {
        e.preventDefault();
        el('Edit').click();
    });
    el('Edit').onclick = () => {
        invalidate();
        refresh();
        name.focus();
        name.select();
    };
    el('Accept').onclick = () => {
        const user = pendingAccount;
        if (!user || user.name.toLowerCase() !== name.value.trim().toLowerCase()) {
            el('Edit').click();
            return;
        }
        account = user;
        notifySaved(account.proof);
        pendingAccount = null;
        confirmAccount.close();
        message(el('Profile'),'✓  ' + account.display + ' (@' + account.name + ')','success');
        refresh();
        qty.focus();
        qty.select();
    };
    review.addEventListener('close',() => { frozen = null; showDock(); });
    review.addEventListener('cancel',event => { if (posting) event.preventDefault(); });
    el('Jump').onclick = () => {
        el('Summary').scrollIntoView({block:'center', behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant':'smooth'});
    };

    function refresh() {
        const n = amount();
        const valid = available(n);
        const displayQty = n > 0 && n <= cfg.max ? n : 0;
        const rate = discount?.rate ?? cfg.rate;
        const total = rate * displayQty;
        const regular = cfg.normal * displayQty;
        const saved = regular - total;
        const selected = form.querySelector('[name="payment_choice"]:checked');
        const method = selected?.closest('label').querySelector('span').textContent || '';
        const raw = qty.value.trim();
        const phoneNumber = phoneValue();
        const emailOk = mail.validity.valid && mail.value.trim() !== '';
        const canOrder = !!account && account.name.toLowerCase() === name.value.trim().toLowerCase() && valid && emailOk && phoneNumber !== false && selected && !checking && !applying && !posting;
        const hint = raw && !valid && (showMinimum || n === 0 || n >= cfg.min) ?
            (!/^[0-9]+$/.test(raw) ? 'Gunakan angka bulat tanpa titik atau koma.' : allowedHint) : '';
        message(el('ErrorQty'), hint);
        qty.setAttribute('aria-invalid', String(!!hint));
        el('Less').disabled = n <= (choices?.[0] ?? cfg.min);
        el('More').disabled = n >= (choices?.at(-1) ?? cfg.max);
        el('Kind').textContent = discount ? 'Harga dengan kode' : baseText;
        el('Rate').textContent = rp(rate);
        el('Before').hidden = rate >= cfg.normal;
        el('Total').textContent = rp(total);
        write('qty',displayQty ? number(displayQty) + ' Robux' : 'Belum diisi');
        write('rate',rp(rate));
        write('regular',rp(regular));
        write('total',rp(total));
        write('source',discount ? 'Diskon kode promo':'Diskon peluncuran');
        write('discount','−' + rp(saved));
        root.querySelector('.rx-savings').hidden = saved <= 0;
        write('method',method);
        write('user',account ? account.display + ' (@' + account.name + ')' : emptyName);
        write('email',mail.value.trim());
        write('phone',phoneNumber || '');
        el('ReviewPhone').hidden = !phoneNumber;
        if (el('Discount').dataset.state !== 'error') {
            discountLabel.textContent = (discount ? 'Kode diskon aktif.' : discountInitial) +
                (saved && valid ? ' Kamu hemat ' + rp(saved) + '.' : '');
        }
        if (code) el('Apply').disabled = applying || (!discount && !code.value.trim());
        el('Next').disabled = !canOrder;
        el('Next').textContent = canOrder ? 'Periksa pesanan · ' + rp(total) : 'Lengkapi formulir';
        const todo = [];
        if (!account || account.name.toLowerCase() !== name.value.trim().toLowerCase()) todo.push('cek akun Roblox');
        if (!valid) todo.push('isi jumlah Robux yang sesuai');
        if (!emailOk) todo.push('lengkapi email');
        if (phoneNumber === false) todo.push('periksa nomor HP');
        el('Missing').textContent = todo.length ? 'Silakan ' + todo.join(', ') + '.' : 'Periksa akun tujuan dan jumlah Robux sebelum membayar.';
        dockWanted = valid;
        showDock();
        if (!canOrder) return null;
        return {
            username:account.name, proof:account.proof, robux:n, quote:total,
            voucher:discount?.code ?? null, payment_choice:selected.value,
            customer_email:mail.value.trim(), contact_phone:phoneNumber, account_confirmed:true, confirmed:true
        };
    }


function invalidate() {
    clearTimeout(expiry);
    clearTimeout(timer);

    currentLookup++;
    pendingAccount = null;

    if (confirmAccount.open) {
        confirmAccount.close();
    }

    /* Clear previous avatar */
    const avatar = el('Avatar');

    avatar.onload = null;
    avatar.onerror = null;
    avatar.hidden = true;
    avatar.removeAttribute('src');

    el('AvatarFallback').hidden = false;
    el('DisplayName').textContent = '';
    el('Username').textContent = '';
    el('PlayerId').textContent = '';

    account = null;
    notifySaved('');
    checking = false;

    el('Look').disabled = false;

    message(el('Profile'), '');
}

    async function lookup() {
        invalidate();
        const token = currentLookup, username = name.value.trim();
        if (!expectedPlayer && !namePattern.test(username)) {
            message(el('Profile'),'Gunakan 3–20 huruf, angka atau garis bawah, tanpa tanda @.','error');
            refresh();
            return;
        }
        checking = true;
        el('Look').disabled = true;
        message(el('Profile'),'Mencari akun Roblox…');
        refresh();
        try {
            const user = await post(form.dataset.profile, expectedPlayer ? {saved_account: savedChoice.value} : {username});
            if (token !== currentLookup) return;
            if (!user.name || !user.proof) throw new Error('Akun belum bisa dicek.');
            if (expectedPlayer && String(user.id) !== expectedPlayer) throw new Error('Identitas akun berubah. Pilih isi manual dan periksa akun tujuan.');
            if (expectedPlayer) name.value = user.name;
            pendingAccount = user;
            message(el('Profile'),'Akun ditemukan. Konfirmasi username untuk melanjutkan.');
            showPendingAccount();
            expiry = setTimeout(() => {
                if (posting) return;
                if (review.open) review.close();
                invalidate();
                message(el('Profile'),'Cek ulang akun sebelum melanjutkan.','error');
                refresh();
            }, 595000);
        } catch (error) {
            if (token === currentLookup) message(el('Profile'),error.message,'error');
        } finally {
            if (token === currentLookup) {
                checking = false;
                el('Look').disabled = false;
                refresh();
            }
        }
    }
    name.addEventListener('input', event => {
        expectedPlayer = '';
        if (savedChoice) savedChoice.value = '';
        invalidate();
        if (!event.isComposing && namePattern.test(name.value.trim())) timer = setTimeout(lookup,850);
        refresh();
    });
    name.addEventListener('compositionend', () => {
        clearTimeout(timer);
        if (namePattern.test(name.value.trim())) timer = setTimeout(lookup,850);
    });
    name.addEventListener('keydown',e => {
        if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); if (!checking) lookup(); }
    });
    el('Look').onclick = lookup;
    qty.addEventListener('input',() => { showMinimum = false; refresh(); });
    qty.addEventListener('blur', () => { showMinimum = true; refresh(); });
    for (const [button, delta] of [['Less',-1],['More',1]]) {
        el(button).onclick = () => {
            const n = amount();
            if (choices) {
                const list = delta > 0 ? choices : [...choices].reverse();
                qty.value = String(list.find(v => delta > 0 ? v > n : v < n) ?? list.at(-1));
            } else {
                qty.value = String(Math.min(cfg.max,Math.max(cfg.min,n + delta)));
            }
            refresh();
        };
    }
    function updateContact() {
        const badMail = mail.value && !mail.validity.valid && document.activeElement !== mail;
        const badPhone = phoneValue() === false && document.activeElement !== phone;
        message(el('ContactError'), badMail ? 'Periksa kembali alamat email.' : badPhone ? 'Periksa nomor HP. Contoh 812 3456 7890.' : '');
        refresh();
    }
    [mail,phone].forEach(input => ['input','blur'].forEach(type=>input.addEventListener(type,updateContact)));
    form.querySelectorAll('[name="payment_choice"]').forEach(radio => radio.onchange = refresh);

    if (code) {
        code.oninput = () => { el('Discount').dataset.state = ''; refresh(); };
        code.onkeydown = event => {
            if (event.key === 'Enter') { event.preventDefault(); el('Apply').click(); }
        };
        el('Apply').onclick = async () => {
            el('Discount').dataset.state = '';
            if (discount) {
                discount = null;
                code.value = '';
                code.readOnly = false;
                el('Apply').textContent = 'Terapkan';
                refresh();
                return;
            }
            const n = amount(), voucher = code.value.trim();
            if (!available(n)) {
                qty.focus();
                message(el('ErrorQty'),allowedHint);
                return;
            }
            applying = true;
            code.readOnly = true;
            el('Apply').textContent = 'Mengecek…';
            refresh();
            try {
                const data = await post(form.dataset.quote,{robux:n,voucher});
                if (!data.voucher || !Number.isInteger(data.rate) || data.price !== data.rate*n) {
                    throw new Error('Kode belum diterapkan. Coba lagi.');
                }
                discount = {code:voucher,rate:data.rate};
            } catch (error) {
                el('Discount').dataset.state = 'error';
                discountLabel.textContent = error.message;
            } finally {
                applying = false;
                code.readOnly = !!discount;
                el('Apply').textContent = discount ? 'Hapus' : 'Terapkan';
                refresh();
            }
        };
    }
    form.onsubmit = e => {
        e.preventDefault();
        frozen = refresh();
        if (!frozen) return;
        message(el('Server'),'');
        review.showModal();
        review.scrollTop = 0;
        showDock();
    };
    el('Order').onclick = async () => {
        if (!frozen || posting) return;
        if (JSON.stringify(frozen) !== JSON.stringify(refresh())) {
            review.close();
            return;
        }
        posting = true;
        el('Order').disabled = true;
        message(el('Server'),'');
        try {
            const result = await post(form.action, frozen);
            if (!result.url || new URL(result.url,location.href).origin !== location.origin) {
                throw new Error('Tautan pesanan tidak tersedia.');
            }
            location.assign(result.url);
        } catch(error) {
            message(el('Server'),error.message);
            posting = false;
            el('Order').disabled = false;
        }
    };
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            posting = false;
            el('Order').disabled = false;
            review.close();
            invalidate();
            refresh();
        }
    });
    if (savedChoice) {
        const selectSaved = () => {
            const option = savedChoice.selectedOptions[0];
            expectedPlayer = option?.dataset.player || '';
            name.value = option?.dataset.username || '';
            invalidate(); refresh();
            if (expectedPlayer) lookup();
        };
        savedChoice.addEventListener('change', selectSaved);
        if (savedChoice.value) selectSaved();
    }
    refresh();
})();
