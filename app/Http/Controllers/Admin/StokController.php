<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\RiwayatStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stok' => ['nullable', 'in:semua,tersedia,menipis,habis'],
        ]);

        $query = Produk::with('kategori');

        if (! empty($validated['q'])) {
            $query->where('nama_produk', 'like', '%'.$validated['q'].'%');
        }

        match ($validated['stok'] ?? 'semua') {
            'tersedia' => $query->where('stok', '>', 5),
            'menipis' => $query->whereBetween('stok', [1, 5]),
            'habis' => $query->where('stok', 0),
            default => null,
        };

        $histories = RiwayatStok::with('produk')
            ->latest('tanggal_perubahan')
            ->limit(20)
            ->get();

        return view('pemilik.stok.index', [
            'products' => $query->orderBy('nama_produk')->paginate(10)->withQueryString(),
            'histories' => $histories,
            'search' => $validated['q'] ?? '',
            'stockFilter' => $validated['stok'] ?? 'semua',
        ]);
    }

    public function mutate(Request $request, Produk $produk): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_perubahan' => ['required', 'in:masuk,keluar,penyesuaian'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['required', 'string', 'max:500'],
        ], [
            'jenis_perubahan.required' => 'Jenis mutasi stok wajib dipilih.',
            'jenis_perubahan.in' => 'Jenis mutasi stok tidak valid.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.integer' => 'Jumlah stok harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah stok tidak boleh negatif.',
            'keterangan.required' => 'Keterangan mutasi wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $produk): void {
            $product = Produk::whereKey($produk->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $product->stok;

            $stockAfter = match ($validated['jenis_perubahan']) {
                'masuk' => $stockBefore + (int) $validated['jumlah'],
                'keluar' => $stockBefore - (int) $validated['jumlah'],
                'penyesuaian' => (int) $validated['jumlah'],
            };

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Pengurangan stok gagal. Stok tidak boleh menjadi negatif.',
                ]);
            }

            $product->stok = $stockAfter;
            $product->save();

            RiwayatStok::create([
                'id_produk' => $product->getKey(),
                'jenis_perubahan' => $validated['jenis_perubahan'],
                'jumlah_perubahan' => abs($stockAfter - $stockBefore),
                'stok_sebelum' => $stockBefore,
                'stok_sesudah' => $stockAfter,
                'keterangan' => $validated['keterangan'],
                'tanggal_perubahan' => now(),
            ]);
        });

        return redirect()->route('pemilik.stok.index')
            ->with('status', 'Mutasi stok berhasil disimpan dan riwayat diperbarui.');
    }
}
