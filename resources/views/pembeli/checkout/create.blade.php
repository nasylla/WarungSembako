@extends('layouts.pembeli')

@section('title', 'Checkout - WARUNGTRI')

@section('content')
    @php
        $items = $cart?->detailKeranjang ?? collect();
        $totalCents = $items->sum(fn ($item) => \App\Support\Money::toCents($item->produk->harga) * (int) $item->jumlah);
        $pickupPhoneLink = preg_replace('/[^0-9+]/', '', $pickup['phone']);
    @endphp

    <main class="store-main">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <a href="{{ route('pembeli.cart') }}">Keranjang</a><span>/</span>
            <span>Checkout</span>
        </nav>

        <div class="page-intro">
            <p class="section-kicker">Satu langkah lagi</p>
            <h1>Keranjang &amp; Konfirmasi Checkout</h1>
            <p>Lengkapi data pengambil dan periksa kembali pesanan sebelum dikonfirmasi.</p>
        </div>

        <nav class="checkout-stepper" aria-label="Tahapan pemesanan">
            <ol>
                <li class="is-complete">
                    <a href="{{ route('pembeli.cart') }}"><span>1</span><strong>Keranjang</strong></a>
                </li>
                <li class="is-current" aria-current="step">
                    <span>2</span><strong>Data &amp; Pembayaran</strong>
                </li>
                <li>
                    <span>3</span><strong>Konfirmasi</strong>
                </li>
            </ol>
        </nav>

        @if ($items->isEmpty())
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true">&#9635;</span>
                <h2>Belum ada produk untuk checkout</h2>
                <p>Tambahkan produk ke keranjang terlebih dahulu.</p>
                <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Kembali ke Katalog</a>
            </div>
        @else
            <div class="checkout-layout">
                <div class="checkout-main-column">
                    <section class="checkout-panel">
                        <div class="checkout-section-heading">
                            <span>1</span>
                            <div><h2>Daftar Belanja Sembako</h2><p>Pastikan jumlah dan ketersediaan produk sudah sesuai.</p></div>
                        </div>
                        <div class="checkout-items">
                            @foreach ($items as $item)
                                @php
                                    $unitCents = \App\Support\Money::toCents($item->produk->harga);
                                    $subtotalCents = $unitCents * (int) $item->jumlah;
                                @endphp
                                <article class="checkout-cart-item">
                                    <div class="checkout-cart-item-copy">
                                        <span class="cart-item-category">{{ $item->produk->kategori?->nama_kategori ?? 'Produk WARUNGTRI' }}</span>
                                        <h3>{{ $item->produk->nama_produk }}</h3>
                                        <span class="checkout-unit-price">Rp {{ number_format(\App\Support\Money::fromCents($unitCents), 0, ',', '.') }} / item</span>
                                        <span class="checkout-stock {{ $item->produk->stok >= $item->jumlah ? '' : 'is-low' }}">
                                            {{ $item->produk->stok > 0 ? 'Stok tersedia: '.$item->produk->stok : 'Stok habis' }}
                                        </span>
                                    </div>
                                    <div class="checkout-cart-item-actions">
                                        <div class="checkout-quantity-control" aria-label="Jumlah {{ $item->produk->nama_produk }}">
                                            <form method="POST" action="{{ route('pembeli.cart.update', $item->getKey()) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="return_to" value="checkout">
                                                <button type="submit" name="jumlah" value="{{ max(1, (int) $item->jumlah - 1) }}" aria-label="Kurangi jumlah {{ $item->produk->nama_produk }}" @disabled($item->jumlah <= 1)>−</button>
                                            </form>
                                            <output>{{ $item->jumlah }}</output>
                                            <form method="POST" action="{{ route('pembeli.cart.update', $item->getKey()) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="return_to" value="checkout">
                                                <button type="submit" name="jumlah" value="{{ (int) $item->jumlah + 1 }}" aria-label="Tambah jumlah {{ $item->produk->nama_produk }}" @disabled($item->jumlah >= $item->produk->stok)>+</button>
                                            </form>
                                        </div>
                                        <strong class="checkout-line-subtotal">Rp {{ number_format(\App\Support\Money::fromCents($subtotalCents), 0, ',', '.') }}</strong>
                                        <form method="POST" action="{{ route('pembeli.cart.remove', $item->getKey()) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return_to" value="checkout">
                                            <button class="remove-button" type="submit" aria-label="Hapus {{ $item->produk->nama_produk }} dari keranjang">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                <span class="sr-only">Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                    @if ($item->produk->stok < $item->jumlah)
                                        <p class="inline-error checkout-stock-warning">Stok berubah. Kurangi jumlah atau hapus produk sebelum membuat pesanan.</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>

                    <section class="checkout-panel">
                        <div class="checkout-section-heading">
                            <span>2</span>
                            <div><h2>Data Pengambil Pesanan</h2><p>Isi kontak yang dapat dihubungi saat pesanan siap.</p></div>
                        </div>
                        <div class="pickup-form-grid">
                            <label class="checkout-field">
                                <span>Nama Lengkap Pemesan</span>
                                <input form="checkout-form" type="text" name="nama_pengambil" value="{{ old('nama_pengambil', auth()->user()->nama) }}" maxlength="100" autocomplete="name" required>
                                @error('nama_pengambil')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="checkout-field">
                                <span>Nomor WhatsApp / Kontak Aktif</span>
                                <input form="checkout-form" type="tel" name="no_hp_pengambil" value="{{ old('no_hp_pengambil', auth()->user()->no_hp) }}" maxlength="25" autocomplete="tel" required>
                                @error('no_hp_pengambil')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="checkout-field checkout-note-field">
                                <span>Catatan Khusus untuk Warung <small>(opsional)</small></span>
                                <textarea form="checkout-form" name="catatan_pesanan" rows="3" maxlength="500" placeholder="Contoh: mohon pilih telur yang tidak retak">{{ old('catatan_pesanan') }}</textarea>
                                @error('catatan_pesanan')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>
                    </section>

                    <section class="pickup-time-banner">
                        <span class="pickup-time-icon" aria-hidden="true">&#9201;</span>
                        <div>
                            <h2>Waktu Penyiapan Kilat: 10–15 Menit</h2>
                            <p>Pesanan disiapkan oleh Warung Tri dan dapat diambil setelah status pesanan dikonfirmasi.</p>
                        </div>
                    </section>
                </div>

                <aside class="checkout-sidebar">
                    <section class="checkout-pickup-alert" role="note">
                        <span class="checkout-alert-icon" aria-hidden="true">!</span>
                        <div>
                            <strong>PERHATIAN PENTING</strong>
                            <p>Pesanan wajib diambil langsung di {{ $pickup['name'] }}. Tidak tersedia layanan pengiriman atau kurir.</p>
                            <a href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">{{ $pickup['address'] }}</a>
                            <small>{{ $pickup['hours'] }} &middot; <a href="tel:{{ $pickupPhoneLink }}">{{ $pickup['phone'] }}</a></small>
                        </div>
                    </section>

                    <section class="checkout-panel checkout-payment-panel">
                        <h2>Metode Pembayaran</h2>
                        <p class="payment-panel-intro">Pilih kenyamanan cara pelunasan pesanan Anda.</p>
                        <form id="checkout-form" method="POST" action="{{ route('pembeli.checkout.store') }}">
                            @csrf
                            <fieldset class="checkout-payment-methods">
                                <label class="payment-option">
                                    <input type="radio" name="metode_pembayaran" value="tunai_saat_ambil" @checked(! $qrisEnabled || old('metode_pembayaran', 'tunai_saat_ambil') !== 'qris') required>
                                    <span class="payment-option-icon" aria-hidden="true">&#9636;</span>
                                    <span><strong>Tunai di Warung</strong><small>Bayar langsung saat mengambil pesanan.</small></span>
                                </label>
                                @if ($qrisEnabled)
                                    <label class="payment-option">
                                        <input type="radio" name="metode_pembayaran" value="qris" @checked(old('metode_pembayaran') === 'qris')>
                                        <span class="payment-option-icon" aria-hidden="true">&#9646;</span>
                                        <span><strong>QRIS</strong><small>Gunakan kode QRIS resmi Warung Tri.</small></span>
                                    </label>
                                    <div class="payment-instructions" data-payment-instructions="qris" hidden>
                                        <strong>Pembayaran QRIS</strong>
                                        <p>Bayar menggunakan kode QRIS resmi berikut, lalu tunjukkan bukti pembayaran kepada petugas warung.</p>
                                        <pre class="qris-code">{{ config('warungtri.payments.qris_code') }}</pre>
                                    </div>
                                @else
                                    <div class="payment-option payment-option-disabled" aria-disabled="true">
                                        <span class="payment-disabled-radio" aria-hidden="true"></span>
                                        <span class="payment-option-icon" aria-hidden="true">&#9646;</span>
                                        <span><strong>QRIS</strong><small>Belum tersedia karena kode QRIS resmi belum dikonfigurasi.</small></span>
                                    </div>
                                @endif
                            </fieldset>
                            <div class="payment-instructions" data-payment-instructions="tunai_saat_ambil">
                                <strong>Instruksi pembayaran</strong>
                                <p>Siapkan pembayaran tunai dan lunasi langsung di kasir Warung Tri saat pengambilan.</p>
                            </div>
                        </form>
                    </section>

                    <section class="cart-summary checkout-summary">
                        <h2>Rincian Pembayaran</h2>
                        <div class="summary-row"><span>Subtotal produk</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                        <div class="summary-row"><span>Biaya layanan &amp; kemasan</span><strong>Rp 0 (Gratis)</strong></div>
                        <div class="summary-row"><span>Biaya pengiriman</span><strong>Rp 0 (Ambil mandiri)</strong></div>
                        <div class="summary-total"><span>Total pembayaran</span><strong>Rp {{ number_format(\App\Support\Money::fromCents($totalCents), 0, ',', '.') }}</strong></div>
                        <button class="button button-primary button-full checkout-submit" type="submit" form="checkout-form">Konfirmasi &amp; Buat Pesanan</button>
                        <p class="checkout-consent">Dengan menekan tombol di atas, Anda menyetujui untuk mengambil barang langsung di Warung Tri.</p>
                        <p class="checkout-safety-note"><span aria-hidden="true">&#128274;</span> Transaksi aman <span aria-hidden="true">&bull;</span> Stok terjamin</p>
                        <a class="text-link summary-back-link" href="{{ route('pembeli.cart') }}">&larr; Kembali ke Keranjang</a>
                        <p class="summary-note">Stok diperiksa kembali dan dikurangi hanya setelah pesanan berhasil dibuat.</p>
                    </section>
                </aside>
            </div>
        @endif
    </main>

    <script>
        const paymentOptions = document.querySelectorAll('input[name="metode_pembayaran"]');
        const paymentInstructions = document.querySelectorAll('[data-payment-instructions]');

        const updatePaymentInstructions = () => {
            const selectedPayment = document.querySelector('input[name="metode_pembayaran"]:checked')?.value;

            paymentInstructions.forEach((instruction) => {
                instruction.hidden = instruction.dataset.paymentInstructions !== selectedPayment;
            });
        };

        paymentOptions.forEach((option) => {
            option.addEventListener('change', updatePaymentInstructions);
        });

        updatePaymentInstructions();
    </script>
@endsection
