@extends('layouts.pembeli')

@section('title', $product->nama_produk.' - WARUNGTRI')

@section('content')
    <main class="store-main">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <a href="{{ route('pembeli.catalog') }}">Katalog</a><span>/</span>
            @if ($product->kategori)
                <a href="{{ route('pembeli.catalog', ['kategori' => $product->kategori->getKey()]) }}">{{ $product->kategori->nama_kategori }}</a><span>/</span>
            @endif
            <span>{{ $product->nama_produk }}</span>
        </nav>

        <section class="product-detail-card">
            <div class="product-detail-media">
                <div class="product-detail-image-frame">
                    @if ($product->gambar)
                        <img
                            class="product-detail-image"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->gambar) }}"
                            alt="{{ $product->nama_produk }}"
                            fetchpriority="high"
                        >
                    @else
                        <div class="product-detail-placeholder" role="img" aria-label="Foto {{ $product->nama_produk }} belum tersedia">
                            <svg viewBox="0 0 120 120" aria-hidden="true"><path d="M31 44h58l-6 55H37l-6-55Z" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/><path d="M42 44c0-12 8-22 18-22s18 10 18 22M43 62h34M49 75h22" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                            <span>Foto produk belum tersedia</span>
                        </div>
                    @endif
                    <span class="product-detail-stock-badge {{ $product->stok > 0 ? 'stock-available' : 'stock-empty' }}">
                        {{ $product->stok > 0 ? 'Stok tersedia' : 'Stok habis' }}
                    </span>
                </div>
            </div>

            <div class="product-detail-copy">
                <section class="product-summary-panel">
                    <div class="product-summary-meta">
                        <p class="section-kicker">{{ $product->kategori?->nama_kategori ?? 'Kategori belum tersedia' }}</p>
                        <span class="detail-stock {{ $product->stok > 0 ? 'stock-available' : 'stock-empty' }}">
                            {{ $product->stok > 0 ? 'Stok tersedia: '.$product->stok : 'Stok habis' }}
                        </span>
                    </div>
                    <h1>{{ $product->nama_produk }}</h1>
                    <p class="detail-price">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</p>
                </section>

                <section class="detail-description">
                    <h2>Deskripsi Produk</h2>
                    <p>{{ $product->deskripsi ?: 'Deskripsi produk belum tersedia.' }}</p>
                </section>

                <form
                    method="POST"
                    action="{{ route('pembeli.cart.add', $product) }}"
                    class="product-purchase-panel"
                    data-product-purchase
                    @if (auth()->check() && auth()->user()->role === 'pembeli')
                        data-async-cart-add
                    @endif
                    data-unit-price-cents="{{ \App\Support\Money::toCents($product->harga) }}"
                >
                    @csrf
                    <div class="product-purchase-toolbar">
                        <div class="product-purchase-quantity">
                            <label for="product-quantity">Atur Jumlah Pembelian</label>
                            <div class="product-quantity-control">
                                <button type="button" data-quantity-step="-1" aria-label="Kurangi jumlah produk" @disabled($product->stok <= 0)>−</button>
                                <input
                                    id="product-quantity"
                                    type="number"
                                    name="jumlah"
                                    min="1"
                                    max="{{ max(1, $product->stok) }}"
                                    step="1"
                                    value="{{ old('jumlah', 1) }}"
                                    required
                                    @disabled($product->stok <= 0)
                                >
                                <button type="button" data-quantity-step="1" aria-label="Tambah jumlah produk" @disabled($product->stok <= 0)>+</button>
                            </div>
                        </div>
                        <div class="product-purchase-total">
                            <span>Total harga sementara</span>
                            <output data-product-total aria-live="polite">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</output>
                        </div>
                    </div>
                    <div class="product-detail-cta-row">
                        <button
                            class="button button-primary"
                            type="submit"
                            name="next_step"
                            value="stay"
                            @disabled($product->stok <= 0)
                        >Tambah ke Keranjang</button>
                        <button
                            class="button button-muted"
                            type="submit"
                            name="next_step"
                            value="checkout"
                            @disabled($product->stok <= 0)
                        >Beli Sekarang</button>
                    </div>
                    <div class="product-cart-feedback" data-cart-feedback role="status" aria-live="polite" hidden></div>
                    @error('jumlah') <p class="inline-error">{{ $message }}</p> @enderror
                </form>

                <aside class="product-pickup-note">
                    <strong>Info pengambilan pesanan</strong>
                    <p>Pesanan diambil langsung di warung. Layanan pengantaran tidak tersedia.</p>
                    <a href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">{{ $pickup['address'] }}</a>
                    <small>{{ $pickup['hours'] }}</small>
                </aside>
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

    <script>
        document.querySelectorAll('[data-product-purchase]').forEach((form) => {
            const quantityInput = form.querySelector('input[name="jumlah"]');
            const totalOutput = form.querySelector('[data-product-total]');
            const stepButtons = form.querySelectorAll('[data-quantity-step]');
            const unitPriceCents = Number(form.dataset.unitPriceCents);
            const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

            const updatePurchaseSummary = () => {
                const quantity = Number.parseInt(quantityInput.value, 10);

                if (!Number.isInteger(quantity)) {
                    return;
                }

                const minimum = Number(quantityInput.min);
                const maximum = Number(quantityInput.max);
                const safeQuantity = Math.min(maximum, Math.max(minimum, quantity));

                if (safeQuantity !== quantity) {
                    quantityInput.value = String(safeQuantity);
                }

                totalOutput.textContent = `Rp ${formatter.format(Math.round(unitPriceCents * safeQuantity / 100))}`;

                stepButtons.forEach((button) => {
                    const step = Number(button.dataset.quantityStep);
                    button.disabled = step < 0
                        ? safeQuantity <= minimum
                        : safeQuantity >= maximum;
                });
            };

            stepButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    quantityInput.value = String(Number(quantityInput.value) + Number(button.dataset.quantityStep));
                    updatePurchaseSummary();
                });
            });

            quantityInput.addEventListener('change', updatePurchaseSummary);
            updatePurchaseSummary();
        });

    </script>
    @include('pembeli.partials.cart-add-script')
@endsection
