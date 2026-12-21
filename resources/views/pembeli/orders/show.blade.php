@extends('layouts.pembeli')

@section('title', 'Pesanan #'.$order->getKey().' - WARUNGTRI')

@section('content')
    @php
        $pickup = config('warungtri.pickup');
        $pickupPhoneLink = preg_replace('/[^0-9+]/', '', $pickup['phone']);
    @endphp

    <main class="store-main">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <a href="{{ route('pembeli.orders.index') }}">Riwayat Pesanan</a><span>/</span>
            <span>Pesanan #{{ $order->getKey() }}</span>
        </nav>

        <div class="page-intro order-detail-intro">
            <p class="section-kicker">Detail pesanan</p>
            <h1>Pesanan #{{ $order->getKey() }}</h1>
            <p>Dibuat {{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}</p>
            <span class="order-status">{{ str($order->status_pesanan)->replace('_', ' ')->title() }}</span>
        </div>

        <nav class="checkout-stepper order-stepper" aria-label="Tahapan pemesanan">
            <ol>
                <li class="is-complete">
                    <a href="{{ route('pembeli.cart') }}"><span>1</span><strong>Keranjang</strong></a>
                </li>
                <li class="is-complete">
                    <span>2</span><strong>Data &amp; Pembayaran</strong>
                </li>
                <li class="is-current" aria-current="step">
                    <span>3</span><strong>Konfirmasi</strong>
                </li>
            </ol>
        </nav>

        <section class="order-detail-panel">
            <h2>Produk Pesanan</h2>
            @foreach ($order->detailPesanan as $item)
                <div class="checkout-item">
                    <span class="checkout-item-quantity">{{ $item->jumlah }}&times;</span>
                    <span class="checkout-item-name">{{ $item->produk->nama_produk }}</span>
                    <span class="order-unit-price">Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }} / item</span>
                    <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                </div>
            @endforeach
            <div class="summary-total order-total"><span>Total pesanan</span><strong>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</strong></div>
        </section>

        <section class="order-detail-panel payment-detail-panel">
            <h2>Pembayaran &amp; Pengambilan</h2>
            <div class="order-card-details">
                <span>Metode</span>
                <strong>{{ $order->pembayaran?->metode_pembayaran ? str($order->pembayaran->metode_pembayaran)->replace('_', ' ')->title() : 'Belum tersedia' }}</strong>
            </div>
            <div class="order-card-details">
                <span>Status pembayaran</span>
                <strong>{{ $order->pembayaran?->status_pembayaran ? str($order->pembayaran->status_pembayaran)->replace('_', ' ')->title() : 'Belum tersedia' }}</strong>
            </div>
            @if ($order->nama_pengambil)
                <div class="order-card-details">
                    <span>Nama pengambil</span>
                    <strong>{{ $order->nama_pengambil }}</strong>
                </div>
            @endif
            @if ($order->no_hp_pengambil)
                <div class="order-card-details">
                    <span>Kontak pengambil</span>
                    <strong>{{ $order->no_hp_pengambil }}</strong>
                </div>
            @endif
            @if ($order->catatan_pesanan)
                <div class="order-card-details">
                    <span>Catatan untuk warung</span>
                    <strong>{{ $order->catatan_pesanan }}</strong>
                </div>
            @endif
            <p class="checkout-pickup-note">Ambil pesanan langsung di Warung Tri. Layanan pengiriman tidak tersedia.</p>
            <div class="order-pickup-details">
                <a href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">{{ $pickup['address'] }}</a>
                <span>Setiap Hari: {{ $pickup['hours'] }}</span>
                <a href="tel:{{ $pickupPhoneLink }}">{{ $pickup['phone'] }}</a>
            </div>
        </section>

        <a class="text-link back-orders-link" href="{{ route('pembeli.orders.index') }}">&larr; Kembali ke Riwayat Pesanan</a>
    </main>
@endsection
