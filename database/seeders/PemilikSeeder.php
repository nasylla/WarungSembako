<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PemilikSeeder extends Seeder
{
    public function run(): void
    {
        $existing = User::where('email', 'admin@warungtri.com')->first();

        if ($existing) {
            if ($existing->role !== 'pemilik') {
                throw new RuntimeException('Email admin@warungtri.com sudah digunakan akun non-pemilik.');
            }

            return;
        }

        $password = getenv('WARUNGTRI_OWNER_PASSWORD');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('WARUNGTRI_OWNER_PASSWORD harus diatur saat membuat akun pemilik awal.');
        }

        $user = User::firstOrCreate(
            ['email' => 'admin@warungtri.com'],
            [
                'nama' => 'Admin WARUNGTRI',
                'password' => Hash::make($password),
                'no_hp' => '081234567890',
                'role' => 'pemilik',
            ],
        );

        if ($user->role !== 'pemilik') {
            throw new RuntimeException('Email admin@warungtri.com sudah digunakan akun non-pemilik.');
        }
    }
}
