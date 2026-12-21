<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Services\ProductRecommendationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function __construct(private readonly ProductRecommendationService $recommendations) {}

    public function home(): View
    {
        $featuredProducts = Produk::with('kategori')
            ->withCount('detailPesanan')
            ->orderByDesc('detail_pesanan_count')
            ->orderBy('id_produk')
            ->limit(8)
            ->get();

        return view('pembeli.home', [
            'categories' => Kategori::withCount('produk')->orderBy('id_kategori')->get(),
            'featuredProducts' => $featuredProducts,
            'pickup' => config('warungtri.pickup'),
        ]);
    }

    public function catalog(Request $request): View
    {
        $maxPriceRules = ['nullable', 'numeric', 'min:0', 'max:99999999'];

        if ($request->filled('harga_min')) {
            $maxPriceRules[] = 'gte:harga_min';
        }

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer', 'exists:kategori,id_kategori'],
            'harga_min' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'harga_max' => $maxPriceRules,
            'stok' => ['nullable', 'in:semua,tersedia,menipis'],
            'sort' => ['nullable', 'in:populer,nama,harga_terendah,harga_tertinggi'],
        ], [
            'harga_min.numeric' => 'Harga minimum harus berupa angka.',
            'harga_min.min' => 'Harga minimum tidak boleh kurang dari Rp 0.',
            'harga_min.max' => 'Harga minimum melebihi batas yang diperbolehkan.',
            'harga_max.numeric' => 'Harga maksimum harus berupa angka.',
            'harga_max.min' => 'Harga maksimum tidak boleh kurang dari Rp 0.',
            'harga_max.max' => 'Harga maksimum melebihi batas yang diperbolehkan.',
            'harga_max.gte' => 'Harga maksimum harus sama dengan atau lebih besar dari harga minimum.',
            'stok.in' => 'Pilih ketersediaan stok yang tersedia.',
            'sort.in' => 'Pilih urutan produk yang tersedia.',
        ]);

        $query = Produk::with('kategori')->withCount('detailPesanan');

        if (! empty($validated['q'])) {
            $query->where('nama_produk', 'like', '%'.$validated['q'].'%');
        }

        if (! empty($validated['kategori'])) {
            $query->where('id_kategori', $validated['kategori']);
        }

        if (isset($validated['harga_min'])) {
            $query->where('harga', '>=', $validated['harga_min']);
        }

        if (isset($validated['harga_max'])) {
            $query->where('harga', '<=', $validated['harga_max']);
        }

        if (($validated['stok'] ?? 'semua') === 'tersedia') {
            $query->where('stok', '>', 0);
        } elseif (($validated['stok'] ?? null) === 'menipis') {
            $query->whereBetween('stok', [1, 5]);
        }

        $sort = $validated['sort'] ?? 'populer';

        match ($sort) {
            'nama' => $query->orderBy('nama_produk'),
            'harga_terendah' => $query->orderBy('harga')->orderBy('nama_produk'),
            'harga_tertinggi' => $query->orderByDesc('harga')->orderBy('nama_produk'),
            default => $query->orderByDesc('detail_pesanan_count')->orderBy('id_produk'),
        };

        return view('pembeli.catalog.index', [
            'categories' => Kategori::withCount('produk')->orderBy('nama_kategori')->get(),
            'products' => $query->paginate(6)->withQueryString(),
            'search' => $validated['q'] ?? '',
            'selectedCategory' => $validated['kategori'] ?? null,
            'minPrice' => $validated['harga_min'] ?? null,
            'maxPrice' => $validated['harga_max'] ?? null,
            'stockFilter' => $validated['stok'] ?? 'semua',
            'sort' => $sort,
        ]);
    }

    public function show(Produk $produk): View
    {
        $produk->loadMissing('kategori');
        $catalog = Produk::with('kategori')->get();

        return view('pembeli.catalog.show', [
            'product' => $produk,
            'recommendations' => $this->recommendations->recommend($catalog, collect([$produk]), 4),
            'pickup' => config('warungtri.pickup'),
        ]);
    }
}
