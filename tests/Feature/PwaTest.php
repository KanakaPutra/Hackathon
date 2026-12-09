<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_endpoint_returns_valid_webmanifest(): void
    {
        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $response->headers->get('Content-Type'));

        $data = $response->json();

        $this->assertIsArray($data);
        $this->assertSame('/', $data['start_url']);
        $this->assertSame('/', $data['scope']);
        $this->assertSame('standalone', $data['display']);
        $this->assertNotEmpty($data['name']);
        $this->assertNotEmpty($data['icons']);
        $this->assertNotEmpty($data['shortcuts']);

        $sizes = array_column($data['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_service_worker_endpoint_returns_configured_script_with_no_cache_headers(): void
    {
        $response = $this->get('/sw.js');

        $response->assertOk();
        $this->assertStringContainsString('application/javascript', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('/', $response->headers->get('Service-Worker-Allowed'));

        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringContainsString('const __PWA_CONFIG__ =', $content);
        $this->assertStringContainsString('"/offline"', $content);
        $this->assertStringContainsString('"/js/pwa.js"', $content);
        $this->assertStringContainsString("addEventListener('install'", $content);
        $this->assertStringContainsString("addEventListener('activate'", $content);
        $this->assertStringContainsString("addEventListener('fetch'", $content);
    }

    public function test_offline_page_renders_successfully(): void
    {
        $response = $this->get('/offline');

        $response->assertOk();
        $response->assertSee('Anda sedang offline');
        $response->assertSee('Coba Lagi');
    }

    public function test_welcome_and_head_layouts_include_pwa_meta_and_registration(): void
    {
        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('<link rel="manifest" href="/manifest.webmanifest" />', false);
        $home->assertSee('<script src="/js/pwa.js" defer></script>', false);

        $login = $this->get(route('login'));
        $login->assertOk();
        $login->assertSee('<link rel="manifest" href="/manifest.webmanifest" />', false);
        $login->assertSee('<script src="/js/pwa.js" defer></script>', false);
    }

    public function test_pwa_can_be_disabled_via_config(): void
    {
        Config::set('pwa.enabled', false);

        $this->get('/manifest.webmanifest')->assertNotFound();

        $sw = $this->get('/sw.js');
        $sw->assertOk();
        $this->assertStringContainsString('unregister()', (string) $sw->getContent());

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertDontSee('<link rel="manifest" href="/manifest.webmanifest" />', false);
    }

    public function test_pwa_png_icons_exist_with_expected_dimensions(): void
    {
        $icon192 = getimagesize(public_path('images/icons/icon-192x192.png'));
        $icon512 = getimagesize(public_path('images/icons/icon-512x512.png'));
        $iconMaskable = getimagesize(public_path('images/icons/icon-maskable-512x512.png'));

        $this->assertIsArray($icon192);
        $this->assertSame(192, $icon192[0]);
        $this->assertSame(192, $icon192[1]);

        $this->assertIsArray($icon512);
        $this->assertSame(512, $icon512[0]);
        $this->assertSame(512, $icon512[1]);

        $this->assertIsArray($iconMaskable);
        $this->assertSame(512, $iconMaskable[0]);
        $this->assertSame(512, $iconMaskable[1]);
    }
}
