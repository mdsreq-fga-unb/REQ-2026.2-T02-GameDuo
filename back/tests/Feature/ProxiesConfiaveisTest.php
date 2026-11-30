<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// R2 (revisão): TRUSTED_PROXIES vem da configuração (lida depois do .env e com config:cache)
class ProxiesConfiaveisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/api/_teste-ip', fn (Request $request) => response()->json(['ip' => $request->ip()]));
    }

    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_com_o_proxy_configurado_vale_o_ip_do_usuario(): void
    {
        config(['app.trusted_proxies' => '10.0.0.1, 127.0.0.1']);
        AppServiceProvider::confiarNosProxies();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', '203.0.113.9')
            ->getJson('/api/_teste-ip')
            ->assertJsonPath('ip', '203.0.113.9');
    }

    public function test_sem_proxy_configurado_o_cabecalho_e_ignorado(): void
    {
        config(['app.trusted_proxies' => '']);
        AppServiceProvider::confiarNosProxies();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', '203.0.113.9')
            ->getJson('/api/_teste-ip')
            ->assertJsonPath('ip', '127.0.0.1');
    }

    public function test_a_configuracao_le_a_variavel_de_ambiente(): void
    {
        $this->assertSame("env('TRUSTED_PROXIES', '')", trim(explode('=>', collect(file(config_path('app.php')))
            ->first(fn ($linha) => str_contains($linha, "'trusted_proxies'")))[1], " ,\n"));
    }
}
