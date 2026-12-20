<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 003 · RF-2: detrás del proxy de Railway los enlaces salen con https.
 */
class ProduccionProxyTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_los_enlaces_usan_https_detras_del_proxy(): void
    {
        $html = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'mayorista.up.railway.app',
            'X-Forwarded-Port' => '443',
        ])->get('/pedir')->assertOk()->getContent();

        $this->assertStringContainsString('https://mayorista.up.railway.app/pedir', $html);
        $this->assertStringNotContainsString('http://mayorista.up.railway.app', $html);
    }

    public function test_el_arranque_corre_migraciones_y_datos_iniciales_solo_si_se_piden(): void
    {
        $script = file_get_contents(base_path('start-container.sh'));

        $this->assertStringContainsString('php artisan migrate --force', $script);
        $this->assertStringContainsString('if [ "$SEED_ON_START" = "true" ]', $script);
        $this->assertStringContainsString('php artisan storage:link', $script);
    }
}
