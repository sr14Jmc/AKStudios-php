<?php

/**
 * Publicación detrás de Cloudflare: se cree la IP real del visitante solo
 * cuando la conexión viene de Cloudflare (otra IP no puede fingirla y saltar
 * los límites de intentos), y con APP_URL https los enlaces salen con https.
 */

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/_ip', fn () => request()->ip().'|'.(request()->secure() ? 'https' : 'http'));
    }

    public function test_solo_cloudflare_puede_avisar_la_ip_real(): void
    {
        $headers = ['X-Forwarded-For' => '190.12.34.56', 'X-Forwarded-Proto' => 'https'];

        $this->withServerVariables(['REMOTE_ADDR' => '172.70.1.1'])->get('/_ip', $headers)->assertSeeText('190.12.34.56|https');
        $this->withServerVariables(['REMOTE_ADDR' => '45.1.2.3'])->get('/_ip', $headers)->assertSeeText('45.1.2.3|http');
    }

    public function test_con_app_url_https_los_enlaces_salen_con_https(): void
    {
        config(['app.url' => 'https://akstudios.jhamilmc.com']);
        (new AppServiceProvider($this->app))->boot();
        $this->assertStringStartsWith('https://', url('/panel'));
        URL::forceScheme(null);
    }
}
