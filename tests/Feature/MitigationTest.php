<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VolcanoProximityAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MitigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('magma.app_id', null);
        Config::set('magma.secret_key', null);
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
        Config::set('magma.base_url', 'https://vsi.esdm.go.id/data');
        Config::set('magma.app_id', 'test-app-id');
        Config::set('magma.secret_key', 'test-secret-key');

        Http::fake([
            'vsi.esdm.go.id/data/api/login/stakeholder*' => Http::response([
                'token' => 'fake-bearer-token',
                'type' => 'Bearer',
                'days_remaining' => 4,
                'expired_at' => '2026-12-14 00:00:00',
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/list' => Http::response([
                [
                    'ga_code' => 'MER',
                    'ga_nama_gapi' => 'Merapi',
                    'ga_kab_gapi' => 'Sleman',
                    'ga_prov_gapi' => 'DI Yogyakarta & Jawa Tengah',
                    'ga_elev_gapi' => 2968,
                    'ga_lat_gapi' => -7.5407,
                    'ga_lon_gapi' => 110.4457,
                    'ga_status' => 3,
                    'has_vona' => false,
                ],
                [
                    'ga_code' => 'LWO',
                    'ga_nama_gapi' => 'Lewotobi Laki-laki',
                    'ga_kab_gapi' => 'Flores Timur',
                    'ga_prov_gapi' => 'Nusa Tenggara Timur',
                    'ga_elev_gapi' => 1584,
                    'ga_lat_gapi' => -8.542,
                    'ga_lon_gapi' => 122.775,
                    'ga_status' => 4,
                    'has_vona' => true,
                ],
                [
                    'ga_code' => 'SMR',
                    'ga_nama_gapi' => 'Semeru',
                    'ga_kab_gapi' => 'Lumajang',
                    'ga_prov_gapi' => 'Jawa Timur',
                    'ga_elev_gapi' => 3676,
                    'ga_lat_gapi' => -8.108,
                    'ga_lon_gapi' => 112.922,
                    'ga_status' => 2,
                    'has_vona' => true,
                ],
                [
                    'ga_code' => 'AGU',
                    'ga_nama_gapi' => 'Agung',
                    'ga_kab_gapi' => 'Karangasem',
                    'ga_prov_gapi' => 'Bali',
                    'ga_elev_gapi' => 3142,
                    'ga_lat_gapi' => -8.342,
                    'ga_lon_gapi' => 115.508,
                    'ga_status' => 1,
                    'has_vona' => false,
                ],
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/var' => Http::response([
                [
                    'gunung_api' => [
                        'code' => 'MER',
                        'nama' => 'Merapi',
                        'status' => 3,
                    ],
                    'laporan_terakhir' => [
                        'tanggal' => '2026-12-10',
                        'dibuat_oleh' => 'Petugas Pos Merapi',
                        'visual' => ['deskripsi' => 'Asap kawah putih tipis.', 'foto' => ''],
                        'rekomendasi' => 'Jauhi radius 5 km dari puncak.',
                    ],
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
            ->assertJsonPath('selected_volcano.slug', 'mer')
            ->assertJsonPath('selected_volcano.name', 'Gunung Merapi')
            ->assertJsonPath('selected_volcano.official_status', 'Level III (Siaga)')
            ->assertJsonPath('selected_volcano.recommendation', 'Jauhi radius 5 km dari puncak.')
            ->assertJsonPath('selected_volcano.level_number', 3)
            ->assertJsonPath('level_summary.level_4', 1)
            ->assertJsonPath('level_summary.level_3', 1)
            ->assertJsonPath('level_summary.level_2', 1)
            ->assertJsonPath('level_summary.level_1', 1)
            ->assertJsonPath('level_summary.total_monitored', 4)
            ->assertJsonPath('selected_volcano.ash_wind.downwind', false);
    }

    public function test_home_dashboard_renders_proximity_emergency_cards_and_magma_attribution(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-proximity-card', false);
        $response->assertSee('data-emergency-card', false);
        $response->assertSee('data-volcano-status-board', false);
        $response->assertSee('data-map-volcano-detail', false);
        $response->assertSee('data-detail-photo', false);
        $response->assertSee('data-detail-eruption-box', false);
        $response->assertSee('data-map-overview', false);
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

    public function test_volcano_detail_endpoint_returns_official_photo_and_last_eruption(): void
    {
        Config::set('magma.base_url', 'https://vsi.esdm.go.id/data');
        Config::set('magma.app_id', 'test-app-id');
        Config::set('magma.secret_key', 'test-secret-key');

        Http::fake([
            'vsi.esdm.go.id/data/api/login/stakeholder*' => Http::response([
                'token' => 'fake-bearer-token',
                'type' => 'Bearer',
                'days_remaining' => 4,
                'expired_at' => '2026-12-14 00:00:00',
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/var/TPR' => Http::response([
                'data' => [
                    [
                        'gunung_api' => [
                            'code' => 'TPR',
                            'nama' => 'Tangkuban Parahu',
                            'status' => 1,
                        ],
                        'laporan_terakhir' => [
                            'tanggal' => '2026-12-10',
                            'visual' => [
                                'deskripsi' => 'Asap kawah putih tipis.',
                                'foto' => 'https://magma.vsi.esdm.go.id/img/ga/TPR/TPR20261210.png',
                            ],
                            'rekomendasi' => 'Masyarakat di sekitar kawah diimbau tetap waspada gas beracun.',
                        ],
                    ],
                ],
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/ven/filter?code=TPR' => Http::response([
                'data' => [
                    [
                        'code_ga' => 'TPR',
                        'nama_gunung_api' => 'Tangkuban Parahu',
                        'local_date' => '2019-09-07',
                        'local_time' => '16:57',
                        'time_zone' => 'WIB',
                        'iso_datetime' => '2019-09-07T09:57:00Z',
                        'tingkat_aktivitas' => 'Level II (Waspada)',
                        'foto' => 'https://magma.vsi.esdm.go.id/img/crs/VEN_TPR20190907171523.png',
                        'deskripsi' => [
                            'visual' => 'Erupsi dengan tinggi kolom abu ± 200 m di atas puncak.',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->getJson('/api/mitigation/volcano/TPR');

        $response->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('code', 'TPR')
            ->assertJsonPath('official_status', 'Level I (Normal)')
            ->assertJsonPath('photo_url', 'https://magma.vsi.esdm.go.id/img/ga/TPR/TPR20261210.png')
            ->assertJsonPath('last_eruption.date', '2019-09-07')
            ->assertJsonPath('last_eruption.time', '16:57')
            ->assertJsonPath('last_eruption.time_zone', 'WIB')
            ->assertJsonPath('last_eruption.visual_summary', 'Erupsi dengan tinggi kolom abu ± 200 m di atas puncak.');
    }

    public function test_authenticated_user_within_level_3_siaga_radius_receives_email_alert_with_cooldown(): void
    {
        Notification::fake();

        Config::set('magma.base_url', 'https://vsi.esdm.go.id/data');
        Config::set('magma.app_id', 'test-app-id');
        Config::set('magma.secret_key', 'test-secret-key');
        Config::set('magma.alert_radius_km', 15.0);
        Config::set('magma.alert_min_level', 3);

        Http::fake([
            'vsi.esdm.go.id/data/api/login/stakeholder*' => Http::response([
                'token' => 'fake-bearer-token',
                'type' => 'Bearer',
                'days_remaining' => 4,
                'expired_at' => '2026-12-14 00:00:00',
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/list' => Http::response([
                [
                    'ga_code' => 'MER',
                    'ga_nama_gapi' => 'Merapi',
                    'ga_kab_gapi' => 'Sleman',
                    'ga_prov_gapi' => 'DI Yogyakarta & Jawa Tengah',
                    'ga_elev_gapi' => 2968,
                    'ga_lat_gapi' => -7.5407,
                    'ga_lon_gapi' => 110.4457,
                    'ga_status' => 3,
                    'has_vona' => false,
                ],
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/var' => Http::response([
                [
                    'gunung_api' => ['code' => 'MER', 'nama' => 'Merapi', 'status' => 3],
                    'laporan_terakhir' => [
                        'tanggal' => '2026-12-10',
                        'visual' => ['deskripsi' => 'Asap kawah putih.', 'foto' => ''],
                        'rekomendasi' => 'Waspada bahaya awan panas guguran di sektor selatan-barat daya.',
                    ],
                ],
            ]),
            'api.bigdatacloud.net/*' => Http::response([
                'city' => 'Kaliurang',
                'countryName' => 'Indonesia',
            ]),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'time' => '2026-12-10T14:00',
                    'wind_speed_10m' => 14.0,
                    'wind_direction_10m' => 10,
                    'wind_gusts_10m' => 20.0,
                ],
                'hourly' => [
                    'time' => ['2026-12-10T13:00', '2026-12-10T14:00'],
                    'wind_speed_10m' => [12.0, 14.0],
                ],
            ]),
        ]);

        // Coordinates in Kaliurang (~7.5 km south of Mount Merapi peak)
        $guestResp = $this->getJson('/api/mitigation/nearby?lat=-7.6080&lon=110.4310');
        $guestResp->assertOk()
            ->assertJsonPath('danger_zone_alert.in_danger_radius', true)
            ->assertJsonPath('danger_zone_alert.volcano.code', 'MER')
            ->assertJsonPath('danger_zone_alert.email_notified', false)
            ->assertJsonPath('danger_zone_alert.email_status', 'login_required');

        Notification::assertNothingSent();

        $user = User::factory()->create(['email' => 'warga.merapi@gmail.com']);

        // First request as logged-in user dispatches email notification
        $firstResp = $this->actingAs($user)->getJson('/api/mitigation/nearby?lat=-7.6080&lon=110.4310');
        $firstResp->assertOk()
            ->assertJsonPath('danger_zone_alert.in_danger_radius', true)
            ->assertJsonPath('danger_zone_alert.email_notified', true)
            ->assertJsonPath('danger_zone_alert.email_status', 'sent');

        Notification::assertSentTo($user, VolcanoProximityAlert::class);

        // Second immediate request respects cooldown and avoids duplicate spam
        $secondResp = $this->actingAs($user)->getJson('/api/mitigation/nearby?lat=-7.6080&lon=110.4310');
        $secondResp->assertOk()
            ->assertJsonPath('danger_zone_alert.in_danger_radius', true)
            ->assertJsonPath('danger_zone_alert.email_notified', false)
            ->assertJsonPath('danger_zone_alert.email_status', 'cooldown');

        Notification::assertSentToTimes($user, VolcanoProximityAlert::class, 1);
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

    public function test_gunung_api_page_renders_interactive_volcano_detail_triggers_and_modal(): void
    {
        Config::set('magma.base_url', 'https://vsi.esdm.go.id/data');
        Config::set('magma.app_id', 'test-app-id');
        Config::set('magma.secret_key', 'test-secret-key');

        Http::fake([
            'vsi.esdm.go.id/data/api/login/stakeholder*' => Http::response([
                'token' => 'fake-bearer-token',
                'type' => 'Bearer',
                'days_remaining' => 4,
                'expired_at' => '2026-12-14 00:00:00',
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/list' => Http::response([
                [
                    'ga_code' => 'MER',
                    'ga_nama_gapi' => 'Merapi',
                    'ga_kab_gapi' => 'Sleman',
                    'ga_prov_gapi' => 'DI Yogyakarta & Jawa Tengah',
                    'ga_elev_gapi' => 2968,
                    'ga_lat_gapi' => -7.5407,
                    'ga_lon_gapi' => 110.4457,
                    'ga_status' => 3,
                    'has_vona' => false,
                ],
            ]),
            'vsi.esdm.go.id/data/api/v2/volcano/var' => Http::response([]),
            'vsi.esdm.go.id/data/api/v2/volcano/list/status-date' => Http::response([
                'latest' => [
                    [
                        'level' => 3,
                        'status' => 'Level III (Siaga)',
                        'jumlah' => 1,
                        'daftar_gunungapi' => [
                            ['name' => 'Merapi', 'date' => '2026-12-10'],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->get(route('gunung-api'));
        $response->assertOk();
        $response->assertSee('data-gunung-detail-modal', false);
        $response->assertSee('data-gunung-detail-trigger', false);
        $response->assertSee('Gunung Merapi');
        $response->assertSee('MER');
        $response->assertSee('/js/gunung-api-detail.js', false);
    }
}
