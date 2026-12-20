@extends('layouts.storefront')

@section('title', $game['name'] . ' — HRZPLAY')
@section('description', $game['description'])

@section('content')

<header class="navbar">
    <div class="container navbar-inner">
        <a href="{{ route('home') }}" class="brand">HRZ<span>PLAY</span></a>

        <nav class="nav-links">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('games.index') }}" class="active">Game Top Up</a>
            <a href="{{ route('home') }}#kategori">Produk Digital</a>
            <a href="{{ route('home') }}#cara-topup">Cara Top Up</a>
        </nav>

        <div class="nav-actions">
            <a href="#masuk" class="nav-login">Masuk</a>
            <a href="{{ route('games.index') }}" class="btn-outline">Katalog Game</a>
        </div>
    </div>
</header>

<main class="product-page">

    <div class="container product-breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span>/</span>
        <a href="{{ route('games.index') }}">Game Top Up</a>
        <span>/</span>
        <strong>{{ $game['name'] }}</strong>
    </div>

    @if (!empty($game['demo_enabled']) && count($game['packages']) > 0)

        <section class="container product-heading">
            <div class="product-heading-cover game-{{ $game['tone'] }}">
                <span>{{ $game['initial'] }}</span>
            </div>

            <div class="product-heading-info">
                <span class="eyebrow">GAME TOP UP</span>
                <h1>{{ $game['name'] }}</h1>
                <p>{{ $game['description'] }}</p>

                <div class="product-meta">
                    <span>{{ $game['category'] }}</span>
                    <span>{{ $game['type'] }}</span>
                    <span>Diamond</span>
                </div>
            </div>
        </section>

        <section class="container product-workspace">

            <div class="product-main">

                <section class="product-panel">
                    <div class="panel-heading">
                        <div class="panel-number">01</div>
                        <div>
                            <h2>Informasi akun</h2>
                            <p>Masukkan informasi akun game kamu dengan benar.</p>
                        </div>
                    </div>

                    <div class="account-fields">
                        @foreach ($game['fields'] as $field)
                            <div class="form-field">
                                <label for="{{ $field['name'] }}">
                                    {{ $field['label'] }}
                                </label>

                                <input
                                    type="text"
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    placeholder="{{ $field['placeholder'] }}"
                                    autocomplete="off"
                                >
                            </div>
                        @endforeach
                    </div>

                    <p class="field-helper">
                        <span>i</span>
                        Pastikan informasi akun sudah sesuai sebelum melanjutkan.
                    </p>
                </section>

                <section class="product-panel">
                    <div class="panel-heading">
                        <div class="panel-number">02</div>
                        <div>
                            <h2>Pilih nominal</h2>
                            <p>Pilih jumlah Diamond yang ingin kamu beli.</p>
                        </div>
                    </div>

                    <div class="package-grid">
                        @foreach ($game['packages'] as $package)
                            <button
                                type="button"
                                class="package-option"
                                data-id="{{ $package['id'] }}"
                                data-name="{{ $package['name'] }}"
                                data-price="{{ $package['price'] }}"
                            >
                                <span class="package-icon">D</span>

                                <span class="package-detail">
                                    <strong>{{ $package['name'] }}</strong>
                                    <small>{{ $package['detail'] }}</small>
                                </span>

                                <span class="package-price">
                                    Rp {{ number_format($package['price'], 0, ',', '.') }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <p class="demo-disclaimer">
                        Harga dan nominal di atas merupakan data simulasi,
                        bukan penawaran transaksi resmi.
                    </p>
                </section>

            </div>

            <aside class="product-summary">
                <div class="summary-top">
                    <span class="eyebrow">ORDER SUMMARY</span>
                    <h2>Ringkasan pesanan</h2>
                </div>

                <div class="summary-game">
                    <div class="summary-game-icon game-{{ $game['tone'] }}">
                        {{ $game['initial'] }}
                    </div>

                    <div>
                        <strong>{{ $game['name'] }}</strong>
                        <span>Top Up Diamond</span>
                    </div>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-row">
                    <span>Produk</span>
                    <strong id="summaryPackage">Belum dipilih</strong>
                </div>

                <div class="summary-row">
                    <span>User ID</span>
                    <strong id="summaryUser">-</strong>
                </div>

                <div class="summary-row">
                    <span>Zone ID</span>
                    <strong id="summaryZone">-</strong>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span>Total pembayaran</span>
                    <strong id="summaryPrice">Rp 0</strong>
                </div>

                <button
                    type="button"
                    class="checkout-button"
                    id="demoCheckout"
                    disabled
                >
                    Pilih nominal terlebih dahulu
                    <span>→</span>
                </button>

                <p class="summary-footnote">
                    Simulasi tampilan. Pembayaran belum tersedia.
                </p>

                <a href="{{ route('games.index') }}" class="summary-back">
                    ← Kembali ke katalog
                </a>
            </aside>

        </section>

    @else

        <section class="container unavailable-product">
            <div class="unavailable-mark">{{ $game['initial'] }}</div>

            <span class="eyebrow">PRODUCT INFORMATION</span>

            <h1>{{ $game['name'] }}</h1>

            <p>{{ $game['description'] }}</p>

            <div class="unavailable-notice">
                <strong>Layanan belum tersedia</strong>
                <span>Produk ini masih dalam tahap persiapan.</span>
            </div>

            <a href="{{ route('games.index') }}" class="btn-primary">
                Kembali ke katalog
            </a>
        </section>

    @endif

</main>

<footer class="footer">
    <div class="container footer-main">
        <div class="footer-brand">
            <a href="{{ route('home') }}" class="brand">HRZ<span>PLAY</span></a>
            <p>Power Up Your Play.</p>
        </div>

        <div class="footer-links">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('games.index') }}">Game Top Up</a>
            <a href="{{ route('home') }}#faq">FAQ</a>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>© {{ date('Y') }} HRZPLAY. All rights reserved.</p>
        <span>GAMING & DIGITAL STORE</span>
    </div>
</footer>

@endsection

@if (!empty($game['demo_enabled']) && count($game['packages']) > 0)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const packages = document.querySelectorAll('.package-option');
    const checkout = document.getElementById('demoCheckout');

    const userInput = document.getElementById('user_id');
    const zoneInput = document.getElementById('zone_id');

    const summaryPackage = document.getElementById('summaryPackage');
    const summaryUser = document.getElementById('summaryUser');
    const summaryZone = document.getElementById('summaryZone');
    const summaryPrice = document.getElementById('summaryPrice');

    let selectedPackage = null;

    const formatPrice = (price) =>
        'Rp ' + Number(price).toLocaleString('id-ID');

    function updateSummary() {
        summaryUser.textContent = userInput.value.trim() || '-';
        summaryZone.textContent = zoneInput.value.trim() || '-';

        const valid = selectedPackage &&
            userInput.value.trim() !== '' &&
            zoneInput.value.trim() !== '';

        checkout.disabled = !valid;

        checkout.innerHTML = valid
            ? 'Lanjutkan simulasi <span>→</span>'
            : 'Lengkapi data dan pilih nominal';
    }

    packages.forEach(function (item) {
        item.addEventListener('click', function () {
            packages.forEach(p => p.classList.remove('selected'));

            item.classList.add('selected');

            selectedPackage = {
                name: item.dataset.name,
                price: Number(item.dataset.price)
            };

            summaryPackage.textContent = selectedPackage.name;
            summaryPrice.textContent = formatPrice(selectedPackage.price);

            updateSummary();
        });
    });

    userInput.addEventListener('input', updateSummary);
    zoneInput.addEventListener('input', updateSummary);

    checkout.addEventListener('click', function () {
        if (!selectedPackage) return;

        alert(
            'Ini masih simulasi HRZPLAY.\\n\\n' +
            'Game: {{ $game['name'] }}\\n' +
            'Produk: ' + selectedPackage.name + '\\n' +
            'User ID: ' + userInput.value + '\\n' +
            'Zone ID: ' + zoneInput.value + '\\n' +
            'Total: ' + formatPrice(selectedPackage.price) +
            '\\n\\nCheckout belum terhubung ke sistem pembayaran.'
        );
    });
});
</script>
@endif