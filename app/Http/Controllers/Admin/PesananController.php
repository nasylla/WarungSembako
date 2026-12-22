<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananController extends Controller
{
    private const ORDER_STATUSES = [
        'menunggu_diproses',
        'diproses',
        'siap_diambil',
        'selesai',
        'dibatalkan',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,menunggu_diproses,diproses,siap_diambil,selesai,dibatalkan'],
        ]);

        $query = Pesanan::with(['user', 'pembayaran', 'detailPesanan.produk'])
            ->orderByDesc('tanggal_pesanan');

        if (! empty($validated['q'])) {
            $query->where(function ($query) use ($validated): void {
                $query->whereKey((int) preg_replace('/\D/', '', $validated['q']))
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('nama', 'like', '%'.$validated['q'].'%'));
            });
        }

        if (($validated['status'] ?? 'semua') !== 'semua') {
            $query->where('status_pesanan', $validated['status']);
        }

        return view('pemilik.pesanan.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'search' => $validated['q'] ?? '',
            'statusFilter' => $validated['status'] ?? 'semua',
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load(['user', 'pembayaran', 'detailPesanan.produk.kategori']);

        return view('pemilik.pesanan.show', ['order' => $pesanan]);
    }

    public function updateStatus(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'status_pesanan' => ['required', 'in:'.implode(',', self::ORDER_STATUSES)],
        ], [
            'status_pesanan.required' => 'Status pesanan wajib dipilih.',
            'status_pesanan.in' => 'Status pesanan tidak valid.',
        ]);

        $pesanan->update(['status_pesanan' => $validated['status_pesanan']]);

        return redirect()->back()->with('status', 'Status pesanan berhasil diperbarui.');
    }

    public function confirmPayment(Pesanan $pesanan): RedirectResponse
    {
        $payment = $pesanan->pembayaran;

        if (! $payment) {
            return redirect()->back()->withErrors(['pembayaran' => 'Data pembayaran pesanan tidak ditemukan.']);
        }

        if ($payment->metode_pembayaran !== 'qris') {
            return redirect()->back()->withErrors(['pembayaran' => 'Konfirmasi manual hanya diperlukan untuk pembayaran QRIS.']);
        }

        if (filled($payment->midtrans_order_id)) {
            return redirect()->back()->withErrors(['pembayaran' => 'Pembayaran QRIS Midtrans hanya dapat dikonfirmasi melalui notifikasi terverifikasi.']);
        }

        DB::transaction(function () use ($payment): void {
            $lockedPayment = Pembayaran::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $lockedPayment->status_pembayaran = 'dibayar';
            $lockedPayment->tanggal_pembayaran = now();
            $lockedPayment->save();
        });

        return redirect()->back()->with('status', 'Pembayaran QRIS berhasil dikonfirmasi.');
    }
}
