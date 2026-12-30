<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin WARUNGTRI')</title>
    <link rel="stylesheet" href="{{ asset('css/warungtri-store.css') }}?v={{ filemtime(public_path('css/warungtri-store.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/warungtri-admin.css') }}?v={{ file_exists(public_path('css/warungtri-admin.css')) ? filemtime(public_path('css/warungtri-admin.css')) : time() }}">
</head>
<body class="admin-body @yield('body-class')">
    <aside class="admin-sidebar" id="admin-sidebar">
        <button class="admin-sidebar-close" type="button" aria-label="Tutup navigasi admin" data-admin-sidebar-close>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
        <a class="admin-brand" href="{{ route('pemilik.dashboard') }}">
            <img src="{{ asset('images/logo-warungtri.png') }}" alt="WARUNGTRI">
            <span><strong>WARUNGTRI</strong><small>ADMIN SEMBAKO</small></span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi Admin">
            <a href="{{ route('pemilik.dashboard') }}" class="{{ request()->routeIs('pemilik.dashboard') ? 'is-active' : '' }}">
                <span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10M9 20v-6h6v6"/></svg></span> Dashboard
            </a>
            <a href="{{ route('pemilik.kategori.index') }}" class="{{ request()->routeIs('pemilik.kategori.*') ? 'is-active' : '' }}"><span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Kelola Kategori</a>
            <a href="{{ route('pemilik.produk.index') }}" class="{{ request()->routeIs('pemilik.produk.*') ? 'is-active' : '' }}">
                <span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16l-2 12H6L4 7Z"/><path d="M8 7V5a4 4 0 0 1 8 0v2"/></svg></span> Data Produk
            </a>
            <a href="{{ route('pemilik.stok.index') }}" class="{{ request()->routeIs('pemilik.stok.*') ? 'is-active' : '' }}">
                <span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V9l8-5 8 5v11"/><path d="M8 20v-7h8v7M8 13h8"/></svg></span> Stok & Mutasi
            </a>
            <a href="{{ route('pemilik.pesanan.index') }}" class="{{ request()->routeIs('pemilik.pesanan.*') ? 'is-active' : '' }}"><span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M7 11h10M7 15h7"/></svg></span> Pesanan</a>
            <a href="{{ route('pemilik.laporan.index') }}" class="{{ request()->routeIs('pemilik.laporan.*') ? 'is-active' : '' }}"><span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span> Laporan Penjualan</a>
            <a href="{{ route('pemilik.profil.edit') }}" class="{{ request()->routeIs('pemilik.profil.*') ? 'is-active' : '' }}"><span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span> Profil Admin</a>
        </nav>

        <div class="admin-sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><span><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10"/></svg></span> Keluar Sistem</button>
            </form>
        </div>
    </aside>

    <div class="admin-shell">
        <header class="admin-header">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka navigasi admin">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <div>
                <p>@yield('breadcrumb', 'Beranda Admin / Dashboard')</p>
                <h1>@yield('header', 'Dashboard Admin')</h1>
            </div>
            <div class="admin-account">
                <div class="admin-account-copy">
                    <strong>{{ auth()->user()->nama }}</strong>
                    <small>Pemilik Warung</small>
                </div>

                <span class="admin-avatar">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</span>
            </div>
        </header>

        <main class="admin-main">
            @if (session('status'))
                <div class="admin-alert admin-alert-success">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="admin-alert admin-alert-error">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <button class="admin-sidebar-backdrop" type="button" aria-label="Tutup navigasi admin" tabindex="-1" data-admin-sidebar-backdrop></button>

    <script src="{{ asset('js/warungtri-admin.js') }}?v={{ file_exists(public_path('js/warungtri-admin.js')) ? filemtime(public_path('js/warungtri-admin.js')) : time() }}" defer></script>
</body>
</html>
