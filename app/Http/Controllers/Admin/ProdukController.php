<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\RiwayatStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer', 'exists:kategori,id_kategori'],
            'stok' => ['nullable', 'in:semua,tersedia,menipis,habis'],
            'sort' => ['nullable', 'in:nama,harga_terendah,harga_tertinggi,stok_terendah'],
        ]);

        $query = Produk::with('kategori');

        if (! empty($validated['q'])) {
            $query->where(function ($query) use ($validated): void {
                $query->where('nama_produk', 'like', '%'.$validated['q'].'%')
                    ->orWhere('deskripsi', 'like', '%'.$validated['q'].'%');
            });
        }

        if (! empty($validated['kategori'])) {
            $query->where('id_kategori', $validated['kategori']);
        }

        match ($validated['stok'] ?? 'semua') {
            'tersedia' => $query->where('stok', '>', 5),
            'menipis' => $query->whereBetween('stok', [1, 5]),
            'habis' => $query->where('stok', 0),
            default => null,
        };

        match ($validated['sort'] ?? 'nama') {
            'harga_terendah' => $query->orderBy('harga')->orderBy('nama_produk'),
            'harga_tertinggi' => $query->orderByDesc('harga')->orderBy('nama_produk'),
            'stok_terendah' => $query->orderBy('stok')->orderBy('nama_produk'),
            default => $query->orderBy('nama_produk'),
        };

        return view('pemilik.produk.index', [
            'products' => $query->paginate(10)->withQueryString(),
            'categories' => Kategori::orderBy('nama_kategori')->get(),
            'search' => $validated['q'] ?? '',
            'selectedCategory' => $validated['kategori'] ?? null,
            'stockFilter' => $validated['stok'] ?? 'semua',
            'sort' => $validated['sort'] ?? 'nama',
        ]);
    }

    public function create(): View
    {
        return view('pemilik.produk.form', [
            'product' => null,
            'categories' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $imagePath = isset($validated['gambar'])
            ? $validated['gambar']->store('produk', 'public')
            : null;

        DB::transaction(function () use ($validated, $imagePath): void {
            $product = Produk::create([
                'nama_produk' => $validated['nama_produk'],
                'deskripsi' => $validated['deskripsi'] ?? '',
                'harga' => $validated['harga'],
                'stok' => $validated['stok'],
                'satuan' => $validated['satuan'],
                'id_kategori' => $validated['id_kategori'],
                'gambar' => $imagePath,
            ]);

            if ((int) $validated['stok'] > 0) {
                RiwayatStok::create([
                    'id_produk' => $product->getKey(),
                    'jenis_perubahan' => 'masuk',
                    'jumlah_perubahan' => (int) $validated['stok'],
                    'stok_sebelum' => 0,
                    'stok_sesudah' => (int) $validated['stok'],
                    'keterangan' => 'Stok awal saat produk ditambahkan',
                    'tanggal_perubahan' => now(),
                ]);
            }
        });

        return redirect()->route('pemilik.produk.index')
            ->with('status', 'Produk baru berhasil ditambahkan.');
    }

    public function show(Produk $produk): View
    {
        $produk->load(['kategori', 'riwayatStok' => fn ($query) => $query->latest('tanggal_perubahan')->limit(10)]);

        return view('pemilik.produk.show', ['product' => $produk]);
    }

    public function edit(Produk $produk): View
    {
        return view('pemilik.produk.form', [
            'product' => $produk,
            'categories' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Produk $produk): RedirectResponse
    {
        $validated = $this->validateProduct($request, $produk);
        $oldImage = $produk->gambar;
        $newImage = null;

        if (isset($validated['gambar'])) {
            $newImage = $validated['gambar']->store('produk', 'public');
        }

        DB::transaction(function () use ($validated, $produk, $newImage, $oldImage): void {
            $lockedProduct = Produk::whereKey($produk->getKey())->lockForUpdate()->firstOrFail();
            $stockBefore = (int) $lockedProduct->stok;

            $lockedProduct->update([
                'nama_produk' => $validated['nama_produk'],
                'deskripsi' => $validated['deskripsi'] ?? '',
                'harga' => $validated['harga'],
                'stok' => $validated['stok'],
                'satuan' => $validated['satuan'],
                'id_kategori' => $validated['id_kategori'],
                'gambar' => $newImage ?? $oldImage,
            ]);

            $stockAfter = (int) $validated['stok'];

            if ($stockBefore !== $stockAfter) {
                RiwayatStok::create([
                    'id_produk' => $lockedProduct->getKey(),
                    'jenis_perubahan' => 'penyesuaian',
                    'jumlah_perubahan' => abs($stockAfter - $stockBefore),
                    'stok_sebelum' => $stockBefore,
                    'stok_sesudah' => $stockAfter,
                    'keterangan' => 'Penyesuaian stok melalui pengubahan data produk',
                    'tanggal_perubahan' => now(),
                ]);
            }
        });

        if ($newImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('pemilik.produk.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Produk $produk): RedirectResponse
    {
        $produk->delete();

        return redirect()->route('pemilik.produk.index')
            ->with('status', 'Produk berhasil dihapus dari katalog. Riwayat transaksi tetap tersimpan.');
    }

    private function validateProduct(Request $request, ?Produk $produk = null): array
    {
        return $request->validate([
            'nama_produk' => [
                'required',
                'string',
                'max:150',
                Rule::unique('produk', 'nama_produk')->ignore($produk?->getKey(), 'id_produk'),
            ],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'harga' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stok' => ['required', 'integer', 'min:0'],
            'satuan' => ['required', 'string', 'max:50'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:500'],
        ], [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.unique' => 'Nama produk sudah digunakan.',
            'id_kategori.required' => 'Kategori produk wajib dipilih.',
            'id_kategori.exists' => 'Kategori yang dipilih tidak tersedia.',
            'harga.required' => 'Harga produk wajib diisi.',
            'harga.numeric' => 'Harga produk harus berupa angka.',
            'harga.min' => 'Harga produk tidak boleh kurang dari Rp 0.',
            'stok.required' => 'Stok produk wajib diisi.',
            'stok.integer' => 'Stok harus berupa bilangan bulat.',
            'stok.min' => 'Stok tidak boleh bernilai negatif.',
            'satuan.required' => 'Satuan produk wajib diisi.',
            'gambar.image' => 'File gambar tidak valid.',
            'gambar.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 500 KB.',
        ]);
    }
}
