<?php

namespace Tests\Feature\Http\Controllers;

use App\Contracts\MidtransApiClient;
use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MidtransNotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_public_settlement_notification_marks_payment_paid_idempotently(): void
    {
        $this->configureMidtrans();
        [$payment, $product] = $this->createPayment();
        $transactionId = 'midtrans-tx-settlement';
        $notification = $this->notification($payment, $transactionId);
        $verified = $this->verifiedTransaction($payment, $transactionId, 'settlement');

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')
                ->twice()
                ->with($transactionId)
                ->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $paidAt = $payment->fresh()->tanggal_pembayaran;
        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNotNull($paidAt);

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame($paidAt, $payment->fresh()->tanggal_pembayaran);
        $this->assertSame(4, (int) $product->fresh()->stok);
        $this->assertSame('menunggu_diproses', $payment->pesanan->fresh()->status_pesanan);

        $buyer = $payment->pesanan->user;
        $this->actingAs($buyer)
            ->getJson(route('pembeli.orders.payment-status', $payment->pesanan))
            ->assertOk()
            ->assertJsonPath('status_pembayaran', 'dibayar')
            ->assertJsonPath('status_pembayaran_label', 'Dibayar');

        $this->get(route('pembeli.orders.show', $payment->pesanan))
            ->assertOk()
            ->assertSee('Pembayaran berhasil')
            ->assertSee('Pembayaran pesanan telah tercatat')
            ->assertDontSee('<textarea data-qris-url', false)
            ->assertSee('Dibayar');
    }

    public function test_invalid_signature_is_rejected_without_querying_midtrans(): void
    {
        $this->configureMidtrans();
        [$payment] = $this->createPayment();
        $notification = $this->notification($payment, 'midtrans-tx-invalid');
        $notification['signature_key'] = str_repeat('0', 128);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('transactionStatus');
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertForbidden();

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_notification_signature_uses_server_key_when_signature_key_is_not_configured(): void
    {
        $this->configureMidtrans();
        config(['services.midtrans.signature_key' => null]);
        [$payment] = $this->createPayment();
        $transactionId = 'midtrans-tx-server-signature';
        $notification = $this->notification($payment, $transactionId);
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-server-key',
        );
        $verified = $this->verifiedTransaction($payment, $transactionId, 'settlement');

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')->once()->with($transactionId)->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
    }

    public function test_verified_qris_capture_marks_payment_paid(): void
    {
        $this->configureMidtrans();
        [$payment] = $this->createPayment();
        $transactionId = 'midtrans-tx-capture';
        $notification = $this->notification($payment, $transactionId);
        $verified = $this->verifiedTransaction($payment, $transactionId, 'capture');
        $verified->status_code = '200';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')->once()->with($transactionId)->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNotNull($payment->fresh()->tanggal_pembayaran);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function nonPaidStatuses(): array
    {
        return [
            'pending' => ['pending', 'belum_dibayar'],
            'denied' => ['deny', 'ditolak'],
            'cancelled' => ['cancel', 'dibatalkan'],
            'expired' => ['expire', 'kedaluwarsa'],
            'failed' => ['failure', 'gagal'],
        ];
    }

    #[DataProvider('nonPaidStatuses')]
    public function test_verified_non_paid_statuses_never_mark_the_payment_paid(
        string $transactionStatus,
        string $expectedPaymentStatus,
    ): void {
        $this->configureMidtrans();
        [$payment] = $this->createPayment();
        $transactionId = 'midtrans-tx-'.$transactionStatus;
        $notification = $this->notification($payment, $transactionId);
        $verified = $this->verifiedTransaction($payment, $transactionId, $transactionStatus);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')->once()->with($transactionId)->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame($expectedPaymentStatus, $payment->fresh()->status_pembayaran);
        $this->assertNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_verified_amount_mismatch_is_rejected_without_changing_payment(): void
    {
        $this->configureMidtrans();
        [$payment] = $this->createPayment();
        $transactionId = 'midtrans-tx-wrong-amount';
        $notification = $this->notification($payment, $transactionId);
        $verified = $this->verifiedTransaction($payment, $transactionId, 'settlement');
        $verified->gross_amount = '999.00';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')->once()->with($transactionId)->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertForbidden();

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
    }

    public function test_out_of_order_pending_notification_does_not_downgrade_paid_status(): void
    {
        $this->configureMidtrans();
        [$payment] = $this->createPayment();
        $transactionId = 'midtrans-tx-out-of-order';
        $payment->update([
            'status_pembayaran' => 'dibayar',
            'tanggal_pembayaran' => now()->subMinute(),
            'midtrans_transaction_id' => $transactionId,
        ]);
        $paidAt = $payment->fresh()->tanggal_pembayaran;
        $notification = $this->notification($payment, $transactionId);
        $verified = $this->verifiedTransaction($payment, $transactionId, 'pending');

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($transactionId, $verified): void {
            $mock->shouldReceive('transactionStatus')->once()->with($transactionId)->andReturn($verified);
        });

        $this->postJson(route('midtrans.notifications'), $notification)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
        $this->assertSame($paidAt, $payment->fresh()->tanggal_pembayaran);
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

    /**
     * @return array{Pembayaran, Produk}
     */
    private function createPayment(): array
    {
        $buyer = User::create([
            'nama' => 'Pembeli Uji',
            'email' => 'buyer@example.test',
            'password' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => 'pembeli',
        ]);
        $category = Kategori::create(['nama_kategori' => 'Sembako']);
        $product = Produk::create([
            'nama_produk' => 'Beras Uji',
            'deskripsi' => 'Beras untuk pengujian.',
            'harga' => '10000.00',
            'stok' => 4,
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);
        $order = Pesanan::create([
            'id_users' => $buyer->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => '10000.00',
            'status_pesanan' => 'menunggu_diproses',
        ]);
        DetailPesanan::create([
            'id_pesanan' => $order->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => 1,
            'harga_satuan' => '10000.00',
            'subtotal' => '10000.00',
        ]);
        $payment = Pembayaran::create([
            'id_pesanan' => $order->getKey(),
            'metode_pembayaran' => 'qris',
            'status_pembayaran' => 'belum_dibayar',
            'tanggal_pembayaran' => null,
            'midtrans_order_id' => 'WS-'.$order->getKey().'-notification',
        ]);

        return [$payment, $product];
    }

    /**
     * @return array<string, string>
     */
    private function notification(Pembayaran $payment, string $transactionId): array
    {
        $notification = [
            'order_id' => $payment->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'transaction_id' => $transactionId,
            'signature_key' => '',
        ];
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-signature-key',
        );

        return $notification;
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
