<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\PengaturanToko;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_update_and_delete_unused_category(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->post(route('pemilik.kategori.store'), ['nama_kategori' => 'Kebutuhan Rumah'])
            ->assertRedirect(route('pemilik.kategori.index'));

        $category = Kategori::where('nama_kategori', 'Kebutuhan Rumah')->firstOrFail();

        $this->patch(route('pemilik.kategori.update', $category), ['nama_kategori' => 'Perlengkapan Rumah'])
            ->assertRedirect(route('pemilik.kategori.index'));

        $this->delete(route('pemilik.kategori.destroy', $category))
            ->assertRedirect(route('pemilik.kategori.index'));

        $this->assertDatabaseMissing('kategori', ['id_kategori' => $category->getKey()]);
    }

    public function test_category_with_product_cannot_be_deleted(): void
    {
        $owner = $this->createOwner();
        $category = Kategori::create(['nama_kategori' => 'Beras & Gandum']);
        Produk::create([
            'nama_produk' => 'Beras Tes',
            'deskripsi' => 'Tes kategori.',
            'harga' => 10000,
            'stok' => 5,
            'satuan' => 'kg',
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);

        $this->actingAs($owner)
            ->delete(route('pemilik.kategori.destroy', $category))
            ->assertSessionHasErrors('kategori');

        $this->assertDatabaseHas('kategori', ['id_kategori' => $category->getKey()]);
    }

    public function test_owner_can_update_order_status_and_confirm_qris_payment(): void
    {
        $owner = $this->createOwner();
        $buyer = $this->createBuyer();
        $order = Pesanan::create([
            'id_users' => $buyer->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => 50000,
            'status_pesanan' => 'menunggu_diproses',
        ]);
        $payment = Pembayaran::create([
            'id_pesanan' => $order->getKey(),
            'metode_pembayaran' => 'qris',
            'status_pembayaran' => 'belum_dibayar',
            'tanggal_pembayaran' => null,
            'kode_qris' => 'QRIS-UJI',
        ]);

        $this->actingAs($owner)
            ->patch(route('pemilik.pesanan.status', $order), ['status_pesanan' => 'diproses'])
            ->assertRedirect();

        $this->assertSame('diproses', $order->fresh()->status_pesanan);

        $this->post(route('pemilik.pesanan.confirm-payment', $order))
            ->assertRedirect();

        $this->assertSame('dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNotNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_owner_cannot_manually_confirm_midtrans_payment(): void
    {
        $owner = $this->createOwner();
        $buyer = $this->createBuyer();
        $order = Pesanan::create([
            'id_users' => $buyer->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => 50000,
            'status_pesanan' => 'menunggu_diproses',
        ]);
        $payment = Pembayaran::create([
            'id_pesanan' => $order->getKey(),
            'metode_pembayaran' => 'qris',
            'status_pembayaran' => 'belum_dibayar',
            'tanggal_pembayaran' => null,
            'midtrans_order_id' => 'WS-'.$order->getKey(),
        ]);

        $this->actingAs($owner)
            ->get(route('pemilik.pesanan.show', $order))
            ->assertOk()
            ->assertDontSee('Konfirmasi Pembayaran QRIS');

        $this->actingAs($owner)
            ->post(route('pemilik.pesanan.confirm-payment', $order))
            ->assertSessionHasErrors([
                'pembayaran' => 'Pembayaran QRIS Midtrans hanya dapat dikonfirmasi melalui notifikasi terverifikasi.',
            ]);

        $this->assertSame('belum_dibayar', $payment->fresh()->status_pembayaran);
        $this->assertNull($payment->fresh()->tanggal_pembayaran);
    }

    public function test_owner_can_view_report_and_update_profile(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->get(route('pemilik.laporan.index'))
            ->assertOk();

        $this->get(route('pemilik.profil.edit'))->assertOk();

        $this->patch(route('pemilik.profil.update'), [
            'nama' => 'Admin Utama',
            'email' => 'admin@warungtri.com',
            'no_hp' => '081234567890',
            'password' => 'admin1234',
            'password_confirmation' => 'admin1234',
        ])->assertRedirect(route('pemilik.profil.edit'));

        $this->assertSame('Admin Utama', $owner->fresh()->nama);
        $this->assertTrue(Hash::check('admin1234', $owner->fresh()->password));
    }

    public function test_owner_can_update_store_settings_and_download_xlsx(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->patch(route('pemilik.profil.update'), [
                'nama_toko' => 'Warung Sembako Tri',
                'alamat_toko' => 'Jl. Contoh No. 123',
                'jam_operasional' => '06.00–12.00 WIB',
                'telepon_toko' => '081234567890',
                'map_url' => 'https://maps.example.test/warung',
                'kode_qris' => 'QRIS-CONTOH',
            ])
            ->assertRedirect(route('pemilik.profil.edit'));

        $this->assertDatabaseHas('pengaturan_toko', [
            'nama_toko' => 'Warung Sembako Tri',
            'alamat' => 'Jl. Contoh No. 123',
            'jam_operasional' => '06.00–12.00 WIB',
        ]);

        $settings = PengaturanToko::query()->firstOrFail();
        $this->assertSame('QRIS-CONTOH', $settings->kode_qris);

        $response = $this->get(route('pemilik.laporan.export'));
        $response->assertOk();
        $this->assertStringEndsWith('.xlsx', $response->headers->get('content-disposition'));
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('content-type'));
    }

    public function test_exported_xlsx_contains_valid_xml_documents_and_product_names(): void
    {
        $owner = $this->createOwner();
        $buyer = $this->createBuyer();
        $category = Kategori::create(['nama_kategori' => 'Bahan Pokok']);
        $product = Produk::create([
            'nama_produk' => 'Beras & Gula',
            'deskripsi' => 'Produk untuk laporan.',
            'harga' => 15000,
            'stok' => 10,
            'satuan' => 'kg',
            'gambar' => null,
            'id_kategori' => $category->getKey(),
        ]);
        $order = Pesanan::create([
            'id_users' => $buyer->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => 15000,
            'status_pesanan' => 'menunggu_diproses',
        ]);
        DetailPesanan::create([
            'id_pesanan' => $order->getKey(),
            'id_produk' => $product->getKey(),
            'jumlah' => 1,
            'harga_satuan' => 15000,
            'subtotal' => 15000,
        ]);

        $response = $this->actingAs($owner)->get(route('pemilik.laporan.export'));
        $filePath = $response->baseResponse->getFile()->getPathname();
        $archive = new \ZipArchive;

        $this->assertSame(true, $archive->open($filePath, \ZipArchive::RDONLY));

        try {
            foreach ([
                '[Content_Types].xml',
                '_rels/.rels',
                'xl/workbook.xml',
                'xl/_rels/workbook.xml.rels',
                'xl/worksheets/sheet1.xml',
            ] as $xmlFile) {
                $xml = $archive->getFromName($xmlFile);
                $this->assertIsString($xml);

                $document = new \DOMDocument;
                $this->assertTrue($document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), $xmlFile);

                if ($xmlFile === 'xl/worksheets/sheet1.xml') {
                    $this->assertStringContainsString('Beras & Gula', $document->textContent);
                }
            }
        } finally {
            $archive->close();

            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
    }

    private function createOwner(): User
    {
        return User::create([
            'nama' => 'Admin WARUNGTRI',
            'email' => 'admin@warungtri.com',
            'no_hp' => '081234567890',
            'password' => Hash::make('admin123'),
            'role' => 'pemilik',
        ]);
    }

    private function createBuyer(): User
    {
        return User::create([
            'nama' => 'Pembeli Uji',
            'email' => 'buyer@example.test',
            'no_hp' => '081234567891',
            'password' => Hash::make('rahasia123'),
            'role' => 'pembeli',
        ]);
    }
}
