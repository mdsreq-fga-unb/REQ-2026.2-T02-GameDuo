<?php

namespace Tests\Feature;

use App\Mail\AlertaAdminMail;
use App\Models\Cobranca;
use App\Models\MovimentoMoeda;
use App\Models\MovimentoRecebimento;
use App\Models\Saque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

// Ponto 25, F4, F8 e ponto 27 / RF22 crit. 5: o que o webhook não resolveu, a reconciliação resolve
class ReconciliacaoTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    private array $noAsaas = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['asaas.url' => 'https://asaas.teste/v3', 'asaas.api_key' => 'k', 'asaas.webhook_token' => 'segredo', 'gameduo.email_alertas' => 'alertas@gameduo.com']);
        Mail::fake();
        Http::fake([
            'asaas.teste/v3/payments/*' => fn ($request) => Http::response($this->noAsaas[basename($request->url())] ?? [], isset($this->noAsaas[basename($request->url())]) ? 200 : 404),
            'asaas.teste/v3/transfers/*' => fn ($request) => Http::response($this->noAsaas[basename($request->url())] ?? [], isset($this->noAsaas[basename($request->url())]) ? 200 : 404),
        ]);
        $this->criarTabelasDoSupabase();
        $this->criarUsuario('jogador@gameduo.com');
        $this->criarUsuario('coach@gameduo.com', prestador: true);
        $this->criarAdmin('admin@gameduo.com');
    }

    private function cobranca(string $asaasId, string $status = Cobranca::PENDENTE): Cobranca
    {
        $cobranca = Cobranca::create([
            'email' => 'jogador@gameduo.com', 'pacote' => 'basico', 'moedas' => 50, 'valor' => 50,
            'forma' => 'pix', 'status' => $status, 'referencia' => fake()->uuid(),
            'asaas_id' => $asaasId, 'asaas_cliente_id' => 'cus_1',
        ]);
        $cobranca->created_at = now()->subMinutes(20);
        $cobranca->save();

        return $cobranca;
    }

    private function pagamento(Cobranca $cobranca, string $status, array $extra = []): void
    {
        $this->noAsaas[$cobranca->asaas_id] = ['id' => $cobranca->asaas_id, 'status' => $status, 'value' => 50, 'externalReference' => $cobranca->referencia, ...$extra];
    }

    private function saque(string $status, ?string $asaasId, int $horas): Saque
    {
        $saque = Saque::create([
            'email' => 'coach@gameduo.com', 'centavos' => 2000, 'status' => $status, 'referencia' => fake()->uuid(),
            'tipo_chave' => 'EMAIL', 'chave_pix' => 'pix@teste.com', 'asaas_id' => $asaasId,
        ]);
        $saque->created_at = now()->subHours($horas);
        $saque->save();
        MovimentoRecebimento::create(['email' => 'coach@gameduo.com', 'tipo' => MovimentoRecebimento::SAQUE, 'centavos' => -2000,
            'saque_id' => $saque->id, 'disponivel_em' => now(), 'autor' => 'coach@gameduo.com', 'chave' => "saque:{$saque->id}"]);

        return $saque;
    }

    public function test_aviso_perdido_e_creditado_uma_vez_pela_reconciliacao(): void
    {
        $paga = $this->cobranca('pay_1');
        $vencida = $this->cobranca('pay_2');
        $aguardando = $this->cobranca('pay_3');
        $this->pagamento($paga, 'RECEIVED');
        $this->pagamento($vencida, 'OVERDUE');
        $this->pagamento($aguardando, 'PENDING');

        $this->artisan('cobrancas:reconciliar')->expectsOutputToContain('Creditadas: 1 · vencidas: 1')->assertSuccessful();
        $this->artisan('cobrancas:reconciliar')->expectsOutputToContain('Creditadas: 0')->assertSuccessful();

        $this->assertSame(Cobranca::PAGA, $paga->fresh()->status);
        $this->assertSame(Cobranca::VENCIDA, $vencida->fresh()->status);
        $this->assertSame(Cobranca::PENDENTE, $aguardando->fresh()->status);
        $this->assertSame(1, MovimentoMoeda::where('cobranca_id', $paga->id)->count());
    }

    // R3 (revisão): com mais de uma página de pendentes, nenhuma fica para trás (paginação por id, não por offset)
    public function test_reconciliacao_percorre_todas_as_pendentes_mesmo_com_muitas(): void
    {
        $antes = now()->subMinutes(20);
        $linhas = [];
        foreach (range(1, 1100) as $n) {
            $linhas[] = ['email' => 'jogador@gameduo.com', 'pacote' => 'basico', 'moedas' => 50, 'valor' => 50, 'forma' => 'pix',
                'status' => Cobranca::PENDENTE, 'referencia' => "ref-{$n}", 'asaas_id' => "pay_{$n}", 'asaas_cliente_id' => 'cus_1',
                'created_at' => $antes, 'updated_at' => $antes];
            $this->noAsaas["pay_{$n}"] = ['id' => "pay_{$n}", 'status' => 'OVERDUE', 'value' => 50, 'externalReference' => "ref-{$n}"];
        }
        foreach (array_chunk($linhas, 200) as $lote) {
            Cobranca::insert($lote);
        }

        $resultado = app(\App\Services\Classes\CarteiraService::class)->reconciliarCobrancas();

        $this->assertSame(1100, $resultado['vencidas']);
        $this->assertSame(0, Cobranca::where('status', Cobranca::PENDENTE)->count());
    }

    public function test_reconciliacao_nao_credita_valor_divergente(): void
    {
        $cobranca = $this->cobranca('pay_1');
        $this->pagamento($cobranca, 'RECEIVED', ['value' => 1]);

        $this->artisan('cobrancas:reconciliar')->assertSuccessful();

        $this->assertSame(Cobranca::PENDENTE, $cobranca->fresh()->status);
        $this->assertDatabaseCount('MovimentoMoeda', 0);
    }

    public function test_falha_de_consulta_avisa_a_administracao(): void
    {
        $this->cobranca('pay_sumiu');

        $this->artisan('cobrancas:reconciliar')->expectsOutputToContain('erros: 1')->assertSuccessful();

        Mail::assertSent(AlertaAdminMail::class, fn ($mail) => $mail->hasTo('alertas@gameduo.com'));
    }

    // RF22 crit. 5 / ponto 27: pago depois de vencer não credita sozinho; a administração decide
    public function test_cobranca_vencida_paga_alerta_e_so_a_administracao_credita(): void
    {
        $cobranca = $this->cobranca('pay_1', Cobranca::VENCIDA);
        $this->pagamento($cobranca, 'RECEIVED');

        $this->withHeader('asaas-access-token', 'segredo')->postJson('/api/webhooks/asaas', [
            'id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_1'],
        ])->assertOk();

        $this->assertDatabaseCount('MovimentoMoeda', 0);
        Mail::assertSent(AlertaAdminMail::class, fn ($mail) => str_contains($mail->render(), "cobrancas:creditar {$cobranca->id}"));

        $this->artisan('cobrancas:creditar', ['id' => $cobranca->id, '--admin' => 'jogador@gameduo.com'])->assertFailed();
        $this->artisan('cobrancas:creditar', ['id' => $cobranca->id, '--admin' => 'admin@gameduo.com'])->assertSuccessful();
        $this->artisan('cobrancas:creditar', ['id' => $cobranca->id, '--admin' => 'admin@gameduo.com'])->assertFailed();

        $this->assertDatabaseHas('MovimentoMoeda', ['cobranca_id' => $cobranca->id, 'moedas' => 50, 'autor' => 'admin@gameduo.com']);
        $this->assertSame(1, MovimentoMoeda::count());
    }

    public function test_saque_parado_e_encerrado_pelo_status_do_asaas(): void
    {
        $pago = $this->saque(Saque::PROCESSANDO, 'tra_1', 1);
        $falhou = $this->saque(Saque::VERIFICACAO, 'tra_2', 1);
        $this->noAsaas['tra_1'] = ['id' => 'tra_1', 'status' => 'DONE', 'value' => 20, 'externalReference' => $pago->referencia];
        $this->noAsaas['tra_2'] = ['id' => 'tra_2', 'status' => 'FAILED', 'value' => 20, 'externalReference' => $falhou->referencia];

        $this->artisan('saques:reconciliar')->expectsOutputToContain('Encerrados: 2 · alertas: 0')->assertSuccessful();

        $this->assertSame(Saque::PAGO, $pago->fresh()->status);
        $this->assertSame(Saque::FALHOU, $falhou->fresh()->status);
        $this->assertSame(1, MovimentoRecebimento::where('saque_id', $falhou->id)->where('tipo', MovimentoRecebimento::ESTORNO_SAQUE)->count());
        Mail::assertNothingSent();
    }

    // R4 (revisão): estornado pela administração e o Pix saiu mesmo assim → alerta, sem mudar nada sozinho
    public function test_resultado_do_asaas_contra_saque_ja_encerrado_alerta_a_administracao(): void
    {
        $saque = $this->saque(Saque::VERIFICACAO, null, 1);
        $this->artisan('saques:resolver', ['id' => $saque->id, 'resultado' => 'falhou', '--motivo' => 'sem resposta', '--admin' => 'admin@gameduo.com'])->assertSuccessful();
        $this->noAsaas['tra_9'] = ['id' => 'tra_9', 'status' => 'DONE', 'value' => 20, 'externalReference' => $saque->referencia];

        app(\App\Services\Classes\SaqueService::class)->conferirTransferencia($saque->id, 'tra_9');

        $this->assertSame(Saque::FALHOU, $saque->fresh()->status);
        $this->assertSame(1, MovimentoRecebimento::where('saque_id', $saque->id)->where('tipo', MovimentoRecebimento::ESTORNO_SAQUE)->count());
        Mail::assertSent(AlertaAdminMail::class, 1);

        // o mesmo resultado de novo (aviso repetido) não gera outro e-mail no dia
        app(\App\Services\Classes\SaqueService::class)->conferirTransferencia($saque->id, 'tra_9');
        Mail::assertSent(AlertaAdminMail::class, 1);
    }

    public function test_resultado_igual_ao_do_saque_encerrado_nao_alerta(): void
    {
        $saque = $this->saque(Saque::PROCESSANDO, 'tra_1', 1);
        $this->noAsaas['tra_1'] = ['id' => 'tra_1', 'status' => 'DONE', 'value' => 20, 'externalReference' => $saque->referencia];
        $servico = app(\App\Services\Classes\SaqueService::class);

        $servico->conferirTransferencia($saque->id, 'tra_1');
        $servico->conferirTransferencia($saque->id, 'tra_1');

        $this->assertSame(Saque::PAGO, $saque->fresh()->status);
        Mail::assertNothingSent();
    }

    // R12 (revisão): Asaas sem o status da transferência não autoriza encerrar sem --forcar
    public function test_resolver_sem_status_do_asaas_exige_forcar(): void
    {
        $saque = $this->saque(Saque::VERIFICACAO, 'tra_5', 1);
        $this->noAsaas['tra_5'] = [];
        $args = ['id' => $saque->id, 'resultado' => 'falhou', '--motivo' => 'x', '--admin' => 'admin@gameduo.com'];

        $this->artisan('saques:resolver', $args)->expectsOutputToContain('não informou o status')->assertFailed();
        $this->assertSame(Saque::VERIFICACAO, $saque->fresh()->status);

        $this->artisan('saques:resolver', [...$args, '--forcar' => true])->assertSuccessful();
        $this->assertSame(Saque::FALHOU, $saque->fresh()->status);
    }

    public function test_saque_sem_resultado_avisa_a_administracao_uma_vez(): void
    {
        $semId = $this->saque(Saque::VERIFICACAO, null, 1);
        $antigo = $this->saque(Saque::PROCESSANDO, 'tra_1', 7);
        $recente = $this->saque(Saque::PROCESSANDO, 'tra_2', 1);
        $this->noAsaas['tra_1'] = ['id' => 'tra_1', 'status' => 'PENDING', 'value' => 20, 'externalReference' => $antigo->referencia];
        $this->noAsaas['tra_2'] = ['id' => 'tra_2', 'status' => 'PENDING', 'value' => 20, 'externalReference' => $recente->referencia];

        $this->artisan('saques:reconciliar')->expectsOutputToContain('alertas: 2')->assertSuccessful();
        $this->artisan('saques:reconciliar')->assertSuccessful();

        Mail::assertSent(AlertaAdminMail::class, 2);
        foreach ([$semId, $antigo, $recente] as $saque) {
            $this->assertContains($saque->fresh()->status, Saque::EM_ANDAMENTO);
        }
    }
}
