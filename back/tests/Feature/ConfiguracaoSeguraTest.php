<?php

namespace Tests\Feature;

use Tests\TestCase;

// S2 (revisão de segurança): sem APP_ENV/APP_DEBUG no .env, a aplicação falha fechado
class ConfiguracaoSeguraTest extends TestCase
{
    public function test_padrao_sem_env_e_producao_sem_depuracao(): void
    {
        $config = file_get_contents(config_path('app.php'));

        $this->assertStringContainsString("'env' => env('APP_ENV', 'production')", $config);
        $this->assertStringContainsString("'debug' => (bool) env('APP_DEBUG', false)", $config);
    }

    public function test_erro_inesperado_em_producao_nao_mostra_detalhes(): void
    {
        config(['app.debug' => false]);
        \Illuminate\Support\Facades\Route::get('/api/_teste-erro', fn () => throw new \RuntimeException('SQLSTATE segredo interno'));

        $resposta = $this->getJson('/api/_teste-erro')->assertStatus(500);
        $this->assertStringNotContainsString('segredo interno', $resposta->getContent());
        $this->assertStringNotContainsString('trace', $resposta->getContent());
    }
}
