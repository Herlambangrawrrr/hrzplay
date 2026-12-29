const one = (selector, scope = document) => scope.querySelector(selector);
const all = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
const number = new Intl.NumberFormat('id-ID');

function navigation() {
    const small = matchMedia('(max-width: 960px)');
    const rail = one('#rail');
    const page = one('#workspace');
    const toggle = one('#nav-toggle');
    const shade = one('[data-shade]');
    const profile = one('.profile');
    let compact = false;
    try { compact = localStorage.getItem('hrz.console.compact') === '1'; } catch {}

    function update(open = false) {
        const drawer = small.matches && open;
        document.body.classList.toggle('nav-open', drawer);
        document.body.classList.toggle('compact', compact && !small.matches);
        toggle.setAttribute('aria-expanded', String(small.matches ? drawer : !compact));
        toggle.setAttribute('aria-label', small.matches ? 'Buka navigasi' : compact ? 'Perluas navigasi' : 'Ringkas navigasi');
        page.inert = drawer;
        rail.inert = small.matches && !drawer;
        shade.hidden = !drawer;
        if (drawer) {
            profile.open = false;
            one('[data-close-nav]').focus();
        }
    }
    function close() {
        if (!shade.hidden) {
            update();
            toggle.focus({preventScroll:true});
        }
    }
    toggle.addEventListener('click', () => {
        if (small.matches) return update(true);
        compact = !compact;
        try { localStorage.setItem('hrz.console.compact', compact ? '1' : '0'); } catch {}
        update();
    });
    small.addEventListener('change', () => update());
    shade.addEventListener('click', close);
    rail.addEventListener('click', e => {
        if (e.target.closest('a,button')) close();
    }, true);
    document.addEventListener('click', e => {
        if (!profile.contains(e.target)) profile.open = false;
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !one('dialog[open]')) {
            close();
            if (profile.open) {
                profile.open = false;
                one('summary',profile).focus();
            }
        }
        if (e.key === 'Tab' && !shade.hidden) {
            const focusable = all('button,a', rail);
            const first = focusable[0], last = focusable[focusable.length - 1];
            if (document.activeElement === (e.shiftKey ? first : last)) {
                e.preventDefault();
                (e.shiftKey ? last : first).focus();
            }
        }
    });
    profile.addEventListener('focusout', e => {
        if (!profile.contains(e.relatedTarget)) profile.open = false;
    });
    function setSection() {
        if (one('[data-key-manager]')) return;
        const links = all('nav a', rail).filter(link => link.pathname === location.pathname && link.hash);
        const active = links.find(link => link.hash === location.hash) || links[0];
        links.forEach(link => link.removeAttribute('aria-current'));
        if (!active) return;
        active.setAttribute('aria-current', 'location');
        one('#current-section').textContent = active.textContent.trim();
    }
    window.addEventListener('hashchange', setSection);
    update();
    setSection();
}

function activity() {
    const chart = one('#activity');
    const days = all('.day', chart);
    if (!days.length) return;
    const values = days.map(btn => Number(btn.dataset.value));
    const lines = one('.lines',chart);
    const modes = all('[data-mode]',chart);
    const note = one('#chart-note');
    days.forEach(day => {
        const caption = one('.day-label', day);
        const [date, ...month] = caption.textContent.trim().split(/\s+/);
        if (!month.length) return;
        const suffix = document.createElement('span');
        suffix.className = 'month';
        const localMonth = {May: 'Mei', Aug: 'Agu', Oct: 'Okt', Dec: 'Des'};
        suffix.textContent = ' ' + (localMonth[month[0]] || month.join(' '));
        caption.textContent = date;
        caption.append(suffix);
    });
    const label = value => value < 10000 ? number.format(value) :
        Intl.NumberFormat('id-ID', {notation:'compact', maximumFractionDigits:2}).format(value);
    function select(chosen) {
        days.forEach(button => {
            button.classList.toggle('selected', button === chosen);
            button.setAttribute('aria-pressed', String(button === chosen));
        });
        note.textContent = chosen?.getAttribute('aria-label') || '';
    }
    function draw(mode) {
        let total = 0;
        const points = mode === 'sum' ? values.map(n => total += n) : values;
        const max = Math.max(...points, 1);
        const intervals = Math.min(4, max);
        const unit = 10 ** Math.floor(Math.log10(max / intervals));
        const step = Math.ceil(max / intervals / unit) * unit;
        const ceiling = step * intervals;
        lines.textContent = '';
        const marks = [];
        for (let i = intervals; i >= 0; i--) {
            const line = document.createElement('span');
            const tick = document.createElement('b');
            tick.textContent = label(i * step);
            marks.push(tick.textContent.length);
            line.append(tick);
            lines.append(line);
        }
        one('.plot',chart).style.setProperty('--axis', Math.max(22, Math.max(...marks) * 7 + 9) + 'px');
        modes.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.mode === mode)));
        days.forEach((day, i) => {
            const count = number.format(points[i]);
            const date = one('.day-label',day).textContent;
            day.style.setProperty('--height', points[i] ? 'max(2px, '+100 * points[i] / ceiling+'%)' : '0%');
            day.setAttribute('aria-label', date + ', ' + count + ' request' + (mode === 'sum' ? ' kumulatif' : ''));
            one('.day-value',day).textContent = count;
        });
        select(null);
        note.textContent = mode === 'sum' ? 'Akumulasi sejak hari pertama grafik' : 'Jumlah request per hari';
    }
    one('.switch', chart).hidden = false;
    modes.forEach(btn => btn.addEventListener('click', () => draw(btn.dataset.mode)));
    days.forEach(btn => {
        btn.addEventListener('click', () => select(btn.classList.contains('selected') ? null : btn));
        btn.addEventListener('pointerenter', e => {
            if (e.pointerType === 'mouse') select(null);
        });
    });
    draw('daily');
    chart.classList.add('ready');
}

function openPanel(id) {
    const target = document.getElementById(id);
    if (!target) return;
    one('dialog[open]')?.close();
    target.showModal();
    target.scrollTop = 0;
}
function panels() {
    all('[data-open]').forEach(button => button.addEventListener('click', () => openPanel(button.dataset.open)));
    all('[data-dismiss]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
    all('dialog').forEach(dialog => dialog.addEventListener('click', event => {
        if (event.target !== dialog || dialog.id === 'km-secret') return;
        const box = dialog.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right ||
            event.clientY < box.top || event.clientY > box.bottom) dialog.close();
    }));

    const toast = one('#toast');
    let timer;
    all('[data-copy],[data-copy-log]').forEach(button => button.addEventListener('click', async () => {
        const text = button.dataset.copy ? document.getElementById(button.dataset.copy).textContent :
            button.closest('tr').dataset.id;
        try {
            await navigator.clipboard.writeText(text);
            clearTimeout(timer);
            (one('dialog[open]') || document.body).append(toast);
            toast.textContent = 'Berhasil disalin';
            timer = setTimeout(() => { toast.textContent = ''; }, 1800);
        } catch {
            window.prompt('Salin teks berikut secara manual', text);
        }
    }));
}

function logs() {
    const rows = all('[data-log]');
    if (!rows.length) return;
    const query = one('.search input');
    const status = one('.filter select');
    const data = row => ({
        time: row.dataset.time,
        resource: one('.resource code',row).textContent.trim(),
        status: row.dataset.status,
        latency: one('.ms',row).textContent.trim(),
        error: row.dataset.error || '—',
        id: row.dataset.id,
    });
    rows.forEach(row => {
        one('[data-detail]',row).addEventListener('click', () => {
            const entry = data(row);
            all('[data-field]').forEach(field => field.textContent = entry[field.dataset.field]);
            openPanel('detail');
        });
    });
    function filter() {
        let count = 0;
        const term = query.value.trim().toLowerCase();
        rows.forEach(row => {
            const entry = data(row);
            row.hidden = !entry.status.startsWith(status.value) ||
                !(entry.id + ' ' + entry.resource).toLowerCase().includes(term);
            if (!row.hidden) count++;
        });
        one('#result-count').textContent = count + ' dari ' + rows.length + ' request';
        one('#no-matches').hidden = count !== 0;
        one('[data-export]').disabled = count === 0;
    }
    query.addEventListener('input', filter);
    status.addEventListener('change', filter);
    one('[data-reset]').addEventListener('click', () => {
        query.value = status.value = '';
        filter();
        query.focus();
    });
    one('[data-export]').addEventListener('click', () => {
        const cells = [['Waktu WIB','Endpoint','Status','Latensi','Error','Request ID'],
            ...rows.filter(row => !row.hidden).map(row => Object.values(data(row)))];
        const quote = value => {
            const safe = /^[\s]*[=+@-]/.test(value) ? "'" + value : value;
            return '"' + safe.replace(/"/g, '""') + '"';
        };
        const csv = cells.map(items => items.map(quote).join(',')).join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff', csv], {type:'text/csv;charset=utf-8'}));
        link.download = 'hrzplay-log-request.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 3000);
    });
    filter();
}
if (one('.dc')) {
    navigation();
    panels();
    const panel = new URLSearchParams(location.search).get("panel");
    if (["docs", "sample"].includes(panel)) {
        openPanel(panel);
    }
    if (one('#activity')) activity();
    logs();
    keyManager();
}

function keyManager() {
    const root = one('[data-key-manager]');
    if (!root) return;
    const form = one('[data-km-form]'), create = one('#km-create'), secret = one('#km-secret'), revoke = one('#km-revoke');
    const status = one('[data-km-status]'), table = one('[data-km-table]'), rows = one('[data-km-rows]');
    const prev = one('[data-km-prev]'), next = one('[data-km-next]');
    let page = 1, last = 1, selected = null, loading = false, mutating = false;
    const date = value => value ? new Intl.DateTimeFormat('id-ID', {dateStyle:'medium', timeStyle:'short', timeZone:'Asia/Jakarta'}).format(new Date(value)) : '—';
    async function request(url, method = 'GET', body) {
        const response = await fetch(url, {method, credentials:'same-origin', cache:'no-store', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':one('meta[name="csrf-token"]').content}, ...(body ? {body:JSON.stringify(body)} : {})});
        const data = await response.json().catch(() => null);
        if (!response.ok || !data?.success) {
            const messages = {401:'Sesi berakhir. Login kembali.',419:'Sesi kedaluwarsa. Muat ulang halaman.',429:'Terlalu banyak request. Coba lagi sebentar.',404:'Data tidak tersedia.'};
            throw new Error(messages[response.status] || Object.values(data?.errors || {}).flat().join(' ') || data?.error?.message || 'Request gagal. Coba lagi.');
        }
        return data.data;
    }
    function cell(row, value) { const td = row.insertCell(); td.textContent = value; return td; }
    async function load(target = page) {
        if (loading) return;
        loading = true; prev.disabled = next.disabled = true; status.hidden = false; status.textContent = 'Memuat data...';
        try {
            const url = new URL(root.dataset.list, location.href); url.searchParams.set('page', target);
            const data = await request(url); page = data.current_page; last = data.last_page;
            rows.replaceChildren();
            for (const key of data.data) {
                const row = rows.insertRow(); const name = cell(row, key.name); const prefix = document.createElement('code'); prefix.textContent = key.key_prefix + '…'; name.append(prefix);
                cell(row, key.status).dataset.state = key.status; cell(row, key.rate_limit); cell(row, date(key.expires_at)); cell(row, date(key.last_used_at));
                const action = cell(row, '');
                if (key.status !== 'revoked') { const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'link'; btn.textContent = 'Revoke'; btn.addEventListener('click', () => { selected = key.id; one('[data-km-revoke-name]').textContent = key.name; one('[data-km-revoke-error]').textContent = ''; openPanel('km-revoke'); }); action.append(btn); }
                else action.textContent = '—';
            }
            table.hidden = !data.data.length; status.hidden = !!data.data.length; status.textContent = 'Belum ada API key.';
            one('[data-km-page]').textContent = `Halaman ${page} / ${last} · ${data.total} key`;
        } catch (error) { status.textContent = error.message; table.hidden = true; }
        finally { loading = false; prev.disabled = page <= 1; next.disabled = page >= last; }
    }
    function busy(dialog, value) { mutating = value; all('button,input,select',dialog).forEach(el => el.disabled = value); }
    for (const dialog of [create,revoke]) {
        dialog.addEventListener('cancel', e => { if (mutating) e.preventDefault(); });
        dialog.addEventListener('click', e => { if (mutating && e.target === dialog) e.stopImmediatePropagation(); }, true);
    }
    form.addEventListener('submit', async e => {
        e.preventDefault(); if (mutating) return;
        const payload = Object.fromEntries(new FormData(form)); const error = one('[data-km-error]'); error.textContent = ''; busy(create,true);
        try { const data = await request(root.dataset.create,'POST',payload); form.reset(); create.close(); one('[data-km-secret]').textContent = data.plain_text_key; one('[data-km-copy-status]').textContent = ''; openPanel('km-secret'); await load(1); }
        catch (err) { error.textContent = err.message; } finally { busy(create,false); }
    });
    one('[data-km-copy]').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(one('[data-km-secret]').textContent); one('[data-km-copy-status]').textContent = 'Secret disalin.'; }
        catch { one('[data-km-copy-status]').textContent = 'Clipboard tidak tersedia. Salin teks secara manual.'; }
    });
    secret.addEventListener('close', () => { one('[data-km-secret]').textContent = ''; one('[data-km-copy-status]').textContent = ''; });
    one('[data-km-confirm]').addEventListener('click', async () => {
        if (mutating || selected === null) return; busy(revoke,true);
        try { await request(root.dataset.revoke.replace(/\/0\/revoke$/, `/${selected}/revoke`),'PATCH'); revoke.close(); await load(); }
        catch (err) { one('[data-km-revoke-error]').textContent = err.message; } finally { busy(revoke,false); }
    });
    prev.addEventListener('click', () => load(page-1)); next.addEventListener('click', () => load(page+1)); one('[data-km-refresh]').addEventListener('click', () => load()); load();
}
