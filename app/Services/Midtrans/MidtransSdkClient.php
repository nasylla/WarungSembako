<?php

namespace App\Services\Midtrans;

use App\Contracts\MidtransApiClient;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Transaction;
use RuntimeException;

class MidtransSdkClient implements MidtransApiClient
{
    public function chargeQris(string $orderId, int $grossAmount): object
    {
        $this->configure();

        $previousIdempotencyKey = Config::$paymentIdempotencyKey;
        $previousCurlOptions = Config::$curlOptions;
        $previousNotificationUrl = Config::$overrideNotifUrl;
        Config::$paymentIdempotencyKey = $orderId;
        Config::$overrideNotifUrl = config('services.midtrans.notification_url') ?: null;

        try {
            return CoreApi::charge([
                'payment_type' => 'gopay',
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ],
            ]);
        } finally {
            Config::$paymentIdempotencyKey = $previousIdempotencyKey;
            Config::$curlOptions = $previousCurlOptions;
            Config::$overrideNotifUrl = $previousNotificationUrl;
        }
    }

    public function transactionStatus(string $transactionId): object
    {
        $this->configure();

        return Transaction::status($transactionId);
    }

    private function configure(): void
    {
        if ((bool) config('services.midtrans.is_production')) {
            throw new RuntimeException('Production Midtrans requests are disabled for this application.');
        }

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$clientKey = config('services.midtrans.client_key');
        Config::$isProduction = false;
        Config::$curlOptions = array_replace(Config::$curlOptions, [
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => Config::$curlOptions[CURLOPT_HTTPHEADER] ?? [],
        ]);
    }
}
