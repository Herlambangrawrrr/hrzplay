@extends('layouts.storefront')

@section('title', 'HRZPLAY — Power Up Your Play')
@section('description', 'Temukan kebutuhan gaming dan produk digital bersama HRZPLAY.')

@section('content')

<header class="navbar">
    <div class="container navbar-inner">
        <a href="/" class="brand">HRZ<span>PLAY</span></a>

        <nav class="nav-links" id="navLinks">
            <a href="#beranda">Beranda</a>
            <a href="{{ route('games.index') }}">Game Top Up</a>
            <a href="#kategori">Produk Digital</a>
            <a href="#cara-topup">Cara Top Up</a>
        </nav>

        <div class="nav-actions">
            <a href="#masuk" class="nav-login">Masuk</a>
            <a href="{{ route('games.index') }}" class="btn-outline">Mulai Top Up</a>
        </div>

        <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<main>
    {{-- HERO --}}
    <section class="hero" id="beranda">
        <div class="container hero-layout">
            <div class="hero-content">
                <span class="eyebrow">GAMING & DIGITAL STORE</span>

                <h1>
                    POWER UP<br>
                    YOUR <span>PLAY.</span>
                </h1>

                <p>
                    Satu tempat untuk kebutuhan gaming dan produk digital.
                    Temukan produk favoritmu dan nikmati pengalaman belanja
                    yang lebih praktis bersama HRZPLAY.
                </p>

                <div class="hero-actions">
                    <a href="{{ route('games.index') }}" class="btn-primary">
                        Jelajahi Game <span>↗</span>
                    </a>
                    <a href="#cara-topup" class="btn-secondary">
                        Cara Top Up
                    </a>
                </div>

                <div class="hero-note">
                    <span class="hero-note-line"></span>
                    <span>YOUR DIGITAL GAMING DESTINATION</span>
                </div>
            </div>

            <div class="hero-visual" aria-label="Ilustrasi gaming HRZPLAY">
                <div class="visual-orbit orbit-one"></div>
                <div class="visual-orbit orbit-two"></div>
                <div class="visual-glow"></div>

                <div class="visual-panel">
                    <span class="visual-label">HRZPLAY / DIGITAL STORE</span>
                    <div class="visual-symbol">H<span>RZ</span></div>
                    <div class="visual-bottom">
                        <span>POWER UP YOUR PLAY.</span>
                        <span>EST. 2026</span>
                    </div>
                </div>

                <span class="visual-coordinate">01 — 06 / PLAY DIFFERENT</span>
            </div>
        </div>
    </section>

    {{-- SEARCH --}}
    <section class="search-section">
        <div class="container search-inner">
            <div>
                <span class="eyebrow">FIND YOUR GAME</span>
                <h2>Cari produk favoritmu.</h2>
            </div>

            <form class="search-box" action="#game" method="GET">
                <span class="search-icon">⌕</span>
                <input
                    type="search"
                    id="gameSearch"
                    placeholder="Cari nama game..."
                    aria-label="Cari nama game"
                >
                <button type="submit">Cari Produk</button>
            </form>
        </div>
    </section>

    {{-- POPULAR GAMES --}}
    <section class="section games-section" id="game">
        <div class="container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">POPULAR GAMES</span>
                    <h2>Game populer.</h2>
                    <p>Temukan game favorit dan kebutuhan top up kamu.</p>
                </div>

                <a href="#kategori" class="text-link">Lihat kategori <span>↗</span></a>
            </div>

            <div class="game-grid" id="gameGrid">
                @php
                    $games = [
                        ['name' => 'Mobile Legends', 'type' => 'MOBA · MOBILE', 'initial' => 'ML', 'tone' => 'blue'],
                        ['name' => 'Free Fire', 'type' => 'BATTLE ROYALE', 'initial' => 'FF', 'tone' => 'orange'],
                        ['name' => 'PUBG Mobile', 'type' => 'BATTLE ROYALE', 'initial' => 'PUBG', 'tone' => 'gold'],
                        ['name' => 'Genshin Impact', 'type' => 'OPEN WORLD RPG', 'initial' => 'GI', 'tone' => 'violet'],
                        ['name' => 'Honor of Kings', 'type' => 'MOBA · MOBILE', 'initial' => 'HOK', 'tone' => 'red'],
                        ['name' => 'Valorant', 'type' => 'TACTICAL FPS', 'initial' => 'V', 'tone' => 'pink'],
                        ['name' => 'Roblox', 'type' => 'ONLINE PLATFORM', 'initial' => 'R', 'tone' => 'light'],
                        ['name' => 'Call of Duty Mobile', 'type' => 'FPS · MOBILE', 'initial' => 'COD', 'tone' => 'green'],
                    ];
                @endphp

                @foreach ($games as $game)
                    <article class="game-card" data-game="{{ strtolower($game['name']) }}">
                        <div class="game-art game-{{ $game['tone'] }}">
                            <span class="game-art-mark">{{ $game['initial'] }}</span>
                            <span class="game-art-caption">HRZPLAY SELECTION</span>
                        </div>

                        <div class="game-info">
                            <div>
                                <span class="game-type">{{ $game['type'] }}</span>
                                <h3>{{ $game['name'] }}</h3>
                            </div>
                            <span class="game-arrow">↗</span>
                        </div>

                        <span class="game-status">Segera Hadir</span>
                    </article>
                @endforeach
            </div>

            <p class="empty-search" id="emptySearch" hidden>
                Produk tidak ditemukan. Coba kata kunci lain.
            </p>
        </div>
    </section>

    {{-- CATEGORIES --}}
    <section class="section categories-section" id="kategori">
        <div class="container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">EXPLORE PRODUCTS</span>
                    <h2>Jelajahi kategori.</h2>
                    <p>Berbagai pilihan produk digital dalam satu tempat.</p>
                </div>
            </div>

            <div class="category-grid">
                <article class="category-card category-game">
                    <span class="category-number">01 / GAMING</span>
                    <div>
                        <h3>Mobile Games</h3>
                        <p>Kebutuhan game untuk perangkat mobile.</p>
                    </div>
                    <span class="category-arrow">↗</span>
                </article>

                <article class="category-card category-pc">
                    <span class="category-number">02 / GAMING</span>
                    <div>
                        <h3>PC Games</h3>
                        <p>Produk digital untuk pengalaman gaming PC.</p>
                    </div>
                    <span class="category-arrow">↗</span>
                </article>

                <article class="category-card category-console">
                    <span class="category-number">03 / GAMING</span>
                    <div>
                        <h3>Console Games</h3>
                        <p>Jelajahi kebutuhan gaming console.</p>
                    </div>
                    <span class="category-arrow">↗</span>
                </article>

                <article class="category-card category-voucher">
                    <span class="category-number">04 / DIGITAL</span>
                    <div>
                        <h3>Digital Goods</h3>
                        <p>Voucher dan berbagai produk digital.</p>
                    </div>
                    <span class="category-arrow">↗</span>
                </article>
            </div>
        </div>
    </section>

    {{-- HOW IT WORKS --}}
    <section class="section steps-section" id="cara-topup">
        <div class="container">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">SIMPLE PROCESS</span>
                    <h2>Mulai dalam tiga langkah.</h2>
                    <p>Alur transaksi yang dirancang sederhana dan mudah dipahami.</p>
                </div>
            </div>

            <div class="steps-grid">
                <article class="step-card">
                    <span class="step-number">01</span>
                    <div class="step-icon">⌕</div>
                    <h3>Pilih produk</h3>
                    <p>Pilih game atau produk digital yang ingin kamu beli.</p>
                </article>

                <article class="step-card">
                    <span class="step-number">02</span>
                    <div class="step-icon">⌗</div>
                    <h3>Isi informasi</h3>
                    <p>Masukkan informasi akun atau data yang diperlukan.</p>
                </article>

                <article class="step-card">
                    <span class="step-number">03</span>
                    <div class="step-icon">✓</div>
                    <h3>Selesaikan pesanan</h3>
                    <p>Periksa detail pesanan dan ikuti instruksi pembayaran.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ABOUT --}}
    <section class="about-section" id="tentang">
        <div class="container about-layout">
            <div class="about-mark">HRZ<span>PLAY</span></div>

            <div class="about-content">
                <span class="eyebrow">ABOUT HRZPLAY</span>
                <h2>More than a store.<br><span>A place to play.</span></h2>
                <p>
                    HRZPLAY hadir sebagai platform Gaming & Digital Store
                    yang mengutamakan pengalaman berbelanja sederhana,
                    nyaman, dan profesional.
                </p>
                <a href="{{ route('games.index') }}" class="text-link">
                    Jelajahi produk <span>↗</span>
                </a>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="section faq-section" id="faq">
        <div class="container faq-layout">
            <div>
                <span class="eyebrow">NEED HELP?</span>
                <h2>Pertanyaan<br>yang sering diajukan.</h2>
                <p>Informasi dasar seputar penggunaan HRZPLAY.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item">
                    <summary>Apa itu HRZPLAY?<span>+</span></summary>
                    <p>HRZPLAY adalah platform Gaming & Digital Store untuk kebutuhan produk digital dan gaming.</p>
                </details>

                <details class="faq-item">
                    <summary>Bagaimana cara melakukan top up?<span>+</span></summary>
                    <p>Pilih produk yang tersedia, lengkapi informasi yang diperlukan, kemudian ikuti tahapan pemesanan.</p>
                </details>

                <details class="faq-item">
                    <summary>Apakah harus membuat akun?<span>+</span></summary>
                    <p>Fitur pemesanan akan dirancang agar dapat mendukung transaksi tanpa akun maupun melalui akun pengguna.</p>
                </details>

                <details class="faq-item">
                    <summary>Bagaimana cara mengecek pesanan?<span>+</span></summary>
                    <p>Fitur pengecekan pesanan akan tersedia ketika sistem transaksi HRZPLAY telah diimplementasikan.</p>
                </details>
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container footer-main">
        <div class="footer-brand">
            <a href="/" class="brand">HRZ<span>PLAY</span></a>
            <p>Power Up Your Play.</p>
        </div>

        <div class="footer-links">
            <a href="#beranda">Beranda</a>
            <a href="{{ route('games.index') }}">Game Top Up</a>
            <a href="#kategori">Produk Digital</a>
            <a href="#faq">FAQ</a>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>© {{ date('Y') }} HRZPLAY. All rights reserved.</p>
        <span>GAMING & DIGITAL STORE</span>
    </div>
</footer>

@endsection
