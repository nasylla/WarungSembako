<?php

namespace App\Contracts;

interface MidtransApiClient
{
    public function chargeQris(string $orderId, int $grossAmount): object;

    public function transactionStatus(string $transactionId): object;
}
