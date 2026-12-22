@extends('layouts.pembeli')

@section('title', 'Pesanan #'.$order->getKey().' - WARUNGTRI')

@section('content')
    @php
        $pickup = config('warungtri.pickup');
        $pickupPhoneLink = preg_replace('/[^0-9+]/', '', $pickup['phone']);
        $payment = $order->pembayaran;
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

        <section
            class="order-detail-panel payment-detail-panel"
            @if ($payment?->metode_pembayaran === 'qris')
                data-qris-status-url="{{ route('pembeli.orders.payment-status', $order) }}"
            @endif
        >
            <h2>Pembayaran &amp; Pengambilan</h2>
            <div class="order-card-details">
                <span>Metode</span>
                <strong>{{ $payment?->metode_pembayaran ? str($payment->metode_pembayaran)->replace('_', ' ')->title() : 'Belum tersedia' }}</strong>
            </div>
            <div class="order-card-details">
                <span>Status pembayaran</span>
                <strong
                    data-qris-payment-status
                    data-status="{{ $payment?->status_pembayaran }}"
                    aria-live="polite"
                >{{ $payment?->status_pembayaran ? str($payment->status_pembayaran)->replace('_', ' ')->title() : 'Belum tersedia' }}</strong>
            </div>
            @if ($payment?->metode_pembayaran === 'qris' && $payment->midtrans_order_id)
                <div
                    class="payment-instructions order-payment-instructions order-payment-status-success"
                    data-qris-payment-success
                    role="status"
                    @if ($payment->status_pembayaran !== 'dibayar') hidden @endif
                >
                    <strong>Pembayaran Berhasil!</strong>
                    <p>Pesanan ini sudah dibayar dan statusnya telah tercatat.</p>
                </div>
                <p class="payment-instructions" data-qris-polling-feedback role="status" hidden></p>
                @if ($payment->status_pembayaran === 'belum_dibayar' && $payment->qris_url)
                    <div class="payment-instructions order-payment-instructions" data-pending-qris role="status">
                        <strong>Menunggu pembayaran QRIS</strong>
                        <p>Pesanan #{{ $order->getKey() }} &middot; Total Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</p>
                        <img class="midtrans-qris-image" src="{{ $payment->qris_url }}" alt="QRIS pembayaran untuk pesanan #{{ $order->getKey() }}">
                        <button class="button button-primary" type="button" data-copy-qris-url>Salin URL QRIS</button>
                        <p class="qris-copy-feedback" data-qris-copy-feedback role="status" aria-live="polite" hidden></p>
                        <p>ID Transaksi: <strong data-qris-transaction-id>{{ $payment->midtrans_transaction_id ?? $payment->midtrans_order_id }}</strong></p>
                        <p>Scan QR dengan aplikasi pembayaran yang mendukung QRIS. Status diperiksa otomatis dan akan diperbarui setelah pembayaran terverifikasi.</p>
                    </div>
                @elseif ($payment->status_pembayaran === 'belum_dibayar')
                    <div class="payment-instructions order-payment-instructions" data-pending-qris>
                        <strong>QRIS belum tersedia</strong>
                        <p>Pesanan sudah dibuat, tetapi QRIS belum berhasil disiapkan. Coba buat QR kembali.</p>
                        <form method="POST" action="{{ route('pembeli.orders.qris.retry', $order) }}">
                            @csrf
                            <button class="button button-primary" type="submit">Coba Buat QRIS</button>
                        </form>
                    </div>
                @endif
            @endif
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

    <script>
        (() => {
            const qrisImage = document.querySelector('.midtrans-qris-image');
            const copyQrisUrlButton = document.querySelector('[data-copy-qris-url]');
            const copyQrisUrlFeedback = document.querySelector('[data-qris-copy-feedback]');

            if (qrisImage && copyQrisUrlButton && copyQrisUrlFeedback) {
                copyQrisUrlButton.addEventListener('click', async () => {
                    const qrisUrl = qrisImage.getAttribute('src');

                    if (!qrisUrl) {
                        copyQrisUrlFeedback.textContent = 'URL QRIS tidak tersedia.';
                        copyQrisUrlFeedback.hidden = false;

                        return;
                    }

                    let copySucceeded = false;

                    try {
                        await navigator.clipboard.writeText(qrisUrl);
                        copySucceeded = true;
                    } catch {
                        const temporaryField = document.createElement('textarea');
                        temporaryField.value = qrisUrl;
                        temporaryField.setAttribute('readonly', '');
                        temporaryField.style.position = 'fixed';
                        temporaryField.style.opacity = '0';
                        temporaryField.style.pointerEvents = 'none';
                        document.body.appendChild(temporaryField);
                        temporaryField.select();

                        try {
                            copySucceeded = document.execCommand('copy');
                        } catch {
                            copySucceeded = false;
                        } finally {
                            temporaryField.remove();
                        }
                    }

                    copyQrisUrlFeedback.textContent = copySucceeded
                        ? 'URL QRIS berhasil disalin.'
                        : 'URL QRIS gagal disalin. Silakan coba kembali.';
                    copyQrisUrlFeedback.hidden = false;
                });
            }

            const paymentPanel = document.querySelector('[data-qris-status-url]');
            const paymentStatus = document.querySelector('[data-qris-payment-status]');
            const paymentSuccessNotice = document.querySelector('[data-qris-payment-success]');
            const pendingQris = document.querySelector('[data-pending-qris]');
            const paymentPollingFeedback = document.querySelector('[data-qris-polling-feedback]');
            const transactionId = document.querySelector('[data-qris-transaction-id]');

            if (paymentPanel && paymentStatus?.dataset.status === 'belum_dibayar') {
                let isCheckingPayment = false;

                const checkPaymentStatus = async () => {
                    if (isCheckingPayment) {
                        return;
                    }

                    isCheckingPayment = true;

                    try {
                        const response = await fetch(paymentPanel.dataset.qrisStatusUrl, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store',
                        });

                        if (! response.ok) {
                            throw new Error('Status pembayaran belum dapat diperiksa.');
                        }

                        const result = await response.json();

                        if (
                            typeof result.status_pembayaran !== 'string'
                            || typeof result.status_pembayaran_label !== 'string'
                        ) {
                            throw new Error('Respons status pembayaran tidak valid.');
                        }

                        paymentStatus.dataset.status = result.status_pembayaran;
                        paymentStatus.textContent = result.status_pembayaran_label;

                        if (transactionId && result.midtrans_transaction_id) {
                            transactionId.textContent = result.midtrans_transaction_id;
                        }

                        if (paymentPollingFeedback) {
                            paymentPollingFeedback.hidden = true;
                            paymentPollingFeedback.textContent = '';
                        }

                        if (result.status_pembayaran === 'dibayar') {
                            if (paymentSuccessNotice) {
                                paymentSuccessNotice.hidden = false;
                            }

                            if (pendingQris) {
                                pendingQris.hidden = true;
                            }

                            window.clearInterval(paymentStatusInterval);
                        } else if (result.status_pembayaran !== 'belum_dibayar') {
                            if (pendingQris) {
                                pendingQris.hidden = true;
                            }

                            window.clearInterval(paymentStatusInterval);
                        }
                    } catch {
                        if (paymentPollingFeedback) {
                            paymentPollingFeedback.textContent = 'Status belum dapat diperbarui. Sistem akan mencoba kembali.';
                            paymentPollingFeedback.hidden = false;
                        }
                    } finally {
                        isCheckingPayment = false;
                    }
                };

                const paymentStatusInterval = window.setInterval(checkPaymentStatus, 5000);
                window.addEventListener('pagehide', () => {
                    window.clearInterval(paymentStatusInterval);
                }, { once: true });
                checkPaymentStatus();
            }
        })();
    </script>
@endsection
