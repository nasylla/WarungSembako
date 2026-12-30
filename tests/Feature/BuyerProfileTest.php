<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuyerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_owner_is_forbidden_from_buyer_profile_routes(): void
    {
        $this->get(route('pembeli.profile.edit'))
            ->assertRedirect(route('login'));
        $this->put(route('pembeli.profile.update'))
            ->assertRedirect(route('login'));
        $this->put(route('pembeli.profile.password'))
            ->assertRedirect(route('login'));
        $this->get(route('pembeli.profile.photo'))
            ->assertRedirect(route('login'));
        $this->post(route('pembeli.profile.photo.update'))
            ->assertRedirect(route('login'));
        $this->put(route('pembeli.profile.payment-preference'))
            ->assertRedirect(route('login'));
        $this->put(route('pembeli.profile.whatsapp-preference'))
            ->assertRedirect(route('login'));

        $owner = $this->createUser('pemilik');

        $this->actingAs($owner)
            ->get(route('pembeli.profile.edit'))
            ->assertForbidden();
        $this->put(route('pembeli.profile.update'))
            ->assertForbidden();
        $this->put(route('pembeli.profile.password'))
            ->assertForbidden();
        $this->post(route('pembeli.profile.photo.update'))
            ->assertForbidden();
        $this->put(route('pembeli.profile.payment-preference'))
            ->assertForbidden();
        $this->put(route('pembeli.profile.whatsapp-preference'))
            ->assertForbidden();
    }

    public function test_buyer_can_view_account_details_without_exposing_password(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->get(route('pembeli.profile.edit'))
            ->assertOk()
            ->assertSee($buyer->nama)
            ->assertSee($buyer->email)
            ->assertSee($buyer->no_hp)
            ->assertSee(route('pembeli.profile.edit'))
            ->assertSee(route('pembeli.orders.index'))
            ->assertSee('Akun Pembeli')
            ->assertSee('Setelan Akun')
            ->assertSee('Informasi Profil dan Kontak')
            ->assertSee('Keamanan &amp; Kata Sandi', false)
            ->assertSee('Pengambilan dan Pembayaran')
            ->assertSee('Bantuan dan Kontak Warung')
            ->assertSee('https://wa.me/')
            ->assertSee(route('logout'))
            ->assertSee('name="current_password"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('password-lama', false)
            ->assertDontSee('value="'.$buyer->password.'"', false);
    }

    public function test_buyer_profile_escapes_their_name_in_rendered_html(): void
    {
        $buyer = $this->createUser(name: '<script>alert(1)</script>');

        $this->actingAs($buyer)
            ->get(route('pembeli.profile.edit'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_account_menu_does_not_display_numeric_identity_as_the_buyer_name(): void
    {
        $buyer = $this->createUser(name: '3303144812050003');
        $buyer->email = 'budi.santoso@example.test';
        $buyer->save();

        $this->actingAs($buyer)
            ->get(route('pembeli.home'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('3303144812050003');
    }

    public function test_buyer_can_update_profile_without_changing_role(): void
    {
        $buyer = $this->createUser();
        $otherBuyer = $this->createUser(name: 'Akun Lain');

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.update'), [
                'nama' => 'Nama Baru',
                'nama_panggilan' => 'Budi',
                'no_hp' => '0812345678901',
                'email' => 'nama.baru@example.test',
                'catatan_pengambilan' => 'Ambil setelah jam kerja.',
                'role' => 'pemilik',
                'id_users' => $otherBuyer->getKey(),
            ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'nama' => 'Nama Baru',
            'nama_panggilan' => 'Budi',
            'email' => 'nama.baru@example.test',
            'no_hp' => '0812345678901',
            'catatan_pengambilan' => 'Ambil setelah jam kerja.',
            'role' => 'pembeli',
        ]);
        $this->assertDatabaseHas('users', [
            'id_users' => $otherBuyer->getKey(),
            'nama' => 'Akun Lain',
            'email' => $otherBuyer->email,
            'role' => 'pembeli',
        ]);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $buyer = $this->createUser();
        $otherBuyer = $this->createUser(name: 'Pembeli Lain');

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.update'), [
                'nama' => $buyer->nama,
                'nama_panggilan' => '',
                'no_hp' => $buyer->no_hp,
                'email' => $otherBuyer->email,
                'catatan_pengambilan' => '',
            ])
            ->assertSessionHasErrors([
                'email' => 'Alamat email sudah digunakan oleh akun lain.',
            ]);

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'email' => $buyer->email,
        ]);
    }

    public function test_profile_rejects_invalid_email_nickname_and_pickup_note(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.update'), [
                'nama' => $buyer->nama,
                'nama_panggilan' => str_repeat('a', 101),
                'no_hp' => $buyer->no_hp,
                'email' => 'alamat-email-tidak-valid',
                'catatan_pengambilan' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors([
                'email' => 'Alamat email harus menggunakan format yang valid.',
                'nama_panggilan' => 'Nama panggilan maksimal 100 karakter.',
                'catatan_pengambilan' => 'Catatan pengambilan maksimal 500 karakter.',
            ]);

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'email' => $buyer->email,
            'nama_panggilan' => null,
            'catatan_pengambilan' => null,
        ]);
    }

    public function test_profile_displays_only_the_buyers_completed_order_statistics(): void
    {
        $buyer = $this->createUser();
        $otherBuyer = $this->createUser(name: 'Pembeli Lain');

        $this->createOrder($buyer, 'selesai', '12500.00');
        $this->createOrder($buyer, 'menunggu_diproses', '8000.00');
        $this->createOrder($buyer, 'siap_diambil', '3000.00');
        $this->createOrder($otherBuyer, 'selesai', '50000.00');

        $this->actingAs($buyer)
            ->get(route('pembeli.profile.edit'))
            ->assertOk()
            ->assertSee('Pesanan Selesai')
            ->assertSee('Rp 12.500')
            ->assertSee('Titik Pengambilan')
            ->assertSee(config('warungtri.pickup.address'));
    }

    public function test_buyer_can_upload_and_view_their_private_profile_photo(): void
    {
        Storage::fake('local');
        $buyer = $this->createUser();
        $photo = UploadedFile::fake()->image('avatar.png');

        $this->actingAs($buyer)
            ->post(route('pembeli.profile.photo.update'), [
                'profile_photo' => $photo,
                'id_users' => $this->createUser(name: 'Akun Lain')->getKey(),
            ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Foto profil berhasil diperbarui.');

        $photoPath = $buyer->fresh()->profile_photo_path;
        $this->assertNotEmpty($photoPath);
        $this->assertStringStartsWith('profile-photos/'.$buyer->getKey().'/', $photoPath);
        Storage::disk('local')->assertExists($photoPath);

        $this->post(route('pembeli.profile.photo.update'), [
            'profile_photo' => UploadedFile::fake()->image('replacement.webp'),
        ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Foto profil berhasil diperbarui.');

        $replacementPath = $buyer->fresh()->profile_photo_path;
        $this->assertNotSame($photoPath, $replacementPath);
        Storage::disk('local')->assertMissing($photoPath);
        Storage::disk('local')->assertExists($replacementPath);

        $this->get(route('pembeli.profile.edit'))
            ->assertOk()
            ->assertSee(route('pembeli.profile.photo'));
        $photoResponse = $this->get(route('pembeli.profile.photo'));
        $photoResponse->assertOk();
        $this->assertStringContainsString('private', (string) $photoResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $photoResponse->headers->get('Cache-Control'));
    }

    public function test_buyer_cannot_view_another_users_private_profile_photo(): void
    {
        Storage::fake('local');
        $photoOwner = $this->createUser();
        $photoPath = UploadedFile::fake()->image('avatar.png')
            ->store('profile-photos/'.$photoOwner->getKey(), 'local');
        $photoOwner->profile_photo_path = $photoPath;
        $photoOwner->save();
        $anotherBuyer = $this->createUser(name: 'Pembeli Lain');

        $this->actingAs($anotherBuyer)
            ->get(route('pembeli.profile.photo'))
            ->assertNotFound();

        Storage::disk('local')->assertExists($photoPath);
        $this->assertSame($photoPath, $photoOwner->fresh()->profile_photo_path);
    }

    public function test_profile_photo_rejects_non_image_files(): void
    {
        Storage::fake('local');
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->post(route('pembeli.profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->create('avatar.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'profile_photo' => 'File yang dipilih harus berupa gambar.',
            ]);

        $this->assertNull($buyer->fresh()->profile_photo_path);
        Storage::disk('local')->assertDirectoryEmpty('profile-photos/'.$buyer->getKey());
    }

    public function test_profile_photo_rejects_files_over_two_megabytes(): void
    {
        Storage::fake('local');
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->post(route('pembeli.profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('avatar.png')->size(2049),
            ])
            ->assertSessionHasErrors([
                'profile_photo' => 'Ukuran foto profil maksimal 2 MB.',
            ]);

        $this->assertNull($buyer->fresh()->profile_photo_path);
        Storage::disk('local')->assertDirectoryEmpty('profile-photos/'.$buyer->getKey());
    }

    public function test_buyer_can_save_payment_and_whatsapp_notification_preferences(): void
    {
        config(['warungtri.payments.qris_code' => 'WARUNGTRI-QRIS-TEST']);
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->put(route('pembeli.profile.payment-preference'), [
                'preferred_payment' => 'tunai_saat_ambil',
            ])
            ->assertRedirect(route('pembeli.profile.edit'));

        $this->put(route('pembeli.profile.payment-preference'), [
            'preferred_payment' => 'qris',
        ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Preferensi metode pembayaran berhasil disimpan.');

        $this->put(route('pembeli.profile.whatsapp-preference'), [
            'notify_whatsapp_ready' => '1',
        ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Preferensi tersimpan. Integrasi pengiriman notifikasi WhatsApp belum aktif.');

        $this->put(route('pembeli.profile.whatsapp-preference'), [
            'notify_whatsapp_ready' => '0',
        ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Preferensi notifikasi WhatsApp berhasil dinonaktifkan.');

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'preferred_payment' => 'qris',
            'notify_whatsapp_ready' => 0,
        ]);
    }

    public function test_buyer_cannot_choose_qris_when_checkout_does_not_offer_it(): void
    {
        config(['warungtri.payments.qris_code' => null]);
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->put(route('pembeli.profile.payment-preference'), [
                'preferred_payment' => 'qris',
            ])
            ->assertSessionHasErrors([
                'preferred_payment' => 'Metode pembayaran yang dipilih belum tersedia.',
            ]);

        $this->assertNull($buyer->fresh()->preferred_payment);
    }

    public function test_buyer_can_log_out_from_the_profile_sidebar(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda telah keluar.');

        $this->assertGuest();
    }

    public function test_profile_update_requires_name_and_phone(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.update'), [
                'nama' => '',
                'no_hp' => '',
                'email' => $buyer->email,
            ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHasErrors([
                'nama' => 'Nama lengkap wajib diisi.',
                'no_hp' => 'Nomor telepon wajib diisi.',
            ]);

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'nama' => $buyer->nama,
            'no_hp' => $buyer->no_hp,
        ]);
    }

    public function test_profile_update_rejects_names_longer_than_100_characters(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.update'), [
                'nama' => str_repeat('a', 101),
                'no_hp' => '081234567890',
                'email' => $buyer->email,
            ])
            ->assertSessionHasErrors([
                'nama' => 'Nama lengkap maksimal 100 karakter.',
            ]);

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'nama' => $buyer->nama,
            'no_hp' => $buyer->no_hp,
        ]);
    }

    public function test_profile_update_rejects_phone_numbers_outside_the_10_to_13_digit_range(): void
    {
        $buyer = $this->createUser();

        foreach (['123456789', '12345678901234', '08123abc890'] as $phone) {
            $this->actingAs($buyer)
                ->from(route('pembeli.profile.edit'))
                ->put(route('pembeli.profile.update'), [
                    'nama' => $buyer->nama,
                    'no_hp' => $phone,
                    'email' => $buyer->email,
                ])
                ->assertSessionHasErrors([
                    'no_hp' => 'Nomor telepon harus terdiri dari 10 sampai 13 digit angka.',
                ]);
        }

        $this->assertDatabaseHas('users', [
            'id_users' => $buyer->getKey(),
            'nama' => $buyer->nama,
            'no_hp' => $buyer->no_hp,
        ]);
    }

    public function test_buyer_can_change_password_with_their_current_password(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect(route('pembeli.profile.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('password-baru-123', $buyer->fresh()->password));
        $this->assertNotSame('password-baru-123', $buyer->fresh()->password);
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $buyer = $this->createUser();
        $originalHash = $buyer->password;

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.password'), [
                'current_password' => 'password-salah',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHasErrors([
                'current_password' => 'Kata sandi lama tidak sesuai.',
            ]);

        $this->assertSame($originalHash, $buyer->fresh()->password);
    }

    public function test_password_change_rejects_a_new_password_shorter_than_eight_characters(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors([
                'password' => 'Kata sandi baru minimal 8 karakter.',
            ]);
    }

    public function test_password_change_rejects_a_mismatched_confirmation(): void
    {
        $buyer = $this->createUser();

        $this->actingAs($buyer)
            ->from(route('pembeli.profile.edit'))
            ->put(route('pembeli.profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-321',
            ])
            ->assertSessionHasErrors([
                'password' => 'Konfirmasi kata sandi baru tidak sama.',
            ]);
    }

    private function createUser(string $role = 'pembeli', string $name = 'Pembeli Contoh'): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'nama' => $name,
            'email' => 'buyer'.$counter.'@example.test',
            'password' => Hash::make('password-lama'),
            'no_hp' => '081234567890',
            'role' => $role,
        ]);
    }

    private function createOrder(User $user, string $status, string $total): void
    {
        Pesanan::create([
            'id_users' => $user->getKey(),
            'tanggal_pesanan' => now(),
            'total_harga' => $total,
            'status_pesanan' => $status,
        ]);
    }
}
