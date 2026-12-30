@extends('layouts.pembeli')

@section('title', 'Riwayat Pesanan - WARUNGTRI')

@section('content')
    <main class="store-main">
        <div class="page-intro">
            <p class="section-kicker">Belanja Anda</p>
            <h1>Riwayat Pesanan</h1>
            <p>Lihat status, pembayaran, dan detail pesanan.</p>
        </div>

        @if ($orders->isNotEmpty())
            <div class="order-list">
                @foreach ($orders as $order)
                    <article class="order-card">
                        <div class="order-card-heading">
                            <div>
                                <span class="section-kicker">Pesanan #{{ $order->getKey() }}</span>
                                <strong>{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}</strong>
                            </div>
                            <span class="order-status">{{ str($order->status_pesanan)->replace('_', ' ')->title() }}</span>
                        </div>
                        <div class="order-card-details">
                            <span>{{ $order->detailPesanan->sum('jumlah') }} item</span>
                            <span>{{ $order->pembayaran?->metode_pembayaran ? str($order->pembayaran->metode_pembayaran)->replace('_', ' ')->title() : 'Metode belum tersedia' }}</span>
                            <strong>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</strong>
                        </div>
                        <a class="text-link" href="{{ route('pembeli.orders.show', $order) }}">Lihat Detail <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"/></svg></a>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        @else
            <div class="empty-state">
                <span class="empty-state-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M7 11h10M7 15h7"/></svg></span>
                <h2>Belum ada riwayat pesanan</h2>
                <p>Pesanan yang berhasil dibuat akan tampil di sini.</p>
                <a class="button button-primary" href="{{ route('pembeli.catalog') }}">Mulai Belanja</a>
            </div>
        @endif
    </main>
@endsection
