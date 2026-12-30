@extends('layouts.pemilik')

@section('title', 'Detail Pesanan - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Pesanan / Detail')
@section('header', 'Detail Pesanan')

@section('content')
    <section class="admin-page-heading">
        <div><p>Pesanan Pelanggan</p><h2>#WT-{{ str_pad((string) $order->getKey(), 5, '0', STR_PAD_LEFT) }}</h2></div>
        <div class="admin-actions"><a class="admin-button admin-button-outline" href="{{ route('pemilik.pesanan.index') }}">Kembali</a></div>
    </section>

    <section class="admin-detail-grid">
        <article class="admin-form-card">
            <h3>Pembeli</h3>
            <div class="admin-history-list">
                <div><strong>{{ $order->user?->nama ?? 'Tidak diketahui' }}</strong></div>
                <div>{{ $order->user?->email ?? '-' }}</div>
                <div>{{ $order->user?->no_hp ?? '-' }}</div>
                <div>{{ $order->tanggal_pesanan }}</div>
            </div>
        </article>

        <article class="admin-form-card">
            <h3>Ubah Status Pesanan</h3>
            <form method="POST" action="{{ route('pemilik.pesanan.status', $order) }}">
                @csrf @method('PATCH')
                <div class="admin-field"><label for="status_pesanan">Status</label><select id="status_pesanan" name="status_pesanan" required><option value="menunggu_diproses" @selected($order->status_pesanan === 'menunggu_diproses')>Menunggu Diproses</option><option value="diproses" @selected($order->status_pesanan === 'diproses')>Diproses</option><option value="siap_diambil" @selected($order->status_pesanan === 'siap_diambil')>Siap Diambil</option><option value="selesai" @selected($order->status_pesanan === 'selesai')>Selesai</option><option value="dibatalkan" @selected($order->status_pesanan === 'dibatalkan')>Dibatalkan</option></select></div>
                <button class="admin-button admin-payment-section" type="submit">Simpan Status</button>
            </form>

            @if ($order->pembayaran)
                <div class="admin-section-spacing">
                    <h3>Pembayaran</h3>
                    <div>Metode: {{ $order->pembayaran->metode_pembayaran === 'qris' ? 'QRIS' : 'Tunai Saat Ambil' }}</div>
                    <div>Status: {{ ucfirst(str_replace('_', ' ', $order->pembayaran->status_pembayaran)) }}</div>
                    @if ($order->pembayaran->metode_pembayaran === 'qris' && $order->pembayaran->status_pembayaran !== 'dibayar' && blank($order->pembayaran->midtrans_order_id))
                        <form method="POST" action="{{ route('pemilik.pesanan.confirm-payment', $order) }}" class="admin-payment-section">@csrf<button class="admin-button" type="submit">Konfirmasi Pembayaran QRIS</button></form>
                    @endif
                </div>
            @endif
        </article>

        <article class="admin-form-card admin-full-span">
            <h3>Produk Pesanan</h3>
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Produk</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead><tbody>
                @foreach ($order->detailPesanan as $item)
                    <tr><td>{{ $item->produk?->nama_produk ?? 'Produk tidak tersedia' }}</td><td>{{ $item->jumlah }} {{ $item->produk?->satuan ?? '' }}</td><td>Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td><td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td></tr>
                @endforeach
                <tr><td colspan="3"><strong>Total Pesanan</strong></td><td><strong>Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}</strong></td></tr>
            </tbody></table></div>
        </article>
    </section>
@endsection
