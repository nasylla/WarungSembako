@extends('layouts.pembeli')

@section('title', 'Katalog Produk - WARUNGTRI')

@section('content')
    <main class="store-main catalog-page">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Beranda</a><span>/</span>
            <span>Katalog Produk</span>
        </nav>

        <section class="catalog-intro">
            <div>
                <span class="section-badge"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h16v10H4zM3 10l2-6h14l2 6M8 20v-6h4v6"/></svg> Katalog produk</span>
                <h1>Katalog sembako</h1>
                <p>Lihat produk, harga, dan stok yang tersedia di Warung Tri.</p>
            </div>
            <div class="catalog-pickup-note">
                <span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 8h14v12H5zM9 8V5a3 3 0 0 1 6 0v3M12 12v4"/></svg></span>
                <span><small>Metode pengambilan</small><strong>Ambil pesanan di warung</strong></span>
            </div>
        </section>

        <section class="catalog-toolbar" aria-label="Pencarian dan pengurutan produk">
            <form method="GET" action="{{ route('pembeli.catalog') }}" class="catalog-search-form">
                <div class="catalog-search-field">
                    <label class="sr-only" for="catalog-search">Cari nama produk</label>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                    <input id="catalog-search" type="search" name="q" value="{{ $search }}" placeholder="Cari beras pandan wangi, minyak goreng 2L, telur ayam..." maxlength="100">
                    <button class="catalog-search-submit" type="submit" aria-label="Cari produk"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></button>
                </div>
                @if ($selectedCategory)
                    <input type="hidden" name="kategori" value="{{ $selectedCategory }}">
                @endif
                @if ($minPrice !== null)
                    <input type="hidden" name="harga_min" value="{{ $minPrice }}">
                @endif
                @if ($maxPrice !== null)
                    <input type="hidden" name="harga_max" value="{{ $maxPrice }}">
                @endif
                @if ($stockFilter !== 'semua')
                    <input type="hidden" name="stok" value="{{ $stockFilter }}">
                @endif
                <span class="catalog-total"><i></i> {{ $products->total() }} produk ditemukan</span>
                <label class="catalog-sort-label">
                    <span>Urutkan:</span>
                    <select name="sort">
                        <option value="populer" @selected($sort === 'populer')>Paling Populer</option>
                        <option value="nama" @selected($sort === 'nama')>Nama A-Z</option>
                        <option value="harga_terendah" @selected($sort === 'harga_terendah')>Harga Terendah</option>
                        <option value="harga_tertinggi" @selected($sort === 'harga_tertinggi')>Harga Tertinggi</option>
                    </select>
                </label>
            </form>
        </section>

        @php
            $queryWithoutCategory = request()->query();
            unset($queryWithoutCategory['kategori'], $queryWithoutCategory['page']);
            $queryWithoutPrice = request()->query();
            unset($queryWithoutPrice['harga_min'], $queryWithoutPrice['harga_max'], $queryWithoutPrice['page']);
            $queryWithoutStock = request()->query();
            unset($queryWithoutStock['stok'], $queryWithoutStock['page']);
        @endphp

        <div class="catalog-layout">
            <aside class="catalog-filter-panel">
                <div class="catalog-filter-heading">
                    <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg> Filter Produk</h2>
                    <a href="{{ route('pembeli.catalog', ['q' => $search ?: null]) }}">Reset</a>
                </div>

                <form method="GET" action="{{ route('pembeli.catalog') }}" class="catalog-filter-form">
                    <input type="hidden" name="q" value="{{ $search }}">
                    <input type="hidden" name="sort" value="{{ $sort }}">

                    <fieldset class="filter-group">
                        <legend>Kategori Produk</legend>
                        <label class="filter-option">
                            <input type="radio" name="kategori" value="" @checked(! $selectedCategory)>
                            <span>Semua Kategori</span>
                            <small>{{ $categories->sum('produk_count') }}</small>
                        </label>
                        @foreach ($categories as $category)
                            <label class="filter-option">
                                <input type="radio" name="kategori" value="{{ $category->id_kategori }}" @checked((string) $selectedCategory === (string) $category->id_kategori)>
                                <span>{{ $category->nama_kategori }}</span>
                                <small>{{ $category->produk_count }}</small>
                            </label>
                        @endforeach
                    </fieldset>

                    <fieldset class="filter-group">
                        <legend>Rentang Harga</legend>
                        <div class="price-range-fields">
                            <label>
                                <span>Minimum</span>
                                <input type="number" name="harga_min" min="0" max="99999999" step="500" value="{{ $minPrice }}" placeholder="Rp 5.000">
                            </label>
                            <span aria-hidden="true">–</span>
                            <label>
                                <span>Maksimum</span>
                                <input type="number" name="harga_max" min="0" max="99999999" step="500" value="{{ $maxPrice }}" placeholder="Rp 150.000">
                            </label>
                        </div>
                    </fieldset>

                    <fieldset class="filter-group stock-filter-group">
                        <legend>Ketersediaan Stok</legend>
                        <label class="filter-option filter-stock-option">
                            <input type="radio" name="stok" value="semua" @checked($stockFilter === 'semua')>
                            <span>Semua Stok</span>
                        </label>
                        <label class="filter-option filter-stock-option">
                            <input type="radio" name="stok" value="tersedia" @checked($stockFilter === 'tersedia')>
                            <span>Hanya Stok Tersedia</span>
                        </label>
                        <label class="filter-option filter-stock-option">
                            <input type="radio" name="stok" value="menipis" @checked($stockFilter === 'menipis')>
                            <span>Stok Menipis (maks. 5 pcs)</span>
                        </label>
                    </fieldset>

                    <button class="button button-primary button-full" type="submit">Terapkan Filter</button>
                </form>

                <div class="filter-reassurance">
                    <strong><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg> Informasi stok produk</strong>
                    <p>Stok dan harga diperbarui sesuai data Warung Tri. Pembayaran dilakukan sesuai metode yang dipilih.</p>
                </div>
            </aside>

            <section class="catalog-results" aria-label="Hasil katalog produk">
                <div class="active-filters">
                    <strong>Filter Aktif:</strong>
                    @if ($selectedCategory)
                        @foreach ($categories as $category)
                            @if ((string) $selectedCategory === (string) $category->id_kategori)
                                <a class="filter-chip" href="{{ route('pembeli.catalog', $queryWithoutCategory) }}">{{ $category->nama_kategori }} <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></a>
                            @endif
                        @endforeach
                    @else
                        <span class="filter-chip">Semua Kategori</span>
                    @endif
                    @if ($minPrice !== null || $maxPrice !== null)
                        <a class="filter-chip" href="{{ route('pembeli.catalog', $queryWithoutPrice) }}">
                            Harga:
                            @if ($minPrice !== null) Rp {{ number_format((float) $minPrice, 0, ',', '.') }} @else Bebas @endif
                            &ndash;
                            @if ($maxPrice !== null) Rp {{ number_format((float) $maxPrice, 0, ',', '.') }} @else Bebas @endif
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </a>
                    @endif
                    @if ($stockFilter !== 'semua')
                        <a class="filter-chip" href="{{ route('pembeli.catalog', $queryWithoutStock) }}">
                            {{ $stockFilter === 'tersedia' ? 'Stok Tersedia' : 'Stok Menipis' }}
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </a>
                    @endif
                    <a class="filter-reset-link" href="{{ route('pembeli.catalog', ['q' => $search ?: null]) }}">Hapus Semua</a>
                </div>

                @if ($products->isNotEmpty())
                    <div class="product-grid catalog-product-grid">
                        @foreach ($products as $product)
                            @include('pembeli.partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    <div class="catalog-pagination-footer">
                        <span>Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk</span>
                        <div class="pagination-wrap">{{ $products->links('vendor.pagination.storefront') }}</div>
                    </div>
                @else
                    <div class="empty-state catalog-empty-state">
                        <span class="empty-state-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></span>
                        <h2>{{ $search || $selectedCategory || $minPrice !== null || $maxPrice !== null || $stockFilter !== 'semua' ? 'Produk tidak ditemukan' : 'Belum ada produk' }}</h2>
                        <p>{{ $search || $selectedCategory || $minPrice !== null || $maxPrice !== null || $stockFilter !== 'semua' ? 'Ubah kata pencarian atau filter.' : 'Produk akan muncul setelah ditambahkan ke katalog.' }}</p>
                        <a class="button button-muted" href="{{ route('pembeli.catalog', ['q' => $search ?: null]) }}">Lihat semua produk</a>
                    </div>
                @endif
            </section>
        </div>
    </main>
    @include('pembeli.partials.cart-add-script')
@endsection
