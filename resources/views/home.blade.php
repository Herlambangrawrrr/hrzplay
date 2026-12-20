@extends('layouts.storefront')

@section('title', 'HRZPLAY — Power Up Your Play')

@section('content')

<header class="navbar">
    <div class="container navbar-inner">
        <a href="/" class="brand">
            HRZ<span>PLAY</span>
        </a>

        <nav class="nav-links">
            <a href="#beranda">Beranda</a>
            <a href="#produk">Produk</a>
            <a href="#tentang">Tentang Kami</a>
        </nav>

        <a href="#produk" class="btn-outline">Mulai Top Up</a>
    </div>
</header>

<main>
    <section class="hero" id="beranda">
        <div class="container hero-content">
            <span class="eyebrow">
                GAMING & DIGITAL STORE
            </span>

            <h1>
                POWER UP<br>
                YOUR <span>PLAY.</span>
            </h1>

            <p>
                Temukan kebutuhan gaming dan produk digital
                dalam satu tempat bersama HRZPLAY.
            </p>

            <div class="hero-actions">
                <a href="#produk" class="btn-primary">
                    Jelajahi Produk
                </a>
                <a href="#tentang" class="btn-secondary">
                    Tentang HRZPLAY
                </a>
            </div>
        </div>
    </section>

    <section class="products" id="produk">
        <div class="container">
            <span class="eyebrow">OUR CATEGORIES</span>

            <h2>Jelajahi Kategori</h2>

            <p class="section-description">
                Pilih kategori produk digital yang kamu butuhkan.
            </p>

            <div class="category-grid">
                <article class="category-card">
                    <span class="category-number">01</span>
                    <h3>Game Top Up</h3>
                    <p>
                        Kebutuhan top up untuk berbagai game favorit.
                    </p>
                    <span class="coming-soon">Segera Hadir</span>
                </article>

                <article class="category-card">
                    <span class="category-number">02</span>
                    <h3>Digital Goods</h3>
                    <p>
                        Berbagai produk dan kebutuhan digital.
                    </p>
                    <span class="coming-soon">Segera Hadir</span>
                </article>
            </div>
        </div>
    </section>

    <section class="about" id="tentang">
        <div class="container about-content">
            <span class="eyebrow">ABOUT HRZPLAY</span>
            <h2>Your Digital Gaming Destination.</h2>
            <p>
                HRZPLAY hadir sebagai platform Gaming & Digital Store
                yang mengutamakan pengalaman berbelanja sederhana,
                nyaman, dan profesional.
            </p>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container footer-inner">
        <a href="/" class="brand">
            HRZ<span>PLAY</span>
        </a>

        <p>© {{ date('Y') }} HRZPLAY. All rights reserved.</p>
        <span>Power Up Your Play.</span>
    </div>
</footer>

@endsection
