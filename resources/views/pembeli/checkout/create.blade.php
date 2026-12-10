@extends('layouts.pembeli')

@section('title', 'Checkout - WARUNGTRI')

@section('content')
    @php
        $items = $cart?->detailKeranjang ?? collect();
        $totalCents = $items->sum(fn ($item) => \App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah);
    @endphp

    <main class="store-main">
        <div class="page-intro">
            <p class="section-kicker">Satu langkah lagi</p>
            <h1>Checkout</h1>
            <p>Konfirmasi produk dan metode pembayaran. Semua pesanan diambil langsung di warung.</p>
        </div>

        @if ($items->isEmpty())
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true">&#9635;</span>
                <h2>Belum ada produk untuk checkout</h2>
                <p>Tambahkan produk ke keranjang terlebih dahulu.</p>
                <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Kembali ke Katalog</a>
            </div>
        @else
            <div class="checkout-layout">
                <section class="checkout-panel">
                    <h2>1. Produk Pesanan</h2>
                    <div class="checkout-items">
                        @foreach ($items as $item)
                            <div class="checkout-item">
                                <span class="checkout-item-quantity">{{ $item->jumlah }}&times;</span>
                                <span class="checkout-item-name">{{ $item->produk->nama_produk }}</span>
                                <strong>Rp {{ number_format(\App\Support\Money::fromCents(\App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah), 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                    </div>

                    <h2>2. Metode Pembayaran</h2>
                    <form id="checkout-form" method="POST" action="{{ route('pembeli.checkout.store') }}">
                        @csrf
                        <label class="payment-option">
                            <input type="radio" name="metode_pembayaran" value="tunai_saat_ambil" @checked(old('metode_pembayaran', 'tunai_saat_ambil') === 'tunai_saat_ambil')>
                            <span class="payment-option-icon" aria-hidden="true">&#9636;</span>
                            <span><strong>Tunai saat pengambilan</strong><small>Bayar langsung di Warung Tri ketika mengambil pesanan.</small></span>
                        </label>
                        @if ($qrisEnabled)
                            <label class="payment-option">
                                <input type="radio" name="metode_pembayaran" value="qris" @checked(old('metode_pembayaran') === 'qris')>
                                <span class="payment-option-icon" aria-hidden="true">&#9646;</span>
                                <span><strong>QRIS</strong><small>Gunakan kode QRIS resmi yang tersedia berikut.</small></span>
                            </label>
                            <div class="qris-code">{{ config('warungtri.payments.qris_code') }}</div>
                        @else
                            <p class="payment-unavailable">QRIS belum tersedia. Pembayaran QRIS akan diaktifkan setelah kode resmi dikonfigurasi.</p>
                        @endif
                    </form>

                    <h2>3. Pengambilan Pesanan</h2>
                    <div class="pickup-summary">
                        <span class="pickup-icon" aria-hidden="true">&#8962;</span>
                        <div>
                            <strong>{{ $pickup['name'] }}</strong>
                            <a href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">{{ $pickup['address'] }}</a>
                            <small>{{ $pickup['hours'] }}</small>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $pickup['phone']) }}">{{ $pickup['phone'] }}</a>
                        </div>
                    </div>
                    <p class="checkout-pickup-note">Layanan pengiriman tidak tersedia. Pesanan harus diambil langsung di warung.</p>
                </section>

                <aside class="cart-summary checkout-summary">
                    <h2>Ringkasan Pesanan</h2>
                    <div class="summary-row"><span>Jumlah produk</span><strong>{{ $items->sum('jumlah') }} item</strong></div>
                    <div class="summary-row"><span>Pengambilan</span><strong>Gratis</strong></div>
                    <div class="summary-total"><span>Total bayar</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                    <button class="button button-primary button-full" type="submit" form="checkout-form">Buat Pesanan</button>
                    <a class="text-link summary-back-link" href="{{ route('pembeli.cart') }}">&larr; Kembali ke Keranjang</a>
                    <p class="summary-note">Stok akan diperbarui saat pesanan berhasil dibuat.</p>
                </aside>
            </div>
        @endif
    </main>
@endsection
