(() => {
    'use strict';
    const invoice = document.querySelector('#rbx .rbInvoice');
    const pay = document.getElementById('rbPay');
    const check = document.getElementById('rbSync');
    const result = document.getElementById('rbResult');
    const show = msg => { result.hidden = false; result.textContent = msg; };
    const busy = flag => [pay, check].forEach(b => { if (b) b.disabled = flag; });
    const request = async key => {
        const r = await fetch(invoice.dataset[key], {
            method:'POST', credentials:'same-origin',
            headers:{'Accept':'application/json','X-CSRF-TOKEN':invoice.querySelector('[name="_token"]').value}
        });
        if (!r.ok) throw new Error(String(r.status));
        return r.json();
    };
    const sync = async () => {
        busy(true);
        show('Mengecek status di Midtrans…');
        try {
            await request('sync');
            location.replace(location.pathname);
        } catch (e) {
            busy(false);
            show(e.message === '419' ? 'Muat ulang halaman ini untuk melanjutkan.' :
                'Status belum tersedia. Jika sudah membayar, tunggu sebentar lalu cek kembali.');
        }
    };
    if (check) check.onclick = sync;
    if (pay) pay.onclick = async () => {
        busy(true);
        show('Menyiapkan pembayaran…');
        try {
            if (!window.snap) throw new Error('snap');
            const {token} = await request('pay');
            const channels = (invoice.dataset.channels || '').split(',').filter(Boolean);
            window.snap.pay(token, {
                ...(channels.length && !document.getElementById('rbAll')?.checked ? {enabledPayments:channels} : {}),
                onSuccess:sync, onPending:sync, onError:sync,
                onClose:() => { busy(false); show('Jendela ditutup. Jika sudah membayar, cek status pembayaran.'); }
            });
        } catch (e) {
            busy(false);
            show(e.message === '409' ? 'Status pesanan berubah. Muat ulang halaman.' :
                'Pembayaran belum dapat dibuka. Periksa koneksi dan coba lagi.');
        }
    };
    if (check && new URLSearchParams(location.search).has('order_id')) {
        history.replaceState(null, '', location.pathname);
        sync();
    }
})();
