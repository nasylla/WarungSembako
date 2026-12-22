<?php

namespace App\Services;

use App\Contracts\MidtransApiClient;
use App\Models\Pembayaran;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class MidtransPaymentService
{
    public function __construct(private readonly MidtransApiClient $midtrans) {}

    public function isConfigured(): bool
    {
        return ! (bool) config('services.midtrans.is_production')
            && filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.client_key'));
    }

    public function createQrisTransaction(Pembayaran $payment): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans Sandbox Server Key and Client Key are required.');
        }

        $payment->loadMissing('pesanan');
        $order = $payment->pesanan;
        $orderId = (string) $payment->midtrans_order_id;

        if (
            ! $order
            || $payment->metode_pembayaran !== 'qris'
            || $payment->status_pembayaran !== 'belum_dibayar'
            || $orderId === ''
        ) {
            throw new InvalidArgumentException('A persisted Midtrans order is required.');
        }

        $amountCents = Money::toCents($order->total_harga);

        if ($amountCents <= 0 || $amountCents % 100 !== 0) {
            throw new InvalidArgumentException('Midtrans QRIS requires a positive whole-rupiah amount.');
        }

        $response = $this->midtrans->chargeQris($orderId, intdiv($amountCents, 100));
        $transactionId = (string) ($response->transaction_id ?? '');
        $responseOrderId = (string) ($response->order_id ?? '');
        $responsePaymentType = strtolower((string) ($response->payment_type ?? ''));
        $responseStatus = strtolower((string) ($response->transaction_status ?? ''));
        $responseAmount = isset($response->gross_amount)
            ? Money::toCents($response->gross_amount)
            : null;
        $qrisUrl = $this->qrisUrl($response->actions ?? []);

        if (
            ! in_array((string) ($response->status_code ?? ''), ['200', '201'], true)
            || $responseOrderId !== $orderId
            || ! in_array($responsePaymentType, ['gopay', 'qris'], true)
            || $responseStatus !== 'pending'
            || $responseAmount !== $amountCents
            || $transactionId === ''
            || $qrisUrl === null
        ) {
            throw new UnexpectedValueException('Midtrans did not return a valid pending QRIS transaction.');
        }

        DB::transaction(function () use ($payment, $orderId, $transactionId, $qrisUrl): void {
            $lockedPayment = Pembayaran::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->midtrans_order_id !== $orderId) {
                throw new RuntimeException('The payment Midtrans order ID changed unexpectedly.');
            }

            if (
                $lockedPayment->midtrans_transaction_id !== null
                && $lockedPayment->midtrans_transaction_id !== $transactionId
            ) {
                throw new RuntimeException('Midtrans returned a transaction ID that does not match the existing payment.');
            }

            $lockedPayment->midtrans_transaction_id = $transactionId;
            $lockedPayment->qris_url = $qrisUrl;
            $lockedPayment->save();
        });
    }

    /**
     * @param  array<string, mixed>  $notification
     */
    public function hasValidNotificationSignature(array $notification): bool
    {
        $signatureKey = config('services.midtrans.signature_key')
            ?: config('services.midtrans.server_key');

        if (! is_string($signatureKey) || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$signatureKey,
        );

        return hash_equals($expectedSignature, $notification['signature_key']);
    }

    public function transactionStatus(string $transactionId): object
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans Sandbox Server Key and Client Key are required.');
        }

        return $this->midtrans->transactionStatus($transactionId);
    }

    public function refreshPendingQrisPayment(Pembayaran $payment): string
    {
        $payment->refresh();
        $payment->loadMissing('pesanan');

        if (
            $payment->metode_pembayaran !== 'qris'
            || ! $payment->pesanan
        ) {
            throw new InvalidArgumentException('A persisted QRIS payment is required.');
        }

        if ($payment->status_pembayaran !== 'belum_dibayar') {
            return $payment->status_pembayaran;
        }

        if (blank($payment->midtrans_transaction_id)) {
            throw new InvalidArgumentException('A pending QRIS payment with a Midtrans transaction ID is required.');
        }

        $verified = $this->transactionStatus($payment->midtrans_transaction_id);
        $status = $this->synchronizeVerifiedTransaction($payment, $verified);

        if ($status === null) {
            throw new UnexpectedValueException('The verified Midtrans transaction does not match the stored payment.');
        }

        return $status;
    }

    public function synchronizeVerifiedTransaction(Pembayaran $payment, object $verified): ?string
    {
        $payment->loadMissing('pesanan');
        $order = $payment->pesanan;
        $orderId = (string) ($verified->order_id ?? '');
        $transactionId = (string) ($verified->transaction_id ?? '');
        $grossAmount = $verified->gross_amount ?? null;
        $paymentType = strtolower((string) ($verified->payment_type ?? ''));
        $amountCents = $order ? Money::toCents($order->total_harga) : null;

        if (
            ! $order
            || $payment->metode_pembayaran !== 'qris'
            || $payment->midtrans_order_id === null
            || $orderId !== $payment->midtrans_order_id
            || $transactionId === ''
            || (
                $payment->midtrans_transaction_id !== null
                && $payment->midtrans_transaction_id !== $transactionId
            )
            || ! in_array($paymentType, ['gopay', 'qris'], true)
            || ! is_numeric($grossAmount)
            || Money::toCents($grossAmount) !== $amountCents
        ) {
            return null;
        }

        $newStatus = $this->paymentStatusFor($verified);

        if ($newStatus === null) {
            return null;
        }

        return DB::transaction(function () use (
            $payment,
            $orderId,
            $transactionId,
            $amountCents,
            $newStatus,
        ): ?string {
            $lockedPayment = Pembayaran::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedOrder = $lockedPayment->pesanan;

            if (
                ! $lockedOrder
                || $lockedPayment->metode_pembayaran !== 'qris'
                || $lockedPayment->midtrans_order_id !== $orderId
                || Money::toCents($lockedOrder->total_harga) !== $amountCents
                || (
                    $lockedPayment->midtrans_transaction_id !== null
                    && $lockedPayment->midtrans_transaction_id !== $transactionId
                )
            ) {
                return null;
            }

            if (
                $newStatus === 'belum_dibayar'
                && in_array($lockedPayment->status_pembayaran, [
                    'dibayar',
                    'ditolak',
                    'dibatalkan',
                    'kedaluwarsa',
                    'gagal',
                ], true)
            ) {
                return $lockedPayment->status_pembayaran;
            }

            if ($lockedPayment->status_pembayaran === 'dibayar' && $newStatus !== 'dibayar') {
                return $lockedPayment->status_pembayaran;
            }

            $lockedPayment->midtrans_transaction_id = $transactionId;
            $lockedPayment->status_pembayaran = $newStatus;
            $lockedPayment->tanggal_pembayaran = $newStatus === 'dibayar'
                ? ($lockedPayment->tanggal_pembayaran ?? now())
                : null;
            $lockedPayment->save();

            return $lockedPayment->status_pembayaran;
        });
    }

    private function paymentStatusFor(object $verified): ?string
    {
        return match (strtolower((string) ($verified->transaction_status ?? ''))) {
            'settlement' => (string) ($verified->status_code ?? '') === '200'
                && strtolower((string) ($verified->fraud_status ?? '')) !== 'deny'
                ? 'dibayar'
                : 'gagal',
            'capture' => (string) ($verified->status_code ?? '') === '200'
                && in_array(strtolower((string) ($verified->fraud_status ?? 'accept')), ['', 'accept'], true)
                ? 'dibayar'
                : 'ditolak',
            'pending' => 'belum_dibayar',
            'deny' => 'ditolak',
            'cancel' => 'dibatalkan',
            'expire' => 'kedaluwarsa',
            'failure' => 'gagal',
            default => null,
        };
    }

    /**
     * @param  iterable<object>  $actions
     */
    private function qrisUrl(iterable $actions): ?string
    {
        foreach ($actions as $action) {
            if (($action->name ?? null) !== 'generate-qr-code') {
                continue;
            }

            $url = $action->url ?? null;
            $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
            $scheme = is_string($url) ? parse_url($url, PHP_URL_SCHEME) : null;
            $allowedHosts = ['api.sandbox.midtrans.com', 'api.sandbox.veritrans.co.id'];

            if ($scheme === 'https' && in_array($host, $allowedHosts, true)) {
                return $url;
            }
        }

        return null;
    }
}
