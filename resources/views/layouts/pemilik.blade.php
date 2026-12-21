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
<body class="admin-body">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="{{ route('pemilik.dashboard') }}">
            <img src="{{ asset('images/logo-warungtri.png') }}" alt="WARUNGTRI">
            <span><strong>WARUNGTRI</strong><small>ADMIN SEMBAKO</small></span>
        </a>

        <nav class="admin-nav" aria-label="Navigasi Admin">
            <a href="{{ route('pemilik.dashboard') }}" class="{{ request()->routeIs('pemilik.dashboard') ? 'is-active' : '' }}">
                <span>⌂</span> Dashboard
            </a>
            <a href="{{ route('pemilik.kategori.index') }}" class="{{ request()->routeIs('pemilik.kategori.*') ? 'is-active' : '' }}"><span>▦</span> Kelola Kategori</a>
            <a href="{{ route('pemilik.produk.index') }}" class="{{ request()->routeIs('pemilik.produk.*') ? 'is-active' : '' }}">
                <span>◇</span> Data Produk
            </a>
            <a href="{{ route('pemilik.stok.index') }}" class="{{ request()->routeIs('pemilik.stok.*') ? 'is-active' : '' }}">
                <span>▤</span> Stok & Mutasi
            </a>
            <a href="{{ route('pemilik.pesanan.index') }}" class="{{ request()->routeIs('pemilik.pesanan.*') ? 'is-active' : '' }}"><span>▣</span> Pesanan</a>
            <a href="{{ route('pemilik.laporan.index') }}" class="{{ request()->routeIs('pemilik.laporan.*') ? 'is-active' : '' }}"><span>↗</span> Laporan Penjualan</a>
            <a href="{{ route('pemilik.profil.edit') }}" class="{{ request()->routeIs('pemilik.profil.*') ? 'is-active' : '' }}"><span>⚙</span> Profil Admin</a>
        </nav>

        <div class="admin-sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><span>↪</span> Keluar Sistem</button>
            </form>
        </div>
    </aside>

    <div class="admin-shell">
        <header class="admin-header">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false">☰</button>
            <div>
                <p>@yield('breadcrumb', 'Beranda Admin / Dashboard')</p>
                <h1>@yield('header', 'Dashboard Admin')</h1>
            </div>
            <div class="admin-account">
                <span class="admin-status"><i></i> Status: Toko Buka</span>
                <div class="admin-account-copy">
                    <strong>{{ auth()->user()->nama }}</strong>
                    <small>Super Admin</small>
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

    <script src="{{ asset('js/warungtri-admin.js') }}?v={{ file_exists(public_path('js/warungtri-admin.js')) ? filemtime(public_path('js/warungtri-admin.js')) : time() }}" defer></script>
</body>
</html>
