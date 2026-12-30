<?php

namespace Tests\Feature\Http\Controllers;

use App\Contracts\MidtransApiClient;
use App\Models\DetailKeranjang;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class CheckoutControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_qris_checkout_uses_database_total_and_shows_dynamic_qr(): void
    {
        $this->configureMidtrans();
        config(['services.midtrans.signature_key' => null]);
        $buyer = $this->createBuyer();
        [$cart, $product] = $this->createCart($buyer, '12500.00', 2, 5);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/gopay/test/qr-code';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($qrUrl): void {
            $mock->shouldReceive('chargeQris')
                ->once()
                ->withArgs(fn (string $orderId, int $amount): bool => Str::startsWith($orderId, 'WS-') && $amount === 25000)
                ->andReturnUsing(fn (string $orderId, int $amount): object => (object) [
                    'status_code' => '201',
                    'order_id' => $orderId,
                    'transaction_id' => 'midtrans-tx-checkout',
                    'payment_type' => 'gopay',
                    'transaction_status' => 'pending',
                    'gross_amount' => number_format($amount, 2, '.', ''),
                    'actions' => [(object) ['name' => 'generate-qr-code', 'url' => $qrUrl]],
                ]);
        });

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('<strong>QRIS</strong>', false)
            ->assertSee('Tunai di Kasir')
            ->assertDontSee('Midtrans');

        $response = $this->actingAs($buyer)->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => 'Pembeli Uji',
            'no_hp_pengambil' => '081234567890',
            'metode_pembayaran' => 'qris',
        ]);

        $order = Pesanan::query()->firstOrFail();
        $payment = Pembayaran::query()->firstOrFail();

        $response->assertRedirect(route('pembeli.orders.show', $order))
            ->assertSessionHas('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran melalui QRIS.');
        $this->assertSame('25000.00', number_format((float) $order->total_harga, 2, '.', ''));
        $this->assertSame('belum_dibayar', $payment->status_pembayaran);
        $this->assertSame($qrUrl, $payment->qris_url);
        $this->assertSame('midtrans-tx-checkout', $payment->midtrans_transaction_id);
        $this->assertSame(3, (int) $product->fresh()->stok);
        $this->assertSame(0, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());

        $this->get(route('pembeli.orders.show', $order))
            ->assertOk()
            ->assertSee('Menunggu pembayaran QRIS')
            ->assertSee('Total Rp 25.000')
            ->assertSee('ID Transaksi: <strong data-qris-transaction-id>midtrans-tx-checkout</strong>', false)
            ->assertSee('data-copy-qris-url', false)
            ->assertDontSee('URL Gambar QR')
            ->assertDontSee('<textarea', false)
            ->assertSee('data-qris-status-url', false)
            ->assertSee('alt="QRIS pembayaran untuk pesanan #'.$order->getKey().'"', false)
            ->assertSee($qrUrl, false);
    }

    public function test_qris_checkout_retries_automatically_after_midtrans_conflict(): void
    {
        $this->configureMidtrans();
        $buyer = $this->createBuyer();
        $this->createCart($buyer, '10000.00', 1, 3);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/gopay/retry/qr-code';

        $this->mock(MidtransApiClient::class, function (MockInterface $mock) use ($qrUrl): void {
            $mock->shouldReceive('chargeQris')
                ->once()
                ->andThrow(new \Exception('Midtrans HTTP 406 conflict'));
            $mock->shouldReceive('chargeQris')
                ->once()
                ->andReturnUsing(fn (string $orderId, int $amount): object => (object) [
                    'status_code' => '201',
                    'order_id' => $orderId,
                    'transaction_id' => 'midtrans-tx-auto-retry',
                    'payment_type' => 'gopay',
                    'transaction_status' => 'pending',
                    'gross_amount' => '10000.00',
                    'actions' => [(object) [
                        'name' => 'generate-qr-code',
                        'url' => $qrUrl,
                    ]],
                ]);
        });

        $response = $this->actingAs($buyer)->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => 'Pembeli Uji',
            'no_hp_pengambil' => '081234567890',
            'metode_pembayaran' => 'qris',
        ]);

        $order = Pesanan::query()->firstOrFail();
        $payment = Pembayaran::query()->firstOrFail();

        $response->assertRedirect(route('pembeli.orders.show', $order))
            ->assertSessionHas('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran melalui QRIS.');
        $this->assertSame($qrUrl, $payment->qris_url);
        $this->assertSame('midtrans-tx-auto-retry', $payment->midtrans_transaction_id);
    }

    public function test_repeated_qris_checkout_does_not_create_another_order_or_charge(): void
    {
        $this->configureMidtrans();
        $buyer = $this->createBuyer();
        $this->createCart($buyer, '10000.00', 1, 3);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldReceive('chargeQris')
                ->once()
                ->withArgs(fn (string $orderId, int $amount): bool => Str::startsWith($orderId, 'WS-') && $amount === 10000)
                ->andReturnUsing(fn (string $orderId, int $amount): object => (object) [
                    'status_code' => '201',
                    'order_id' => $orderId,
                    'transaction_id' => 'midtrans-tx-duplicate-check',
                    'payment_type' => 'qris',
                    'transaction_status' => 'pending',
                    'gross_amount' => number_format($amount, 2, '.', ''),
                    'actions' => [(object) [
                        'name' => 'generate-qr-code',
                        'url' => 'https://api.sandbox.midtrans.com/v2/gopay/test/qr-code',
                    ]],
                ]);
        });

        $payload = [
            'nama_pengambil' => 'Pembeli Uji',
            'no_hp_pengambil' => '081234567890',
            'metode_pembayaran' => 'qris',
        ];

        $this->actingAs($buyer)
            ->post(route('pembeli.checkout.store'), $payload)
            ->assertRedirect();

        $this->post(route('pembeli.checkout.store'), $payload)
            ->assertSessionHasErrors('keranjang');

        $this->assertSame(1, Pesanan::query()->count());
        $this->assertSame(1, Pembayaran::query()->count());
    }

    public function test_qris_checkout_is_rejected_when_production_mode_is_enabled(): void
    {
        config([
            'services.midtrans.server_key' => 'sandbox-server-key',
            'services.midtrans.client_key' => 'sandbox-client-key',
            'services.midtrans.signature_key' => 'sandbox-signature-key',
            'services.midtrans.is_production' => true,
        ]);
        $buyer = $this->createBuyer();
        [$cart] = $this->createCart($buyer, '10000.00', 1, 3);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('chargeQris');
        });

        $this->actingAs($buyer)
            ->post(route('pembeli.checkout.store'), [
                'nama_pengambil' => 'Pembeli Uji',
                'no_hp_pengambil' => '081234567890',
                'metode_pembayaran' => 'qris',
            ])
            ->assertSessionHasErrors('metode_pembayaran');

        $this->assertSame(0, Pesanan::query()->count());
        $this->assertSame(1, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
    }

    public function test_cash_checkout_remains_available_without_midtrans_configuration(): void
    {
        $buyer = $this->createBuyer();
        [$cart, $product] = $this->createCart($buyer, '12000.00', 1, 5);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('chargeQris');
        });

        $response = $this->actingAs($buyer)->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => 'Pembeli Uji',
            'no_hp_pengambil' => '081234567890',
            'metode_pembayaran' => 'tunai_saat_ambil',
        ]);

        $order = Pesanan::query()->firstOrFail();
        $payment = Pembayaran::query()->firstOrFail();

        $response->assertRedirect(route('pembeli.orders.show', $order));
        $this->assertSame('tunai_saat_ambil', $payment->metode_pembayaran);
        $this->assertSame('belum_dibayar', $payment->status_pembayaran);
        $this->assertNull($payment->midtrans_order_id);
        $this->assertSame(4, (int) $product->fresh()->stok);
        $this->assertSame(0, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
    }

    public function test_qris_checkout_rejects_fractional_rupiah_without_creating_an_order(): void
    {
        $this->configureMidtrans();
        $buyer = $this->createBuyer();
        [$cart, $product] = $this->createCart($buyer, '10000.50', 1, 5);

        $this->mock(MidtransApiClient::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('chargeQris');
        });

        $this->actingAs($buyer)->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => 'Pembeli Uji',
            'no_hp_pengambil' => '081234567890',
            'metode_pembayaran' => 'qris',
        ])->assertInvalid([
            'metode_pembayaran' => 'Pembayaran QRIS harus memiliki total positif dalam kelipatan rupiah penuh.',
        ]);

        $this->assertSame(0, Pesanan::query()->count());
        $this->assertSame(5, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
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

    private function createBuyer(): User
    {
        return User::create([
            'nama' => 'Pembeli Uji',
            'email' => 'buyer@example.test',
            'password' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => 'pembeli',
        ]);
    }

    /**
     * @return array{Keranjang, Produk}
     */
    private function createCart(User $buyer, string $unitPrice, int $quantity, int $stock): array
    {
        $category = Kategori::create(['nama_kategori' => 'Sembako']);
        $product = Produk::create([
            'nama_produk' => 'Beras Uji',
            'deskripsi' => 'Beras untuk pengujian.',
            'harga' => $unitPrice,
            'stok' => $stock,
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);
        $cart = Keranjang::create([
            'tanggal_dibuat' => now(),
            'id_users' => $buyer->getKey(),
        ]);

        DetailKeranjang::create([
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => $quantity,
            'subtotal' => '1.00',
        ]);

        return [$cart, $product];
    }
}
