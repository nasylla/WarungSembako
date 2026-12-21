@extends('layouts.pembeli')

@section('title', 'Beranda WARUNGTRI')

@section('content')
    <main class="store-main">
        <section class="hero-card">
            <div class="hero-copy">
                <span class="hero-badge"><span aria-hidden="true">&#10022;</span> Solusi Belanja Harian Warga &bull; Praktis &amp; Hemat Waktu</span>
                <h1>Belanja Kebutuhan Pokok &amp; Sembako <em>Tanpa Antre</em> di WARUNGTRI</h1>
                <p>Pesan beras, minyak, telur, dan kebutuhan dapur secara online, lalu ambil langsung di warung saat pesanan siap.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Belanja Sekarang <span aria-hidden="true">&rarr;</span></a>
                    <a class="button button-outline" href="#cara-pemesanan">Cara Pemesanan</a>
                </div>
                <div class="hero-benefits">
                    <div><span aria-hidden="true">&#9673;</span><strong>Stok Real-Time</strong><small>Selalu diperbarui</small></div>
                    <div><span aria-hidden="true">&#10003;</span><strong>Harga Pasti</strong><small>Jujur &amp; transparan</small></div>
                    <div><span aria-hidden="true">&#8962;</span><strong>Ambil Langsung</strong><small>Bebas antre di kasir</small></div>
                </div>
            </div>
            <div class="hero-visual" aria-label="Informasi pengambilan pesanan">
                <div class="visual-shelf visual-shelf-one"><span></span><span></span><span></span><span></span></div>
                <div class="visual-sign">WARUNGTRI</div>
                <div class="visual-shelf visual-shelf-two"><span></span><span></span><span></span><span></span></div>
                <div class="pickup-float">
                    <span class="pickup-icon" aria-hidden="true">&#8962;</span>
                    <span><strong>{{ $pickup['name'] ?: 'Titik Ambil Warung Tri' }}</strong><small>Pesanan siap diambil langsung</small></span>
                    <span class="open-status"><i></i> Ambil di warung</span>
                </div>
            </div>
        </section>

        <section class="search-strip" aria-label="Cari produk">
            <form method="GET" action="{{ route('pembeli.catalog') }}" class="search-form">
                <label class="sr-only" for="home-search">Cari nama produk</label>
                <span class="search-icon" aria-hidden="true">&#8981;</span>
                <input id="home-search" type="search" name="q" placeholder="Cari beras, minyak goreng, gula, telur, mie instan..." maxlength="100">
                <button type="submit">Cari Produk</button>
            </form>
            <a class="quick-search" href="{{ route('pembeli.catalog') }}">&#8961; Pencarian Cepat Sembako</a>
        </section>

        <nav class="category-pills" aria-label="Filter kategori produk">
            <a class="category-pill is-selected" href="{{ route('pembeli.catalog') }}">Semua</a>
            @forelse ($categories as $category)
                <a class="category-pill" href="{{ route('pembeli.catalog', ['kategori' => $category->id_kategori]) }}">
                    {{ $category->nama_kategori }}
                </a>
            @empty
                <span class="category-empty">Kategori akan tampil setelah tersedia.</span>
            @endforelse
        </nav>

        <section class="store-section">
            <div class="section-heading">
                <div>
                    <p class="section-kicker">Eksplorasi lengkap</p>
                    <h2>Kategori Pilihan Warga</h2>
                </div>
                <a class="text-link" href="{{ route('pembeli.catalog') }}">Semua Kategori <span aria-hidden="true">&rarr;</span></a>
            </div>

            @if ($categories->isNotEmpty())
                <div class="category-grid">
                    @foreach ($categories as $category)
                        <a class="category-card" href="{{ route('pembeli.catalog', ['kategori' => $category->id_kategori]) }}">
                            <span class="category-art" aria-hidden="true">
                                @php($categoryName = \Illuminate\Support\Str::lower($category->nama_kategori))
                                @if (str_contains($categoryName, 'beras') || str_contains($categoryName, 'padi'))
                                    <svg viewBox="0 0 32 32"><path d="M8 25c0-7 4-15 13-20M13 27c0-7 4-14 12-19M7 13l4 2m4-8 3 3m-7 9 4 2m5-13 3 3m-8 13 4 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @elseif (str_contains($categoryName, 'minyak'))
                                    <svg viewBox="0 0 32 32"><path d="M16 4c-4 6-9 11-9 16a9 9 0 0 0 18 0c0-5-5-10-9-16Z"/><path d="M12 21c.5 2 2 3 4 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                @elseif (str_contains($categoryName, 'telur') || str_contains($categoryName, 'susu'))
                                    <svg viewBox="0 0 32 32"><path d="M16 5c-5 0-9 8-9 15a9 9 0 0 0 18 0c0-7-4-15-9-15Z"/><path d="M12 21c.5 2 2 3 4 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                @elseif (str_contains($categoryName, 'gula') || str_contains($categoryName, 'tepung') || str_contains($categoryName, 'bumbu'))
                                    <svg viewBox="0 0 32 32"><path d="M10 8h12l2 18H8l2-18Z"/><path d="M12 8c0-2 2-4 4-4s4 2 4 4m-7 7h6m-6 4h6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @elseif (str_contains($categoryName, 'mie') || str_contains($categoryName, 'instan'))
                                    <svg viewBox="0 0 32 32"><path d="M6 17h20l-2 8H8l-2-8Zm2-4 3-3m2 3 3-3m2 3 3-3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M10 21h12"/></svg>
                                @elseif (str_contains($categoryName, 'kopi'))
                                    <svg viewBox="0 0 32 32"><path d="M7 13h16v8a5 5 0 0 1-5 5h-6a5 5 0 0 1-5-5v-8Zm16 2h2a3 3 0 0 1 0 6h-2M11 8c0-2 2-2 2-4m5 4c0-2 2-2 2-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @else
                                    <svg viewBox="0 0 32 32"><path d="M7 12h18l-2 15H9L7 12Zm4 0c0-4 2-7 5-7s5 3 5 7m-9 6h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @endif
                            </span>
                            <strong>{{ $category->nama_kategori }}</strong>
                            <small>{{ $category->produk_count }} produk</small>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="empty-state compact-empty">
                    <span class="empty-state-icon" aria-hidden="true">&#9646;</span>
                    <p>Kategori produk belum tersedia.</p>
                </div>
            @endif
        </section>

        <section class="store-section">
            <div class="section-heading">
                <div>
                    <span class="section-badge">&#9672; Pilihan WARUNGTRI</span>
                    <h2>Produk Sembako Pilihan &amp; Terlaris</h2>
                    <p class="section-description">Produk dan ketersediaan mengikuti data stok warung.</p>
                </div>
                <a class="text-link" href="{{ route('pembeli.catalog') }}">Lihat Katalog <span aria-hidden="true">&rarr;</span></a>
            </div>

            @if ($featuredProducts->isNotEmpty())
                <div class="product-grid">
                    @foreach ($featuredProducts as $product)
                        @include('pembeli.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <span class="empty-state-icon" aria-hidden="true">&#9647;</span>
                    <h3>Produk belum tersedia</h3>
                    <p>Daftar produk akan muncul di sini setelah tersedia di katalog WARUNGTRI.</p>
                </div>
            @endif
        </section>

        <section class="pickup-steps" id="cara-pemesanan">
            <span class="section-badge section-badge-light">Sistem ambil mandiri (click &amp; collect)</span>
            <h2>3 Langkah Mudah Ambil Belanjaan</h2>
            <p>Pesan santai dari rumah atau kantor, pesanan disiapkan untuk diambil langsung di warung.</p>
            <div class="steps-grid">
                <article><span class="step-number">1</span><h3>Pesan Online &amp; Bayar</h3><p>Pilih kebutuhan sembako, tentukan metode pembayaran, lalu konfirmasi pesanan.</p></article>
                <article><span class="step-number">2</span><h3>Warung Menyiapkan</h3><p>Warung menyiapkan produk sesuai pesanan dan ketersediaan stok.</p></article>
                <article><span class="step-number">3</span><h3>Datang &amp; Langsung Ambil</h3><p>Tunjukkan detail pesanan saat mengambil belanjaan di warung.</p></article>
            </div>
            <div class="pickup-notice"><span aria-hidden="true">&#8962;</span> Semua pesanan diambil langsung di Warung Tri. Layanan pengiriman tidak tersedia.</div>
        </section>

        <section class="location-card">
            <div class="location-copy">
                <p class="section-kicker">&#8982; Lokasi strategis &amp; akses nyaman</p>
                <h2>Titik Jemput Warung Tri</h2>
                <p>Pesanan diambil langsung di warung. Informasi berikut dapat diperbarui melalui konfigurasi aplikasi.</p>
                <div class="location-detail">
                    <strong>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        Alamat Pengambilan
                    </strong>
                    <a class="location-address-link" href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">
                        {{ $pickup['address'] }}
                    </a>
                </div>
                <div class="location-detail location-hours">
                    <strong>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        Jam Operasional
                    </strong>
                    <span>{{ $pickup['hours'] }}</span>
                </div>
                <div class="location-detail">
                    <strong>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h4l2 5-3 2a15 15 0 0 0 6 6l2-3 5 2v4c0 1-1 2-2 2C10 20 4 14 3 5c0-1 1-2 2-2Z"/></svg>
                        Telepon
                    </strong>
                    <a class="location-address-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $pickup['phone']) }}">
                        {{ $pickup['phone'] }}
                    </a>
                </div>
                <a class="button button-muted" href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
            </div>
            <div class="location-map" aria-label="Panel informasi lokasi Warung Tri">
                <span class="map-pin" aria-hidden="true">&#8982;</span>
                <strong>{{ $pickup['name'] ?: 'Warung Tri' }}</strong>
                <small>{{ $pickup['hours'] }}</small>
                <a href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">Lihat lokasi di Google Maps</a>
            </div>
        </section>
    </main>
    @include('pembeli.partials.cart-add-script')
@endsection
