<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('pemilik.dashboard', [
            'totalProduk' => Produk::count(),
            'totalKategori' => Kategori::count(),
            'stokRendah' => Produk::whereBetween('stok', [1, 5])->count(),
            'stokHabis' => Produk::where('stok', 0)->count(),
            'pesananTerbaru' => Pesanan::latest('tanggal_pesanan')->limit(5)->get(),
            'produkStokRendah' => Produk::with('kategori')
                ->whereBetween('stok', [1, 5])
                ->orderBy('stok')
                ->limit(5)
                ->get(),
        ]);
    }
}
