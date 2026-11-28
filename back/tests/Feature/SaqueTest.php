<?php

namespace Tests\Feature;

use App\Jobs\EnviarSaque;
use App\Mail\RecebimentoAlteradoMail;
use App\Models\MovimentoRecebimento;
use App\Models\Provedor;
use App\Models\Saque;
use App\Models\Usuario;
use App\Services\Classes\RecebimentoService;
use App\Services\Classes\SaqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

class SaqueTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['asaas.url' => 'https://asaas.teste/v3', 'asaas.api_key' => 'k', 'asaas.webhook_token' => 'segredo']);
        $this->criarTabelasDoSupabase();
        $this->criarUsuario('coach@gameduo.com', prestador: true);
        Provedor::find('coach@gameduo.com')->update(['tipo_chave' => 'EMAIL', 'cpf_titular' => '52998224725']);
        $this->repasse(10000, now()->subDay(), 'a');
        $this->repasse(5000, now()->addDay(), 'b');
        $this->actingAs(Usuario::find('coach@gameduo.com'), 'api');
    }

    private function repasse(int $centavos, $disponivelEm, string $chave): void
    {
        MovimentoRecebimento::create([
            'email' => 'coach@gameduo.com', 'tipo' => 'repasse', 'centavos' => $centavos,
            'disponivel_em' => $disponivelEm, 'chave' => $chave,
        ]);
    }

    private array $transferenciaNoAsaas = [];

    private function asaas(array $corpo = ['id' => 'tra_1', 'status' => 'PENDING'], int $status = 200): void
    {
        Http::fake([
            'asaas.teste/v3/transfers' => Http::response($corpo, $status),
            'asaas.teste/v3/transfers/tra_1' => fn () => Http::response($this->transferenciaNoAsaas),
        ]);
    }

    // o que a API do Asaas devolve ao consultar a transferência tra_1 (ponto 26 / F7)
    private function transferenciaNoAsaas(string $status, array $diferencas = []): void
    {
        $this->transferenciaNoAsaas = [
            'id' => 'tra_1', 'status' => $status, 'value' => 60,
            'externalReference' => Saque::value('referencia'), ...$diferencas,
        ];
    }

    private function sacar(float|int $valor): TestResponse
    {
        return $this->postJson('/api/saques', ['valor' => $valor]);
    }

    private function aviso(string $id, string $evento, array $transferencia): TestResponse
    {
        return $this->withHeader('asaas-access-token', 'segredo')
            ->postJson('/api/webhooks/asaas', ['id' => $id, 'event' => $evento, 'transfer' => $transferencia]);
    }

    private function disponivel(): int
    {
        return app(RecebimentoService::class)->disponivel('coach@gameduo.com');
    }

    public function test_saque_reserva_o_valor_e_envia_a_transferencia(): void
    {
        $this->asaas();
        $this->sacar(60.5)->assertCreated()->assertJsonPath('saque.status', 'processando');

        $this->assertSame(3950, $this->disponivel());
        $this->getJson('/api/carteira')->assertJsonPath('recebimentos.em_saque', 60.5);
        Http::assertSent(fn (Request $r) => $r['value'] === 60.5 && $r['pixAddressKey'] === 'pix@teste.com'
            && $r['pixAddressKeyType'] === 'EMAIL' && $r['externalReference'] === Saque::value('referencia'));
        // a chave não fica legível no banco
        $this->assertStringNotContainsString('pix@teste.com', Saque::first()->getRawOriginal('chave_pix'));
    }

    public function test_respeita_minimo_saldo_carencia_e_dados(): void
    {
        $this->asaas();
        $this->sacar(19.99)->assertJsonValidationErrors('valor');
        $this->sacar(100.01)->assertJsonValidationErrors('valor');
        $this->sacar(60)->assertCreated();
        $this->sacar(60)->assertJsonValidationErrors('valor');

        Provedor::find('coach@gameduo.com')->update(['cpf_titular' => null]);
        $this->actingAs(Usuario::find('coach@gameduo.com'), 'api');
        $this->sacar(20)->assertUnprocessable();
        $this->assertDatabaseCount('Saque', 1);
    }

    public function test_quem_nao_e_prestador_nao_saca(): void
    {
        $this->actingAs($this->criarUsuario('ana@gameduo.com'), 'api');
        $this->sacar(50)->assertForbidden();
    }

    public function test_aviso_conclui_e_repetido_nao_muda_nada(): void
    {
        $this->asaas();
        $this->sacar(60);
        $transferencia = ['id' => 'tra_1', 'status' => 'DONE', 'externalReference' => Saque::value('referencia')];
        $this->transferenciaNoAsaas('DONE');

        $this->aviso('evt_1', 'TRANSFER_DONE', $transferencia)->assertOk();
        $this->aviso('evt_1', 'TRANSFER_DONE', $transferencia)->assertOk();
        $this->aviso('evt_2', 'TRANSFER_FAILED', [...$transferencia, 'status' => 'FAILED'])->assertOk();

        $this->assertDatabaseHas('Saque', ['status' => 'pago', 'asaas_id' => 'tra_1']);
        $this->assertSame(4000, $this->disponivel());
    }

    public function test_falha_devolve_o_valor_uma_vez(): void
    {
        $this->asaas();
        $this->sacar(60);
        $transferencia = ['id' => 'tra_1', 'status' => 'FAILED', 'failReason' => 'Chave inexistente'];
        $this->transferenciaNoAsaas('FAILED', ['failReason' => 'Chave inexistente']);

        $this->aviso('evt_1', 'TRANSFER_FAILED', $transferencia);
        $this->aviso('evt_2', 'TRANSFER_FAILED', $transferencia);

        $this->assertSame(10000, $this->disponivel());
        $this->getJson('/api/saques')->assertJsonPath('saques.0.status', 'falhou')->assertJsonPath('saques.0.motivo_falha', 'Chave inexistente');
    }

    // achado 43 / S6: o registro do aviso não guarda a chave Pix nem os dados bancários
    public function test_registro_do_aviso_nao_guarda_chave_pix(): void
    {
        $this->asaas();
        $this->sacar(60);
        $this->transferenciaNoAsaas('DONE');

        $this->aviso('evt_1', 'TRANSFER_DONE', [
            'id' => 'tra_1', 'status' => 'DONE', 'value' => 60, 'externalReference' => Saque::value('referencia'),
            'pixAddressKey' => 'pix@segredo.com', 'bankAccount' => ['cpfCnpj' => '52998224725', 'ownerName' => 'Fulano'],
        ])->assertOk();

        $gravado = json_encode(\App\Models\WebhookRecebido::sole()->payload);
        $this->assertStringNotContainsString('pix@segredo.com', $gravado);
        $this->assertStringNotContainsString('52998224725', $gravado);
        $this->assertStringContainsString('tra_1', $gravado);
    }

    public function test_migration_limpa_avisos_gravados_antes_da_correcao(): void
    {
        \Illuminate\Support\Facades\DB::table('WebhookRecebido')->insert([
            'evento_id' => 'evt_antigo', 'tipo' => 'TRANSFER_DONE', 'created_at' => now(), 'updated_at' => now(),
            'payload' => json_encode(['id' => 'evt_antigo', 'event' => 'TRANSFER_DONE', 'transfer' => ['id' => 'tra_9', 'status' => 'DONE', 'pixAddressKey' => 'pix@segredo.com']]),
        ]);

        (require database_path('migrations/2026_11_28_100001_limpa_dados_sensiveis_dos_avisos.php'))->up();

        $gravado = \Illuminate\Support\Facades\DB::table('WebhookRecebido')->value('payload');
        $this->assertStringNotContainsString('pix@segredo.com', $gravado);
        $this->assertStringContainsString('tra_9', $gravado);
    }

    // ponto 26 / F7: aviso forjado ou divergente não estorna nem conclui o saque
    public function test_aviso_so_vale_o_que_o_asaas_confirma(): void
    {
        $this->asaas();
        $this->sacar(60);
        $falhou = ['id' => 'tra_1', 'status' => 'FAILED', 'externalReference' => Saque::value('referencia')];

        $this->transferenciaNoAsaas('PENDING');
        $this->aviso('evt_1', 'TRANSFER_FAILED', $falhou)->assertOk();
        $this->transferenciaNoAsaas('FAILED', ['value' => 6000]);
        $this->aviso('evt_2', 'TRANSFER_FAILED', $falhou)->assertOk();
        $this->transferenciaNoAsaas('FAILED');
        $this->aviso('evt_3', 'TRANSFER_FAILED', [...$falhou, 'id' => 'tra_de_outro'])->assertOk();

        $this->assertDatabaseHas('Saque', ['asaas_id' => 'tra_1', 'status' => 'processando']);
        $this->assertSame(4000, $this->disponivel());
    }

    // F16: o prestador vê no extrato repasses, saques e estornos — só os dele
    public function test_extrato_de_recebimentos_do_prestador(): void
    {
        $this->asaas(['errors' => []], 400);
        $this->sacar(60);

        $tipos = collect($this->getJson('/api/carteira')->json('recebimentos.extrato'))->pluck('tipo');
        $this->assertEqualsCanonicalizing(['repasse', 'repasse', 'saque', 'estorno_saque'], $tipos->all());

        $this->criarUsuario('outro@gameduo.com', prestador: true);
        $this->actingAs(Usuario::find('outro@gameduo.com'), 'api');
        $this->getJson('/api/carteira')->assertJsonCount(0, 'recebimentos.extrato');
    }

    public function test_recusa_do_asaas_estorna_na_hora(): void
    {
        $this->asaas(['errors' => []], 400);
        $this->sacar(60)->assertCreated()->assertJsonPath('saque.status', 'falhou');
        $this->assertSame(10000, $this->disponivel());
    }

    public function test_resultado_incerto_nao_estorna_nem_reenvia(): void
    {
        $this->asaas([], 500);
        $this->sacar(60)->assertJsonPath('saque.status', 'verificacao');
        $this->assertSame(4000, $this->disponivel());

        app(SaqueService::class)->enviar(Saque::value('id'));
        $this->travel(1)->hours();
        $this->artisan('saques:reenfileirar');
        Http::assertSentCount(1);
    }

    public function test_sem_conexao_fica_em_verificacao_e_admin_resolve(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->sacar(60)->assertJsonPath('saque.status', 'verificacao');

        $this->criarAdmin('admin@gameduo.com');
        $args = ['id' => Saque::value('id'), 'resultado' => 'falhou', '--motivo' => 'Conferido no painel'];
        $this->artisan('saques:resolver', [...$args, '--admin' => 'coach@gameduo.com'])->assertFailed();
        $this->artisan('saques:resolver', [...$args, '--admin' => 'admin@gameduo.com'])->assertSuccessful();
        $this->artisan('saques:resolver', [...$args, '--admin' => 'admin@gameduo.com']);

        $this->assertSame(10000, $this->disponivel());
        $this->assertDatabaseHas('Saque', ['status' => 'falhou', 'resolvido_por' => 'admin@gameduo.com']);
    }

    // F3: estornar um saque ainda em envio poderia pagar duas vezes
    public function test_resolver_nao_estorna_saque_em_envio_nem_contra_o_asaas(): void
    {
        $this->asaas();
        $this->sacar(60)->assertJsonPath('saque.status', 'processando');
        $this->criarAdmin('admin@gameduo.com');
        $args = ['id' => Saque::value('id'), 'resultado' => 'falhou', '--motivo' => 'x', '--admin' => 'admin@gameduo.com'];

        $this->artisan('saques:resolver', $args)->expectsOutputToContain('ainda está em envio')->assertFailed();
        $this->transferenciaNoAsaas('PENDING');
        $this->artisan('saques:resolver', [...$args, '--forcar' => true])->expectsOutputToContain('em andamento no Asaas')->assertFailed();
        $this->transferenciaNoAsaas('DONE');
        $this->artisan('saques:resolver', [...$args, '--forcar' => true])->expectsOutputToContain('não pode ser marcado como falhou')->assertFailed();
        $this->assertSame(4000, $this->disponivel());

        $this->artisan('saques:resolver', [...$args, 'resultado' => 'pago', '--forcar' => true])->assertSuccessful();
        $this->assertDatabaseHas('Saque', ['status' => 'pago', 'resolvido_por' => 'admin@gameduo.com']);
        $this->assertSame(4000, $this->disponivel());
    }

    // R10 (revisão): recusado pelo Asaas e estornado, o mesmo valor pode ser pedido de novo em seguida
    public function test_saque_recusado_nao_bloqueia_o_mesmo_valor(): void
    {
        $recusar = true;
        Http::fake(['asaas.teste/v3/transfers' => function () use (&$recusar) {
            return $recusar ? Http::response(['errors' => []], 400) : Http::response(['id' => 'tra_2', 'status' => 'PENDING']);
        }]);
        $this->sacar(20)->assertCreated();
        $this->assertDatabaseHas('Saque', ['status' => 'falhou']);

        $recusar = false;
        $this->sacar(20)->assertCreated();
        $this->assertDatabaseCount('Saque', 2);
    }

    // F5: clique duplo ou reenvio do mesmo pedido não pode virar dois Pix
    public function test_pedido_repetido_logo_em_seguida_nao_cria_outro_saque(): void
    {
        $n = 0;
        Http::fake(['asaas.teste/v3/transfers' => function () use (&$n) {
            return Http::response(['id' => 'tra_'.++$n, 'status' => 'PENDING']);
        }]);
        $this->sacar(20)->assertCreated();
        $this->sacar(20)->assertStatus(409)->assertJsonPath('message', 'Você acabou de pedir um saque deste valor. Confira em Meus saques antes de pedir outro.');
        $this->assertDatabaseCount('Saque', 1);

        $this->sacar(30)->assertCreated();
        $this->travel(3)->minutes();
        $this->sacar(20)->assertCreated();
        $this->assertDatabaseCount('Saque', 3);
    }

    public function test_pedido_perdido_na_fila_e_reenfileirado(): void
    {
        Queue::fake();
        $this->sacar(60)->assertJsonPath('saque.status', 'solicitado');
        $this->artisan('saques:reenfileirar');
        Queue::assertPushed(EnviarSaque::class, 1);
        $this->travel(6)->minutes();
        $this->artisan('saques:reenfileirar');
        Queue::assertPushed(EnviarSaque::class, 2);
    }

    public function test_aviso_de_transferencia_desconhecida_e_ignorado(): void
    {
        $this->aviso('evt_9', 'TRANSFER_DONE', ['id' => 'x', 'status' => 'DONE', 'externalReference' => 'nao-e-uuid'])->assertOk();
        $this->assertDatabaseCount('Saque', 0);
    }

    public function test_prestador_mantem_dados_de_recebimento(): void
    {
        Mail::fake();
        $this->putJson('/api/prestador/recebimento', ['tipo_chave' => 'PHONE', 'dados' => '+55 (61) 99999-8888', 'cpf_titular' => '529.982.247-25', 'senha_atual' => 'senha123'])->assertOk();
        $this->assertSame('61999998888', Provedor::first()->dados);
        $this->assertStringNotContainsString('61999998888', Provedor::first()->getRawOriginal('dados'));
        $this->assertSame('52998224725', Provedor::first()->cpf_titular);
        $this->assertStringNotContainsString('52998224725', Provedor::first()->getRawOriginal('cpf_titular'));

        $this->putJson('/api/prestador/recebimento', ['tipo_chave' => 'EMAIL', 'dados' => 'nao-email', 'cpf_titular' => '11111111111', 'senha_atual' => 'senha123'])
            ->assertJsonValidationErrors(['dados', 'cpf_titular']);
    }

    // achado 34 / F1 / S5: o token sozinho não troca para onde o dinheiro vai
    public function test_trocar_dados_de_recebimento_exige_a_senha(): void
    {
        Mail::fake();
        $novos = ['tipo_chave' => 'EVP', 'dados' => '123e4567-e89b-12d3-a456-426614174000', 'cpf_titular' => '529.982.247-25'];

        $this->putJson('/api/prestador/recebimento', $novos)
            ->assertJsonValidationErrors(['senha_atual' => 'Informe sua senha para alterar os dados de recebimento.']);
        $this->putJson('/api/prestador/recebimento', [...$novos, 'senha_atual' => 'errada'])
            ->assertJsonValidationErrors(['senha_atual' => 'A senha não confere.']);
        $this->assertSame('EMAIL', Provedor::first()->tipo_chave);
        Mail::assertNothingSent();

        $this->putJson('/api/prestador/recebimento', [...$novos, 'senha_atual' => 'senha123'])->assertOk();
        $this->assertSame('EVP', Provedor::first()->tipo_chave);
        Mail::assertSent(RecebimentoAlteradoMail::class, fn ($mail) => $mail->hasTo('coach@gameduo.com')
            && ! str_contains($mail->render(), '123e4567-e89b-12d3-a456-426614174000'));
    }

    public function test_consulta_de_recebimento_devolve_dados_mascarados(): void
    {
        Provedor::first()->update(['tipo_chave' => 'CPF', 'dados' => '52998224725']);

        $resposta = $this->getJson('/api/prestador/recebimento')
            ->assertOk()
            ->assertJsonPath('cadastrado', true)
            ->assertJsonPath('tipo_chave', 'CPF')
            ->assertJsonPath('dados', '***.982.247-**')
            ->assertJsonPath('cpf_titular', '***.982.247-**');
        $this->assertStringNotContainsString('52998224725', $resposta->getContent());
    }

    // ponto 31: a chave do tipo CPF tem de ser o CPF do titular
    public function test_chave_cpf_deve_ser_do_titular(): void
    {
        $this->putJson('/api/prestador/recebimento', ['tipo_chave' => 'CPF', 'dados' => '111.444.777-35', 'cpf_titular' => '529.982.247-25', 'senha_atual' => 'senha123'])
            ->assertJsonValidationErrors(['dados' => 'A chave CPF deve ser o CPF do titular.']);
    }

    // RF05 crit. 3 e 5 / RF28 crit. 3: sem chave, tipo e CPF completos não há saque
    public function test_saque_com_dados_de_recebimento_incompletos_e_recusado(): void
    {
        foreach (['tipo_chave', 'cpf_titular'] as $falta) {
            Provedor::first()->update(['tipo_chave' => 'EMAIL', 'cpf_titular' => '52998224725', $falta => null]);

            $this->sacar(60)->assertUnprocessable()
                ->assertJsonPath('message', 'Complete seus dados de recebimento (chave Pix, tipo e CPF) antes de sacar.');
        }

        $this->assertDatabaseCount('Saque', 0);
        $this->getJson('/api/carteira')->assertJsonPath('recebimentos.dados_completos', false);
    }

    // saque acima do disponível explica a carência e quando o próximo valor libera
    public function test_saque_acima_do_disponivel_explica_a_carencia(): void
    {
        $mensagem = $this->sacar(120)->assertUnprocessable()->json('errors.valor.0');

        $this->assertStringContainsString('disponível para saque (R$ 100,00)', $mensagem);
        $this->assertStringContainsString('R$ 50,00 ainda está em carência', $mensagem);
        $this->assertStringContainsString('fica disponível em '.now()->addDay()->timezone('America/Sao_Paulo')->format('d/m/Y'), $mensagem);
    }
}
