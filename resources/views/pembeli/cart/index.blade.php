@extends('layouts.pembeli')

@section('title', 'Keranjang - WARUNGTRI')

@section('content')
    @php
        $items = $cart?->detailKeranjang ?? collect();
        $totalCents = $items->sum(fn ($item) => \App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah);
    @endphp

    <main class="store-main cart-page">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <span>Keranjang Belanja</span>
        </nav>

        <div class="page-intro">
            <p class="section-kicker">Keranjang</p>
            <h1>Keranjang Belanja</h1>
            <p>Periksa produk dan jumlah sebelum membuat pesanan.</p>
        </div>

        @if ($items->isNotEmpty())
            <div class="cart-layout">
                <section class="cart-items-panel" aria-label="Daftar belanjaan sembako">
                    <div class="cart-items-heading">
                        <div>
                            <h2><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg> Daftar Belanjaan Sembako</h2>
                            <p>Periksa jumlah dan ketersediaan produk.</p>
                        </div>
                        <span class="cart-item-count">{{ $items->count() }} Macam Barang</span>
                    </div>

                    <div class="cart-items">
                        @foreach ($items as $item)
                            <article class="cart-item">
                                <div class="cart-product-art" role="img" aria-label="Foto produk {{ $item->produk->nama_produk }} belum tersedia">
                                    <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M9 17h30l-3 25H12L9 17Z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><path d="M16 17c0-6 3.5-10 8-10s8 4 8 10M17 25h14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                                </div>
                                <div class="cart-item-info">
                                    <span class="cart-item-category">{{ $item->produk->kategori?->nama_kategori ?? 'Produk WARUNGTRI' }}</span>
                                    <a class="cart-item-title" href="{{ route('pembeli.products.show', $item->produk) }}">{{ $item->produk->nama_produk }}</a>
                                    <span class="cart-item-unit-price">Rp {{ number_format((float) $item->produk->harga, 0, ',', '.') }} / item</span>
                                </div>
                                <div class="cart-item-side">
                                    <div class="cart-item-subtotal-wrap">
                                        <span>Subtotal</span>
                                        <strong class="cart-item-subtotal">Rp {{ number_format(\App\Support\Money::fromCents(\App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah), 0, ',', '.') }}</strong>
                                    </div>
                                    <div class="cart-item-controls">
                                        <form method="POST" action="{{ route('pembeli.cart.update', $item->getKey()) }}" class="cart-quantity-form" aria-label="Jumlah {{ $item->produk->nama_produk }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="cart-quantity-button" type="submit" name="jumlah" value="{{ max(1, (int) $item->jumlah - 1) }}" aria-label="Kurangi jumlah {{ $item->produk->nama_produk }}" @disabled($item->jumlah <= 1)>&minus;</button>
                                            <output class="cart-quantity-value">{{ $item->jumlah }}</output>
                                            <button class="cart-quantity-button" type="submit" name="jumlah" value="{{ (int) $item->jumlah + 1 }}" aria-label="Tambah jumlah {{ $item->produk->nama_produk }}" @disabled($item->jumlah >= $item->produk->stok)>+</button>
                                        </form>
                                        <form method="POST" action="{{ route('pembeli.cart.remove', $item->getKey()) }}" class="cart-remove-form">
                                            @csrf
                                            @method('DELETE')
                                            <button class="remove-button" type="submit" aria-label="Hapus {{ $item->produk->nama_produk }} dari keranjang">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                <span class="sr-only">Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                @if ($item->produk->stok < $item->jumlah)
                                    <p class="inline-error cart-stock-warning">Stok berubah. Kurangi jumlah atau hapus produk sebelum checkout.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>

                <aside class="cart-summary">
                    <h2>Ringkasan Belanja</h2>
                    <div class="summary-row"><span>Subtotal produk</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                    <div class="summary-row"><span>Pengambilan</span><strong>Langsung di warung</strong></div>
                    <div class="summary-total"><span>Total pembayaran</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                    <a class="button button-primary button-full" href="{{ route('pembeli.checkout') }}">Lanjut ke Checkout <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a>
                    <a class="text-link summary-back-link" href="{{ route('pembeli.catalog') }}">&larr; Lanjut Belanja</a>
                    <p class="summary-note">Pesanan diambil langsung di Warung Tri.</p>
                </aside>
            </div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></span>
                <h2>Keranjang masih kosong</h2>
                <p>Pilih produk dari katalog untuk menambah keranjang.</p>
                <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Lihat Katalog</a>
            </div>
        @endif
    </main>
@endsection
