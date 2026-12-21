<?php

namespace App\Providers;

use App\Models\PengaturanToko;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (Schema::hasTable('pengaturan_toko')) {
            $settings = PengaturanToko::query()->first();

            if ($settings) {
                config([
                    'warungtri.pickup.name' => $settings->nama_toko,
                    'warungtri.pickup.address' => $settings->alamat,
                    'warungtri.pickup.hours' => $settings->jam_operasional,
                    'warungtri.pickup.phone' => $settings->telepon,
                    'warungtri.pickup.map_url' => $settings->map_url ?: config('warungtri.pickup.map_url'),
                    'warungtri.payments.qris_code' => $settings->kode_qris ?: null,
                ]);
            }
        }
    }
}
