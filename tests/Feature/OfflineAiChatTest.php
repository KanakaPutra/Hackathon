<?php

namespace Tests\Feature;

use App\Services\ChatService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfflineAiChatTest extends TestCase
{
    public function test_chat_api_answers_disaster_mitigation_questions_from_official_knowledge_base(): void
    {
        config()->set('services.llm.url', null);

        $response = $this->postJson(route('api.chat'), [
            'q' => 'Apa yang harus dilakukan saat gempa?',
        ]);

        $response->assertOk()
            ->assertJsonPath('sources.0.id', 'S1')
            ->assertJsonPath('mode', 'tersimpan')
            ->assertJsonPath('kb_version', '1.3')
            ->assertJsonStructure([
                'answer',
                'topic',
                'sources' => [['id', 'source']],
                'related',
                'mode',
                'kb_version',
                'generated_at',
            ]);

        $this->assertStringContainsString('Drop, Cover, Hold On', (string) $response->json('answer'));
    }

    public function test_chat_api_blocks_disaster_prediction_questions_using_x1_guardrail(): void
    {
        config()->set('services.llm.url', null);

        $response = $this->postJson(route('api.chat'), [
            'q' => 'Kapan gunung meletus lagi menurut prediksi?',
        ]);

        $response->assertOk()
            ->assertJsonPath('sources.0.id', 'X1')
            ->assertJsonPath('mode', 'tersimpan');
    }

    public function test_chat_api_returns_fallback_when_no_knowledge_matches(): void
    {
        config()->set('services.llm.url', null);

        $response = $this->postJson(route('api.chat'), [
            'q' => 'siapa presiden indonesia',
        ]);

        $response->assertOk()
            ->assertJsonPath('answer', ChatService::FALLBACK)
            ->assertJsonPath('sources', [])
            ->assertJsonPath('mode', 'tersimpan');
    }

    public function test_chat_api_validates_question_length(): void
    {
        $this->postJson(route('api.chat'), ['q' => 'a'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_chat_api_uses_llm_answer_only_when_it_cites_retrieved_source_id(): void
    {
        config()->set('services.llm.url', 'http://localhost:11434');
        config()->set('services.llm.model', 'llama3.2:3b');

        Http::fake([
            'http://localhost:11434/api/chat' => Http::sequence()
                ->push(['message' => ['content' => 'Lakukan Drop, Cover, Hold On dan jauhi kaca. [S1]']], 200)
                ->push(['message' => ['content' => 'Jawaban tanpa sitasi sumber yang valid.']], 200),
        ]);

        $cited = $this->postJson(route('api.chat'), [
            'q' => 'Apa yang harus dilakukan saat gempa?',
        ]);
        $cited->assertOk()
            ->assertJsonPath('mode', 'model')
            ->assertJsonPath('answer', 'Lakukan Drop, Cover, Hold On dan jauhi kaca. [S1]');

        $uncited = $this->postJson(route('api.chat'), [
            'q' => 'Apa yang harus dilakukan saat gempa?',
        ]);
        $uncited->assertOk()
            ->assertJsonPath('mode', 'tersimpan')
            ->assertJsonPath('sources.0.id', 'S1');
    }

    public function test_service_worker_precaches_offline_ai_and_offline_page_embeds_assistant(): void
    {
        $swResponse = $this->get(route('pwa.sw'));
        $swResponse->assertOk();
        $swResponse->assertSee('/knowledge.json', false);
        $swResponse->assertSee('/js/kaldera-chat-core.js', false);

        $offlineResponse = $this->get(route('pwa.offline'));
        $offlineResponse->assertOk();
        $offlineResponse->assertSee('/js/kaldera-chat-core.js', false);
        $offlineResponse->assertSee('offline-ai-form', false);
    }

    public function test_chat_api_reads_live_magma_volcano_status_and_specific_volcano_detail(): void
    {
        config()->set('magma.app_id', 'test-app-id');
        config()->set('magma.secret_key', 'test-secret-key');
        config()->set('magma.base_url', 'https://magma.test');
        config()->set('services.llm.url', null);

        Http::fake([
            'https://magma.test/api/login/stakeholder*' => Http::response([
                'token' => 'fake-magma-token',
                'expired_at' => now()->addHour()->toIso8601String(),
            ], 200),
            'https://magma.test/api/v2/volcano/list/status-date*' => Http::response([
                'latest' => [
                    [
                        'level' => 3,
                        'status' => 'Level III (Siaga)',
                        'daftar_gunungapi' => [
                            ['code' => 'MER', 'name' => 'Merapi', 'date' => '2026-12-10'],
                        ],
                    ],
                    [
                        'level' => 2,
                        'status' => 'Level II (Waspada)',
                        'daftar_gunungapi' => [
                            ['code' => 'BRO', 'name' => 'Bromo', 'date' => '2026-12-09'],
                        ],
                    ],
                ],
            ], 200),
            'https://magma.test/api/v2/volcano/list' => Http::response([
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
                    'ga_code' => 'BRO',
                    'ga_nama_gapi' => 'Bromo',
                    'ga_kab_gapi' => 'Probolinggo',
                    'ga_prov_gapi' => 'Jawa Timur',
                    'ga_elev_gapi' => 2329,
                    'ga_lat_gapi' => -7.9425,
                    'ga_lon_gapi' => 112.953,
                    'ga_status' => 2,
                    'has_vona' => false,
                ],
            ], 200),
            'https://magma.test/api/v2/volcano/var*' => Http::response([
                [
                    'gunung_api' => ['code' => 'MER', 'nama' => 'Merapi', 'status' => 3],
                    'laporan_terakhir' => [
                        'tanggal' => '2026-12-10',
                        'visual' => ['deskripsi' => 'Asap kawah putih.', 'foto' => ''],
                        'rekomendasi' => 'Masyarakat tidak beraktivitas dalam radius 5 km dari puncak.',
                    ],
                ],
            ], 200),
            'https://magma.test/api/v2/volcano/ven*' => Http::response(['data' => []], 200),
        ]);

        $summary = $this->postJson(route('api.chat'), [
            'q' => 'Gunung api status Siaga dan Awas hari ini',
        ]);
        $summary->assertOk()
            ->assertJsonPath('mode', 'magma_live')
            ->assertJsonPath('sources.0.id', 'MAGMA-LIVE');
        $this->assertStringContainsString('Level III (Siaga): 1 gunung', (string) $summary->json('answer'));
        $this->assertStringContainsString('Merapi', (string) $summary->json('answer'));

        $merapi = $this->postJson(route('api.chat'), [
            'q' => 'Bagaimana status gunung merapi sekarang?',
        ]);
        $merapi->assertOk()
            ->assertJsonPath('mode', 'magma_live');
        $this->assertStringContainsString('Gunung Merapi', (string) $merapi->json('answer'));
        $this->assertStringContainsString('Level III (Siaga)', (string) $merapi->json('answer'));
        $this->assertStringContainsString('Bahaya 5 km', (string) $merapi->json('answer'));
    }
}
