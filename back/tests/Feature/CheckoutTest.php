<?php

namespace Tests\Feature;

use App\Mail\AlertaAdminMail;
use App\Models\Cobranca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    private bool $qrNoAsaas = true;

    protected function setUp(): void
    {
        parent::setUp();

        config(['asaas.url' => 'https://asaas.teste/v3', 'asaas.api_key' => 'chave-teste']);

        $this->criarTabelasDoSupabase();
        $this->criarUsuario('jogador@gameduo.com');
    }

    private function fingirAsaas(): void
    {
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => Http::response([
                'id' => 'pay_1',
                'customer' => 'cus_1',
                'invoiceUrl' => 'https://sandbox.asaas.com/i/pay_1',
                'dueDate' => '2026-11-02',
            ]),
            'asaas.teste/v3/payments/pay_1/pixQrCode' => Http::response([
                'encodedImage' => 'iVBORw0KGgo=',
                'payload' => '00020126pix-copia-e-cola',
                'expirationDate' => '2026-11-02 23:59:59',
            ]),
        ]);
    }

    public function test_cliente_gera_cobranca_pix(): void
    {
        $this->fingirAsaas();

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'padrao', 'forma' => 'pix', 'cpf' => '529.982.247-25'])
            ->assertCreated()
            ->assertJsonPath('cobranca.status', 'pendente')
            ->assertJsonPath('cobranca.moedas', 100)
            ->assertJsonPath('pix.copia_cola', '00020126pix-copia-e-cola')
            // ponto 27: vale até o fim do dia do vencimento da cobrança (Brasília), não a validade do QR
            ->assertJsonPath('pix.expira_em', '2026-11-02T23:59:59-03:00');

        $this->assertDatabaseHas('Cobranca', [
            'email' => 'jogador@gameduo.com',
            'asaas_id' => 'pay_1',
            'status' => 'pendente',
        ]);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://asaas.teste/v3/customers'
            && $r['cpfCnpj'] === '52998224725'
            && $r->hasHeader('access_token', 'chave-teste'));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://asaas.teste/v3/payments'
            && $r['billingType'] === 'PIX'
            && $r['value'] == 100);
    }

    public function test_cartao_devolve_link_sem_qrcode(): void
    {
        $this->fingirAsaas();

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'cartao', 'cpf' => '52998224725'])
            ->assertCreated()
            ->assertJsonPath('cobranca.link_pagamento', 'https://sandbox.asaas.com/i/pay_1')
            ->assertJsonPath('pix', null);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://asaas.teste/v3/payments'
            && $r['billingType'] === 'CREDIT_CARD');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'pixQrCode'));
    }

    public function test_segunda_compra_reaproveita_o_cliente_do_asaas(): void
    {
        $this->fingirAsaas();
        $token = $this->tokenDe('jogador@gameduo.com');

        $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'cartao', 'cpf' => '52998224725'])
            ->assertCreated();

        Cobranca::query()->update(['asaas_id' => 'pay_antigo']);

        $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'cartao'])
            ->assertCreated();

        $criacoesDeCliente = collect(Http::recorded())
            ->filter(fn ($par) => str_ends_with($par[0]->url(), '/customers'));

        $this->assertCount(1, $criacoesDeCliente);
    }

    public function test_primeira_compra_exige_cpf(): void
    {
        $this->fingirAsaas();

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cpf');

        Http::assertNothingSent();
    }

    public function test_valida_pacote_e_forma(): void
    {
        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'gratis', 'forma' => 'boleto'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pacote', 'forma']);
    }

    // F17: a mensagem é nossa, presa ao campo; o texto do gateway fica só no log
    public function test_cpf_recusado_pelo_asaas_volta_no_campo_sem_gravar_cobranca(): void
    {
        Http::fake([
            'asaas.teste/v3/customers' => Http::response([
                'errors' => [['code' => 'invalid_cpfCnpj', 'description' => 'O CPF informado é inválido.']],
            ], 400),
        ]);

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '11111111111'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf' => 'O CPF não foi aceito pelo meio de pagamento. Confira os números.'])
            ->assertJsonMissingPath('detalhes');

        $this->assertDatabaseCount('Cobranca', 0);
    }

    public function test_outro_erro_do_asaas_nao_repassa_a_mensagem_dele(): void
    {
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => Http::response(['errors' => [['code' => 'x', 'description' => 'Texto interno do gateway']]], 400),
        ]);

        $resposta = $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertStatus(502);

        $this->assertStringNotContainsString('Texto interno', $resposta->getContent());
        $this->assertDatabaseCount('Cobranca', 0);
    }

    // F6: sem resposta do Asaas a cobrança pode existir lá; fica registrada e um pagamento vira alerta
    public function test_cobranca_sem_resposta_fica_registrada_e_aviso_acha_pela_referencia(): void
    {
        Mail::fake();
        config(['asaas.webhook_token' => 'segredo']);
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => fn () => throw new ConnectionException('timeout'),
        ]);

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertStatus(502);
        $cobranca = Cobranca::sole();
        $this->assertSame(Cobranca::CANCELADA, $cobranca->status);
        $this->assertNull($cobranca->asaas_id);

        Http::fake(['asaas.teste/v3/payments/pay_9' => Http::response([
            'id' => 'pay_9', 'status' => 'RECEIVED', 'value' => 50, 'externalReference' => $cobranca->referencia,
        ])]);
        $this->withHeader('asaas-access-token', 'segredo')->postJson('/api/webhooks/asaas', [
            'id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_9', 'externalReference' => $cobranca->referencia],
        ])->assertOk();

        $this->assertSame('pay_9', $cobranca->fresh()->asaas_id);
        $this->assertDatabaseCount('MovimentoMoeda', 0);
        Mail::assertSent(AlertaAdminMail::class);
    }

    // Achado 46: a cobrança já existe no Asaas; a compra não pode virar erro nem ficar sem como pagar
    public function test_falha_no_qrcode_conclui_a_compra_sem_o_qr(): void
    {
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => Http::response(['id' => 'pay_1', 'customer' => 'cus_1']),
            'asaas.teste/v3/payments/pay_1/pixQrCode' => Http::response([], 500),
        ]);

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertCreated()
            ->assertJsonPath('cobranca.status', 'pendente')
            ->assertJsonPath('pix', null);

        $this->assertDatabaseHas('Cobranca', ['asaas_id' => 'pay_1', 'status' => Cobranca::PENDENTE, 'pix_copia_cola' => null]);
    }

    // Achado 46: o pedido reaberto (ou cujo QR falhou) busca o QR de novo e guarda o copia e cola
    public function test_pedido_pendente_busca_o_qr_de_novo(): void
    {
        $this->qrNoAsaas = false;
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => Http::response(['id' => 'pay_1', 'customer' => 'cus_1', 'dueDate' => '2026-11-02']),
            'asaas.teste/v3/payments/pay_1/pixQrCode' => fn () => $this->qrNoAsaas
                ? Http::response(['encodedImage' => 'iVBORw0KGgo=', 'payload' => '00020126pix-de-novo'])
                : Http::response([], 500),
        ]);
        $token = $this->tokenDe('jogador@gameduo.com');
        $id = $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertCreated()->json('cobranca.id');

        // o Asaas ainda falha: 502 com mensagem nossa, sem repassar a do gateway
        $this->withToken($token)->getJson("/api/checkout/{$id}/pix")
            ->assertStatus(502)
            ->assertJsonPath('message', 'O QR Code ainda não ficou pronto. Tente de novo em alguns segundos.');

        $this->qrNoAsaas = true;
        $this->withToken($token)->getJson("/api/checkout/{$id}/pix")
            ->assertOk()
            ->assertJsonPath('pix.qrcode', 'iVBORw0KGgo=')
            ->assertJsonPath('pix.copia_cola', '00020126pix-de-novo')
            ->assertJsonPath('cobranca.pix_copia_cola', '00020126pix-de-novo');

        $this->assertDatabaseHas('Cobranca', ['id' => $id, 'pix_copia_cola' => '00020126pix-de-novo']);
    }

    public function test_qr_de_novo_so_para_o_dono_e_so_para_pix_pendente(): void
    {
        $this->fingirAsaas();
        $this->criarUsuario('outro@gameduo.com');
        $token = $this->tokenDe('jogador@gameduo.com');
        $id = $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->json('cobranca.id');

        Cobranca::whereKey($id)->update(['status' => Cobranca::PAGA]);
        $this->withToken($token)->getJson("/api/checkout/{$id}/pix")->assertStatus(409);

        Cobranca::whereKey($id)->update(['status' => Cobranca::PENDENTE, 'forma' => 'cartao']);
        $this->withToken($token)->getJson("/api/checkout/{$id}/pix")->assertStatus(409);

        Cobranca::whereKey($id)->update(['forma' => 'pix']);
        $this->withToken($this->tokenDe('outro@gameduo.com'))->getJson("/api/checkout/{$id}/pix")->assertNotFound();
    }

    public function test_aviso_de_pagamento_sem_cobranca_alerta_a_administracao(): void
    {
        Mail::fake();
        config(['asaas.webhook_token' => 'segredo']);

        $this->withHeader('asaas-access-token', 'segredo')->postJson('/api/webhooks/asaas', [
            'id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_orfao', 'externalReference' => '7f1c2a1e-0000-4000-8000-00000000abcd'],
        ])->assertOk();

        $this->assertDatabaseCount('MovimentoMoeda', 0);
        Mail::assertSent(AlertaAdminMail::class, fn ($mail) => str_contains($mail->render(), 'pay_orfao'));
    }

    // ponto 21: o cliente guardado não existe na conta Asaas atual (troca de conta)
    public function test_cliente_inexistente_no_asaas_e_recriado_com_o_cpf(): void
    {
        $this->criarCobrancaAntiga();
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_novo']),
            'asaas.teste/v3/payments' => Http::sequence()
                ->push(['errors' => [['code' => 'invalid_customer', 'description' => 'Cliente inválido']]], 400)
                ->push(['id' => 'pay_2', 'customer' => 'cus_novo'])
                ->push(['errors' => [['code' => 'invalid_customer', 'description' => 'Cliente inválido']]], 400),
        ]);
        $token = $this->tokenDe('jogador@gameduo.com');

        $this->withToken($token)->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'cartao', 'cpf' => '52998224725'])
            ->assertCreated();
        $this->assertDatabaseHas('Cobranca', ['asaas_id' => 'pay_2', 'asaas_cliente_id' => 'cus_novo']);

        Cobranca::where('asaas_id', 'pay_2')->delete();
        $this->withToken($token)->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'cartao'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf' => 'Informe o CPF para continuar a compra.']);
        $this->assertDatabaseCount('Cobranca', 1);
    }

    private function criarCobrancaAntiga(): void
    {
        Cobranca::create([
            'email' => 'jogador@gameduo.com', 'pacote' => 'basico', 'moedas' => 50, 'valor' => 50, 'forma' => 'pix',
            'status' => Cobranca::PAGA, 'referencia' => '7f1c2a1e-0000-4000-8000-000000000099',
            'asaas_id' => 'pay_antigo', 'asaas_cliente_id' => 'cus_da_conta_antiga',
        ]);
    }

    public function test_falha_de_conexao_com_o_asaas_responde_502(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 60: SSL certificate problem'));

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertStatus(502)
            ->assertJsonPath('detalhes', null)
            ->assertJsonMissingPath('trace');

        $this->assertDatabaseCount('Cobranca', 0);
    }

    public function test_so_o_dono_consulta_a_cobranca(): void
    {
        $this->fingirAsaas();
        $this->criarUsuario('outro@gameduo.com');

        $id = $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->json('cobranca.id');

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->getJson("/api/checkout/{$id}")
            ->assertOk()
            ->assertJsonPath('cobranca.status', 'pendente');

        $this->withToken($this->tokenDe('outro@gameduo.com'))
            ->getJson("/api/checkout/{$id}")
            ->assertNotFound();
    }

    // R8 (revisão): buscar o QR várias vezes não gasta o limite de compras
    public function test_buscar_o_qr_de_novo_nao_gasta_o_limite_de_compra(): void
    {
        $n = 0;
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => function () use (&$n) {
                return Http::response(['id' => 'pay_'.++$n, 'customer' => 'cus_1']);
            },
            'asaas.teste/v3/payments/*/pixQrCode' => Http::response(['encodedImage' => 'iVBORw0KGgo=', 'payload' => '00020126pix']),
        ]);
        $token = $this->tokenDe('jogador@gameduo.com');
        $id = $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->json('cobranca.id');

        foreach (range(1, 12) as $_) {
            $this->withToken($token)->getJson("/api/checkout/{$id}/pix")->assertOk();
        }
        $this->withToken($token)
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix'])
            ->assertCreated();
    }

    public function test_checkout_exige_login(): void
    {
        $this->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix'])->assertUnauthorized();
        $this->getJson('/api/checkout/1/pix')->assertUnauthorized();
    }

    // RNF15: resposta do Asaas sem o id da cobrança (inválida) vira 502, sem cobrança pendente ou paga
    public function test_resposta_invalida_do_asaas_responde_502(): void
    {
        Http::fake([
            'asaas.teste/v3/customers' => Http::response(['id' => 'cus_1']),
            'asaas.teste/v3/payments' => Http::response('<html>erro</html>', 200),
        ]);

        $this->withToken($this->tokenDe('jogador@gameduo.com'))
            ->postJson('/api/checkout', ['pacote' => 'basico', 'forma' => 'pix', 'cpf' => '52998224725'])
            ->assertStatus(502)
            ->assertJsonMissingPath('trace');

        $this->assertDatabaseMissing('Cobranca', ['status' => Cobranca::PENDENTE]);
        $this->assertDatabaseMissing('Cobranca', ['status' => Cobranca::PAGA]);
    }
}
