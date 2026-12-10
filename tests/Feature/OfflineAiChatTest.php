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
}
