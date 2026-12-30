@extends('layouts.pemilik')

@section('title', 'Manajemen Produk - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Katalog Produk')
@section('header', 'Manajemen Data Produk')

@section('content')
    <section class="admin-page-heading">
        <div>
            <p>Katalog Produk &amp; Sembako</p>
            <h2>Manajemen Data Produk</h2>
            <span>Kelola nama, kategori, harga, satuan, gambar, dan ketersediaan produk.</span>
        </div>
        <div class="admin-actions">
            <a class="admin-button" href="{{ route('pemilik.produk.create') }}"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Tambah Produk</a>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-toolbar">
            <form method="GET" action="{{ route('pemilik.produk.index') }}">
                <div class="admin-field">
                    <label for="q">Cari produk</label>
                    <input class="admin-search-input" id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama atau deskripsi produk">
                </div>
                <div class="admin-field">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id_kategori }}" @selected((string) $selectedCategory === (string) $category->id_kategori)>{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-field">
                    <label for="stok">Stok</label>
                    <select id="stok" name="stok">
                        <option value="semua" @selected($stockFilter === 'semua')>Semua stok</option>
                        <option value="tersedia" @selected($stockFilter === 'tersedia')>Tersedia</option>
                        <option value="menipis" @selected($stockFilter === 'menipis')>Menipis</option>
                        <option value="habis" @selected($stockFilter === 'habis')>Habis</option>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="sort">Urutkan</label>
                    <select id="sort" name="sort">
                        <option value="nama" @selected($sort === 'nama')>Nama</option>
                        <option value="harga_terendah" @selected($sort === 'harga_terendah')>Harga terendah</option>
                        <option value="harga_tertinggi" @selected($sort === 'harga_tertinggi')>Harga tertinggi</option>
                        <option value="stok_terendah" @selected($sort === 'stok_terendah')>Stok terendah</option>
                    </select>
                </div>
                <button class="admin-button" type="submit">Cari</button>
            </form>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="admin-product-cell">
                                    <div class="admin-product-image">
                                        @if ($product->gambar)
                                            <img src="{{ asset('storage/'.$product->gambar) }}" alt="{{ $product->nama_produk }}">
                                        @endif
                                    </div>
                                    <div><strong>{{ $product->nama_produk }}</strong><small>{{ $product->satuan ?: 'Satuan belum diatur' }}</small></div>
                                </div>
                            </td>
                            <td><span class="admin-category">{{ $product->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span></td>
                            <td>Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</td>
                            <td class="{{ $product->stok === 0 ? 'admin-stock-empty' : ($product->stok <= 5 ? 'admin-stock-low' : '') }}">{{ $product->stok }}</td>
                            <td>{{ $product->stok === 0 ? 'Habis' : ($product->stok <= 5 ? 'Stok Menipis' : 'Tersedia') }}</td>
                            <td>
                                <div class="admin-row-actions">
                                    <a class="admin-button admin-button-small admin-button-outline" href="{{ route('pemilik.produk.show', $product) }}">Detail</a>
                                    <a class="admin-button admin-button-small" href="{{ route('pemilik.produk.edit', $product) }}">Edit</a>
                                    <form method="POST" action="{{ route('pemilik.produk.destroy', $product) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-button admin-button-small admin-button-danger" type="submit" data-confirm="Hapus produk ini dari katalog? Riwayat pesanan tetap tersimpan.">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="admin-empty">Produk tidak ditemukan. Coba ubah pencarian atau filter.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">{{ $products->links('vendor.pagination.storefront') }}</div>
    </section>
@endsection
