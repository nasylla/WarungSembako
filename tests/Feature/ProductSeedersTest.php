<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\ProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_temporary_category_and_product_data_is_complete_linked_and_idempotent(): void
    {
        $seeders = [KategoriSeeder::class, ProdukSeeder::class];

        $this->seed($seeders);

        $this->assertSame(6, Kategori::count());
        $this->assertSame(20, Produk::count());

        $product = Produk::with('kategori')->where('nama_produk', 'Beras Premium 5 kg')->firstOrFail();

        $this->assertSame('Beras & Gandum', $product->kategori->nama_kategori);
        $this->assertSame('72500.00', number_format((float) $product->harga, 2, '.', ''));
        $this->assertSame(24, (int) $product->stok);
        $this->assertNull($product->gambar);
        $this->assertNotEmpty($product->deskripsi);

        $this->seed($seeders);

        $this->assertSame(6, Kategori::count());
        $this->assertSame(20, Produk::count());
    }
}
