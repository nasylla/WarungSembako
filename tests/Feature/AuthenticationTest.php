<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_shows_storefront_navigation_and_buyer_login_only(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('login'))
            ->assertDontSee(route('pemilik.login'))
            ->assertSee('Belanja Kebutuhan Pokok')
            ->assertSee('Cara Pemesanan')
            ->assertSee('Titik Jemput Warung Tri')
            ->assertSee('Katalog Produk')
            ->assertSee('Masuk')
            ->assertDontSee('Login Pemilik')
            ->assertDontSee('Kebutuhan harian, lebih dekat dengan Anda')
            ->assertSee('images/logo-warungtri.png');

        $this->assertFileExists(public_path('images/logo-warungtri.png'));
        $this->get(route('pemilik.login'))->assertOk()->assertSee('Login Pemilik');
    }

    public function test_buyer_login_page_has_only_buyer_login_and_registration_tabs(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Pembeli')
            ->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertSee('Lokasi & Titik Jemput')
            ->assertSee('05.00–11.00 WIB')
            ->assertSee('+62 889-8528-5404')
            ->assertSee('images/logo-warungtri.png')
            ->assertDontSee('Login Pemilik')
            ->assertDontSee('Pemilik warung');
    }

    public function test_owner_login_page_has_no_registration_form_or_role_selector(): void
    {
        $this->get(route('pemilik.login'))
            ->assertOk()
            ->assertSee('Login Pemilik')
            ->assertSee('Masuk sebagai pemilik')
            ->assertSee('images/logo-warungtri.png')
            ->assertDontSee('Daftar')
            ->assertDontSee('name="nama"')
            ->assertDontSee('role-options');

        $this->get('/pemilik/register')->assertNotFound();
    }

    public function test_buyer_registration_assigns_buyer_role_and_hashes_password(): void
    {
        $this->post(route('register'), [
            'nama' => 'Budi Pembeli',
            'email' => 'budi@example.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Registrasi berhasil. Silakan login menggunakan akun yang baru dibuat.');

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        $this->assertSame('pembeli', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertGuest();

        $this->get(route('login'))->assertOk()->assertSee('Registrasi berhasil');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('pembeli.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_direct_attempts_to_create_an_owner(): void
    {
        foreach ([
            ['role' => 'pemilik'],
            ['account_type' => 'pemilik'],
        ] as $roleInput) {
            $this->post(route('register'), array_merge([
                'nama' => 'Pemilik Ditolak',
                'email' => uniqid('owner-', true).'@example.test',
                'no_hp' => '081234567890',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ], $roleInput))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['nama' => 'Pemilik Ditolak']);
    }

    public function test_registration_validates_required_fields_and_unique_email(): void
    {
        $existing = $this->createUser('sama@example.test', 'pembeli');

        $this->from(route('login', ['tab' => 'register']))
            ->post(route('register'), [
                'nama' => '',
                'email' => $existing->email,
                'no_hp' => '',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('login', ['tab' => 'register']))
            ->assertSessionHasErrors(['nama', 'email', 'no_hp', 'password']);
    }

    public function test_buyer_can_login_and_is_redirected_to_beranda(): void
    {
        $user = $this->createUser('buyer@example.test', 'pembeli');

        $this->get(route('login'))->assertOk();
        $oldSessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('pembeli.home'));

        $this->assertSame('/beranda', parse_url(route('pembeli.home'), PHP_URL_PATH));
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_owner_can_login_and_is_redirected_to_dashboard(): void
    {
        $user = $this->createUser('owner@example.test', 'pemilik');

        $this->post(route('pemilik.login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('pemilik.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_buyer_login_rejects_an_owner_account(): void
    {
        $owner = $this->createUser('owner@example.test', 'pemilik');

        $this->followingRedirects()->from(route('login'))
            ->post(route('login.store'), [
                'email' => $owner->email,
                'password' => 'rahasia123',
            ])
            ->assertOk()
            ->assertSee('tidak sesuai dengan akun pembeli');

        $this->assertGuest();
    }

    public function test_owner_login_rejects_a_buyer_account_with_a_clear_message(): void
    {
        $buyer = $this->createUser('buyer@example.test', 'pembeli');

        $this->followingRedirects()->from(route('pemilik.login'))
            ->post(route('pemilik.login.store'), [
                'email' => $buyer->email,
                'password' => 'rahasia123',
            ])
            ->assertOk()
            ->assertSee('akun ini bukan pemilik warung');

        $this->assertGuest();
    }

    public function test_dashboards_are_protected_and_restricted_by_role(): void
    {
        $this->get(route('pembeli.home'))->assertRedirect(route('login'));
        $this->get(route('pembeli.cart'))->assertRedirect(route('login'));
        $this->get(route('pemilik.dashboard'))->assertRedirect(route('login'));

        $buyer = $this->createUser('buyer@example.test', 'pembeli');
        $owner = $this->createUser('owner@example.test', 'pemilik');

        $this->actingAs($buyer)
            ->get(route('pembeli.home'))
            ->assertOk()
            ->assertSee('Belanja Kebutuhan Pokok');

        $this->actingAs($buyer)->get(route('pemilik.dashboard'))->assertForbidden();
        $this->actingAs($buyer)->get(route('pembeli.catalog'))->assertOk();
        $this->actingAs($buyer)->get('/pembeli/beranda')->assertRedirect(route('pembeli.home'));

        $this->actingAs($owner)
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pemilik');

        $this->actingAs($owner)->get(route('pembeli.home'))->assertForbidden();
        $this->actingAs($owner)->get(route('pembeli.cart'))->assertForbidden();
        $this->actingAs($owner)->get('/pembeli/beranda')->assertForbidden();
    }

    public function test_logout_invalidates_sessions_for_both_roles(): void
    {
        $users = [
            [$this->createUser('buyer@example.test', 'pembeli'), 'login'],
            [$this->createUser('owner@example.test', 'pemilik'), 'pemilik.login'],
        ];

        foreach ($users as [$user, $loginRoute]) {
            $this->actingAs($user)->withSession(['session_marker' => 'present']);
            $oldSessionId = session()->getId();
            $oldToken = session()->token();

            $this->post(route('logout'))->assertRedirect(route($loginRoute));

            $this->assertGuest();
            $this->assertNotSame($oldSessionId, session()->getId());
            $this->assertNotSame($oldToken, session()->token());
            $this->assertFalse(session()->has('session_marker'));
        }
    }

    private function createUser(string $email, string $role): User
    {
        return User::create([
            'nama' => 'Test User',
            'email' => $email,
            'password' => Hash::make('rahasia123'),
            'no_hp' => '081234567890',
            'role' => $role,
        ]);
    }
}
