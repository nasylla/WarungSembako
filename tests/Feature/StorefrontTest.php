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
use Illuminate\Support\Facades\Storage;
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
            ->assertSee('Belanja berdasarkan kategori')
            ->assertDontSee('Produk serupa');

        $this->get(route('pembeli.catalog', ['q' => 'Beras']))
            ->assertOk()
            ->assertSee($product->nama_produk)
            ->assertSee('data-async-cart-add', false)
            ->assertSee('value="stay"', false);

        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee($product->deskripsi)
            ->assertSee('Jumlah')
            ->assertSee('name="next_step"', false)
            ->assertSee('value="stay"', false)
            ->assertSee('data-async-cart-add', false)
            ->assertSee('Beli Sekarang')
            ->assertSee('Produk serupa');

        $this->get(route('pembeli.cart'))->assertOk()->assertSee('Keranjang masih kosong');
        $this->get(route('pembeli.checkout'))->assertOk()->assertSee('Belum ada produk untuk checkout');
        $this->get(route('pembeli.orders.index'))->assertOk()->assertSee('Belum ada riwayat pesanan');

        $this->assertFileExists(public_path('css/warungtri-store.css'));
        $this->assertFileExists(public_path('images/logo-warungtri.png'));
    }

    public function test_order_history_uses_the_shared_left_aligned_footer(): void
    {
        $buyer = $this->createBuyer();

        $this->actingAs($buyer)
            ->get(route('pembeli.orders.index'))
            ->assertOk()
            ->assertSee(date('Y').' WARUNGTRI. Informasi lokasi dan layanan resmi WARUNGTRI.')
            ->assertDontSee('is-centered', false);
    }

    public function test_buyer_account_menu_shows_name_across_storefront_pages(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $profileName = '<span class="profile-name-link" title="'.$buyer->nama.'">'.$buyer->nama.'</span>';
        $pages = [
            route('pembeli.home'),
            route('pembeli.catalog'),
            route('pembeli.products.show', $product),
            route('pembeli.cart'),
            route('pembeli.checkout'),
            route('pembeli.orders.index'),
        ];

        foreach ($pages as $page) {
            $this->actingAs($buyer)
                ->get($page)
                ->assertOk()
                ->assertSee($profileName, false)
                ->assertSee('aria-label="Buka menu akun '.$buyer->nama.'"', false)
                ->assertSee('Akun Pembeli')
                ->assertSee('Setelan Akun')
                ->assertSee('class="profile-menu-link" href="'.route('pembeli.profile.edit').'">', false)
                ->assertSee('<form method="POST" action="'.route('logout').'">', false)
                ->assertSee('class="profile-menu-logout"', false);
        }
    }

    public function test_buyer_home_product_cards_use_the_async_cart_handler(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        foreach ([route('home'), route('pembeli.home')] as $homeRoute) {
            $homeResponse = $this->actingAs($buyer)
                ->get($homeRoute)
                ->assertOk()
                ->assertSee($product->nama_produk)
                ->assertSee("document.querySelectorAll('[data-async-cart-add]')", false);

            $this->assertMatchesRegularExpression(
                '/<form\b(?=[^>]*action="'.preg_quote(route('pembeli.cart.add', $product), '/').'")(?=[^>]*data-async-cart-add)[^>]*>/',
                $homeResponse->getContent(),
            );
        }
    }

    public function test_product_detail_uses_the_stored_image_and_keeps_a_placeholder_when_missing(): void
    {
        Storage::fake('public');
        $category = $this->createCategory();
        $product = $this->createProduct($category);
        $product->gambar = 'products/beras-raja.jpg';
        $product->save();
        Storage::disk('public')->put($product->gambar, 'image');

        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($product->gambar), false)
            ->assertSee('alt="'.$product->nama_produk.'"', false);

        $product->gambar = null;
        $product->save();

        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee('Foto produk belum tersedia');
    }

    public function test_product_detail_disables_purchase_when_stock_is_empty(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 0);

        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertSee('name="next_step"', false)
            ->assertSee('disabled', false);

        $this->actingAs($buyer)
            ->from(route('pembeli.products.show', $product))
            ->post(route('pembeli.cart.add', $product), [
                'jumlah' => 1,
                'next_step' => 'stay',
            ])
            ->assertRedirect(route('pembeli.products.show', $product))
            ->assertInvalid([
                'jumlah' => 'Produk sedang habis dan tidak dapat ditambahkan.',
            ]);

        $this->assertSame(0, DetailKeranjang::count());
    }

    public function test_buy_now_adds_the_product_to_the_existing_cart_and_opens_checkout(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)
            ->post(route('pembeli.cart.add', $product), [
                'jumlah' => 2,
                'next_step' => 'checkout',
            ])
            ->assertRedirect(route('pembeli.checkout'));

        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $this->assertDatabaseHas('detail_keranjang', [
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => 2,
        ]);
    }

    public function test_add_to_cart_from_product_detail_stays_on_detail_and_updates_navbar_count(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);
        $productDetailUrl = route('pembeli.products.show', $product);

        $this->actingAs($buyer)
            ->from($productDetailUrl)
            ->post(route('pembeli.cart.add', $product), [
                'jumlah' => 2,
                'next_step' => 'stay',
            ])
            ->assertRedirect($productDetailUrl)
            ->assertSessionHas('status', 'Produk berhasil ditambahkan ke keranjang.');

        $this->get($productDetailUrl)
            ->assertOk()
            ->assertSee('aria-label="Keranjang, 2 item"', false)
            ->assertSee('class="cart-count">2</span>', false);

        $this->from($productDetailUrl)
            ->post(route('pembeli.cart.add', $product), [
                'jumlah' => 1,
                'next_step' => 'stay',
            ])
            ->assertRedirect($productDetailUrl);

        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $this->assertSame(1, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
        $this->assertDatabaseHas('detail_keranjang', [
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => 3,
        ]);
        $this->get($productDetailUrl)
            ->assertOk()
            ->assertSee('aria-label="Keranjang, 3 item"', false);
    }

    public function test_async_product_add_increments_existing_cart_item_and_returns_updated_count(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)
            ->postJson(route('pembeli.cart.add', $product), [
                'jumlah' => 2,
                'next_step' => 'stay',
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'Produk berhasil ditambahkan ke keranjang.',
                'cart_item_count' => 2,
            ]);

        $this->postJson(route('pembeli.cart.add', $product), [
            'jumlah' => 1,
            'next_step' => 'stay',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Produk berhasil ditambahkan ke keranjang.',
                'cart_item_count' => 3,
            ]);

        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $this->assertSame(1, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
        $this->assertDatabaseHas('detail_keranjang', [
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => 3,
        ]);
        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee('aria-label="Keranjang, 3 item"', false);
        $this->get(route('pembeli.cart'))
            ->assertOk()
            ->assertSee($product->nama_produk)
            ->assertSee('Rp 1.050');
    }

    public function test_async_product_add_returns_stock_error_without_creating_cart_item(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 1);

        $this->actingAs($buyer)
            ->postJson(route('pembeli.cart.add', $product), [
                'jumlah' => 2,
                'next_step' => 'stay',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jumlah')
            ->assertJsonPath('errors.jumlah.0', 'Stok tidak mencukupi. Tersedia 1.');

        $this->assertSame(0, DetailKeranjang::count());
    }

    public function test_catalog_product_cards_add_multiple_products_asynchronously(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $rice = $this->createProduct($category, stock: 4, name: 'Beras', price: '350.00');
        $oil = $this->createProduct($category, stock: 3, name: 'Minyak', price: '120.00');

        $catalogResponse = $this->actingAs($buyer)
            ->get(route('pembeli.catalog'))
            ->assertOk()
            ->assertSee($rice->nama_produk)
            ->assertSee($oil->nama_produk);

        $this->assertMatchesRegularExpression(
            '/<form\b(?=[^>]*action="'.preg_quote(route('pembeli.cart.add', $rice), '/').'")(?=[^>]*data-async-cart-add)[^>]*>/',
            $catalogResponse->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/<form\b(?=[^>]*action="'.preg_quote(route('pembeli.cart.add', $oil), '/').'")(?=[^>]*data-async-cart-add)[^>]*>/',
            $catalogResponse->getContent(),
        );

        $this->postJson(route('pembeli.cart.add', $rice), [
            'jumlah' => 1,
            'next_step' => 'stay',
        ])->assertOk()->assertJsonPath('cart_item_count', 1);

        $this->postJson(route('pembeli.cart.add', $oil), [
            'jumlah' => 2,
            'next_step' => 'stay',
        ])->assertOk()->assertJsonPath('cart_item_count', 3);

        $this->postJson(route('pembeli.cart.add', $rice), [
            'jumlah' => 1,
            'next_step' => 'stay',
        ])->assertOk()->assertJsonPath('cart_item_count', 4);

        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $this->assertSame(2, DetailKeranjang::where('id_keranjang', $cart->getKey())->count());
        $this->assertDatabaseHas('detail_keranjang', [
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $rice->getKey(),
            'jumlah' => 2,
        ]);
        $this->assertDatabaseHas('detail_keranjang', [
            'id_keranjang' => $cart->getKey(),
            'id_produk' => $oil->getKey(),
            'jumlah' => 2,
        ]);
        $this->get(route('pembeli.catalog'))
            ->assertOk()
            ->assertSee('aria-label="Keranjang, 4 item"', false);
        $this->get(route('pembeli.cart'))
            ->assertOk()
            ->assertSee($rice->nama_produk)
            ->assertSee($oil->nama_produk);
    }

    public function test_guest_can_browse_storefront_but_must_login_to_transact(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct($category);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Belanja sembako')
            ->assertSee('Cari Produk')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Profil Pembeli');

        $this->get(route('pembeli.catalog'))->assertOk()->assertSee($product->nama_produk);
        $this->get(route('pembeli.products.show', $product))
            ->assertOk()
            ->assertSee('Produk serupa');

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

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 1]);
        $this->actingAs($buyer)
            ->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee($address)
            ->assertSee('05.00–11.00 WIB')
            ->assertSee('+62 889-8528-5404')
            ->assertSee('Pengambilan Pesanan')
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
            ->patch(route('pembeli.cart.update', $item->getKey()), ['jumlah' => 1])
            ->assertRedirect(route('pembeli.cart'));

        $this->assertSame(1, (int) $item->fresh()->jumlah);
        $this->assertSame('350.00', number_format((float) $item->fresh()->subtotal, 2, '.', ''));

        $this->actingAs($buyer)
            ->patch(route('pembeli.cart.update', $item->getKey()), ['jumlah' => 4])
            ->assertRedirect(route('pembeli.cart'));

        $this->assertSame(4, (int) $item->fresh()->jumlah);
        $this->assertSame('1400.00', number_format((float) $item->fresh()->subtotal, 2, '.', ''));

        $this->delete(route('pembeli.cart.remove', $item->getKey()))
            ->assertRedirect(route('pembeli.cart'));
        $this->assertDatabaseMissing('detail_keranjang', ['id_detail_keranjang' => $item->getKey()]);
        $this->get(route('pembeli.cart'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong');
    }

    public function test_cart_shows_product_subtotals_and_total_from_database_items(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $rice = $this->createProduct($category, stock: 2, name: 'Beras', price: '350.00');
        $oil = $this->createProduct($category, stock: 5, name: 'Minyak', price: '120.00');

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $rice), ['jumlah' => 2]);
        $this->post(route('pembeli.cart.add', $oil), ['jumlah' => 1]);

        $this->get(route('pembeli.cart'))
            ->assertOk()
            ->assertSee($rice->nama_produk)
            ->assertSee($oil->nama_produk)
            ->assertSee($category->nama_kategori)
            ->assertSee('Rp 350 / item')
            ->assertSee('Rp 700')
            ->assertSee('Rp 120')
            ->assertSee('Rp 820')
            ->assertSee('aria-label="Foto produk '.$rice->nama_produk.' belum tersedia"', false)
            ->assertSee('aria-label="Kurangi jumlah '.$rice->nama_produk.'"', false)
            ->assertSee('aria-label="Tambah jumlah '.$rice->nama_produk.'" disabled', false)
            ->assertSee('aria-label="Kurangi jumlah '.$oil->nama_produk.'" disabled', false)
            ->assertSee('href="'.route('pembeli.checkout').'"', false);
    }

    public function test_checkout_creates_order_payment_stock_history_and_restricts_order_visibility(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 2]);
        $this->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('Daftar Produk')
            ->assertSee($product->nama_produk)
            ->assertSee('Data Pengambil Pesanan')
            ->assertSee('Rincian Pembayaran')
            ->assertSee('Stok tersedia: 5')
            ->assertSee('value="'.$buyer->nama.'"', false)
            ->assertSee('value="'.$buyer->no_hp.'"', false)
            ->assertSee('Rp 700')
            ->assertSee('Biaya layanan & kemasan')
            ->assertSee('Biaya pengiriman')
            ->assertSee('Tunai di Kasir')
            ->assertSee('aria-current="step"', false);

        $pickupNote = '<b>pilih telur</b> yang tidak retak.';
        $response = $this->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => 'Nama Pengambil',
            'no_hp_pengambil' => '0812-3456-7890',
            'catatan_pesanan' => $pickupNote,
            'metode_pembayaran' => 'tunai_saat_ambil',
        ]);

        $order = Pesanan::where('id_users', $buyer->getKey())->firstOrFail();
        $response->assertRedirect(route('pembeli.orders.show', $order))
            ->assertSessionHas('status', 'Pesanan berhasil dibuat. Silakan bayar tunai saat mengambil pesanan di warung.');
        $this->assertSame('700.00', number_format((float) $order->total_harga, 2, '.', ''));
        $this->assertSame('menunggu_diproses', $order->status_pesanan);
        $this->assertSame('Nama Pengambil', $order->nama_pengambil);
        $this->assertSame('0812-3456-7890', $order->no_hp_pengambil);
        $this->assertSame($pickupNote, $order->catatan_pesanan);
        $this->assertSame(1, DetailPesanan::where('id_pesanan', $order->getKey())->count());
        $this->assertSame('tunai_saat_ambil', $order->pembayaran->metode_pembayaran);
        $this->assertSame('belum_dibayar', $order->pembayaran->status_pembayaran);
        $this->assertNull($order->pembayaran->kode_qris);
        $this->assertSame(3, (int) $product->fresh()->stok);
        $this->assertSame(1, RiwayatStok::where('id_produk', $product->getKey())->count());
        $this->assertSame(0, DetailKeranjang::count());

        $this->get(route('pembeli.orders.index'))->assertOk()->assertSee('Pesanan #'.$order->getKey());
        $this->get(route('pembeli.orders.show', $order))
            ->assertOk()
            ->assertSee('Pesanan #'.$order->getKey())
            ->assertSee('Nama Pengambil')
            ->assertSee('0812-3456-7890')
            ->assertSee('&lt;b&gt;pilih telur&lt;/b&gt; yang tidak retak.', false)
            ->assertDontSee($pickupNote, false)
            ->assertSee('Konfirmasi');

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
            ->post(route('pembeli.checkout.store'), [
                'nama_pengambil' => $buyer->nama,
                'no_hp_pengambil' => $buyer->no_hp,
                'metode_pembayaran' => 'tunai_saat_ambil',
            ])
            ->assertRedirect(route('pembeli.checkout'))
            ->assertSessionHasErrors('keranjang');

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(2, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::count());
        $this->assertSame(0, Pembayaran::count());
    }

    public function test_qris_is_selectable_but_checkout_rejects_it_until_midtrans_is_configured(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 5);

        config([
            'services.midtrans.server_key' => null,
            'services.midtrans.client_key' => null,
            'services.midtrans.signature_key' => null,
        ]);
        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 1]);

        $this->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('QRIS')
            ->assertSee('<input type="radio" name="metode_pembayaran" value="tunai_saat_ambil"', false)
            ->assertSee('<input type="radio" name="metode_pembayaran" value="qris" >', false)
            ->assertSee('konfigurasi pembayaran belum lengkap');

        $this->from(route('pembeli.checkout'))->post(route('pembeli.checkout.store'), [
            'nama_pengambil' => $buyer->nama,
            'no_hp_pengambil' => $buyer->no_hp,
            'metode_pembayaran' => 'qris',
        ])
            ->assertSessionHasErrors('metode_pembayaran');

        $this->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('value="qris" checked', false);

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(5, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::count());
    }

    public function test_checkout_rejects_invalid_pickup_contact_without_creating_an_order(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 3);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 1]);

        $this->from(route('pembeli.checkout'))
            ->post(route('pembeli.checkout.store'), [
                'nama_pengambil' => '',
                'no_hp_pengambil' => 'kontak tidak valid',
                'metode_pembayaran' => 'tunai_saat_ambil',
            ])
            ->assertRedirect(route('pembeli.checkout'))
            ->assertInvalid([
                'nama_pengambil' => 'Nama lengkap pemesan wajib diisi.',
                'no_hp_pengambil' => 'Nomor kontak harus berisi 8 hingga 25 karakter angka atau format nomor telepon yang valid.',
            ]);

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(3, (int) $product->fresh()->stok);
        $this->assertSame(1, DetailKeranjang::count());
    }

    public function test_checkout_item_controls_update_quantity_and_remove_item_without_leaving_checkout(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 4);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 2]);
        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $item = DetailKeranjang::where('id_keranjang', $cart->getKey())->firstOrFail();

        $this->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('Tambah jumlah '.$product->nama_produk)
            ->assertSee('Kurangi jumlah '.$product->nama_produk);

        $this->patch(route('pembeli.cart.update', $item->getKey()), [
            'jumlah' => 3,
            'return_to' => 'checkout',
        ])->assertRedirect(route('pembeli.checkout'));
        $this->assertSame(3, (int) $item->fresh()->jumlah);
        $this->get(route('pembeli.checkout'))->assertOk()->assertSee('Rp 1.050');

        $this->patch(route('pembeli.cart.update', $item->getKey()), [
            'jumlah' => 2,
            'return_to' => 'checkout',
        ])->assertRedirect(route('pembeli.checkout'));
        $this->assertSame(2, (int) $item->fresh()->jumlah);
        $this->get(route('pembeli.checkout'))->assertOk()->assertSee('Rp 700');

        $this->delete(route('pembeli.cart.remove', $item->getKey()), ['return_to' => 'checkout'])
            ->assertRedirect(route('pembeli.checkout'));
        $this->assertDatabaseMissing('detail_keranjang', ['id_detail_keranjang' => $item->getKey()]);
        $this->get(route('pembeli.checkout'))
            ->assertOk()
            ->assertSee('Belum ada produk untuk checkout');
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

    public function test_cart_update_rejects_quantities_above_available_stock(): void
    {
        $buyer = $this->createBuyer();
        $category = $this->createCategory();
        $product = $this->createProduct($category, stock: 3);

        $this->actingAs($buyer)->post(route('pembeli.cart.add', $product), ['jumlah' => 2]);
        $cart = Keranjang::where('id_users', $buyer->getKey())->firstOrFail();
        $item = DetailKeranjang::where('id_keranjang', $cart->getKey())->firstOrFail();

        $this->from(route('pembeli.cart'))
            ->patch(route('pembeli.cart.update', $item->getKey()), ['jumlah' => 4])
            ->assertRedirect(route('pembeli.cart'))
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(2, (int) $item->fresh()->jumlah);
        $this->assertSame('700.00', number_format((float) $item->fresh()->subtotal, 2, '.', ''));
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
