<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Belanja sembako')
            ->assertSee('Belanja berdasarkan kategori')
            ->assertSee('Profil Pembeli')
            ->assertDontSee('Login Pemilik')
            ->assertDontSee('Kebutuhan harian, lebih dekat dengan Anda');
    }
}
