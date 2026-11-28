<?php

namespace Tests\Feature;

use App\Models\Provedor;
use App\Models\Usuario;
use App\Services\Classes\PrestadorService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

// S7, RF01 crit. 5 e RNF14: senha só em hash próprio; erro de banco sem os valores da query
class SigiloDeDadosTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarTabelasDoSupabase();
    }

    public function test_senha_do_cadastro_e_guardada_em_bcrypt(): void
    {
        $this->postJson('/api/usuarios', [
            'nome' => 'Ana', 'nickname' => 'ana', 'email' => 'ana@gameduo.com',
            'senha' => 'Senha-forte-123', 'senha_confirmation' => 'Senha-forte-123',
        ])->assertCreated()->assertJsonMissingPath('usuario.senha');

        $hash = Usuario::find('ana@gameduo.com')->senha;
        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertSame('bcrypt', Hash::info($hash)['algoName']);
        $this->assertTrue(Hash::check('Senha-forte-123', $hash));
    }

    public function test_erro_de_banco_nao_leva_os_valores_para_a_mensagem(): void
    {
        $this->criarUsuario('coach@gameduo.com', prestador: true);

        try {
            Provedor::create(['email' => 'coach@gameduo.com', 'dados' => 'chave-pix-secreta@teste.com']);
            $this->fail('Era para dar chave duplicada.');
        } catch (QueryException $exception) {
            $this->assertStringNotContainsString('chave-pix-secreta', $exception->getMessage());
        }
    }

    // dois pedidos simultâneos de ativação: o segundo bate na chave única e recebe 409, não 500
    public function test_ativacao_simultanea_responde_409(): void
    {
        $this->criarUsuario('jogador@gameduo.com');
        $this->mock(PrestadorService::class, fn ($mock) => $mock->shouldReceive('ativar')
            ->andThrow(new UniqueConstraintViolationException('sqlite', 'insert', [], new \Exception('duplicado'))));

        $this->withToken($this->tokenDe('jogador@gameduo.com'))->postJson('/api/prestador', [
            'apresentacao' => 'Coach', 'jogos' => [['jogo' => 'Counter-Strike 2', 'nivel' => 'Faceit 10']],
            'modalidades' => ['Coaching'], 'formatos' => ['Individual'], 'idiomas' => ['Português'],
            'tipo_chave' => 'EMAIL', 'dados' => 'pix@gameduo.com', 'cpf_titular' => '529.982.247-25',
        ])->assertStatus(409)->assertJsonPath('message', 'Seu perfil de prestador já está ativo.');
    }
}
