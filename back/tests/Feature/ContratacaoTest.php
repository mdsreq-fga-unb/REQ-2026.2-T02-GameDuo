<?php

namespace Tests\Feature;

use App\Models\Contratacao;
use App\Models\MovimentoMoeda;
use App\Models\MovimentoRecebimento;
use App\Models\Oferta;
use App\Models\Provedor;
use App\Models\Usuario;
use App\Services\Classes\RecebimentoService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

class ContratacaoTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    private Oferta $oferta;

    // segunda-feira, 10:00 em Brasília
    private const AGORA = '2026-11-23T13:00:00Z';

    // terça-feira, 09:00 em Brasília
    private const VAGA = '2026-11-24T12:00:00Z';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(self::AGORA);
        $this->criarTabelasDoSupabase();
        $this->criarUsuario('coach@gameduo.com', prestador: true);
        $this->criarUsuario('ana@gameduo.com');
        $this->criarUsuario('bia@gameduo.com');
        $this->oferta = $this->novaOferta();
        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00']]);
        $this->creditar('ana@gameduo.com', 200);
        $this->creditar('bia@gameduo.com', 200);
    }

    private function novaOferta(int $duracao = 60): Oferta
    {
        $oferta = new Oferta([
            'titulo' => 'Treino de mira', 'jogo' => 'Counter-Strike 2', 'modalidade' => 'Coaching',
            'duracao' => $duracao, 'preco' => 85, 'comunicacao' => 'Discord', 'contato' => 'coach#1',
        ]);
        $oferta->email = 'coach@gameduo.com';
        $oferta->save();

        return $oferta;
    }

    private function agenda(Oferta $oferta, array $intervalos): TestResponse
    {
        return $this->como('coach@gameduo.com')->putJson("/api/ofertas/{$oferta->id}/agenda", ['intervalos' => $intervalos]);
    }

    private function creditar(string $email, int $moedas): void
    {
        MovimentoMoeda::create(['email' => $email, 'tipo' => 'compra', 'moedas' => $moedas]);
    }

    private function como(string $email): static
    {
        $this->actingAs(Usuario::find($email), 'api');

        return $this;
    }

    private function contratar(string $email = 'ana@gameduo.com', ?Oferta $oferta = null, string $inicio = self::VAGA, array $extra = []): TestResponse
    {
        return $this->como($email)->postJson('/api/contratacoes', [
            'oferta_id' => ($oferta ?? $this->oferta)->id, 'inicio' => $inicio, 'contato' => "{$email}#discord", ...$extra,
        ]);
    }

    private function resultado(string $email, string $resultado, ?string $justificativa = null): TestResponse
    {
        $id = Contratacao::value('id');

        return $this->como($email)->postJson("/api/contratacoes/{$id}/resultado", compact('resultado', 'justificativa'));
    }

    private function saldo(string $email): int
    {
        return (int) MovimentoMoeda::where('email', $email)->sum('moedas');
    }

    // ---------- agenda e vagas ----------

    public function test_vagas_seguem_a_agenda_no_fuso_de_brasilia(): void
    {
        $this->getJson("/api/ofertas/{$this->oferta->id}/vagas")
            ->assertOk()
            // duas terças em 14 dias, duas vagas de 60 min em cada
            ->assertJsonCount(4, 'vagas')
            ->assertJsonPath('vagas.0.inicio', '2026-11-24T12:00:00.000000Z')
            ->assertJsonPath('vagas.1.inicio', '2026-11-24T13:00:00.000000Z');
    }

    public function test_vaga_noturna_no_ultimo_dia_respeita_a_ocupacao(): void
    {
        // 23h em Brasília já é o dia seguinte em UTC
        $this->agenda($this->oferta, [['dia' => 0, 'inicio' => '22:00', 'fim' => '23:00']])->assertOk();
        $ultima = '2026-12-07T01:00:00Z';
        $this->contratar(inicio: $ultima)->assertCreated();
        $this->contratar('bia@gameduo.com', inicio: $ultima)->assertConflict();
    }

    // O8: fim 00:00 é a meia-noite; a vaga das 23h existe
    public function test_intervalo_pode_ir_ate_a_meia_noite(): void
    {
        $this->agenda($this->oferta, [['dia' => 0, 'inicio' => '23:00', 'fim' => '00:00']])->assertOk();

        $this->getJson("/api/ofertas/{$this->oferta->id}/vagas")
            ->assertJsonCount(2, 'vagas')
            ->assertJsonPath('vagas.0.inicio', '2026-11-30T02:00:00.000000Z')
            ->assertJsonPath('vagas.0.fim', '2026-11-30T03:00:00.000000Z');
        $this->contratar(inicio: '2026-11-30T02:00:00Z')->assertCreated();
    }

    public function test_vagas_nao_incluem_horarios_passados(): void
    {
        $this->agenda($this->oferta, [['dia' => 1, 'inicio' => '09:00', 'fim' => '11:00']])->assertOk();

        // hoje às 10:00 já começou: só restam as da segunda que vem
        $this->getJson("/api/ofertas/{$this->oferta->id}/vagas")
            ->assertJsonCount(2, 'vagas')
            ->assertJsonPath('vagas.0.inicio', '2026-11-30T12:00:00.000000Z');
    }

    public function test_agenda_recusa_sobreposicao_intervalo_curto_e_outro_dono(): void
    {
        // T3 / achado 38: o erro aponta o intervalo e diz os horários
        $this->agenda($this->oferta, [
            ['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00'],
            ['dia' => 2, 'inicio' => '10:30', 'fim' => '12:00'],
        ])->assertJsonValidationErrors(['intervalos.1' => 'terça: 10:30–12:00 cruza com 09:00–11:00.']);

        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '09:00', 'fim' => '09:30']])
            ->assertJsonValidationErrors(['intervalos.0' => 'terça 09:00–09:30: tem menos que os 60 minutos da oferta.']);
        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '11:00', 'fim' => '09:00']])
            ->assertJsonValidationErrors(['intervalos.0.fim']);

        $this->criarUsuario('outro@gameduo.com', prestador: true);
        $this->como('outro@gameduo.com')
            ->putJson("/api/ofertas/{$this->oferta->id}/agenda", ['intervalos' => []])
            ->assertForbidden();
    }

    public function test_agenda_exige_contato_na_oferta(): void
    {
        $this->oferta->update(['contato' => null]);

        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00']])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Edite a oferta e informe o contato antes de abrir a agenda.');
    }

    // ---------- contratar e reservar ----------

    public function test_contratar_reserva_moedas_e_troca_contatos(): void
    {
        $this->contratar()
            ->assertCreated()
            ->assertJsonPath('contratacao.status', 'agendada')
            ->assertJsonPath('contratacao.outra_parte.contato', 'coach#1')
            ->assertJsonMissing(['contato' => 'ana@gameduo.com#discord']);

        $this->assertSame(115, $this->saldo('ana@gameduo.com'));

        $this->como('coach@gameduo.com')->getJson('/api/contratacoes')
            ->assertJsonPath('contratacoes.0.papel', 'prestador')
            ->assertJsonPath('contratacoes.0.outra_parte.contato', 'ana@gameduo.com#discord');

        $this->como('ana@gameduo.com')->getJson('/api/carteira')
            ->assertJsonPath('saldo', 115)
            ->assertJsonPath('retido', 85)
            ->assertJsonPath('retidos.0.titulo', 'Treino de mira');
    }

    public function test_mesmo_horario_so_e_contratado_uma_vez(): void
    {
        $this->contratar()->assertCreated();
        $this->contratar('bia@gameduo.com')->assertConflict();
        $this->contratar()->assertConflict();

        $this->assertDatabaseCount('Contratacao', 1);
        $this->assertSame(200, $this->saldo('bia@gameduo.com'));
        $this->assertSame(115, $this->saldo('ana@gameduo.com'));
    }

    public function test_horario_ocupado_some_de_todas_as_ofertas_do_prestador(): void
    {
        $outra = $this->novaOferta(90);
        $this->agenda($outra, [['dia' => 2, 'inicio' => '08:00', 'fim' => '12:30']])->assertOk();
        $this->contratar()->assertCreated();

        // 08:00–09:30 cruza a sessão das 09:00
        $this->contratar('bia@gameduo.com', $outra, '2026-11-24T11:00:00Z')->assertConflict();
        $this->contratar('bia@gameduo.com', $outra, '2026-11-24T14:00:00Z')->assertCreated();
    }

    public function test_nao_contrata_sem_saldo_fora_da_agenda_ou_a_propria_oferta(): void
    {
        MovimentoMoeda::where('email', 'ana@gameduo.com')->delete();
        // achado 40: a mensagem diz quanto custa e quanto a pessoa tem
        $this->contratar()->assertUnprocessable()
            ->assertJsonPath('message', 'Saldo insuficiente: a sessão custa 85 moedas e você tem 0. Compre mais moedas para contratar.');
        $this->contratar('bia@gameduo.com', inicio: '2026-11-24T12:30:00Z')->assertConflict();
        $this->contratar('coach@gameduo.com')->assertUnprocessable();
        $this->contratar('bia@gameduo.com', extra: ['preco' => 10])->assertConflict();
        $this->assertDatabaseCount('Contratacao', 0);
    }

    public function test_contratar_exige_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/contratacoes', [])->assertUnauthorized();
    }

    // S3: o e-mail da conta não substitui o contato que o prestador não informou
    public function test_oferta_antiga_sem_contato_nao_e_contratada_nem_expoe_o_email(): void
    {
        $this->oferta->update(['contato' => null, 'comunicacao' => null]);

        $resposta = $this->contratar()->assertConflict()->assertJsonPath('message', 'Esta oferta está sem o contato do prestador e não pode ser contratada agora.');
        $this->assertStringNotContainsString('coach@gameduo.com', $resposta->getContent());
        $this->assertDatabaseCount('Contratacao', 0);
    }

    // ---------- encerrar oferta ----------

    public function test_encerrar_tira_do_catalogo_e_mantem_o_contratado(): void
    {
        $this->contratar()->assertCreated();
        $this->como('coach@gameduo.com')->deleteJson("/api/ofertas/{$this->oferta->id}")->assertOk();

        $this->getJson('/api/ofertas')->assertJsonCount(0, 'ofertas');
        $this->getJson("/api/ofertas/{$this->oferta->id}")->assertNotFound();
        $this->getJson("/api/ofertas/{$this->oferta->id}/vagas")->assertNotFound();
        $this->getJson('/api/minhas-ofertas')->assertJsonCount(0, 'ofertas');
        $this->contratar('bia@gameduo.com', inicio: '2026-11-24T13:00:00Z')->assertConflict();
        $this->assertDatabaseHas('Contratacao', ['status' => 'agendada', 'preco' => 85]);
    }

    public function test_mudar_o_preco_nao_altera_o_contratado(): void
    {
        $this->contratar();
        $this->oferta->update(['preco' => 500, 'duracao' => 120]);
        $this->assertDatabaseHas('Contratacao', ['preco' => 85, 'duracao' => 60]);
    }

    // ---------- cancelar ----------

    public function test_cancelar_devolve_tudo_uma_vez_e_libera_o_horario(): void
    {
        $id = $this->contratar()->json('contratacao.id');

        $this->como('coach@gameduo.com')->postJson("/api/contratacoes/{$id}/cancelar")
            ->assertOk()->assertJsonPath('contratacao.cancelada_por', 'prestador');
        $this->como('ana@gameduo.com')->postJson("/api/contratacoes/{$id}/cancelar")->assertConflict();

        $this->assertSame(200, $this->saldo('ana@gameduo.com'));
        $this->contratar('bia@gameduo.com')->assertCreated();
    }

    public function test_nao_cancela_depois_do_horario_nem_de_terceiros(): void
    {
        $id = $this->contratar()->json('contratacao.id');
        $this->como('bia@gameduo.com')->postJson("/api/contratacoes/{$id}/cancelar")->assertNotFound();

        Carbon::setTestNow(self::VAGA);
        $this->como('ana@gameduo.com')->postJson("/api/contratacoes/{$id}/cancelar")->assertConflict();
        $this->assertSame(115, $this->saldo('ana@gameduo.com'));
    }

    // ---------- resultado, liberação e divisão ----------

    public function test_dois_ocorreu_conclui_e_divide_70_30(): void
    {
        $this->contratar();
        $this->resultado('ana@gameduo.com', 'ocorreu')->assertConflict();

        Carbon::setTestNow('2026-11-24T13:00:00Z');
        $this->resultado('ana@gameduo.com', 'ocorreu')->assertOk()->assertJsonPath('contratacao.status', 'agendada');
        $this->resultado('ana@gameduo.com', 'ocorreu')->assertConflict();
        $this->resultado('bia@gameduo.com', 'ocorreu')->assertNotFound();
        $this->resultado('coach@gameduo.com', 'ocorreu')->assertOk()->assertJsonPath('contratacao.status', 'concluida');

        // 85 moedas: R$ 59,50 e R$ 25,50
        $this->assertDatabaseHas('MovimentoRecebimento', ['email' => 'coach@gameduo.com', 'tipo' => 'repasse', 'centavos' => 5950]);
        $this->assertDatabaseHas('MovimentoRecebimento', ['email' => null, 'tipo' => 'comissao', 'centavos' => 2550]);

        $this->como('coach@gameduo.com')->getJson('/api/carteira')
            ->assertJsonPath('recebimentos.disponivel', 0)
            ->assertJsonPath('recebimentos.em_carencia', 59.5)
            ->assertJsonPath('recebimentos.carencias.0.disponivel_em', '2026-12-24T13:00:00.000000Z');

        Carbon::setTestNow('2026-12-24T13:00:00Z');
        $this->assertSame(5950, app(RecebimentoService::class)->disponivel('coach@gameduo.com'));
    }

    public function test_prazo_de_48h_conclui_sozinho_uma_unica_vez(): void
    {
        $this->contratar();

        // a sessão termina às 13:00Z do dia 24
        Carbon::setTestNow('2026-11-26T13:00:00Z');
        $this->artisan('contratacoes:concluir')->assertSuccessful();
        $this->assertDatabaseHas('Contratacao', ['status' => 'agendada']);

        Carbon::setTestNow('2026-11-26T13:00:01Z');
        $this->resultado('ana@gameduo.com', 'problema', 'Não apareceu')->assertConflict();
        $this->artisan('contratacoes:concluir');
        $this->artisan('contratacoes:concluir');

        $this->assertDatabaseHas('Contratacao', ['status' => 'concluida']);
        $this->assertDatabaseCount('MovimentoRecebimento', 2);
    }

    public function test_abrir_a_lista_conclui_vencidas_sem_agendador(): void
    {
        $this->contratar();
        Carbon::setTestNow('2026-11-27T00:00:00Z');
        $this->como('ana@gameduo.com')->getJson('/api/contratacoes')->assertJsonPath('contratacoes.0.status', 'concluida');
    }

    public function test_problema_exige_justificativa_e_suspende_a_liberacao(): void
    {
        $this->contratar();
        Carbon::setTestNow('2026-11-24T13:00:00Z');

        $this->resultado('ana@gameduo.com', 'problema')->assertJsonValidationErrors('justificativa');
        $this->resultado('coach@gameduo.com', 'ocorreu')->assertOk();
        $this->resultado('ana@gameduo.com', 'nao_ocorreu', 'O prestador faltou')->assertJsonPath('contratacao.status', 'em_analise');

        Carbon::setTestNow('2026-12-30T13:00:00Z');
        $this->artisan('contratacoes:concluir');
        $this->assertDatabaseHas('Contratacao', ['status' => 'em_analise']);
        $this->assertDatabaseCount('MovimentoRecebimento', 0);
        $this->como('ana@gameduo.com')->getJson('/api/carteira')->assertJsonPath('retido', 85);
    }

    public function test_confirmacao_depois_do_problema_nao_libera(): void
    {
        $this->contratar();
        Carbon::setTestNow('2026-11-24T13:00:00Z');
        $this->resultado('ana@gameduo.com', 'problema', 'Caiu');
        $this->resultado('coach@gameduo.com', 'ocorreu')->assertJsonPath('contratacao.status', 'em_analise');
        $this->assertDatabaseCount('MovimentoRecebimento', 0);
    }

    public function test_admin_decide_devolver_ou_liberar(): void
    {
        $this->criarAdmin('admin@gameduo.com');
        $this->contratar();
        $id = Contratacao::value('id');
        $args = ['id' => $id, '--motivo' => 'Relato conferido', '--admin' => 'admin@gameduo.com'];

        // só em análise, só admin e só com motivo
        $this->artisan('contratacoes:decidir', [...$args, 'decisao' => 'devolver'])->assertFailed();
        Carbon::setTestNow('2026-11-24T13:00:00Z');
        $this->resultado('ana@gameduo.com', 'problema', 'Caiu');
        $this->artisan('contratacoes:decidir', [...$args, 'decisao' => 'devolver', '--admin' => 'ana@gameduo.com'])->assertFailed();
        $this->artisan('contratacoes:decidir', [...$args, 'decisao' => 'devolver', '--motivo' => ''])->assertFailed();

        $this->artisan('contratacoes:decidir', [...$args, 'decisao' => 'devolver'])->assertSuccessful();
        $this->artisan('contratacoes:decidir', [...$args, 'decisao' => 'liberar'])->assertFailed();
        $this->assertSame(200, $this->saldo('ana@gameduo.com'));
        $this->assertDatabaseHas('MovimentoMoeda', ['chave' => "devolucao:{$id}", 'autor' => 'admin@gameduo.com']);
        // achado 39 / RF26 crit. 8: o motivo aparece no lançamento
        $this->assertStringContainsString('Relato conferido', MovimentoMoeda::where('chave', "devolucao:{$id}")->value('descricao'));

        $this->contratar(inicio: '2026-12-01T12:00:00Z')->assertCreated();
        $novo = Contratacao::latest('id')->value('id');
        Contratacao::whereKey($novo)->update(['status' => 'em_analise']);
        $this->artisan('contratacoes:decidir', [...$args, 'id' => $novo, 'decisao' => 'liberar'])->assertSuccessful();
        $this->assertDatabaseHas('MovimentoRecebimento', ['chave' => "repasse:{$novo}", 'centavos' => 5950]);
        $this->assertStringContainsString('Relato conferido', \App\Models\MovimentoRecebimento::where('chave', "repasse:{$novo}")->value('descricao'));
    }

    public function test_banco_impede_repasse_em_dobro(): void
    {
        $this->contratar();
        $contratacao = Contratacao::first();
        $contratacao->concluida_em = now();
        app(RecebimentoService::class)->dividir($contratacao, 'sistema');

        $this->expectException(UniqueConstraintViolationException::class);
        app(RecebimentoService::class)->dividir($contratacao, 'sistema');
    }

    public function test_dados_sigilosos_nao_aparecem_em_respostas_publicas(): void
    {
        Provedor::find('coach@gameduo.com')->update(['cpf_titular' => '52998224725', 'tipo_chave' => 'EMAIL']);
        // T5: nome distinto, para o teste conseguir notar se ele vazar (achado 33 / S2)
        Usuario::whereKey('coach@gameduo.com')->update(['nome' => 'Nome Real Do Coach']);
        $codigo = Provedor::find('coach@gameduo.com')->codigo;

        foreach (['/api/ofertas', "/api/ofertas/{$this->oferta->id}", "/api/prestadores/{$codigo}"] as $rota) {
            $corpo = $this->getJson($rota)->assertOk()->getContent();
            foreach (['coach@gameduo.com', 'pix@teste.com', '52998224725', 'coach#1', 'Nome Real Do Coach'] as $segredo) {
                $this->assertStringNotContainsString($segredo, $corpo, $rota);
            }
        }
    }

    // ---------- lacunas de cobertura fechadas em 28/11 (B35, B39, B42, B44, B45, RF31#2) ----------

    // RF31 crit. 2: antes do horário não há resultado a registrar
    public function test_resultado_antes_do_horario_e_recusado(): void
    {
        $this->contratar()->assertCreated();

        $this->resultado('ana@gameduo.com', 'ocorreu')->assertConflict()->assertJsonPath('message', 'A sessão ainda não começou.');
        $this->assertNull(Contratacao::value('resultado_consumidor'));
    }

    // RN28 / RF31 crit. 7: "não ocorreu" pede justificativa e segura o dinheiro para análise
    public function test_nao_ocorreu_exige_justificativa_e_vai_para_analise(): void
    {
        $this->contratar()->assertCreated();
        Carbon::setTestNow('2026-11-24T13:30:00Z');

        $this->resultado('ana@gameduo.com', 'nao_ocorreu')->assertJsonValidationErrors(['justificativa' => 'Conte o que aconteceu.']);
        $this->resultado('ana@gameduo.com', 'nao_ocorreu', 'O prestador não apareceu.')
            ->assertOk()
            ->assertJsonPath('contratacao.status', 'em_analise');

        $this->resultado('coach@gameduo.com', 'ocorreu')->assertJsonPath('contratacao.status', 'em_analise');
        $this->assertDatabaseCount('MovimentoRecebimento', 0);
        $this->assertSame(115, $this->saldo('ana@gameduo.com'));
    }

    // RN07 / RF04 crit. 6: quem presta serviço também contrata como consumidor
    public function test_prestador_contrata_oferta_de_outro_prestador(): void
    {
        $this->criarUsuario('coach2@gameduo.com', prestador: true);
        $this->creditar('coach2@gameduo.com', 100);

        $this->contratar('coach2@gameduo.com')->assertCreated()->assertJsonPath('contratacao.papel', 'consumidor');
        $this->assertSame(15, $this->saldo('coach2@gameduo.com'));
    }

    // RN12 / T2: o preço novo, mudado pela API, não alcança o que já foi contratado
    public function test_mudar_o_preco_pela_api_nao_altera_o_contratado(): void
    {
        $this->contratar()->assertCreated();

        $this->como('coach@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}", [
            'titulo' => 'Treino de mira', 'descricao' => 'Treino.', 'jogo' => 'Counter-Strike 2', 'modalidade' => 'Coaching',
            'duracao' => 60, 'preco' => 500, 'comunicacao' => 'Discord', 'contato' => 'coach#1', 'condicoes' => 'Microfone.',
        ])->assertOk();

        $this->assertSame(500, $this->oferta->fresh()->preco);
        $this->assertDatabaseHas('Contratacao', ['preco' => 85]);
        $this->assertSame(115, $this->saldo('ana@gameduo.com'));
    }

    // T4: mudar a agenda depois de contratar não desfaz a contratação nem libera o horário
    public function test_mudar_a_agenda_depois_de_contratar_mantem_o_contratado(): void
    {
        $this->contratar()->assertCreated();

        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00'], ['dia' => 3, 'inicio' => '09:00', 'fim' => '10:00']])->assertOk();

        $this->assertDatabaseHas('Contratacao', ['status' => 'agendada']);
        $this->contratar('bia@gameduo.com')->assertConflict();
    }

    // T4: oferta encerrada não é editada nem ganha agenda; o perfil público só lista as ativas
    public function test_oferta_encerrada_nao_e_editada_nem_aparece_no_perfil(): void
    {
        $codigo = \App\Models\Provedor::find('coach@gameduo.com')->codigo;
        $this->getJson("/api/prestadores/{$codigo}")->assertJsonCount(1, 'prestador.ofertas');

        $this->como('coach@gameduo.com')->deleteJson("/api/ofertas/{$this->oferta->id}")->assertOk();

        $this->agenda($this->oferta, [['dia' => 2, 'inicio' => '09:00', 'fim' => '11:00']])->assertNotFound();
        $this->como('coach@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}", [
            'titulo' => 'Treino de mira', 'descricao' => 'Treino.', 'jogo' => 'Counter-Strike 2', 'modalidade' => 'Coaching',
            'duracao' => 60, 'preco' => 90, 'comunicacao' => 'Discord', 'contato' => 'coach#1', 'condicoes' => 'Microfone.',
        ])->assertConflict()->assertJsonPath('message', 'Esta oferta foi encerrada.');
        $this->getJson("/api/prestadores/{$codigo}")->assertJsonCount(0, 'prestador.ofertas');
    }

    // RF26 crit. 4 / RF27 crit. 5: rodar a conclusão de novo não paga duas vezes
    public function test_conclusao_repetida_gera_um_repasse(): void
    {
        $this->contratar()->assertCreated();
        Carbon::setTestNow('2026-11-27T13:00:00Z');

        $this->artisan('contratacoes:concluir')->assertSuccessful();
        $this->artisan('contratacoes:concluir')->assertSuccessful();
        $this->assertSame(1, app(\App\Services\Classes\ContratacaoService::class)->concluirVencidas() + 1);

        $this->assertSame(1, \App\Models\MovimentoRecebimento::where('tipo', 'repasse')->count());
        $this->assertSame(1, \App\Models\MovimentoRecebimento::where('tipo', 'comissao')->count());
    }

    // F13: somas em centavos, sem 2.0999999999999996
    public function test_a_receber_soma_sem_residuo_de_float(): void
    {
        $this->oferta->update(['preco' => 1]);
        foreach (['2026-11-24T12:00:00Z', '2026-11-24T13:00:00Z', '2026-12-01T12:00:00Z'] as $inicio) {
            $this->contratar(inicio: $inicio)->assertCreated();
        }

        $this->como('coach@gameduo.com')->getJson('/api/carteira')->assertJsonPath('recebimentos.a_receber', 2.1);
    }

    // O14 / RF14 crit. 5: outro prestador recebe 403 mesmo com corpo inválido; terceiro, 404
    public function test_dono_e_participante_sao_conferidos_antes_da_validacao(): void
    {
        $this->criarUsuario('outro@gameduo.com', prestador: true);
        $this->como('outro@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}/agenda", ['intervalos' => 'lixo'])->assertForbidden();
        $this->como('outro@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}", [])->assertForbidden();

        $id = $this->contratar()->json('contratacao.id');
        $this->como('bia@gameduo.com')->postJson("/api/contratacoes/{$id}/resultado", [])->assertNotFound();
    }

    // aumentar a duração além dos intervalos da agenda é recusado com os intervalos citados
    public function test_duracao_nova_precisa_caber_na_agenda(): void
    {
        $corpo = ['titulo' => 'Treino de mira', 'descricao' => 'Treino.', 'jogo' => 'Counter-Strike 2', 'modalidade' => 'Coaching',
            'preco' => 85, 'comunicacao' => 'Discord', 'contato' => 'coach#1', 'condicoes' => 'Microfone.'];

        $this->como('coach@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}", [...$corpo, 'duracao' => 180])
            ->assertJsonValidationErrors(['duracao' => 'A agenda tem intervalos menores que 180 minutos (terça 09:00–11:00). Ajuste a agenda antes de aumentar a duração.']);
        $this->como('coach@gameduo.com')->putJson("/api/ofertas/{$this->oferta->id}", [...$corpo, 'duracao' => 120])->assertOk();
    }
}
