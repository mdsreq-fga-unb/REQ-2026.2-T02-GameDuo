<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

// Achado 28: cada conta e cada rota com o seu contador
class LimiteTentativasTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarTabelasDoSupabase();
        $this->criarUsuario('a@gameduo.com');
        $this->criarUsuario('b@gameduo.com');
    }

    private function login(string $email, string $senha)
    {
        return $this->postJson('/api/login', ['email' => $email, 'senha' => $senha]);
    }

    public function test_errar_a_senha_de_uma_conta_nao_bloqueia_outra_no_mesmo_ip(): void
    {
        foreach (range(1, 5) as $i) {
            $this->login('a@gameduo.com', 'errada')->assertUnauthorized();
        }
        $this->login('a@gameduo.com', 'senha123')->assertTooManyRequests();

        $this->login('B@gameduo.com', 'senha123')->assertOk();
    }

    public function test_teto_por_ip_segura_quem_testa_muitas_contas(): void
    {
        foreach (range(1, 30) as $i) {
            $this->login("conta{$i}@gameduo.com", 'errada');
        }

        $this->login('b@gameduo.com', 'senha123')->assertTooManyRequests();
    }

    public function test_login_cadastro_e_recuperacao_nao_dividem_o_contador(): void
    {
        Mail::fake();
        foreach (range(1, 5) as $i) {
            $this->login('a@gameduo.com', 'errada');
        }

        $this->postJson('/api/senha/solicitar', ['email' => 'b@gameduo.com'])->assertSuccessful();
        $this->postJson('/api/usuarios', [])->assertUnprocessable();
    }

    public function test_acoes_logadas_nao_dividem_o_contador(): void
    {
        $this->withToken($this->tokenDe('a@gameduo.com'));
        foreach (range(1, 10) as $i) {
            $this->putJson('/api/me', [])->assertUnprocessable();
        }
        $this->putJson('/api/me', [])->assertTooManyRequests();

        $this->postJson('/api/checkout', [])->assertUnprocessable();
    }
}
