@extends('layouts.pemilik')

@section('title', 'Pengelolaan Stok - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Inventaris & Logistik')
@section('header', 'Pengelolaan Stok & Mutasi')

@section('content')
    <section class="admin-page-heading">
        <div>
            <p>Inventaris Sembako</p>
            <h2>Pengelolaan Stok &amp; Mutasi</h2>
            <span>Catat stok masuk, keluar, dan penyesuaian melalui riwayat stok yang tersimpan.</span>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-toolbar">
            <form method="GET" action="{{ route('pemilik.stok.index') }}">
                <div class="admin-field">
                    <label for="q">Cari produk</label>
                    <input class="admin-search-input" id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama produk">
                </div>
                <div class="admin-field">
                    <label for="stok">Status stok</label>
                    <select id="stok" name="stok">
                        <option value="semua" @selected($stockFilter === 'semua')>Semua stok</option>
                        <option value="tersedia" @selected($stockFilter === 'tersedia')>Tersedia</option>
                        <option value="menipis" @selected($stockFilter === 'menipis')>Menipis</option>
                        <option value="habis" @selected($stockFilter === 'habis')>Habis</option>
                    </select>
                </div>
                <button class="admin-button" type="submit">Cari</button>
            </form>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Produk</th><th>Kategori</th><th>Stok Saat Ini</th><th>Status</th><th>Mutasi Cepat</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="admin-product-cell">
                                    <div class="admin-product-image">
                                        @if ($product->gambar)<img src="{{ asset('storage/'.$product->gambar) }}" alt="{{ $product->nama_produk }}">@endif
                                    </div>
                                    <div><strong>{{ $product->nama_produk }}</strong><small>{{ $product->satuan ?: 'Satuan belum diatur' }}</small></div>
                                </div>
                            </td>
                            <td><span class="admin-category">{{ $product->kategori?->nama_kategori ?? 'Tanpa kategori' }}</span></td>
                            <td class="{{ $product->stok === 0 ? 'admin-stock-empty' : ($product->stok <= 5 ? 'admin-stock-low' : '') }}">{{ $product->stok }} {{ $product->satuan ?: '' }}</td>
                            <td>{{ $product->stok === 0 ? 'Habis' : ($product->stok <= 5 ? 'Stok Menipis' : 'Tersedia') }}</td>
                            <td>
                                <details>
                                    <summary class="admin-button admin-button-small admin-button-outline">Buat Mutasi</summary>
                                    <form method="POST" action="{{ route('pemilik.stok.mutate', $product) }}" style="margin-top:8px">
                                        @csrf
                                        <div class="admin-form-fields">
                                            <div class="admin-field">
                                                <label for="jenis-{{ $product->getKey() }}">Jenis</label>
                                                <select id="jenis-{{ $product->getKey() }}" name="jenis_perubahan" required>
                                                    <option value="masuk">Stok masuk</option>
                                                    <option value="keluar">Stok keluar</option>
                                                    <option value="penyesuaian">Penyesuaian</option>
                                                </select>
                                            </div>
                                            <div class="admin-field">
                                                <label for="jumlah-{{ $product->getKey() }}">Jumlah</label>
                                                <input id="jumlah-{{ $product->getKey() }}" name="jumlah" type="number" min="0" step="1" required>
                                            </div>
                                            <div class="admin-field admin-field-full">
                                                <label for="keterangan-{{ $product->getKey() }}">Keterangan</label>
                                                <input id="keterangan-{{ $product->getKey() }}" name="keterangan" type="text" maxlength="500" value="Mutasi stok {{ $product->nama_produk }}" required>
                                            </div>
                                        </div>
                                        <button class="admin-button admin-button-small" type="submit">Simpan Mutasi</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="admin-empty">Produk stok tidak ditemukan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">{{ $products->links() }}</div>
    </section>

    <section class="admin-form-card" style="margin-top:16px">
        <h3>Riwayat Perubahan Stok</h3>
        @if ($histories->isEmpty())
            <div class="admin-empty">Belum ada riwayat perubahan stok.</div>
        @else
            <div class="admin-history-list">
                @foreach ($histories as $history)
                    <div class="admin-history-item">
                        <strong>{{ ucfirst($history->jenis_perubahan) }}</strong>
                        <span>{{ $history->produk?->nama_produk ?? 'Produk tidak tersedia' }} · {{ $history->keterangan }} · {{ $history->stok_sebelum }} → {{ $history->stok_sesudah }}</span>
                        <span>{{ $history->tanggal_perubahan }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
