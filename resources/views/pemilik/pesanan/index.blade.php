@extends('layouts.pemilik')

@section('title', 'Pengelolaan Pesanan - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Antrean Pesanan')
@section('header', 'Pengelolaan Pesanan')

@section('content')
    <section class="admin-page-heading">
        <div><p>Pesanan Pembeli</p><h2>Daftar Pesanan</h2><span>Periksa pesanan masuk, pembayaran, dan proses pengambilan.</span></div>
    </section>

    <section class="admin-panel">
        <div class="admin-toolbar">
            <form method="GET" action="{{ route('pemilik.pesanan.index') }}">
                <div class="admin-field"><label for="q">Cari pesanan</label><input class="admin-search-input" id="q" name="q" type="search" value="{{ $search }}" placeholder="Kode atau nama pembeli"></div>
                <div class="admin-field"><label for="status">Status pesanan</label><select id="status" name="status"><option value="semua" @selected($statusFilter === 'semua')>Semua Status</option><option value="menunggu_diproses" @selected($statusFilter === 'menunggu_diproses')>Menunggu Diproses</option><option value="diproses" @selected($statusFilter === 'diproses')>Diproses</option><option value="siap_diambil" @selected($statusFilter === 'siap_diambil')>Siap Diambil</option><option value="selesai" @selected($statusFilter === 'selesai')>Selesai</option><option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option></select></div>
                <button class="admin-button" type="submit">Cari</button>
            </form>
        </div>

        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Pesanan</th><th>Pembeli</th><th>Produk</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><strong>#WT-{{ str_pad((string) $order->getKey(), 5, '0', STR_PAD_LEFT) }}</strong><br><small>{{ $order->tanggal_pesanan }}</small></td>
                    <td>{{ $order->user?->nama ?? 'Tidak diketahui' }}</td>
                    <td>{{ $order->detailPesanan->sum('jumlah') }} item</td>
                    <td>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</td>
                    <td>{{ $order->pembayaran?->metode_pembayaran === 'qris' ? 'QRIS' : 'Tunai Saat Ambil' }}<br><small>{{ ucfirst(str_replace('_', ' ', $order->pembayaran?->status_pembayaran ?? 'belum_dibayar')) }}</small></td>
                    <td><span class="admin-category">{{ ucfirst(str_replace('_', ' ', $order->status_pesanan)) }}</span></td>
                    <td><a class="admin-button admin-button-small admin-button-outline" href="{{ route('pemilik.pesanan.show', $order) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="admin-empty">Belum ada pesanan yang sesuai.</div></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="admin-pagination">{{ $orders->links('vendor.pagination.storefront') }}</div>
    </section>
@endsection
