<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_stock_mutations(): void
    {
        $owner = $this->createUser('owner-stock@example.test', 'pemilik');
        $category = Kategori::create(['nama_kategori' => 'Minyak & Margarin']);
        $product = Produk::create([
            'nama_produk' => 'Minyak Uji',
            'deskripsi' => 'Produk stok uji.',
            'harga' => 34000,
            'stok' => 10,
            'satuan' => 'liter',
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);

        $this->actingAs($owner)
            ->post(route('pemilik.stok.mutate', $product), [
                'jenis_perubahan' => 'masuk',
                'jumlah' => 5,
                'keterangan' => 'Restok pemasok',
            ])
            ->assertRedirect(route('pemilik.stok.index'));

        $this->assertSame(15, (int) $product->fresh()->stok);
        $this->assertDatabaseHas('riwayat_stok', [
            'id_produk' => $product->getKey(),
            'jenis_perubahan' => 'masuk',
            'jumlah_perubahan' => 5,
            'stok_sebelum' => 10,
            'stok_sesudah' => 15,
        ]);

        $this->post(route('pemilik.stok.mutate', $product), [
            'jenis_perubahan' => 'keluar',
            'jumlah' => 3,
            'keterangan' => 'Pengambilan internal',
        ])->assertRedirect(route('pemilik.stok.index'));

        $this->assertSame(12, (int) $product->fresh()->stok);
        $this->assertSame(2, RiwayatStok::where('id_produk', $product->getKey())->count());
    }

    public function test_stock_reduction_cannot_make_stock_negative(): void
    {
        $owner = $this->createUser('owner-negative@example.test', 'pemilik');
        $category = Kategori::create(['nama_kategori' => 'Telur & Olahan']);
        $product = Produk::create([
            'nama_produk' => 'Telur Uji',
            'deskripsi' => 'Produk stok uji.',
            'harga' => 28000,
            'stok' => 2,
            'satuan' => 'kg',
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);

        $this->actingAs($owner)
            ->from(route('pemilik.stok.index'))
            ->post(route('pemilik.stok.mutate', $product), [
                'jenis_perubahan' => 'keluar',
                'jumlah' => 5,
                'keterangan' => 'Pengeluaran berlebihan',
            ])
            ->assertRedirect(route('pemilik.stok.index'))
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(2, (int) $product->fresh()->stok);
        $this->assertSame(0, RiwayatStok::where('id_produk', $product->getKey())->count());
    }

    public function test_buyer_cannot_access_admin_stock_routes(): void
    {
        $buyer = $this->createUser('buyer-stock@example.test', 'pembeli');

        $this->actingAs($buyer)
            ->get(route('pemilik.stok.index'))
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
