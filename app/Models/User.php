<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_users';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'nama_panggilan',
        'email',
        'password',
        'no_hp',
        'role',
        'catatan_pengambilan',
        'profile_photo_path',
        'preferred_payment',
        'notify_whatsapp_ready',
    ];

    protected $hidden = [
        'password',
        'profile_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'notify_whatsapp_ready' => 'boolean',
        ];
    }

    public function getAccountDisplayNameAttribute(): string
    {
        $nickname = trim((string) $this->nama_panggilan);
        if ($nickname !== '') {
            return $nickname;
        }

        $name = trim((string) $this->nama);
        if ($name !== '' && ! preg_match('/^\d{10,}$/', $name)) {
            return $name;
        }

        $emailName = trim((string) Str::before($this->email, '@'));
        $emailName = preg_replace('/[._-]+/', ' ', $emailName) ?? '';
        $emailName = trim(Str::title($emailName));

        return $emailName !== '' ? $emailName : 'Pembeli WARUNGTRI';
    }

    public function keranjang(): HasOne
    {
        return $this->hasOne(Keranjang::class, 'id_users', 'id_users');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_users', 'id_users');
    }
}
