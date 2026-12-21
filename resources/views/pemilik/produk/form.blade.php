@extends('layouts.pemilik')

@section('title', ($product ? 'Edit' : 'Tambah').' Produk - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Data Produk / '.($product ? 'Edit Produk' : 'Tambah Produk'))
@section('header', $product ? 'Edit Produk' : 'Tambah Produk')

@section('content')
    <section class="admin-page-heading">
        <div>
            <p>Data Produk Sembako</p>
            <h2>{{ $product ? 'Ubah Informasi Produk' : 'Tambah Produk Baru' }}</h2>
            <span>Pastikan data harga, stok, satuan, kategori, dan gambar sudah benar.</span>
        </div>
    </section>

    <form method="POST" enctype="multipart/form-data" action="{{ $product ? route('pemilik.produk.update', $product) : route('pemilik.produk.store') }}">
        @csrf
        @if ($product)
            @method('PATCH')
        @endif

        <section class="admin-form-grid">
            <article class="admin-form-card">
                <h3>Informasi Produk</h3>
                <div class="admin-form-fields">
                    <div class="admin-field admin-field-full">
                        <label for="nama_produk">Nama Produk</label>
                        <input id="nama_produk" name="nama_produk" type="text" maxlength="150" value="{{ old('nama_produk', $product?->nama_produk) }}" required>
                    </div>
                    <div class="admin-field">
                        <label for="id_kategori">Kategori</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id_kategori }}" @selected((string) old('id_kategori', $product?->id_kategori) === (string) $category->id_kategori)>{{ $category->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="satuan">Satuan</label>
                        <input id="satuan" name="satuan" type="text" maxlength="50" value="{{ old('satuan', $product?->satuan) }}" placeholder="Contoh: pcs, kg, liter" required>
                    </div>
                    <div class="admin-field">
                        <label for="harga">Harga</label>
                        <input id="harga" name="harga" type="number" min="0" max="99999999" step="0.01" value="{{ old('harga', $product?->harga) }}" required>
                    </div>
                    <div class="admin-field">
                        <label for="stok">Stok</label>
                        <input id="stok" name="stok" type="number" min="0" step="1" value="{{ old('stok', $product?->stok) }}" required>
                    </div>
                    <div class="admin-field admin-field-full">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" maxlength="5000">{{ old('deskripsi', $product?->deskripsi) }}</textarea>
                    </div>
                </div>
            </article>

            <article class="admin-form-card">
                <h3>Gambar Produk</h3>
                <div class="admin-image-preview" id="image-preview">
                    @if ($product?->gambar)
                        <img src="{{ asset('storage/'.$product->gambar) }}" alt="{{ $product->nama_produk }}">
                    @else
                        <span>Pilih gambar JPG, PNG, atau WEBP<br>maksimal 500 KB</span>
                    @endif
                </div>
                <div class="admin-field" style="margin-top:12px">
                    <label for="gambar">{{ $product ? 'Ganti Gambar' : 'Unggah Gambar' }}</label>
                    <input id="gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp">
                </div>
            </article>
        </section>

        <div class="admin-actions" style="margin-top:16px">
            <a class="admin-button admin-button-outline" href="{{ route('pemilik.produk.index') }}">Batal</a>
            <button class="admin-button" type="submit">{{ $product ? 'Simpan Perubahan' : 'Simpan Produk' }}</button>
        </div>
    </form>

    <script>
        document.getElementById('gambar')?.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;
            const preview = document.getElementById('image-preview');
            preview.innerHTML = '<img alt="Pratinjau gambar">';
            preview.querySelector('img').src = URL.createObjectURL(file);
        });
    </script>
@endsection
