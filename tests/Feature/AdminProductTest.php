<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_product_with_image_and_soft_delete(): void
    {
        Storage::fake('public');
        $owner = $this->createUser('owner-product@example.test', 'pemilik');
        $category = Kategori::create(['nama_kategori' => 'Beras & Gandum']);

        $this->actingAs($owner)
            ->get(route('pemilik.produk.index'))
            ->assertOk();

        $this->post(route('pemilik.produk.store'), [
            'nama_produk' => 'Beras Uji',
            'id_kategori' => $category->getKey(),
            'deskripsi' => 'Produk untuk pengujian.',
            'harga' => 15000,
            'stok' => 12,
            'satuan' => 'kg',
            'gambar' => UploadedFile::fake()->image('beras.jpg', 300, 300),
        ])->assertRedirect(route('pemilik.produk.index'));

        $product = Produk::where('nama_produk', 'Beras Uji')->firstOrFail();
        $this->assertSame('kg', $product->satuan);
        $this->assertTrue(Storage::disk('public')->exists($product->gambar));

        $this->patch(route('pemilik.produk.update', $product), [
            'nama_produk' => 'Beras Uji Update',
            'id_kategori' => $category->getKey(),
            'deskripsi' => 'Deskripsi diperbarui.',
            'harga' => 17500,
            'stok' => 8,
            'satuan' => 'kg',
        ])->assertRedirect(route('pemilik.produk.index'));

        $this->assertSame(8, (int) $product->fresh()->stok);

        $this->delete(route('pemilik.produk.destroy', $product))
            ->assertRedirect(route('pemilik.produk.index'));

        $this->assertSoftDeleted('produk', ['id_produk' => $product->getKey()]);
        $this->get(route('pembeli.catalog'))->assertDontSee('Beras Uji Update');
    }

    public function test_product_validation_rejects_negative_values_and_invalid_category(): void
    {
        $owner = $this->createUser('owner-validation@example.test', 'pemilik');

        $this->actingAs($owner)
            ->from(route('pemilik.produk.create'))
            ->post(route('pemilik.produk.store'), [
                'nama_produk' => '',
                'id_kategori' => 999999,
                'harga' => -100,
                'stok' => -2,
                'satuan' => '',
            ])
            ->assertRedirect(route('pemilik.produk.create'))
            ->assertSessionHasErrors(['nama_produk', 'id_kategori', 'harga', 'stok', 'satuan']);
    }

    public function test_buyer_cannot_access_admin_product_routes(): void
    {
        $buyer = $this->createUser('buyer-admin@example.test', 'pembeli');

        $this->actingAs($buyer)
            ->get(route('pemilik.produk.index'))
            ->assertForbidden();
    }

    private function createUser(string $email, string $role): User
    {
        return User::create([
            'nama' => 'Pengguna Uji',
            'email' => $email,
            'no_hp' => '081234567890',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
        ]);
    }
}
