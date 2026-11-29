<?php

namespace Tests\Feature;

use App\Mail\CodigoRecuperacaoMail;
use App\Models\CodigoRecuperacao;
use App\Models\Usuario;
use App\Services\Classes\RecuperacaoSenhaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

class ContaTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarTabelasDoSupabase();
        $this->criarUsuario('ana@gameduo.com');
        Mail::fake();
    }

    private function pedirCodigo(): string
    {
        // direto no serviço: no teste o afterResponse da rota rodaria de novo a cada requisição
        app(RecuperacaoSenhaService::class)->solicitar('ana@gameduo.com');
        $codigo = '';
        Mail::assertSent(CodigoRecuperacaoMail::class, function ($mail) use (&$codigo) {
            $codigo = $mail->codigo;

            return $mail->hasTo('ana@gameduo.com');
        });

        return $codigo;
    }

    private function redefinir(string $codigo, string $senha = 'NovaSenha1!'): TestResponse
    {
        return $this->postJson('/api/senha/redefinir', [
            'email' => 'ana@gameduo.com', 'codigo' => $codigo, 'senha' => $senha, 'senha_confirmation' => $senha,
        ]);
    }

    public function test_recupera_a_senha_com_codigo_de_uso_unico(): void
    {
        $codigo = $this->pedirCodigo();
        $this->postJson('/api/senha/validar', ['email' => 'ana@gameduo.com', 'codigo' => $codigo])->assertOk();
        $this->redefinir($codigo)->assertOk();

        $this->postJson('/api/login', ['email' => 'ana@gameduo.com', 'senha' => 'senha123'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'ana@gameduo.com', 'senha' => 'NovaSenha1!'])->assertOk();
        $this->redefinir($codigo, 'OutraSenha1!')->assertUnprocessable();
    }

    public function test_codigo_expira_em_30_minutos(): void
    {
        $codigo = $this->pedirCodigo();
        $this->travel(31)->minutes();
        $this->redefinir($codigo)->assertUnprocessable();
    }

    public function test_cinco_erros_bloqueiam_o_codigo(): void
    {
        $codigo = $this->pedirCodigo();
        $errado = $codigo === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/senha/validar', ['email' => 'ana@gameduo.com', 'codigo' => $errado])->assertUnprocessable();
        }
        $this->redefinir($codigo)->assertUnprocessable();
    }

    public function test_codigo_novo_invalida_o_anterior_e_fica_com_hash(): void
    {
        $this->pedirCodigo();
        CodigoRecuperacao::query()->update(['codigo_hash' => bcrypt('999999')]);
        $novo = $this->pedirCodigo();
        $this->assertDatabaseCount('CodigoRecuperacao', 1);
        $this->assertNotSame($novo, CodigoRecuperacao::first()->codigo_hash);
    }

    public function test_resposta_nao_revela_se_a_conta_existe(): void
    {
        $existe = $this->postJson('/api/senha/solicitar', ['email' => 'ana@gameduo.com'])->json();
        $naoExiste = $this->postJson('/api/senha/solicitar', ['email' => 'ninguem@gameduo.com'])->json();
        $this->assertSame($existe, $naoExiste);
        Mail::assertSent(CodigoRecuperacaoMail::class, fn ($mail) => $mail->hasTo('ana@gameduo.com'));
        Mail::assertNotSent(CodigoRecuperacaoMail::class, fn ($mail) => $mail->hasTo('ninguem@gameduo.com'));
    }

    public function test_limita_pedidos_por_conta(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->postJson('/api/senha/solicitar', ['email' => 'ana@gameduo.com'])->assertOk();
        }
        Mail::assertSentCount(5);
    }

    public function test_senha_fraca_e_recusada(): void
    {
        $this->redefinir($this->pedirCodigo(), 'fraca')->assertJsonValidationErrors('senha');
    }

    public function test_email_do_codigo_renderiza(): void
    {
        $this->assertStringContainsString('123456', (new CodigoRecuperacaoMail('123456'))->render());
    }

    public function test_usuario_corrige_os_dados_da_conta(): void
    {
        $this->criarUsuario('bia@gameduo.com');
        $this->actingAs(Usuario::find('ana@gameduo.com'), 'api');

        $this->putJson('/api/me', ['nome' => 'Ana Silva', 'nickname' => 'ana', 'email' => 'x@x.com', 'role' => 'admin'])
            ->assertOk()->assertJsonPath('usuario.nome', 'Ana Silva');
        $this->assertDatabaseHas('Usuario', ['email' => 'ana@gameduo.com', 'role' => 'user']);

        $this->putJson('/api/me', ['nome' => 'Ana', 'nickname' => 'BIA'])->assertJsonValidationErrors('nickname');
        $this->putJson('/api/me', ['nome' => 'Ana', 'nickname' => 'ana', 'senha_atual' => 'errada', 'senha' => 'NovaSenha1!', 'senha_confirmation' => 'NovaSenha1!'])
            ->assertJsonValidationErrors('senha_atual');
        $this->putJson('/api/me', ['nome' => 'Ana', 'nickname' => 'ana', 'senha_atual' => 'senha123', 'senha' => 'NovaSenha1!', 'senha_confirmation' => 'NovaSenha1!'])
            ->assertOk();
        $this->postJson('/api/login', ['email' => 'ana@gameduo.com', 'senha' => 'NovaSenha1!'])->assertOk();
    }

    public function test_cadastro_recusa_nickname_em_uso(): void
    {
        $this->postJson('/api/usuarios', ['email' => 'n@n.com', 'nome' => 'N', 'nickname' => 'Ana', 'senha' => 'NovaSenha1!', 'senha_confirmation' => 'NovaSenha1!'])
            ->assertJsonValidationErrors('nickname');
    }

    // R1 (revisão): no cadastro simultâneo, o erro aponta o campo que de fato conflitou.
    // A mensagem da exceção traz o SQL inteiro (sempre cita "nickname"), como no Postgres.
    private function cadastroQuePerdeACorrida(bool $outroLevouOEmail): void
    {
        $sql = 'insert into "Usuario" ("email", "nome", "nickname", "senha") values (?, ?, ?, ?)';
        $this->mock(\App\Services\Classes\CadastroUsuarioService::class, fn ($mock) => $mock->shouldReceive('cadastrar')
            ->andReturnUsing(function () use ($outroLevouOEmail, $sql) {
                if ($outroLevouOEmail) {
                    $this->criarUsuario('bia@gameduo.com');
                }
                throw new \Illuminate\Database\UniqueConstraintViolationException('pgsql', $sql, [], new \Exception('duplicate key value violates unique constraint'));
            }));
    }

    public function test_cadastro_simultaneo_com_o_mesmo_email_aponta_o_email(): void
    {
        $this->cadastroQuePerdeACorrida(outroLevouOEmail: true);
        $this->postJson('/api/usuarios', ['email' => 'bia@gameduo.com', 'nome' => 'Bia', 'nickname' => 'bia2', 'senha' => 'NovaSenha1!', 'senha_confirmation' => 'NovaSenha1!'])
            ->assertStatus(422)->assertJsonValidationErrors('email')->assertJsonMissingValidationErrors('nickname');
    }

    public function test_cadastro_simultaneo_com_o_mesmo_nickname_aponta_o_nickname(): void
    {
        $this->cadastroQuePerdeACorrida(outroLevouOEmail: false);
        $this->postJson('/api/usuarios', ['email' => 'bia@gameduo.com', 'nome' => 'Bia', 'nickname' => 'bia2', 'senha' => 'NovaSenha1!', 'senha_confirmation' => 'NovaSenha1!'])
            ->assertStatus(422)->assertJsonValidationErrors('nickname')->assertJsonMissingValidationErrors('email');
    }

    // R1: PUT /me simultâneo com o mesmo nickname responde 422, não 500
    public function test_correcao_simultanea_de_nickname_responde_422(): void
    {
        Usuario::saving(function () {
            throw new \Illuminate\Database\UniqueConstraintViolationException('pgsql', 'update "Usuario" set "nickname" = ?', [], new \Exception('duplicate key'));
        });
        $this->actingAs(Usuario::find('ana@gameduo.com'), 'api');

        $this->putJson('/api/me', ['nome' => 'Ana', 'nickname' => 'ana_nova'])
            ->assertStatus(422)->assertJsonValidationErrors('nickname');
    }

    // RF01 crit. 2: cada campo em branco volta com a mensagem no próprio campo
    public function test_cadastro_com_campos_em_branco_aponta_cada_campo(): void
    {
        $this->postJson('/api/usuarios', ['nome' => ' ', 'nickname' => '', 'email' => '', 'senha' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nome', 'nickname', 'email', 'senha']);

        $this->postJson('/api/usuarios', ['nome' => 'Nova', 'nickname' => 'nova', 'email' => 'nova@gameduo.com', 'senha' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['senha'])
            ->assertJsonMissingValidationErrors(['nome', 'nickname', 'email']);

        $this->assertDatabaseMissing('Usuario', ['email' => 'nova@gameduo.com']);
    }

    // achado 32: o resumo da validação não mistura inglês
    public function test_mensagem_de_validacao_toda_em_portugues(): void
    {
        $mensagem = $this->postJson('/api/usuarios', [])->assertUnprocessable()->json('message');

        $this->assertStringContainsString('(e mais 3 erros)', $mensagem);
        $this->assertStringNotContainsString('more error', $mensagem);
    }

    // S12: e-mail que não existe também passa pela conferência de senha (tempo parecido)
    public function test_login_de_email_inexistente_tambem_confere_hash(): void
    {
        \Illuminate\Support\Facades\Hash::partialMock()->shouldReceive('check')->once()->andReturnFalse();

        $this->postJson('/api/login', ['email' => 'ninguem@gameduo.com', 'senha' => 'qualquer'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'E-mail ou senha inválidos.');
    }

    // S13: nickname não se passa pela equipe nem traz símbolos; o antigo pode ser mantido
    public function test_nickname_reservado_ou_com_simbolos_e_recusado(): void
    {
        // muitas contas seguidas: o limite de cadastros por minuto tem teste próprio
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['Suporte GameDuo', 'adm1n_não', 'Administração', '<b>ana</b>', 'TheAdmin', 'SAC_oficial', 'xgameduox', 'Moderador 2'] as $nickname) {
            $this->postJson('/api/usuarios', ['nome' => 'X', 'nickname' => $nickname, 'email' => 'x@gameduo.com', 'senha' => 'Senha-forte-123'])
                ->assertJsonValidationErrors('nickname');
        }
        $this->postJson('/api/usuarios', ['nome' => 'X', 'nickname' => 'Ana Beatriz_2', 'email' => 'x@gameduo.com', 'senha' => 'Senha-forte-123', 'senha_confirmation' => 'Senha-forte-123'])
            ->assertCreated();

        // R9 (revisão): palavras comuns que só contêm um termo reservado no meio são livres
        foreach (['BadmintonPro', 'Massacre', 'Sacha', 'Sackboy', 'Isac'] as $n => $nickname) {
            $this->postJson('/api/usuarios', ['nome' => 'X', 'nickname' => $nickname, 'email' => "livre{$n}@gameduo.com", 'senha' => 'Senha-forte-123', 'senha_confirmation' => 'Senha-forte-123'])
                ->assertCreated();
        }

        Usuario::whereKey('ana@gameduo.com')->update(['nickname' => 'admin antigo']);
        $this->withToken($this->tokenDe('ana@gameduo.com'))
            ->putJson('/api/me', ['nome' => 'Ana Nova', 'nickname' => 'admin antigo'])
            ->assertOk();
    }
}
