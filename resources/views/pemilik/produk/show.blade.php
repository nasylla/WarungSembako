@extends('layouts.pemilik')

@section('title', $product->nama_produk.' - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Data Produk / Detail')
@section('header', 'Detail Produk')

@section('content')
    <section class="admin-page-heading">
        <div><p>Informasi Produk</p><h2>{{ $product->nama_produk }}</h2></div>
        <div class="admin-actions">
            <a class="admin-button admin-button-outline" href="{{ route('pemilik.produk.index') }}">Kembali</a>
            <a class="admin-button" href="{{ route('pemilik.produk.edit', $product) }}">Edit Produk</a>
        </div>
    </section>

    <section class="admin-detail-grid">
        <article class="admin-form-card">
            <div class="admin-image-preview">
                @if ($product->gambar)
                    <img src="{{ asset('storage/'.$product->gambar) }}" alt="{{ $product->nama_produk }}">
                @else
                    <span>Foto produk belum tersedia</span>
                @endif
            </div>
        </article>

        <article class="admin-form-card">
            <div class="admin-form-fields">
                <div class="admin-field"><label>Kategori</label><div>{{ $product->kategori?->nama_kategori ?? 'Tanpa kategori' }}</div></div>
                <div class="admin-field"><label>Harga</label><div>Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</div></div>
                <div class="admin-field"><label>Stok</label><div>{{ $product->stok }} {{ $product->satuan ?: 'satuan' }}</div></div>
                <div class="admin-field"><label>Status stok</label><div>{{ $product->stok === 0 ? 'Habis' : ($product->stok <= 5 ? 'Stok Menipis' : 'Tersedia') }}</div></div>
                <div class="admin-field admin-field-full"><label>Deskripsi</label><div>{{ $product->deskripsi ?: 'Deskripsi belum tersedia.' }}</div></div>
            </div>
        </article>

        <article class="admin-form-card" style="grid-column: 1 / -1">
            <h3>Riwayat Stok Terakhir</h3>
            @if ($product->riwayatStok->isEmpty())
                <div class="admin-empty">Belum ada perubahan stok.</div>
            @else
                <div class="admin-history-list">
                    @foreach ($product->riwayatStok as $history)
                        <div class="admin-history-item">
                            <strong>{{ ucfirst($history->jenis_perubahan) }}</strong>
                            <span>{{ $history->stok_sebelum }} → {{ $history->stok_sesudah }}</span>
                            <span>{{ $history->tanggal_perubahan }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>
@endsection
