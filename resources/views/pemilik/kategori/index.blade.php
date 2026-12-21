@extends('layouts.pemilik')

@section('title', 'Pengelolaan Kategori - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Kategori Produk')
@section('header', 'Pengelolaan Kategori')

@section('content')
    <section class="admin-page-heading">
        <div><p>Katalog Sembako</p><h2>Pengelolaan Kategori Produk</h2><span>Kelola kelompok produk agar katalog mudah dipindai dan difilter.</span></div>
        <div class="admin-actions"><span class="admin-category">{{ $totalCategories }} kategori</span></div>
    </section>

    <section class="admin-form-grid">
        <article class="admin-panel">
            <div class="admin-toolbar">
                <form method="GET" action="{{ route('pemilik.kategori.index') }}">
                    <div class="admin-field"><label for="q">Cari kategori</label><input class="admin-search-input" id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama kategori"></div>
                    <div class="admin-field"><label for="status">Penggunaan</label><select id="status" name="status"><option value="semua" @selected($statusFilter === 'semua')>Semua kategori</option><option value="terpakai" @selected($statusFilter === 'terpakai')>Memiliki produk</option><option value="kosong" @selected($statusFilter === 'kosong')>Belum memiliki produk</option></select></div>
                    <button class="admin-button" type="submit">Cari</button>
                </form>
            </div>
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Nama Kategori</th><th>Jumlah Produk</th><th>Aksi</th></tr></thead><tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td><strong>{{ $category->nama_kategori }}</strong></td>
                        <td>{{ $category->produk_count }} produk</td>
                        <td>
                            <details>
                                <summary class="admin-button admin-button-small admin-button-outline">Edit</summary>
                                <form method="POST" action="{{ route('pemilik.kategori.update', $category) }}" style="margin-top:8px">
                                    @csrf @method('PATCH')
                                    <div class="admin-field"><label for="kategori-{{ $category->getKey() }}">Nama kategori</label><input id="kategori-{{ $category->getKey() }}" name="nama_kategori" type="text" maxlength="100" value="{{ $category->nama_kategori }}" required></div>
                                    <button class="admin-button admin-button-small" type="submit">Simpan</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('pemilik.kategori.destroy', $category) }}" style="display:inline;margin-left:6px">
                                @csrf @method('DELETE')
                                <button class="admin-button admin-button-small admin-button-danger" type="submit" data-confirm="Hapus kategori ini?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="admin-empty">Kategori tidak ditemukan.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="admin-pagination">{{ $categories->links() }}</div>
        </article>

        <article class="admin-form-card">
            <h3>Tambah Kategori Baru</h3>
            <form method="POST" action="{{ route('pemilik.kategori.store') }}">
                @csrf
                <div class="admin-field"><label for="nama_kategori">Nama Kategori</label><input id="nama_kategori" name="nama_kategori" type="text" maxlength="100" value="{{ old('nama_kategori') }}" placeholder="Contoh: Bahan Pokok" required></div>
                <button class="admin-button" type="submit" style="margin-top:12px">Simpan Kategori</button>
            </form>
        </article>
    </section>
@endsection
