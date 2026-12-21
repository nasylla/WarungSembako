@extends('layouts.pemilik')

@section('title', 'Laporan Penjualan - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Laporan Penjualan')
@section('header', 'Laporan Penjualan')

@section('content')
    <section class="admin-page-heading">
        <div><p>Ringkasan Periode</p><h2>Laporan Penjualan &amp; Omzet</h2><span>Pilih periode untuk melihat transaksi, produk terjual, dan status pembayaran.</span></div>
        <a class="admin-button" href="{{ route('pemilik.laporan.export', ['mulai' => $startDate, 'akhir' => $endDate]) }}">Unduh Excel</a>
    </section>

    <section class="admin-panel" style="margin-bottom:16px">
        <div class="admin-toolbar">
            <form method="GET" action="{{ route('pemilik.laporan.index') }}">
                <div class="admin-field"><label for="mulai">Tanggal mulai</label><input id="mulai" name="mulai" type="date" value="{{ $startDate }}"></div>
                <div class="admin-field"><label for="akhir">Tanggal akhir</label><input id="akhir" name="akhir" type="date" value="{{ $endDate }}"></div>
                <button class="admin-button" type="submit">Tampilkan</button>
            </form>
        </div>
    </section>

    <section class="admin-stats">
        <article class="admin-stat"><span>Total Penjualan</span><strong>Rp {{ number_format($totalSales, 0, ',', '.') }}</strong><small>Periode terpilih</small></article>
        <article class="admin-stat"><span>Total Transaksi</span><strong>{{ $totalOrders }}</strong><small>Pesanan aktif</small></article>
        <article class="admin-stat"><span>Produk Terjual</span><strong>{{ $totalItems }}</strong><small>Item seluruh pesanan</small></article>
        <article class="admin-stat"><span>Pembayaran</span><strong>{{ $paidOrders }}</strong><small>Pesanan berstatus dibayar</small></article>
    </section>

    <section class="admin-form-grid">
        <article class="admin-form-card">
            <h3>Produk Terlaris</h3>
            @if ($productSales->isEmpty())
                <div class="admin-empty">Belum ada produk terjual pada periode ini.</div>
            @else
                <div class="admin-history-list">
                    @foreach ($productSales as $index => $sale)
                        <div class="admin-history-item"><strong>{{ $index + 1 }}</strong><span>{{ $sale['nama_produk'] }} · {{ $sale['kategori'] }}<br>{{ $sale['jumlah'] }} item</span><span>Rp {{ number_format($sale['total'], 0, ',', '.') }}</span></div>
                    @endforeach
                </div>
            @endif
        </article>

        <article class="admin-form-card">
            <h3>Ringkasan Transaksi</h3>
            <div class="admin-history-list">
                @foreach ($orders->take(8) as $order)
                    <div class="admin-history-item"><strong>#{{ $order->getKey() }}</strong><span>{{ ucfirst(str_replace('_', ' ', $order->status_pesanan)) }}</span><span>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</span></div>
                @endforeach
                @if ($orders->isEmpty())<div class="admin-empty">Belum ada transaksi pada periode ini.</div>@endif
            </div>
        </article>
    </section>
@endsection
