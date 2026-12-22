<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WARUNGTRI')</title>
    <link rel="stylesheet" href="{{ asset('css/warungtri-store.css').'?v='.filemtime(public_path('css/warungtri-store.css')) }}">
</head>
<body>
    @php
        $buyer = auth()->check() && auth()->user()->role === 'pembeli' ? auth()->user() : null;
        $cart = $buyer ? $buyer->keranjang()->with('detailKeranjang')->first() : null;
        $cartItemCount = $cart?->detailKeranjang->sum('jumlah') ?? 0;
        $homeUrl = $buyer ? route('pembeli.home') : route('home');
    @endphp

    <div class="store-announcement">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18v10H3zM2 10l2-6h16l2 6M8 20v-6h4v6M7 8h.01M12 8h.01M17 8h.01"/></svg>
        <span>Pesan sembako daring, ambil langsung di Warung Tri. Praktis dan bebas antre!</span>
    </div>

    <header class="store-nav">
        <div class="store-nav-inner">
            <div class="store-brand">
                <img src="{{ asset('images/logo-warungtri.png') }}" alt="Logo WARUNGTRI">
                <span class="store-brand-copy">
                    <strong>WARUNGTRI</strong>
                    <small>SEMBAKO &amp; KEBUTUHAN POKOK</small>
                </span>
            </div>

            <nav class="store-links" aria-label="Navigasi utama">
                <a class="{{ request()->routeIs('home', 'pembeli.home') ? 'is-active' : '' }}" href="{{ $homeUrl }}">Beranda</a>
                <a class="{{ request()->routeIs('pembeli.catalog*') ? 'is-active' : '' }}" href="{{ route('pembeli.catalog') }}">Katalog Produk</a>
                <a class="{{ request()->routeIs('pembeli.orders.*') ? 'is-active' : '' }}" href="{{ route('pembeli.orders.index') }}">Riwayat Pesanan</a>
            </nav>

            @if ($buyer)
                <div class="store-account">
                    <a class="cart-link" href="{{ route('pembeli.cart') }}" aria-label="Keranjang, {{ $cartItemCount }} item">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        <span class="cart-count">{{ $cartItemCount }}</span>
                    </a>
                    <div class="profile-button">
                        <details class="profile-menu">
                            <summary class="profile-avatar" aria-label="Buka menu akun">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.3"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
                            </summary>
                            <div class="profile-menu-panel">
                                <a class="profile-menu-link" href="{{ route('pembeli.profile.edit') }}">Profil &amp; Akun</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="link-button" type="submit">Keluar</button>
                                </form>
                            </div>
                        </details>
                        <a class="profile-name-link" href="{{ route('pembeli.profile.edit') }}" title="{{ $buyer->nama }}">{{ $buyer->nama }}</a>
                    </div>
                </div>
            @elseif (auth()->check() && auth()->user()->role === 'pemilik')
                <div class="store-account">
                    <a class="link-button" href="{{ route('pemilik.dashboard') }}">Dashboard Pemilik</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="link-button" type="submit">Keluar</button>
                    </form>
                </div>
            @else
                <div class="store-account visitor-actions">
                    <a class="cart-link" href="{{ route('pembeli.cart') }}" aria-label="Keranjang, 0 item">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        <span class="cart-count">0</span>
                    </a>
                    <a class="profile-button" href="{{ route('login') }}">
                        <span class="profile-avatar">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.3"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
                        </span>
                        <span>Profil Pembeli</span>
                    </a>
                </div>
            @endif
        </div>
    </header>

    @if (session('status'))
        <div class="store-notice store-notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="store-notice store-notice-error" role="alert">
            <strong>Periksa kembali data Anda.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')

    @include('partials.warungtri-footer')
</body>
</html>
