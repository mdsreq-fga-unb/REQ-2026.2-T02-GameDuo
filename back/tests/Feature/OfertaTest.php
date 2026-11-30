<?php

namespace Tests\Feature;

use App\Models\Oferta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

class OfertaTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    private array $oferta = [
        'titulo' => 'Mira e spray control',
        'descricao' => 'Treino focado em mira.',
        'jogo' => 'Counter-Strike 2',
        'modalidade' => 'Coaching',
        'nivel' => 'Faceit Nível 10',
        'duracao' => 60,
        'preco' => 110,
        'comunicacao' => 'Discord',
        'contato' => 'coach#1',
        'condicoes' => 'Ter microfone.',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarTabelasDoSupabase();
        $this->criarUsuario('coach@gameduo.com', prestador: true);
        $this->criarUsuario('jogador@gameduo.com');
    }

    private function criarOfertaDo(string $email): Oferta
    {
        $oferta = new Oferta($this->oferta);
        $oferta->email = $email;
        $oferta->save();

        return $oferta;
    }

    public function test_prestador_cria_oferta(): void
    {
        $this->withToken($this->tokenDe('coach@gameduo.com'))
            ->postJson('/api/ofertas', $this->oferta)
            ->assertCreated()
            ->assertJsonPath('oferta.titulo', 'Mira e spray control')
            ->assertJsonPath('oferta.prestador.nickname', 'coach');

        $this->assertDatabaseHas('Oferta', ['email' => 'coach@gameduo.com', 'preco' => 110]);
    }

    public function test_usuario_que_nao_e_prestador_nao_cria_oferta(): void
    {
        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/ofertas', $this->oferta)
            ->assertForbidden();

        $this->assertDatabaseCount('Oferta', 0);
    }

    public function test_visitante_nao_cria_oferta(): void
    {
        $this->postJson('/api/ofertas', $this->oferta)->assertUnauthorized();
    }

    // RN05 / achado 44: conta de prestador antiga, sem perfil, não publica nem abre agenda
    public function test_prestador_sem_perfil_completo_nao_publica(): void
    {
        $this->criarUsuario('antigo@gameduo.com', prestador: true, perfil: false);
        $oferta = $this->criarOfertaDo('antigo@gameduo.com');
        $this->withToken($this->tokenDe('antigo@gameduo.com'));

        $this->postJson('/api/ofertas', $this->oferta)->assertForbidden()->assertJsonPath('completar_perfil', true);
        $this->putJson("/api/ofertas/{$oferta->id}", $this->oferta)->assertForbidden();
        $this->putJson("/api/ofertas/{$oferta->id}/agenda", ['intervalos' => [['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00']]])->assertForbidden();
        $this->deleteJson("/api/ofertas/{$oferta->id}")->assertOk();
    }

    // R5 (revisão) / RN05: a oferta antiga de quem nunca completou o perfil sai do catálogo e não é contratável
    public function test_oferta_de_prestador_sem_perfil_fica_fora_do_catalogo_e_da_contratacao(): void
    {
        $this->criarUsuario('antigo@gameduo.com', prestador: true, perfil: false);
        $this->criarUsuario('cliente@gameduo.com');
        $antiga = $this->criarOfertaDo('antigo@gameduo.com');
        $boa = $this->criarOfertaDo('coach@gameduo.com');

        $ids = collect($this->getJson('/api/ofertas')->assertOk()->json('ofertas'))->pluck('id');
        $this->assertTrue($ids->contains($boa->id));
        $this->assertFalse($ids->contains($antiga->id));
        $this->getJson("/api/ofertas/{$antiga->id}")->assertNotFound();
        $this->getJson("/api/ofertas/{$antiga->id}/vagas")->assertNotFound();

        $this->withToken($this->tokenDe('cliente@gameduo.com'))
            ->postJson('/api/contratacoes', ['oferta_id' => $antiga->id, 'inicio' => now()->addDays(2)->startOfHour()->toIso8601ZuluString(), 'contato' => 'jog#1'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Esta oferta não está disponível para contratação no momento.');
        $this->assertDatabaseCount('Contratacao', 0);

        // completou o perfil: a oferta volta ao catálogo
        \App\Models\Provedor::whereKey('antigo@gameduo.com')->update(['apresentacao' => 'Coach', 'jogos' => json_encode([['jogo' => 'Counter-Strike 2', 'nivel' => 'Gold']]),
            'modalidades' => json_encode(['Coaching']), 'formatos' => json_encode(['Individual']), 'idiomas' => json_encode(['Português'])]);
        $this->getJson("/api/ofertas/{$antiga->id}")->assertOk();
    }

    public function test_valida_campos_da_oferta(): void
    {
        $this->withToken($this->tokenDe('coach@gameduo.com'))
            ->postJson('/api/ofertas', ['modalidade' => 'Conteúdo', 'preco' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['titulo', 'descricao', 'jogo', 'modalidade', 'duracao', 'preco', 'condicoes']);
    }

    public function test_catalogo_publico_lista_e_mostra_ofertas(): void
    {
        $oferta = $this->criarOfertaDo('coach@gameduo.com');

        $this->getJson('/api/ofertas')
            ->assertOk()
            ->assertJsonCount(1, 'ofertas')
            ->assertJsonMissingPath('ofertas.0.email');

        $this->getJson("/api/ofertas/{$oferta->id}")
            ->assertOk()
            ->assertJsonPath('oferta.jogo', 'Counter-Strike 2');

        $this->getJson('/api/ofertas/999')->assertNotFound();
    }

    public function test_minhas_ofertas_lista_so_as_do_prestador(): void
    {
        $this->criarUsuario('outro@gameduo.com', prestador: true);
        $this->criarOfertaDo('coach@gameduo.com');
        $this->criarOfertaDo('outro@gameduo.com');

        $this->withToken($this->tokenDe('coach@gameduo.com'))
            ->getJson('/api/minhas-ofertas')
            ->assertOk()
            ->assertJsonCount(1, 'ofertas');
    }

    public function test_dono_edita_e_encerra_a_oferta(): void
    {
        $oferta = $this->criarOfertaDo('coach@gameduo.com');
        $token = $this->tokenDe('coach@gameduo.com');

        $this->withToken($token)
            ->putJson("/api/ofertas/{$oferta->id}", [...$this->oferta, 'preco' => 150])
            ->assertOk()
            ->assertJsonPath('oferta.preco', 150);

        $this->withToken($token)
            ->deleteJson("/api/ofertas/{$oferta->id}")
            ->assertOk();

        $this->assertDatabaseHas('Oferta', ['id' => $oferta->id, 'status' => 'encerrada']);
    }

    public function test_prestador_nao_mexe_na_oferta_de_outro(): void
    {
        $this->criarUsuario('outro@gameduo.com', prestador: true);
        $oferta = $this->criarOfertaDo('coach@gameduo.com');
        $token = $this->tokenDe('outro@gameduo.com');

        $this->withToken($token)
            ->putJson("/api/ofertas/{$oferta->id}", [...$this->oferta, 'preco' => 1])
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson("/api/ofertas/{$oferta->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('Oferta', ['id' => $oferta->id, 'preco' => 110]);
    }

    // RF11 crit. 3: modalidade fora da lista e jogo que não existe no catálogo
    public function test_modalidade_invalida_e_jogo_inexistente_sao_recusados(): void
    {
        $this->withToken($this->tokenDe('coach@gameduo.com'))
            ->postJson('/api/ofertas', [...$this->oferta, 'modalidade' => 'Conteúdo', 'jogo' => 'Jogo Que Não Existe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['modalidade' => 'A modalidade deve ser Coaching ou Duo.', 'jogo' => 'Escolha um jogo da lista.']);

        $this->assertDatabaseCount('Oferta', 0);
    }
}
