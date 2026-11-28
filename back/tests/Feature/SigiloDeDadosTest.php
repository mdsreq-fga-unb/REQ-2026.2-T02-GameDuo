<?php

namespace Tests\Feature;

use App\Models\Oferta;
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
            // B37: um campo que NÃO é cifrado (a chave Pix já sai cifrada desde o B16 e esconderia o problema)
            Provedor::create(['email' => 'coach@gameduo.com', 'apresentacao' => 'texto-secreto-da-apresentacao']);
            $this->fail('Era para dar chave duplicada.');
        } catch (QueryException $exception) {
            $this->assertStringNotContainsString('texto-secreto-da-apresentacao', $exception->getMessage());
            $this->assertStringNotContainsString('coach@gameduo.com', $exception->getMessage());
        }
    }

    // B37: o hash da senha não sai quando o usuário vira resposta, mesmo que um controller devolva o model inteiro
    public function test_hash_da_senha_nunca_sai_na_serializacao(): void
    {
        $usuario = $this->criarUsuario('ana@gameduo.com');

        $this->assertArrayNotHasKey('senha', $usuario->fresh()->toArray());
        $this->assertStringNotContainsString('$2y$', $usuario->fresh()->toJson());

        $resposta = $this->withToken($this->tokenDe('ana@gameduo.com'))->getJson('/api/me')->assertOk()->getContent();
        $this->assertStringNotContainsString('$2y$', $resposta);
        $this->assertStringNotContainsString('"senha"', $resposta);
    }

    // B37 / achado 33: rotas públicas mostram o nickname, nunca o nome real do prestador
    public function test_rotas_publicas_nao_mostram_o_nome_real_do_prestador(): void
    {
        $usuario = $this->criarUsuario('coach@gameduo.com', prestador: true);
        $usuario->update(['nome' => 'Nome Real Secreto']);
        $oferta = new Oferta(['titulo' => 'Mira', 'descricao' => 'Treino.', 'jogo' => 'Counter-Strike 2', 'modalidade' => 'Coaching',
            'duracao' => 60, 'preco' => 10, 'comunicacao' => 'Discord', 'contato' => 'coach#1', 'condicoes' => 'Ter microfone.']);
        $oferta->email = 'coach@gameduo.com';
        $oferta->save();
        $codigo = Provedor::find('coach@gameduo.com')->codigo;

        foreach (['/api/ofertas', "/api/ofertas/{$oferta->id}", "/api/prestadores/{$codigo}"] as $rota) {
            $corpo = $this->getJson($rota)->assertOk()->getContent();
            $this->assertStringNotContainsString('Nome Real Secreto', $corpo, $rota);
            $this->assertStringNotContainsString('coach@gameduo.com', $corpo, $rota);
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
