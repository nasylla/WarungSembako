@extends('layouts.pemilik')

@section('title', 'Pengelolaan Stok - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Inventaris & Logistik')
@section('header', 'Pengelolaan Stok & Mutasi')

@section('content')
    @php
        $mutatingProduct = request()->filled('mutasi')
            ? $products->first(fn ($product) => (string) $product->getKey() === (string) request()->query('mutasi'))
            : null;
    @endphp

    <section class="admin-page-heading">
        <div>
            <p>Inventaris Sembako</p>
            <h2>Stok &amp; Mutasi</h2>
            <span>Catat stok masuk, stok keluar, atau penyesuaian jumlah.</span>
        </div>
    </section>

    @if ($mutatingProduct)
        <section class="admin-action-layout">
            <article class="admin-form-card admin-action-form">
                <div class="admin-profile-card-heading">
                    <div>
                        <h3>Mutasi Stok</h3>
                        <p>{{ $mutatingProduct->nama_produk }} · Stok saat ini {{ $mutatingProduct->stok }} {{ $mutatingProduct->satuan ?: 'satuan' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('pemilik.stok.mutate', $mutatingProduct) }}">
                    @csrf
                    <div class="admin-form-fields">
                        <div class="admin-field">
                            <label for="jenis_perubahan">Jenis Mutasi</label>
                            <select id="jenis_perubahan" name="jenis_perubahan" required>
                                <option value="masuk">Stok masuk</option>
                                <option value="keluar">Stok keluar</option>
                                <option value="penyesuaian">Penyesuaian</option>
                            </select>
                            @error('jenis_perubahan')
                                <small class="admin-field-error">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="admin-field">
                            <label for="jumlah">Jumlah</label>
                            <input id="jumlah" name="jumlah" type="number" min="0" step="1" value="{{ old('jumlah') }}" required>
                            @error('jumlah')
                                <small class="admin-field-error">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="admin-field admin-field-full">
                            <label for="keterangan">Keterangan</label>
                            <input id="keterangan" name="keterangan" type="text" maxlength="500" value="{{ old('keterangan', 'Mutasi stok '.$mutatingProduct->nama_produk) }}" required>
                            @error('keterangan')
                                <small class="admin-field-error">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                    <div class="admin-actions admin-form-actions">
                        <a class="admin-button admin-button-outline" href="{{ route('pemilik.stok.index') }}">Batal</a>
                        <button class="admin-button" type="submit">Simpan Mutasi</button>
                    </div>
                </form>
            </article>
        </section>
    @else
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
                                <a class="admin-button admin-button-small admin-button-outline" href="{{ route('pemilik.stok.index', ['mutasi' => $product->getKey()]) }}">Mutasi</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="admin-empty">Produk stok tidak ditemukan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">{{ $products->links('vendor.pagination.storefront') }}</div>
    </section>

    <section class="admin-form-card admin-section-spacing">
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
    @endif
@endsection
