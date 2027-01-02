(() => {
    'use strict';
    const root = document.getElementById('hrzRx');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = 'yes';
    const el = id => root.querySelector('#rx' + id);
    const info = el('About');
    const form = el('Form');
    let posting = false, proofUntil = 0;

    const aside = root.querySelector('.rx-aside');
    const product = root.querySelector('.rx-product');
    const summary = info.querySelector('summary');
    const fitPanel = () => {
        aside.classList.toggle('rx-fits', !info.open &&
            product.getBoundingClientRect().height <= window.innerHeight - 128);
    };
    if ('ResizeObserver' in window) new ResizeObserver(fitPanel).observe(product);
    window.addEventListener('resize', fitPanel, {passive:true});
    info.addEventListener('toggle', fitPanel);
    fitPanel();
    root.querySelectorAll('[data-info]').forEach(btn => btn.addEventListener('click', () => {
        info.open = true;
        fitPanel();
        const target = el(btn.dataset.info.slice(2));
        target.focus({preventScroll:true});
        target.scrollIntoView({block:'start'});
    }));
    info.querySelector('[data-collapse-info]').addEventListener('click', () => {
        info.open = false;
        fitPanel();
        summary.focus({preventScroll:true});
        summary.scrollIntoView({block:'start', behavior:'instant'});
    });
    root.querySelectorAll('[data-close]').forEach(btn => btn.addEventListener('click', () => {
        if (!posting) btn.closest('dialog').close();
    }));
    if (!form) return;

    const t = JSON.parse(root.dataset.copy);
    const cfg = JSON.parse(form.dataset.settings);
    const name = el('Name'), qty = el('Qty'), mail = el('Mail'), phone = el('Phone');
    const code = el('Code'), review = el('Review'), dock = el('Dock');
    const confirmAccount = el('Account');
    const guide = el('Guide'), guideOpen = el('GuideOpen');
    guideOpen.addEventListener('click', () => {
        if (guide.open || review.open || confirmAccount.open || posting) return;
        guide.showModal();
        guide.querySelector('.rx-body').scrollTop = 0;
        showDock();
    });
    guide.addEventListener('close', () => {
        showDock();
        if (pendingAccount) showPendingAccount();
        else guideOpen.focus({preventScroll:true});
    });
    let pendingAccount = null;
    let lookupController = null;
    const picker = form.querySelector('[data-hrz-saved]');
    const savedChoice = picker?.querySelector('select');
    let expectedPlayer = '';
    const notifySaved = proof => picker?.dispatchEvent(new CustomEvent('hrz:verified', {detail:{proof}}));
    el('AccountClose').addEventListener('click', () => el('Edit').click());
    const fmt = new Intl.NumberFormat('id-ID', {maximumFractionDigits:0});
    const qtyFmt = new Intl.NumberFormat(root.lang === 'en' ? 'en-US' : 'id-ID', {maximumFractionDigits:0});
    const number = n => qtyFmt.format(n);
    const rp = n => 'Rp' + fmt.format(n);
    const write = (key, value) => {
        root.querySelectorAll('[data-sum="' + key + '"]').forEach(node => node.textContent = value);
    };
    function message(node, value, kind = '') {
        node.hidden = !value;
        node.dataset.state = kind;
        node.textContent = value;
    }

    class CheckoutMessage extends Error {}
    const userMessage = (error, fallback) => error instanceof CheckoutMessage ? error.message : fallback;

    // Harga biasa dihitung sinkron setiap ketikan. Kode opsional dan order diperiksa Laravel.
    async function post(url, payload, controller = new AbortController()) {
        const timeout = setTimeout(() => controller.abort(), 20000);
        const order = url === form.action;
        const lookup = url === form.dataset.profile;
        const fallback = order ? t.network : t.not_sent;
        let response, data;
        try {
            response = await fetch(url, {
                method:'POST', credentials:'same-origin', mode:'same-origin', redirect:'error', signal:controller.signal,
                headers:{
                    'Content-Type':'application/json', 'Accept':'application/json',
                    'X-CSRF-TOKEN':form.elements.namedItem('_token').value
                },
                body:JSON.stringify(payload)
            });
            data = await response.json().catch(() => null);
        } catch {
            throw new CheckoutMessage(fallback);
        } finally {
            clearTimeout(timeout);
        }
        if (!response.ok || !data) {
            let msg = fallback;
            if (response.status === 429) msg = t.throttled.replace(':seconds', response.headers.get('Retry-After') || '60');
            else if ([401,419].includes(response.status)) msg = t.expired;
            else if (lookup) msg = t.lookup_fail;
            else if (response.status === 409) msg = order ? t.order_conflict : t.code_error;
            else if (response.status === 422) msg = order ? t.invalid_details : t.code_error;
            throw Object.assign(new CheckoutMessage(msg), {status:response.status});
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
    const discountLabel = el('Discount')?.querySelector('span');
    const discountInitial = discountLabel?.textContent;
    const emptyName = t.unchecked;
    const baseText = cfg.rate < cfg.normal ? t.price : t.unit;
    const allowedHint = cfg.allowed ? t.allowed :
        t.range.replace(':min', number(cfg.min)).replace(':max', number(cfg.max));
    let showMinimum = false;
    let nearSummary = false, dockWanted = false, pastPrice = false;
    function showDock() { dock.hidden = !dockWanted || !pastPrice || nearSummary || review.open || confirmAccount.open || guide.open; }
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

    function resetAvatar() {
        const avatar = el('Avatar');
        avatar.onload = null;
        avatar.onerror = null;
        avatar.hidden = true;
        avatar.removeAttribute('src');
        el('AvatarFallback').hidden = false;
    }

    function showPendingAccount() {
        if (
            !pendingAccount ||
            review.open ||
            guide.open ||
            confirmAccount.open
        ) return;

        const user = pendingAccount;
        const avatar = el('Avatar');
        const fallback = el('AvatarFallback');

        resetAvatar();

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

    confirmAccount.addEventListener('cancel', e => {
        e.preventDefault();
        el('Edit').click();
    });
    el('Edit').onclick = () => {
        expectedPlayer = '';
        if (savedChoice) { savedChoice.value = ''; picker.dispatchEvent(new Event('hrz:manual')); }
        invalidate();
        refresh();
        name.focus();
        name.select();
    };
    el('Accept').onclick = () => {
        const user = pendingAccount;
        if (!user || Date.now() >= proofUntil || user.name.toLowerCase() !== name.value.trim().toLowerCase()) {
            el('Edit').click();
            return;
        }
        account = user;
        notifySaved(account.proof);
        pendingAccount = null;
        confirmAccount.close();
        message(el('Profile'),t.confirmed_account + ': ' + (account.display || account.name) + ' (@' + account.name + ')','success');
        refresh();
        qty.focus();
        qty.select();
    };
    review.addEventListener('close',() => { frozen = null; showDock(); });
    review.addEventListener('cancel',event => { if (posting) event.preventDefault(); });
    el('Jump').onclick = () => {
        el('Summary').focus({preventScroll:true});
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
        const canOrder = Date.now() < proofUntil && !!account && account.name.toLowerCase() === name.value.trim().toLowerCase() && valid && emailOk && phoneNumber !== false && selected && !checking && !applying && !posting;
        const hint = raw && !valid && (showMinimum || n === 0 || n >= cfg.min) ?
            (!/^[0-9]+$/.test(raw) ? t.integer : allowedHint) : '';
        message(el('ErrorQty'), hint);
        qty.setAttribute('aria-invalid', String(!!hint));
        el('Less').disabled = n <= (choices?.[0] ?? cfg.min);
        el('More').disabled = n >= (choices?.at(-1) ?? cfg.max);
        el('Kind').textContent = discount ? t.with_code : baseText;
        el('Rate').textContent = rp(rate);
        el('Before').hidden = rate >= cfg.normal;
        el('Total').textContent = rp(total);
        write('qty',displayQty ? number(displayQty) + ' Robux' : t.empty);
        write('rate',rp(rate));
        write('regular',rp(regular));
        write('total',rp(total));
        write('source',discount ? t.code_discount:t.discount);
        write('discount','−' + rp(saved));
        root.querySelectorAll('.rx-savings').forEach(row => row.hidden = saved <= 0);
        el('PriceSaving').hidden = !valid || saved <= 0;
        el('PriceSaving').textContent = valid && saved > 0 ? t.saving + ' ' + rp(saved) : '';
        write('method',method);
        write('user',account ? account.display + ' (@' + account.name + ')' : emptyName);
        write('email',mail.value.trim());
        write('phone',phoneNumber || '');
        el('ReviewPhone').hidden = !phoneNumber;
        if (discountLabel && el('Discount').dataset.state !== 'error') {
            discountLabel.textContent = (discount ? t.active : discountInitial) +
                (saved && valid ? ' ' + t.saving + ' ' + rp(saved) + '.' : '');
        }
        if (code) el('Apply').disabled = applying || (!discount && !code.value.trim());
        el('Next').disabled = !canOrder;
        el('Next').textContent = canOrder ? t.review_cta + ' · ' + rp(total) : t.complete;
        const todo = [];
        if (!account || account.name.toLowerCase() !== name.value.trim().toLowerCase()) todo.push(t.name_todo);
        if (!valid) todo.push(t.num_todo);
        if (!emailOk) todo.push(t.mail_todo);
        if (phoneNumber === false) todo.push(t.phone_todo);
        el('Missing').textContent = todo.length ? t.please + ' ' + todo.join(', ') + '.' : t.verify;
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
        lookupController?.abort();
        lookupController = null;
        proofUntil = 0;
        pendingAccount = null;

        if (confirmAccount.open) {
            confirmAccount.close();
        }

        resetAvatar();
        el('DisplayName').textContent = '';
        el('Username').textContent = '';
        el('PlayerId').textContent = '';

        account = null;
        notifySaved('');
        checking = false;

        setLookupBusy(false);
        name.removeAttribute('aria-invalid');

        message(el('Profile'), '');
    }

    function setLookupBusy(busy) {
        el('Look').disabled = busy;
        el('Look').setAttribute('aria-busy', String(busy));
        el('LookLabel').textContent = busy ? t.checking_account : t.lookup_label;
    }

    async function lookup() {
        if (checking || posting || confirmAccount.open || review.open) return;
        invalidate();
        const token = currentLookup, username = name.value.trim();
        if (!expectedPlayer && !namePattern.test(username)) {
            name.setAttribute('aria-invalid','true');
            message(el('Profile'),t.name_error,'error');
            refresh();
            return;
        }
        checking = true;
        setLookupBusy(true);
        lookupController = new AbortController();
        message(el('Profile'),t.search);
        refresh();
        try {
            const user = await post(form.dataset.profile, expectedPlayer ? {saved_account: savedChoice.value} : {username}, lookupController);
            if (token !== currentLookup) return;
            if (typeof user.name !== 'string' || !namePattern.test(user.name) || typeof user.proof !== 'string' || !user.proof) throw new CheckoutMessage(t.could_not);
            if (expectedPlayer && String(user.id) !== expectedPlayer) throw new CheckoutMessage(t.identity);
            if (expectedPlayer) name.value = user.name;
            proofUntil = Date.now() + 595000;
            pendingAccount = user;
            message(el('Profile'),t.ready);
            showPendingAccount();
            expiry = setTimeout(() => {
                if (posting) return;
                if (review.open) review.close();
                invalidate();
                message(el('Profile'),t.again,'error');
                refresh();
            }, 595000);
        } catch (error) {
            if (token === currentLookup) message(el('Profile'),userMessage(error,t.lookup_fail),'error');
        } finally {
            if (token === currentLookup) {
                checking = false;
                lookupController = null;
                setLookupBusy(false);
                refresh();
            }
        }
    }
    name.addEventListener('input', event => {
        expectedPlayer = '';
        if (savedChoice) { savedChoice.value = ''; picker.dispatchEvent(new Event('hrz:manual')); }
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
        const badMail = mail.value && !mail.validity.valid && (document.activeElement !== mail || mail.getAttribute('aria-invalid') === 'true');
        const badPhone = phoneValue() === false && (document.activeElement !== phone || phone.getAttribute('aria-invalid') === 'true');
        mail.setAttribute('aria-invalid', String(!!badMail));
        phone.setAttribute('aria-invalid', String(badPhone));
        message(el('ContactError'), badMail ? t.mail : badPhone ? t.phone_error : '', 'error');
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
                el('Apply').textContent = t.apply;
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
            el('Apply').textContent = t.checking_code;
            refresh();
            try {
                const data = await post(form.dataset.quote,{robux:n,voucher});
                if (!data.voucher || !Number.isInteger(data.rate) || data.price !== data.rate*n) {
                    throw new CheckoutMessage(t.code_error);
                }
                discount = {code:voucher,rate:data.rate};
            } catch (error) {
                el('Discount').dataset.state = 'error';
                discountLabel.textContent = userMessage(error, t.code_error);
            } finally {
                applying = false;
                code.readOnly = !!discount;
                el('Apply').textContent = discount ? t.remove : t.apply;
                refresh();
            }
        };
    }
    form.onsubmit = e => {
        e.preventDefault();
        if (posting || review.open || guide.open || confirmAccount.open) return;
        el('Order').disabled = false;
        frozen = refresh();
        if (!frozen) return;
        message(el('Server'),'');
        review.showModal();
        review.querySelector('.rx-body').scrollTop = 0;
        showDock();
    };
    el('Order').onclick = async () => {
        if (!frozen || posting) return;
        if (JSON.stringify(frozen) !== JSON.stringify(refresh())) {
            review.close();
            return;
        }
        posting = true;
        review.setAttribute('aria-busy', 'true');
        el('ReviewTitle').focus({preventScroll:true});
        el('Order').disabled = true;
        el('Order').textContent = t.sending;
        el('Order').setAttribute('aria-busy','true');
        review.querySelectorAll('[data-close]').forEach(button => button.disabled = true);
        message(el('Server'),'');
        try {
            const result = await post(form.action, frozen);
            if (typeof result.url !== 'string' || !result.url || new URL(result.url,location.href).origin !== location.origin) {
                throw new CheckoutMessage(t.network);
            }
            location.assign(result.url);
        } catch(error) {
            posting = false;
            review.removeAttribute('aria-busy');
            const invalid = Date.now() >= proofUntil || [401,419].includes(error.status);
            el('Order').disabled = invalid;
            el('Order').textContent = t.create;
            el('Order').removeAttribute('aria-busy');
            review.querySelectorAll('[data-close]').forEach(button => button.disabled = false);
            message(el('Server'), userMessage(error, t.network));
            el('Server').focus();
            if (invalid) {
                invalidate();
                message(el('Profile'), t.again, 'error');
                refresh();
            }
        }
    };
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            posting = false;
            review.removeAttribute('aria-busy');
            el('Order').disabled = false;
            el('Order').textContent = t.create;
            el('Order').removeAttribute('aria-busy');
            review.querySelectorAll('[data-close]').forEach(button => button.disabled = false);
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
