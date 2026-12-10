<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_disaster_navbar_without_login_or_register_buttons(): void
    {
        foreach ([route('home'), route('dashboard'), route('gunung-api'), route('gerakan-tanah'), route('gempa-bumi-tsunami'), route('edukasi')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('aria-label="Main Navigation"', false);
            $response->assertSee('Peta');
            $response->assertSee('Gunung Api');
            $response->assertSee('Gerakan Tanah');
            $response->assertSee('Gempa Bumi &amp; Tsunami', false);
            $response->assertSee('Edukasi');
            $response->assertSee('Panduan Kesiapsiagaan');
            $response->assertSee('Perubahan Tingkat Aktivitas');
            $response->assertSee('VAR (Laporan Aktivitas)');
            $response->assertSee('VEN (Laporan Erupsi)');
            $response->assertSee('VONA (Industri Penerbangan)');
            $response->assertSee('Peta KRB');
            $response->assertSee('Pengamatan Visual');
            $response->assertSee('Live Seismograf');
            $response->assertSee('data-navbar-search', false);
            $response->assertSee('data-navbar-mobile-toggle', false);
            $response->assertSee('id="mobile-navbar-menu"', false);
            $response->assertDontSee('data-theme-toggle', false);
            $response->assertDontSee('data-theme-option', false);
            $response->assertSee('<script src="/js/navbar.js?v=', false);
            $response->assertDontSee('Log in');
            $response->assertDontSee('Register');
        }
    }

    public function test_admin_user_sees_settings_register_admin_and_logout_in_navbar(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Cansaas Agency',
            'email' => 'cansaas@example.com',
        ]);

        $this->actingAs($admin);

        foreach ([
            route('home'),
            route('gunung-api'),
            route('gerakan-tanah'),
            route('gempa-bumi-tsunami'),
            route('edukasi'),
            route('profile.edit'),
        ] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('aria-label="Main Navigation"', false);
            $response->assertSee('Cansaas Agency');
            $response->assertSee('cansaas@example.com');
            $response->assertSee('Register Admin');
            $response->assertSee('data-test="logout-button"', false);
        }
    }

    public function test_guests_and_non_admins_cannot_access_admin_settings(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        $nonAdmin = User::factory()->create();
        $this->actingAs($nonAdmin)->get(route('profile.edit'))->assertForbidden();
    }
}
