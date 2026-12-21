<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nama_panggilan', 100)->nullable();
            $table->text('catatan_pengambilan')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('preferred_payment', 30)->nullable();
            $table->boolean('notify_whatsapp_ready')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nama_panggilan',
                'catatan_pengambilan',
                'profile_photo_path',
                'preferred_payment',
                'notify_whatsapp_ready',
            ]);
        });
    }
};
