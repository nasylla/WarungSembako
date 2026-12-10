<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Pesanan::with(['detailPesanan.produk.kategori', 'pembayaran'])
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->orderByDesc('tanggal_pesanan')
            ->paginate(10);

        return view('pembeli.orders.index', ['orders' => $orders]);
    }

    public function show(Request $request, Pesanan $pesanan): View
    {
        $order = Pesanan::with(['detailPesanan.produk.kategori', 'pembayaran'])
            ->where('id_pesanan', $pesanan->getKey())
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->firstOrFail();

        return view('pembeli.orders.show', ['order' => $order]);
    }
}
