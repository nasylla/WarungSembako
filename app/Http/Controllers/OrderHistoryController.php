<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransPaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;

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

    public function paymentStatus(
        Request $request,
        Pesanan $pesanan,
        MidtransPaymentService $midtrans,
    ): JsonResponse {
        $order = Pesanan::with('pembayaran')
            ->where('id_pesanan', $pesanan->getKey())
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->firstOrFail();
        $payment = $order->pembayaran;

        if (! $payment || $payment->metode_pembayaran !== 'qris') {
            abort(404);
        }

        if ($payment->status_pembayaran === 'belum_dibayar') {
            if (blank($payment->midtrans_transaction_id)) {
                return response()->json([
                    'status_pembayaran' => $payment->status_pembayaran,
                    'status_pembayaran_label' => str($payment->status_pembayaran)->replace('_', ' ')->title()->toString(),
                    'midtrans_transaction_id' => null,
                    'status_pesanan' => $order->status_pesanan,
                    'message' => 'QRIS belum tersedia. Silakan buat QRIS ulang.',
                ]);
            }

            try {
                $midtrans->refreshPendingQrisPayment($payment);
                $payment->refresh();
            } catch (Exception $exception) {
                report($exception);

                return response()->json([
                    'status_pembayaran' => $payment->status_pembayaran,
                    'status_pembayaran_label' => str($payment->status_pembayaran)->replace('_', ' ')->title()->toString(),
                    'midtrans_transaction_id' => $payment->midtrans_transaction_id,
                    'status_pesanan' => $order->status_pesanan,
                    'message' => 'Status Midtrans belum dapat diverifikasi. Silakan coba kembali.',
                ], 503);
            }
        }

        return response()->json([
            'status_pembayaran' => $payment->status_pembayaran,
            'status_pembayaran_label' => str($payment->status_pembayaran)->replace('_', ' ')->title()->toString(),
            'midtrans_transaction_id' => $payment->midtrans_transaction_id,
            'status_pesanan' => $order->status_pesanan,
        ]);
    }

    public function retryQris(
        Request $request,
        Pesanan $pesanan,
        MidtransPaymentService $midtrans,
    ): RedirectResponse {
        $order = Pesanan::with('pembayaran')
            ->where('id_pesanan', $pesanan->getKey())
            ->where('id_users', $request->user()->getAuthIdentifier())
            ->firstOrFail();
        $payment = $order->pembayaran;

        if (
            ! $payment
            || $payment->metode_pembayaran !== 'qris'
            || $payment->status_pembayaran !== 'belum_dibayar'
            || filled($payment->qris_url)
            || blank($payment->midtrans_order_id)
        ) {
            return redirect()
                ->route('pembeli.orders.show', $order)
                ->withErrors(['pembayaran' => 'QRIS untuk pesanan ini tidak dapat dibuat ulang.']);
        }

        $retryOrderId = 'WS-'.$order->getKey().'-'.Str::upper(Str::random(10));
        $payment->midtrans_order_id = $retryOrderId;
        $payment->midtrans_transaction_id = null;
        $payment->qris_url = null;
        $payment->save();

        try {
            $midtrans->createQrisTransaction($payment);
        } catch (Exception $exception) {
            report($exception);

            return redirect()
                ->route('pembeli.orders.show', $order)
                ->withErrors(['pembayaran' => 'QRIS belum berhasil disiapkan. Silakan coba kembali beberapa saat lagi.']);
        }

        return redirect()
            ->route('pembeli.orders.show', $order)
            ->with('status', 'QRIS berhasil disiapkan. Silakan selesaikan pembayaran.');
    }
}
