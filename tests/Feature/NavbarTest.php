<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_auth_pages_render_responsive_navbar(): void
    {
        foreach ([route('home'), route('login'), route('register')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('aria-label="Main Navigation"', false);
            $response->assertSee('Dashboard');
            $response->assertSee('Disputed Items');
            $response->assertSee('Action Plan');
            $response->assertSee('Documents');
            $response->assertSee('data-navbar-search', false);
            $response->assertSee('data-navbar-mobile-toggle', false);
            $response->assertSee('id="mobile-navbar-menu"', false);
            $response->assertSee('data-theme-toggle', false);
            $response->assertSee('data-theme-option="light"', false);
            $response->assertSee('data-theme-option="dark"', false);
            $response->assertSee('data-theme-option="system"', false);
            $response->assertSee('<script src="/js/navbar.js?v=', false);
        }
    }

    public function test_authenticated_pages_render_navbar_and_active_tabs(): void
    {
        $user = User::factory()->create([
            'name' => 'Cansaas Agency',
            'email' => 'cansaas@example.com',
        ]);

        $this->actingAs($user);

        foreach ([
            route('dashboard'),
            route('disputed-items'),
            route('action-plan'),
            route('documents'),
            route('profile.edit'),
        ] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('aria-label="Main Navigation"', false);
            $response->assertSee('Cansaas Agency');
            $response->assertSee('cansaas@example.com');
            $response->assertSee('data-test="logout-button"', false);
        }
    }

    public function test_guests_are_redirected_from_protected_navbar_routes(): void
    {
        foreach ([route('disputed-items'), route('action-plan'), route('documents')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
