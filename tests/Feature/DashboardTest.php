<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_dashboard_and_wind_status_without_login(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-wind-card', false);
        $response->assertSee('Wind Status');
    }

    public function test_dashboard_route_is_accessible_without_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Wind Status');
    }
}
