<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PwaExperienceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_manifest_and_required_icons_are_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('FoodieFind', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_public_shell_has_safe_offline_fallback_and_worker(): void
    {
        $offlinePage = file_get_contents(public_path('offline.html'));
        $serviceWorker = file_get_contents(public_path('service-worker.js'));

        $this->assertStringContainsString('Your offline saves', $offlinePage);
        $this->assertStringContainsString('may have changed', strtolower($offlinePage));
        $this->assertStringContainsString("request.mode === 'navigate'", $serviceWorker);
        $this->assertStringContainsString('Never persist rendered pages', $serviceWorker);
        $this->assertStringContainsString("request.method !== 'GET'", $serviceWorker);
        $this->assertStringContainsString("const CACHE_NAME = CACHE_PREFIX + 'v3'", $serviceWorker);
        $this->assertStringContainsString('const cached = await cache.match(request);', $serviceWorker);
    }

    public function test_app_layout_exposes_install_status_and_offline_saves(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Offline saves')
            ->assertSee('data-pwa-install', false)
            ->assertSee('data-pwa-update', false)
            ->assertSee('js/pwa.js');
    }
}
