<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WindStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_wind_endpoint_returns_real_gps_wind_data_and_mitigation_status(): void
    {
        Http::fake([
            'api.bigdatacloud.net/*' => Http::response([
                'city' => 'Bandung',
                'principalSubdivision' => 'Jawa Barat',
                'countryName' => 'Indonesia',
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T10:00',
                    'wind_speed_10m' => 14.4,
                    'wind_direction_10m' => 135,
                    'wind_gusts_10m' => 16.2,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T09:00', '2026-12-10T10:00'],
                    'wind_speed_10m' => [12.0, 14.4],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/weather/wind?lat=-6.9175&lon=107.6191');

        $response->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('source', 'gps')
            ->assertJsonPath('location.name', 'Bandung, Jawa Barat')
            ->assertJsonPath('wind.speed_kmh', 14.4)
            ->assertJsonPath('wind.speed_ms', 4)
            ->assertJsonPath('wind.gusts_kmh', 16.2)
            ->assertJsonPath('wind.direction_deg', 135)
            ->assertJsonPath('wind.direction_label', 'SE')
            ->assertJsonPath('wind.change_percent', 20)
            ->assertJsonPath('mitigation.level', 'safe');
    }

    public function test_wind_endpoint_falls_back_to_ip_geolocation_and_detects_warning_level(): void
    {
        Http::fake([
            'ip-api.com/*' => Http::response([
                'status' => 'success',
                'city' => 'Jakarta',
                'regionName' => 'DKI Jakarta',
                'country' => 'Indonesia',
                'lat' => -6.2088,
                'lon' => 106.8456,
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T10:00',
                    'wind_speed_10m' => 36.0,
                    'wind_direction_10m' => 270,
                    'wind_gusts_10m' => 45.0,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T09:00', '2026-12-10T10:00'],
                    'wind_speed_10m' => [40.0, 36.0],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/weather/wind');

        $response->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('source', 'ip')
            ->assertJsonPath('location.name', 'Jakarta, DKI Jakarta')
            ->assertJsonPath('wind.direction_label', 'W')
            ->assertJsonPath('wind.change_percent', -10)
            ->assertJsonPath('mitigation.level', 'warning');
    }

    public function test_wind_endpoint_detects_danger_alert_for_extreme_wind(): void
    {
        Http::fake([
            'api.bigdatacloud.net/*' => Http::response([
                'city' => 'Surabaya',
                'countryName' => 'Indonesia',
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T10:00',
                    'wind_speed_10m' => 54.0,
                    'wind_direction_10m' => 0,
                    'wind_gusts_10m' => 70.0,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T09:00', '2026-12-10T10:00'],
                    'wind_speed_10m' => [30.0, 54.0],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/weather/wind?lat=-7.2575&lon=112.7521');

        $response->assertOk()
            ->assertJsonPath('mitigation.level', 'danger')
            ->assertJsonPath('mitigation.title', 'Siaga Bahaya Angin');
    }

    public function test_wind_endpoint_validates_coordinates(): void
    {
        $this->getJson('/api/weather/wind?lat=999&lon=107')->assertUnprocessable();
        $this->getJson('/api/weather/wind?lat=-6.9')->assertUnprocessable();
    }

    public function test_location_search_endpoint_returns_matching_cities(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [
                    [
                        'name' => 'Bandung',
                        'admin1' => 'Jawa Barat',
                        'country' => 'Indonesia',
                        'latitude' => -6.9222,
                        'longitude' => 107.6069,
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/weather/locations?q=Bandung');

        $response->assertOk()
            ->assertJsonPath('results.0.name', 'Bandung')
            ->assertJsonPath('results.0.label', 'Bandung, Jawa Barat, Indonesia');
    }

    public function test_dashboard_renders_wind_status_card_and_script(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-wind-card', false);
        $response->assertSee('Wind Status');
        $response->assertSee('Than last hour');
        $response->assertSee('<script src="/js/wind-status.js?v=', false);
    }
}
