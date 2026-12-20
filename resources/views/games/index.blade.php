@extends('layouts.storefront')

@section('title', 'Katalog Game — HRZPLAY')
@section('description', 'Jelajahi katalog game dan produk digital HRZPLAY.')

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
            <a href="{{ route('games.index') }}" class="btn-outline">Mulai Top Up</a>
        </div>
    </div>
</header>

<main class="catalog-page">
    <section class="catalog-hero">
        <div class="container">
            <span class="eyebrow">HRZPLAY / GAME CATALOG</span>
            <h1>Choose your <span>game.</span></h1>
            <p>
                Temukan game favoritmu dan jelajahi pilihan produk
                digital yang tersedia di HRZPLAY.
            </p>

            <div class="catalog-breadcrumb">
                <a href="{{ route('home') }}">Beranda</a>
                <span>/</span>
                <span>Katalog Game</span>
            </div>
        </div>
    </section>

    <section class="catalog-content">
        <div class="container">
            <div class="catalog-toolbar">
                <div>
                    <span class="eyebrow">EXPLORE OUR COLLECTION</span>
                    <h2>Semua game</h2>
                    <p>{{ count($games) }} game dalam katalog</p>
                </div>

                <div class="catalog-search">
                    <span>⌕</span>
                    <input
                        type="search"
                        id="catalogSearch"
                        placeholder="Cari game..."
                        aria-label="Cari game"
                    >
                </div>
            </div>

            <div class="catalog-filters" id="catalogFilters">
                <button class="filter-chip active" data-category="all" type="button">
                    Semua Game
                </button>

                @foreach ($categories as $category)
                    <button
                        class="filter-chip"
                        data-category="{{ $category }}"
                        type="button"
                    >
                        {{ $category }}
                    </button>
                @endforeach
            </div>

            <div class="catalog-grid" id="catalogGrid">
                @foreach ($games as $game)
                    <a
                        href="{{ route('games.show', $game['slug']) }}"
                        class="catalog-card"
                        data-name="{{ strtolower($game['name']) }}"
                        data-category="{{ $game['category'] }}"
                    >
                        <div class="catalog-art game-{{ $game['tone'] }}">
                            <span class="catalog-art-mark">{{ $game['initial'] }}</span>
                            <span class="catalog-art-label">HRZPLAY SELECTION</span>
                        </div>

                        <div class="catalog-card-info">
                            <div>
                                <span class="game-type">{{ strtoupper($game['type']) }}</span>
                                <h3>{{ $game['name'] }}</h3>
                                <p>{{ $game['category'] }}</p>
                            </div>

                            <span class="game-arrow">↗</span>
                        </div>

                        <div class="catalog-card-footer">
                            <span class="game-status">Segera Hadir</span>
                            <span class="catalog-detail">Lihat detail ↗</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <p class="empty-search" id="catalogEmpty" hidden>
                Game tidak ditemukan. Coba kata kunci atau kategori lain.
            </p>
        </div>
    </section>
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
