<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MitigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_nearby_mitigation_endpoint_detects_nearest_volcano_and_downwind_ash_direction(): void
    {
        Http::fake([
            'api.bigdatacloud.net/*' => Http::response([
                'city' => 'Yogyakarta',
                'principalSubdivision' => 'DI Yogyakarta',
                'countryName' => 'Indonesia',
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T14:00',
                    'wind_speed_10m' => 18.0,
                    'wind_direction_10m' => 10,
                    'wind_gusts_10m' => 24.0,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T13:00', '2026-12-10T14:00'],
                    'wind_speed_10m' => [15.0, 18.0],
                ],
            ]),
        ]);

        // Coordinates in Yogyakarta (~29 km south of Mount Merapi)
        $response = $this->getJson('/api/mitigation/nearby?lat=-7.7956&lon=110.3695');

        $response->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('api_connected', false)
            ->assertJsonPath('selected_volcano.slug', 'merapi')
            ->assertJsonPath('selected_volcano.official_status', null)
            ->assertJsonPath('selected_volcano.level_number', null)
            ->assertJsonPath('level_summary.level_4', null)
            ->assertJsonPath('level_summary.level_3', null)
            ->assertJsonPath('level_summary.total_monitored', 16)
            ->assertJsonPath('selected_volcano.ash_wind.downwind', true)
            ->assertJsonPath('selected_volcano.ash_wind.status', 'downwind')
            ->assertJsonPath('attribution.source', 'MAGMA Indonesia, PVMBG')
            ->assertJsonPath('attribution.disclaimer', 'Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.');
    }

    public function test_nearby_mitigation_endpoint_fetches_official_magma_levels_when_credentials_exist(): void
    {
        Config::set('magma.app_id', 'test-app-id');
        Config::set('magma.secret_key', 'test-secret-key');

        Http::fake([
            'magma.esdm.go.id/api/login' => Http::response([
                'token' => 'fake-bearer-token',
            ]),
            'magma.esdm.go.id/api/v1/var/gunung-api' => Http::response([
                'data' => [
                    ['slug' => 'merapi', 'status' => 'Level III (Siaga)'],
                    ['slug' => 'lewotobi', 'status' => 'Level IV (Awas)'],
                    ['slug' => 'semeru', 'status' => 'Level II (Waspada)'],
                    ['slug' => 'bromo', 'status' => 'Level I (Normal)'],
                ],
            ]),
            'api.bigdatacloud.net/*' => Http::response([
                'city' => 'Yogyakarta',
                'countryName' => 'Indonesia',
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T14:00',
                    'wind_speed_10m' => 12.0,
                    'wind_direction_10m' => 180,
                    'wind_gusts_10m' => 16.0,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T13:00', '2026-12-10T14:00'],
                    'wind_speed_10m' => [12.0, 12.0],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/mitigation/nearby?lat=-7.7956&lon=110.3695');

        $response->assertOk()
            ->assertJsonPath('api_connected', true)
            ->assertJsonPath('selected_volcano.slug', 'merapi')
            ->assertJsonPath('selected_volcano.official_status', 'Level III (Siaga)')
            ->assertJsonPath('selected_volcano.level_number', 3)
            ->assertJsonPath('level_summary.level_4', 1)
            ->assertJsonPath('level_summary.level_3', 1)
            ->assertJsonPath('level_summary.level_2', 1)
            ->assertJsonPath('level_summary.level_1', 1)
            ->assertJsonPath('selected_volcano.ash_wind.downwind', false);
    }

    public function test_home_dashboard_renders_proximity_emergency_cards_and_magma_attribution(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-proximity-card', false);
        $response->assertSee('data-emergency-card', false);
        $response->assertSee('data-volcano-status-board', false);
        $response->assertSee('Status Gunung Api Indonesia');
        $response->assertSee('Level IV');
        $response->assertSee('Level III');
        $response->assertSee('Level II');
        $response->assertSee('Level I');
        $response->assertSee('data-magma-attribution', false);
        $response->assertSee('Pantau Bahaya Terdekat');
        $response->assertSee('Aksi Cepat Saat Bencana');
        $response->assertSee('MAGMA Indonesia, PVMBG');
        $response->assertSee('Aplikasi ini bukan merupakan kanal peringatan resmi PVMBG.');
        $response->assertSee('tel:112', false);
        $response->assertSee('tel:115', false);
        $response->assertSee('tel:117', false);
        $response->assertSee('<script src="/js/mitigation-hub.js?v=', false);
        $response->assertSee('data-chatbot-toggle', false);
        $response->assertSee('data-chatbot-panel', false);
        $response->assertSee('Ketuk untuk menyapa KALDERA');
        $response->assertSee('<script src="/js/kaldera-chatbot.js?v=', false);
    }

    public function test_edukasi_sections_render_preparedness_content_and_attribution(): void
    {
        foreach ([
            'Panduan Kesiapsiagaan',
            'Tas Siaga Bencana',
            'Prosedur Evakuasi',
            'Video & Infografis',
        ] as $section) {
            $response = $this->get(route('edukasi', ['bagian' => $section]));

            $response->assertOk();
            $response->assertSee($section);
            $response->assertSee('MAGMA Indonesia, PVMBG');
        }
    }
}
