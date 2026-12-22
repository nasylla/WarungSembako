<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\MidtransPaymentService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransPaymentService $midtrans): JsonResponse
    {
        $notification = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'string', 'regex:/^\d{3}$/'],
            'gross_amount' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'signature_key' => ['required', 'string', 'size:128'],
            'transaction_id' => ['required', 'string', 'max:100'],
        ]);

        if (! $midtrans->hasValidNotificationSignature($notification)) {
            return response()->json(['message' => 'Signature not valid.'], 403);
        }

        $verified = $midtrans->transactionStatus($notification['transaction_id']);
        $payment = Pembayaran::query()
            ->with('pesanan')
            ->where('midtrans_order_id', $notification['order_id'])
            ->first();

        if (! $payment || ! $payment->pesanan) {
            return response()->json(['message' => 'Payment record not found.'], 404);
        }

        $amountCents = Money::toCents($payment->pesanan->total_harga);
        $notificationAmountCents = Money::toCents($notification['gross_amount']);
        $verifiedAmount = $verified->gross_amount ?? null;
        $verifiedAmountCents = is_numeric($verifiedAmount)
            ? Money::toCents($verified->gross_amount)
            : null;

        if (
            $payment->metode_pembayaran !== 'qris'
            ||
            (string) ($verified->order_id ?? '') !== $notification['order_id']
            || (string) ($verified->transaction_id ?? '') !== $notification['transaction_id']
            || ! in_array(strtolower((string) ($verified->payment_type ?? '')), ['gopay', 'qris'], true)
            || $notificationAmountCents !== $amountCents
            || $verifiedAmountCents !== $amountCents
            || ($payment->midtrans_transaction_id !== null
                && $payment->midtrans_transaction_id !== $notification['transaction_id'])
        ) {
            return response()->json(['message' => 'Transaction details do not match the order.'], 403);
        }

        if ($midtrans->synchronizeVerifiedTransaction($payment, $verified) === null) {
            return response()->json(['message' => 'Transaction ID does not match the payment.'], 403);
        }

        return response()->json(['status' => 'ok']);
    }
}
