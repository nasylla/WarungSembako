@extends('layouts.pembeli')

@section('title', 'Keranjang - WARUNGTRI')

@section('content')
    @php
        $items = $cart?->detailKeranjang ?? collect();
        $totalCents = $items->sum(fn ($item) => \App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah);
    @endphp

    <main class="store-main">
        <div class="page-intro">
            <p class="section-kicker">Periksa pilihan Anda</p>
            <h1>Keranjang Belanja</h1>
            <p>Pesanan diambil langsung di Warung Tri.</p>
        </div>

        @if ($items->isNotEmpty())
            <div class="cart-layout">
                <section class="cart-items" aria-label="Produk di keranjang">
                    @foreach ($items as $item)
                        <article class="cart-item">
                            <a class="cart-product-art" href="{{ route('pembeli.products.show', $item->produk) }}" aria-hidden="true">
                                <span>W</span>
                            </a>
                            <div class="cart-item-info">
                                <p class="section-kicker">{{ $item->produk->kategori?->nama_kategori ?? 'Produk WARUNGTRI' }}</p>
                                <a class="cart-item-title" href="{{ route('pembeli.products.show', $item->produk) }}">{{ $item->produk->nama_produk }}</a>
                                <span class="cart-item-unit-price">Rp {{ number_format((float) $item->produk->harga, 0, ',', '.') }} / item</span>
                            </div>
                            <div class="cart-item-controls">
                                <form method="POST" action="{{ route('pembeli.cart.update', $item->getKey()) }}" class="cart-quantity-form">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="quantity-{{ $item->getKey() }}">Jumlah {{ $item->produk->nama_produk }}</label>
                                    <input id="quantity-{{ $item->getKey() }}" type="number" name="jumlah" min="1" max="{{ max(1, $item->produk->stok) }}" value="{{ $item->jumlah }}">
                                    <button class="button button-muted" type="submit">Perbarui</button>
                                </form>
                                <form method="POST" action="{{ route('pembeli.cart.remove', $item->getKey()) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="remove-button" type="submit">Hapus</button>
                                </form>
                            </div>
                            <strong class="cart-item-subtotal">Rp {{ number_format(\App\Support\Money::fromCents(\App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah), 0, ',', '.') }}</strong>
                            @if ($item->produk->stok < $item->jumlah)
                                <p class="inline-error cart-stock-warning">Stok berubah. Perbarui jumlah sebelum checkout.</p>
                            @endif
                        </article>
                    @endforeach
                </section>

                <aside class="cart-summary">
                    <h2>Ringkasan Pesanan</h2>
                    <div class="summary-row"><span>Subtotal produk</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                    <div class="summary-row"><span>Pengambilan</span><strong>Langsung di warung</strong></div>
                    <div class="summary-total"><span>Total</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                    <a class="button button-primary button-full" href="{{ route('pembeli.checkout') }}">Lanjut ke Checkout <span aria-hidden="true">&rarr;</span></a>
                    <a class="text-link summary-back-link" href="{{ route('pembeli.catalog') }}">&larr; Lanjut Belanja</a>
                    <p class="summary-note">Total akan dikonfirmasi kembali sebelum pesanan dibuat.</p>
                </aside>
            </div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true">&#9635;</span>
                <h2>Keranjang Anda masih kosong</h2>
                <p>Jelajahi katalog untuk menambahkan kebutuhan harian.</p>
                <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Lihat Katalog</a>
            </div>
        @endif
    </main>
@endsection
