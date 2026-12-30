@extends('layouts.pemilik')

@section('title', 'Pengelolaan Kategori - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Kategori Produk')
@section('header', 'Pengelolaan Kategori')

@section('content')
    @php
        $categoryMode = request()->query('mode');
        $editingCategory = request()->filled('edit')
            ? $categories->first(fn ($category) => (string) $category->getKey() === (string) request()->query('edit'))
            : null;
        $showCategoryForm = $categoryMode === 'tambah' || $editingCategory;
    @endphp

    <section class="admin-page-heading">
        <div><p>Katalog Sembako</p><h2>Kategori Produk</h2><span>Kelola kelompok produk pada katalog.</span></div>
        <div class="admin-actions">
            @if (! $showCategoryForm)
                <span class="admin-category">{{ $totalCategories }} kategori</span>
                <a class="admin-button" href="{{ route('pemilik.kategori.index', ['mode' => 'tambah']) }}">Tambah Kategori</a>
            @endif
        </div>
    </section>

    @if ($showCategoryForm)
        <section class="admin-action-layout">
            <article class="admin-form-card admin-action-form">
                <div class="admin-profile-card-heading">
                    <div>
                        <h3>{{ $editingCategory ? 'Edit Kategori' : 'Tambah Kategori' }}</h3>
                        <p>{{ $editingCategory ? 'Ubah nama kategori yang digunakan pada katalog produk.' : 'Masukkan nama kategori baru untuk katalog produk.' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ $editingCategory ? route('pemilik.kategori.update', $editingCategory) : route('pemilik.kategori.store') }}">
                    @csrf
                    @if ($editingCategory)
                        @method('PATCH')
                    @endif
                    <div class="admin-field">
                        <label for="nama_kategori">Nama Kategori</label>
                        <input id="nama_kategori" name="nama_kategori" type="text" maxlength="100" value="{{ old('nama_kategori', $editingCategory?->nama_kategori) }}" placeholder="Contoh: Bahan Pokok" required>
                        @error('nama_kategori')
                            <small class="admin-field-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="admin-actions admin-form-actions">
                        <a class="admin-button admin-button-outline" href="{{ route('pemilik.kategori.index') }}">Batal</a>
                        <button class="admin-button" type="submit">{{ $editingCategory ? 'Simpan Perubahan' : 'Simpan Kategori' }}</button>
                    </div>
                </form>
            </article>
        </section>
    @else
    <section class="admin-category-layout">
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
                            <div class="admin-category-actions">
                                <a class="admin-button admin-button-small admin-button-outline" href="{{ route('pemilik.kategori.index', ['edit' => $category->getKey()]) }}">Edit</a>
                                <form method="POST" action="{{ route('pemilik.kategori.destroy', $category) }}" class="admin-category-delete">
                                    @csrf @method('DELETE')
                                    <button class="admin-button admin-button-small admin-button-danger" type="submit" data-confirm="Hapus kategori ini?">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="admin-empty">Kategori tidak ditemukan.</div></td></tr>
                @endforelse
            </tbody></table></div>
            <div class="admin-pagination">{{ $categories->links('vendor.pagination.storefront') }}</div>
        </article>
    </section>
    @endif
@endsection
