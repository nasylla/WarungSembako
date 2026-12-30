@extends('layouts.pemilik')

@section('title', 'Dashboard Admin - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Ringkasan Warung')
@section('header', 'Dashboard Admin')

@section('content')
    <section class="admin-page-heading">
        <div>
            <p>WARUNGTRI · Pemilik</p>
            <h2>Ringkasan Warung</h2>
            <span>Halo, {{ auth()->user()->nama }}. Pantau stok, produk, dan pesanan dari satu halaman.</span>
        </div>
        <div class="admin-actions">
            <a class="admin-button" href="{{ route('pemilik.produk.create') }}"><svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Tambah Produk</a>
            <a class="admin-button admin-button-outline" href="{{ route('pemilik.stok.index') }}">Kelola Stok</a>
        </div>
    </section>

    <section class="admin-stats" aria-label="Ringkasan administrasi">
        <article class="admin-stat"><span>Total Produk</span><strong>{{ $totalProduk }}</strong><small>Produk tersimpan</small>
        </article>
        <article class="admin-stat"><span>Kategori</span><strong>{{ $totalKategori }}</strong><small>Kategori tersedia
            </small></article>
        <article class="admin-stat"><span>Stok Menipis</span><strong>{{ $stokRendah }}</strong><small>Maksimal 5 satuan
            </small></article>
        <article class="admin-stat"><span>Stok Habis</span><strong>{{ $stokHabis }}</strong><small>Perlu restok</small>
        </article>
    </section>

    <section class="admin-form-grid">
        <article class="admin-form-card">
            <h3>Stok yang Perlu Diperhatikan</h3>
            @if ($produkStokRendah->isEmpty())
                <div class="admin-empty">Tidak ada produk dengan stok rendah.</div>
            @else
                <div class="admin-history-list">
                    @foreach ($produkStokRendah as $product)
                        <a class="admin-history-item"
                            href="{{ route('pemilik.stok.index', ['q' => $product->nama_produk]) }}">
                            <strong>{{ $product->stok }} {{ $product->satuan ?: 'satuan' }}</strong>
                            <span>{{ $product->nama_produk }}</span>
                            <span class="admin-category">{{ $product->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </article>

        <article class="admin-form-card">
            <h3>Pesanan Terbaru</h3>
            @if ($pesananTerbaru->isEmpty())
                <div class="admin-empty">Belum ada pesanan.</div>
            @else
                <div class="admin-history-list">
                    @foreach ($pesananTerbaru as $order)
                        <div class="admin-history-item">
                            <strong>#{{ $order->getKey() }}</strong>
                            <span>{{ $order->status_pesanan }}</span>
                            <span>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
@endsection
