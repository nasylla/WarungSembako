<?php

namespace Tests\Feature\Http\Controllers;

use App\Contracts\MidtransApiClient;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

class OrderHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_retry_creation_of_their_missing_qris(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/gopay/retry/qr-code';

        config([
            'services.midtrans.server_key' => 'sandbox-server-key',
            'services.midtrans.client_key' => 'sandbox-client-key',
            'services.midtrans.signature_key' => 'sandbox-signature-key',
            'services.midtrans.is_production' => false,
        ]);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($payment, $qrUrl): void {
            $mock->shouldReceive('chargeQris')
                ->once()
                ->withArgs(fn (string $orderId, int $amount): bool => $orderId !== $payment->midtrans_order_id && $amount === 10000)
                ->andReturnUsing(fn (string $orderId, int $amount): object => (object) [
                    'status_code' => '201',
                    'order_id' => $orderId,
                    'transaction_id' => 'midtrans-tx-retry',
                    'payment_type' => 'gopay',
                    'transaction_status' => 'pending',
                    'gross_amount' => '10000.00',
                    'actions' => [(object) ['name' => 'generate-qr-code', 'url' => $qrUrl]],
                ]);
        });

        $this->actingAs($buyer)
            ->post(route('pembeli.orders.qris.retry', $payment->pesanan))
            ->assertRedirect(route('pembeli.orders.show', $payment->pesanan))
            ->assertSessionHas('status', 'QRIS berhasil disiapkan. Silakan selesaikan pembayaran.');

        $this->assertSame($qrUrl, $payment->fresh()->qris_url);
        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
    }

    public function test_buyer_cannot_retry_another_buyers_qris(): void
    {
        $owner = $this->createBuyer('owner@example.test');
        $otherBuyer = $this->createBuyer('other@example.test');
        $payment = $this->createPendingQris($owner);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('chargeQris');
        });

        $this->actingAs($otherBuyer)
            ->post(route('pembeli.orders.qris.retry', $payment->pesanan))
            ->assertNotFound();

        $this->assertNull($payment->fresh()->qris_url);
    }

    public function test_buyer_can_poll_qris_payment_status_from_database(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $payment->update([
            'status_pembayaran' => 'dibayar',
            'tanggal_pembayaran' => now(),
            'midtrans_transaction_id' => 'midtrans-tx-status-poll',
        ]);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('transactionStatus');
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', 'dibayar')
            ->assertJsonPath('status_pembayaran_label', 'Dibayar')
            ->assertJsonPath('midtrans_transaction_id', 'midtrans-tx-status-poll')
            ->assertJsonPath('status_pesanan', 'menunggu_diproses');
    }

    public function test_buyer_polling_checks_midtrans_and_saves_verified_settlement(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $transactionId = 'midtrans-tx-poll-settlement';
        $payment->update(['midtrans_transaction_id' => $transactionId]);
        $this->configureMidtrans();

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($payment, $transactionId): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn($this->verifiedTransaction($payment, $transactionId, 'settlement'));
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', 'dibayar')
            ->assertJsonPath('status_pembayaran_label', 'Dibayar');

        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNotNull($payment->fresh()->tanggal_pembayaran);
        $this->assertSame('menunggu_diproses', $payment->pesanan->fresh()->status_pesanan);
    }

    public function test_buyer_polling_keeps_payment_pending_when_midtrans_reports_pending(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $transactionId = 'midtrans-tx-poll-pending';
        $payment->update(['midtrans_transaction_id' => $transactionId]);
        $this->configureMidtrans();

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($payment, $transactionId): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn($this->verifiedTransaction($payment, $transactionId, 'pending'));
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', 'belum_dibayar');

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_buyer_polling_rejects_midtrans_amount_mismatch_without_marking_paid(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $transactionId = 'midtrans-tx-poll-wrong-amount';
        $payment->update(['midtrans_transaction_id' => $transactionId]);
        $this->configureMidtrans();
        $verified = $this->verifiedTransaction($payment, $transactionId, 'settlement');
        $verified->gross_amount = '999.00';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn($verified);
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertStatus(503)
            ->assertJsonPath('status_pembayaran', 'belum_dibayar');

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_buyer_polling_rejects_midtrans_order_id_mismatch_without_marking_paid(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $transactionId = 'midtrans-tx-poll-wrong-order';
        $payment->update(['midtrans_transaction_id' => $transactionId]);
        $this->configureMidtrans();
        $verified = $this->verifiedTransaction($payment, $transactionId, 'settlement');
        $verified->order_id = 'WS-unrelated-order';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn($verified);
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertStatus(503)
            ->assertJsonPath('status_pembayaran', 'belum_dibayar');

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
    }

    public function test_buyer_polling_rejects_midtrans_transaction_id_mismatch_without_marking_paid(): void
    {
        $buyer = $this->createBuyer();
        $payment = $this->createPendingQris($buyer);
        $transactionId = 'midtrans-tx-poll-expected';
        $payment->update(['midtrans_transaction_id' => $transactionId]);
        $this->configureMidtrans();
        $verified = $this->verifiedTransaction($payment, 'midtrans-tx-poll-unexpected', 'settlement');

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')
                ->once()
                ->with($transactionId)
                ->andReturn($verified);
        });

        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertStatus(503)
            ->assertJsonPath('status_pembayaran', 'belum_dibayar');

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
    }

    public function test_buyer_cannot_poll_another_buyers_qris_payment_status(): void
    {
        $owner = $this->createBuyer('owner@example.test');
        $otherBuyer = $this->createBuyer('other@example.test');
        $payment = $this->createPendingQris($owner);

        $this->actingAs($otherBuyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertNotFound();
    }

    private function createBuyer(string $email = 'buyer@example.test'): User
    {
        return User::create([
            'nama' => 'Pembeli Uji',
            'email' => $email,
            'password' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => 'pembeli',
        ]);
    }

    private function createPendingQris(User $buyer): Pembayaran
    {
        $order = Pesanan::create([
            'id_users' => $buyer->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => '10000.00',
            'status_pesanan' => 'menunggu_diproses',
        ]);

        return Pembayaran::create([
            'id_pesanan' => $order->getKey(),
            'metode_pembayaran' => 'qris',
            'status_pembayaran' => 'belum_dibayar',
            'tanggal_pembayaran' => null,
            'midtrans_order_id' => 'WS-'.$order->getKey().'-retry',
        ]);
    }

    private function configureMidtrans(): void
    {
        config([
            'services.midtrans.server_key' => 'sandbox-server-key',
            'services.midtrans.client_key' => 'sandbox-client-key',
            'services.midtrans.signature_key' => 'sandbox-signature-key',
            'services.midtrans.is_production' => false,
        ]);
    }

    private function verifiedTransaction(
        Pembayaran $payment,
        string $transactionId,
        string $transactionStatus,
    ): object {
        return (object) [
            'order_id' => $payment->midtrans_order_id,
            'transaction_id' => $transactionId,
            'payment_type' => 'gopay',
            'transaction_status' => $transactionStatus,
            'status_code' => $transactionStatus === 'settlement' ? '200' : '201',
            'fraud_status' => 'accept',
            'gross_amount' => '10000.00',
        ];
    }
}
