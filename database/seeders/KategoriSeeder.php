<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Beras & Gandum',
            'Minyak & Margarin',
            'Telur & Olahan',
            'Gula & Bumbu',
            'Makanan Instan',
            'Minuman & Susu',
        ] as $namaKategori) {
            Kategori::firstOrCreate([
                'nama_kategori' => $namaKategori,
            ]);
        }
    }
}
