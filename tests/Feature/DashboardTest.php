<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_full_screen_map_and_scrollable_wind_status(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('id="disaster-map"', false);
        $response->assertSee('id="wind-status-section"', false);
        $response->assertSee('data-wind-card', false);
        $response->assertSee('liquid-glass', false);
        $response->assertSee('Wind Status');
        $response->assertSee('<script src="/js/disaster-map.js?v=', false);
    }

    public function test_dashboard_route_is_accessible_without_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('id="disaster-map"', false);
        $response->assertSee('Wind Status');
    }
}
