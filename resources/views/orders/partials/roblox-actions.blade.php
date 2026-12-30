{{-- The existing payment.js reads these IDs, URLs, channel codes and CSRF field. --}}
@if ($bill->pay || $bill->sync)
    <div id="rbx">
        <div class="rbInvoice" data-channels="{{ $bill->channels }}"
             data-pay="{{ route('hrz.rbx.pay', $bill->code, false) }}"
             data-sync="{{ route('hrz.rbx.sync', $bill->code, false) }}">
            @csrf
            @if ($bill->pay)
                @if ($bill->channels !== '')
                    <p class="hi-choice"><span data-hi-en="Snap preference">Pilihan awal di Snap</span> · {{ $bill->choice }}</p>
                    <label class="hi-all">
                        <input id="rbAll" type="checkbox">
                        <span data-hi-en="Show all payment methods">Tampilkan semua metode pembayaran</span>
                    </label>
                @endif
                <button type="button" id="rbPay" class="hi-primary" data-hi-en="{{ $bill->sandbox ? 'Pay in Sandbox' : 'Pay now' }}">{{ $bill->sandbox ? 'Bayar di Sandbox' : 'Bayar sekarang' }}</button>
            @endif
            <p id="rbResult" role="status" aria-live="polite" hidden></p>
            @if ($bill->sync)
                <button type="button" id="rbSync" class="hi-secondary" data-hi-en="Check payment status">Cek status pembayaran</button>
            @endif
            <noscript><p class="hi-notice">Aktifkan JavaScript untuk menggunakan pembayaran Roblox dan memeriksa status terbaru.</p></noscript>
        </div>
    </div>
@endif
