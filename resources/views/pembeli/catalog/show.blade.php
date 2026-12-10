@extends('layouts.pembeli')

@section('title', $product->nama_produk.' - WARUNGTRI')

@section('content')
    <main class="store-main">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <a href="{{ route('pembeli.catalog') }}">Katalog</a><span>/</span>
            <span>{{ $product->nama_produk }}</span>
        </nav>

        <section class="product-detail-card">
            <div class="product-detail-placeholder" aria-hidden="true">
                <svg viewBox="0 0 120 120"><path d="M31 44h58l-6 55H37l-6-55Z" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/><path d="M42 44c0-12 8-22 18-22s18 10 18 22M43 62h34M49 75h22" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                <span>Foto produk belum tersedia</span>
            </div>
            <div class="product-detail-copy">
                <p class="section-kicker">{{ $product->kategori?->nama_kategori ?? 'Kategori belum tersedia' }}</p>
                <h1>{{ $product->nama_produk }}</h1>
                <p class="detail-price">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
                <p class="detail-stock {{ $product->stok > 0 ? 'stock-available' : 'stock-empty' }}">
                    {{ $product->stok > 0 ? 'Stok tersedia: '.$product->stok : 'Stok habis' }}
                </p>
                <div class="detail-description">
                    <h2>Deskripsi</h2>
                    <p>{{ $product->deskripsi ?: 'Deskripsi produk belum tersedia.' }}</p>
                </div>
                <form method="POST" action="{{ route('pembeli.cart.add', $product) }}" class="detail-add-form">
                    @csrf
                    <label class="quantity-field">
                        <span>Jumlah</span>
                        <input type="number" name="jumlah" min="1" max="{{ max(1, $product->stok) }}" value="{{ old('jumlah', 1) }}" @disabled($product->stok <= 0)>
                    </label>
                    <button class="button button-primary" type="submit" @disabled($product->stok <= 0)>Tambah ke Keranjang</button>
                </form>
                @error('jumlah') <p class="inline-error">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="store-section">
            <div class="section-heading">
                <div>
                    <p class="section-kicker">Pilihan yang berkaitan</p>
                    <h2>Rekomendasi Produk Serupa</h2>
                </div>
            </div>
            @if ($recommendations->isNotEmpty())
                <div class="product-grid">
                    @foreach ($recommendations as $recommendation)
                        @include('pembeli.partials.product-card', ['product' => $recommendation['product']])
                    @endforeach
                </div>
            @else
                <div class="empty-state compact-empty">
                    <p>Rekomendasi produk serupa belum tersedia.</p>
                </div>
            @endif
        </section>
    </main>
@endsection
