<?php

namespace Tests\Feature;

use App\Models\DetailKeranjang;
use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_view_home_catalog_and_product_detail_from_database(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->actingAs($buyer)
            ->get(route('pembeli.home'))
            ->assertOk()
            ->assertSee($product->nama_produk)
            ->assertSee('Kategori Pilihan Warga')
            ->assertDontSee('Rekomendasi Produk Serupa');

        $this->get(route('pembeli.catalog', ['q' => 'Beras']))
            ->assertOk()
            ->assertSee($product->nama_produk);

        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee($product->deskripsi)
            ->assertSee('Rekomendasi Produk Serupa');

        $this->get(route('pembeli.cart'))->assertOk()->assertSee('Keranjang Anda masih kosong');
        $this->get(route('pembeli.checkout'))->assertOk()->assertSee('Belum ada produk untuk checkout');
        $this->get(route('pembeli.orders.index'))->assertOk()->assertSee('Belum ada riwayat pesanan');

        $this->assertFileExists(public_path('css/warungtri-store.css'));
        $this->assertFileExists(public_path('images/logo-warungtri.png'));
    }

    public function test_guest_can_browse_storefront_but_must_login_to_transact(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Belanja Kebutuhan Pokok')
            ->assertSee('Cari Produk');

        $this->get(route('pembeli.catalog'))->assertOk()->assertSee($product->nama_produk);
        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee('Rekomendasi Produk Serupa');

        $this->post(route('pembeli.cart.add', $product), ['jumlah' => 1])
            ->assertRedirect(route('login'));
        $this->get(route('pembeli.cart'))->assertRedirect(route('login'));
        $this->get(route('pembeli.checkout'))->assertRedirect(route('login'));
        $this->get(route('pembeli.orders.index'))->assertRedirect(route('login'));
    }

    public function test_catalog_filters_products_by_price_and_stock_then_sorts_by_price(): void
    {
        $category = $this->createCategory();
        $belowRange = $this->createProduct($category, stock: 10, name: 'Beras', price: '250.00');
        $outOfStock = $this->createProduct($category, stock: 0, name: 'Minyak', price: '400.00');
        $higherPrice = $this->createProduct($category, stock: 3, name: 'Telur', price: '500.00');
        $lowerPrice = $this->createProduct($category, stock: 10, name: 'Gula', price: '450.00');

        $response = $this->get(route('pembeli.catalog', [
            'harga_min' => 400,
            'harga_max' => 600,
            'stok' => 'tersedia',
            'sort' => 'harga_terendah',
        ]));

        $response->assertOk()
            ->assertSee($lowerPrice->nama_produk)
            ->assertSee($higherPrice->nama_produk)
            ->assertDontSee($belowRange->nama_produk)
            ->assertDontSee($outOfStock->nama_produk)
            ->assertViewHas('products', function ($products) use ($lowerPrice, $higherPrice): bool {
                return $products->total() === 2
                    && $products->getCollection()->pluck('id_produk')->all() === [
                        $lowerPrice->getKey(),
                        $higherPrice->getKey(),
                    ];
            });
    }

    public function test_catalog_rejects_an_unsupported_stock_filter(): void
    {
        $response = $this->get(route('pembeli.catalog', [
            'stok' => 'available',
            'sort' => 'random',
        ]));

        $response->assertInvalid([
            'stok' => 'Pilih ketersediaan stok yang tersedia.',
            'sort' => 'Pilih urutan produk yang tersedia.',
        ]);
    }

    public function test_catalog_rejects_a_maximum_price_below_the_minimum_price(): void
    {
        $response = $this->get(route('pembeli.catalog', [
            'harga_min' => 600,
            'harga_max' => 500,
        ]));

        $response->assertInvalid([
            'harga_max' => 'Harga maksimum harus sama dengan atau lebih besar dari harga minimum.',
        ]);
    }

    public function test_catalog_accepts_a_maximum_price_without_a_minimum_price(): void
    {
        $response = $this->get(route('pembeli.catalog', ['harga_max' => 500]));

        $response->assertOk()
            ->assertViewHas('maxPrice', '500');
    }

    public function test_location_and_contact_details_use_the_configured_address_hours_phone_and_map(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $address = 'Jl. Ring Road Utara No.414, Ngringin, Condongcatur, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55281';
        $mapUrl = 'https://maps.app.goo.gl/c97XekBwVBJGxCFM9';

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($address)
            ->assertSee('05.00–11.00 WIB')
            ->assertSee('+62 889-8528-5404')
            ->assertSee('href="'.$mapUrl.'"', false)
            ->assertSee('href="tel:+6288985285404"', false);

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee($address)
            ->assertSee('05.00–11.00 WIB')
            ->assertSee('+62 889-8528-5404')
            ->assertSee('href="'.$mapUrl.'"', false)
            ->assertSee('href="tel:+6288985285404"', false);
    }

    public function test_buyer_can_add_update_and_remove_only_their_own_cart_items(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)
            ->post(route('pembeli.cart.add', $product), ['jumlah' => 2])
            ->assertRedirect(route('pembeli.cart'));

        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $item = DetailKeranjang::where('id_keranjang', $cart->getKey())->firstOrFail();
        $this->assertSame(2, (int) $item->jumlah);
        $this->assertSame('700.00', number_format((float) $item->subtotal, 2, '.', ''));

        $otherBuyer = $this->createBuyer('other@example.test');
        $this->actingAs($otherBuyer)
            ->patch(route('pembeli.cart.update', $item->getKey()), ['jumlah' => 3])
            ->assertNotFound();

        $this->actingAs($buyer)
            ->patch(route('pembeli.cart.update', $item->getKey()), ['jumlah' => 4])
            ->assertRedirect(route('pembeli.cart'));

        $this->assertSame(4, (int) $item->fresh()->jumlah);

        $this->delete(route('pembeli.cart.remove', $item->getKey()))
            ->assertRedirect(route('pembeli.cart'));
        $this->assertDatabaseMissing('detail_keranjang', ['id_detail_keranjang' => $item->getKey()]);
    }

    public function test_checkout_creates_order_payment_stock_history_and_restricts_order_visibility(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 2]);
        $this->get(route('pembeli.checkout'))->assertOk()->assertSee('Beras Premium');

        $this->post(route('pembeli.checkout.store'), [
            'metode_pembayaran' => 'tunai_saat_ambil',
        ])->assertRedirect();

        $order = Pesanan::where('id_users', $buyer->getKey())->firstOrFail();
        $this->assertSame('700.00', number_format((float) $order->total_harga, 2, '.', ''));
        $this->assertSame('menunggu_diproses', $order->status_pesanan);
        $this->assertSame(1, DetailPesanan::where('id_pesanan', $order->getKey())->count());
        $this->assertSame('tunai_saat_ambil', $order->pembayaran->metode_pembayaran);
        $this->assertSame('belum_dibayar', $order->pembayaran->status_pembayaran);
        $this->assertNull($order->pembayaran->kode_qris);
        $this->assertSame(3, (int) $product->fresh()->stok);
        $this->assertSame(1, RiwayatStok::where('id_produk', $product->getKey())->count());
        $this->assertSame(0, DetailKeranjang::count());

        $this->get(route('pembeli.orders.index'))->assertOk()->assertSee('Pesanan #'.$order->getKey());
        $this->get(route('pembeli.orders.show', $order))->assertOk()->assertSee('Pesanan #'.$order->getKey());

        $anotherBuyer = $this->createBuyer('another@example.test');
        $this->actingAs($anotherBuyer)
            ->get(route('pembeli.orders.show', $order))
            ->assertNotFound();
    }

    public function test_checkout_rejects_stale_stock_without_creating_an_order_or_changing_stock(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 3]);
        $product->stok = 2;
        $product->save();

        $this->from(route('pembeli.checkout'))
            ->post(route('pembeli.checkout.store'), ['metode_pembayaran' => 'tunai_saat_ambil'])
            ->assertRedirect(route('pembeli.checkout'))
            ->assertSessionHasErrors('keranjang');

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(2, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::count());
        $this->assertSame(0, Pembayaran::count());
    }

    public function test_qris_is_rejected_until_an_official_code_is_configured(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        config(['warungtri.payments.qris_code' => null]);
        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 1]);

        $this->post(route('pembeli.checkout.store'), ['metode_pembayaran' => 'qris'])
            ->assertSessionHasErrors('metode_pembayaran');

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(5, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::count());
    }

    public function test_cart_rejects_quantities_above_available_stock(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 1);

        $this->actingAs($buyer)
            ->post(route('pembeli.cart.add', $product), ['jumlah' => 2])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(0, DetailKeranjang::count());
    }

    private function createBuyer(string $email = 'buyer@example.test'): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'nama' => 'Pembeli '.$counter,
            'email' => $email === 'buyer@example.test' && $counter > 1
                ? 'buyer'.$counter.'@example.test'
                : $email,
            'password' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => 'pembeli',
        ]);
    }

    private function createCategory(): Kategori
    {
        static $counter = 0;
        $counter++;

        return Kategori::create(['nama_kategori' => 'Sembako '.$counter]);
    }

    private function createProduct(
        Kategori $category,
        int $stock = 10,
        string $name = 'Beras Premium',
        string $price = '350.00',
    ): Produk {
        static $counter = 0;
        $counter++;

        return Produk::create([
            'nama_produk' => $name.' '.$counter,
            'deskripsi' => 'Beras pulen untuk kebutuhan harian.',
            'harga' => $price,
            'stok' => $stock,
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);
    }
}
