<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['Beras & Gandum', 'Beras Premium 5 kg', 'Beras premium pulen untuk nasi sehari-hari dan hidangan keluarga.', 72500, 24],
            ['Minyak & Margarin', 'Minyak Goreng Bimoli 2 Liter', 'Minyak goreng untuk memasak, menumis, dan menggoreng kebutuhan dapur.', 34000, 40],
            ['Telur & Olahan', 'Telur Ayam Negeri 1 kg', 'Telur ayam negeri segar untuk lauk, kue, dan berbagai masakan.', 28000, 15],
            ['Gula & Bumbu', 'Gula Pasir Gulaku 1 kg', 'Gula pasir untuk pemanis minuman, membuat kue, dan kebutuhan memasak.', 17500, 50],
            ['Beras & Gandum', 'Tepung Terigu Segitiga Biru 1 kg', 'Tepung terigu untuk membuat kue, roti, gorengan, dan adonan rumahan.', 13000, 35],
            ['Makanan Instan', 'Indomie Goreng', 'Mi instan goreng dengan bumbu gurih untuk hidangan praktis.', 3500, 100],
            ['Minuman & Susu', 'Susu Kental Manis Frisian Flag 370 gram', 'Susu kental manis untuk campuran minuman, kopi, teh, dan hidangan.', 12500, 40],
            ['Minuman & Susu', 'Kopi Kapal Api Special Mix', 'Kopi instan special mix untuk minuman kopi praktis.', 15000, 60],
            ['Beras & Gandum', 'Beras Ramos 5 kg', 'Beras Ramos berkualitas untuk kebutuhan memasak dan konsumsi harian.', 68000, 20],
            ['Beras & Gandum', 'Tepung Tapioka 500 gram', 'Tepung tapioka untuk aneka jajanan, pempek, dan olahan tepung.', 8000, 18],
            ['Minyak & Margarin', 'Minyak Goreng Sania 1 Liter', 'Minyak goreng Sania untuk memasak dan menggoreng sehari-hari.', 18000, 30],
            ['Minyak & Margarin', 'Margarin Blue Band 200 gram', 'Margarin untuk olesan roti, membuat kue, dan memasak hidangan rumahan.', 7500, 25],
            ['Telur & Olahan', 'Telur Puyuh 250 gram', 'Telur puyuh untuk lauk, sate telur, dan pelengkap masakan.', 12000, 12],
            ['Gula & Bumbu', 'Garam Dapur 500 gram', 'Garam dapur untuk bumbu dan penyedap berbagai masakan rumahan.', 4000, 30],
            ['Gula & Bumbu', 'Kecap Manis ABC 135 ml', 'Kecap manis untuk bumbu masakan, nasi goreng, dan pelengkap hidangan.', 8500, 20],
            ['Gula & Bumbu', 'Royco Ayam 1 sachet', 'Bumbu kaldu rasa ayam untuk menambah cita rasa sup dan masakan.', 1000, 60],
            ['Makanan Instan', 'Indomie Kuah Ayam Bawang', 'Mi instan kuah dengan rasa ayam bawang untuk sajian hangat.', 3500, 80],
            ['Makanan Instan', 'Mie Sedaap Goreng', 'Mi instan goreng dengan bumbu dan taburan untuk santapan praktis.', 3500, 70],
            ['Makanan Instan', 'Sarimi Isi 2', 'Mi instan isi dua untuk pilihan makanan praktis dan mengenyangkan.', 4000, 50],
            ['Minuman & Susu', 'Teh Sariwangi 25 kantong', 'Teh celup untuk diseduh sebagai minuman hangat atau dingin.', 12000, 25],
        ];

        $categoryIds = Kategori::whereIn('nama_kategori', collect($products)->pluck(0)->unique())
            ->pluck('id_kategori', 'nama_kategori');

        foreach ($products as [$namaKategori, $namaProduk, $deskripsi, $harga, $stok]) {
            $idKategori = $categoryIds->get($namaKategori);

            if ($idKategori === null) {
                throw new RuntimeException("Kategori {$namaKategori} belum tersedia. Jalankan KategoriSeeder terlebih dahulu.");
            }

            $satuan = match ($namaKategori) {
                'Minyak & Margarin' => 'liter',
                'Minuman & Susu' => 'pcs',
                'Makanan Instan' => 'pcs',
                'Gula & Bumbu' => 'pcs',
                default => 'kg',
            };

            $produk = Produk::withTrashed()->firstOrCreate(
                ['nama_produk' => $namaProduk],
                [
                    'deskripsi' => $deskripsi,
                    'harga' => $harga,
                    'stok' => $stok,
                    'satuan' => $satuan,
                    'gambar' => null,
                    'id_kategori' => $idKategori,
                ],
            );

            if (! $produk->trashed() && blank($produk->satuan)) {
                $produk->update(['satuan' => $satuan]);
            }
        }
    }
}
