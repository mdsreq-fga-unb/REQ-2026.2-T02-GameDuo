<?php

namespace App\Services\Classes;

use App\Models\Cobranca;
use App\Models\Contratacao;
use App\Models\MovimentoMoeda;
use App\Models\Usuario;
use App\Support\Alertas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CarteiraService
{
    // status do Asaas em que o dinheiro da cobrança já entrou
    private const PAGAMENTO_RECEBIDO = ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'];

    public function __construct(
        private RecebimentoService $recebimento,
        private AsaasService $asaas,
    ) {
    }

    public function saldo(Usuario $usuario): int
    {
        return (int) MovimentoMoeda::where('email', $usuario->email)->sum('moedas');
    }

    public function extrato(Usuario $usuario): Collection
    {
        return MovimentoMoeda::where('email', $usuario->email)->latest('id')->get();
    }

    // RF23: cada situação separada, com a contratação de origem e a data prevista
    public function resumo(Usuario $usuario): array
    {
        $retidas = Contratacao::whereIn('status', Contratacao::RETIDAS)
            ->where('consumidor_email', $usuario->email)
            ->orderBy('inicio')
            ->get();

        $pendentes = Cobranca::where('email', $usuario->email)
            ->where('status', Cobranca::PENDENTE)
            ->latest('id')
            ->get();

        $resumo = [
            'saldo' => $this->saldo($usuario),
            'retido' => (int) $retidas->sum('preco'),
            'retidos' => $retidas->map(fn (Contratacao $c) => [
                'contratacao_id' => $c->id,
                'titulo' => $c->titulo,
                'moedas' => $c->preco,
                'status' => $c->status,
                // em análise não tem data: depende da administração
                'liberacao_prevista' => $c->status === Contratacao::AGENDADA ? $c->prazoResultado() : null,
            ])->values(),
            'pendente' => (int) $pendentes->sum('moedas'),
            'pendentes' => $pendentes->map(fn (Cobranca $c) => [
                'cobranca_id' => $c->id,
                'moedas' => $c->moedas,
                'criada_em' => $c->created_at,
            ])->values(),
            'recebimentos' => null,
        ];

        if ($usuario->ehPrestador()) {
            $resumo['recebimentos'] = $this->recebimentos($usuario);
        }

        return $resumo;
    }

    // valores em reais; só para prestadores
    private function recebimentos(Usuario $usuario): array
    {
        $carencia = $this->recebimento->emCarencia($usuario->email);

        $aReceber = Contratacao::whereIn('status', Contratacao::RETIDAS)
            ->where('prestador_email', $usuario->email)
            ->orderBy('inicio')
            ->get();
        // F13: conta em centavos inteiros e só divide no fim (sem resíduo de float nas somas)
        $centavos = fn (Contratacao $c) => intdiv($c->preco * 100 * config('gameduo.percentual_prestador'), 100);
        $parte = fn (Contratacao $c) => $centavos($c) / 100;

        return [
            'disponivel' => $this->recebimento->disponivel($usuario->email) / 100,
            'em_saque' => $this->recebimento->emSaque($usuario->email) / 100,
            'em_carencia' => $carencia->sum('centavos') / 100,
            'carencias' => $carencia->map(fn ($m) => [
                'contratacao_id' => $m->contratacao_id,
                'titulo' => $m->descricao,
                'valor' => $m->centavos / 100,
                'disponivel_em' => $m->disponivel_em,
            ])->values(),
            // F16: extrato do que já entrou e saiu (repasses, saques e estornos), mais recente primeiro
            'extrato' => \App\Models\MovimentoRecebimento::where('email', $usuario->email)
                ->latest('id')
                ->limit(50)
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'tipo' => $m->tipo,
                    'descricao' => $m->descricao,
                    'valor' => $m->centavos / 100,
                    'em' => $m->created_at,
                    'disponivel_em' => $m->disponivel_em,
                ])->values(),
            'a_receber' => $aReceber->sum($centavos) / 100,
            'previstos' => $aReceber->map(fn (Contratacao $c) => [
                'contratacao_id' => $c->id,
                'titulo' => $c->titulo,
                'valor' => $parte($c),
                'status' => $c->status,
                'conclusao_prevista' => $c->status === Contratacao::AGENDADA ? $c->prazoResultado() : null,
            ])->values(),
            'saque_minimo' => config('gameduo.saque_minimo'),
            'dados_completos' => $usuario->provedor->recebimentoCompleto(),
        ];
    }

    // Chamado pelo job CreditarMoedas, pela reconciliação e pela decisão manual da administração.
    // O lock e o status impedem crédito em dobro (PAYMENT_CONFIRMED seguido de PAYMENT_RECEIVED).
    // $autorEncerrada: só a administração credita cobrança vencida ou cancelada que foi paga.
    public function creditarCompra(int $cobrancaId, ?array $pagamento = null, ?string $autorEncerrada = null): bool
    {
        $cobranca = Cobranca::find($cobrancaId);

        if (! $cobranca || $cobranca->status === Cobranca::PAGA) {
            return false;
        }

        // Ponto 26: um aviso autenticado não basta para criar moedas. Confere no Asaas
        // se a cobrança foi mesmo paga, com o valor e a referência desta compra.
        $pagamento ??= $this->asaas->buscarPagamento((string) $cobranca->asaas_id);
        if (! $this->pagamentoConfere($cobranca, $pagamento)) {
            Log::warning('Aviso de pagamento não confere com o Asaas; nada foi creditado.', ['cobranca_id' => $cobranca->id]);

            return false;
        }

        // RF22 (crit. 5) / ponto 27: pago depois de vencer ou cancelar não vira moeda sozinho
        if ($cobranca->status !== Cobranca::PENDENTE && $autorEncerrada === null) {
            Alertas::admin("cobranca-encerrada-paga:{$cobranca->id}", 'Pagamento recebido em cobrança encerrada', [
                "Cobrança #{$cobranca->id} ({$cobranca->status}), pacote {$cobranca->pacote}, R$ ".number_format((float) $cobranca->valor, 2, ',', '.'),
                'O Asaas confirma o pagamento, mas as moedas não foram creditadas.',
                "Para creditar: php artisan cobrancas:creditar {$cobranca->id} --admin=<e-mail> ; ou estorne pelo painel do Asaas.",
            ]);

            return false;
        }

        return DB::transaction(function () use ($cobrancaId, $autorEncerrada) {
            $cobranca = Cobranca::lockForUpdate()->find($cobrancaId);

            if (! $cobranca || $cobranca->status === Cobranca::PAGA) {
                return false;
            }
            if ($cobranca->status !== Cobranca::PENDENTE && $autorEncerrada === null) {
                return false;
            }

            $cobranca->update([
                'status' => Cobranca::PAGA,
                'pago_em' => now(),
            ]);

            MovimentoMoeda::create([
                'email' => $cobranca->email,
                'tipo' => MovimentoMoeda::COMPRA,
                'moedas' => $cobranca->moedas,
                'descricao' => "Compra do pacote {$cobranca->pacote}",
                'cobranca_id' => $cobranca->id,
                'autor' => $autorEncerrada ?? 'asaas',
                'chave' => "compra:{$cobranca->id}",
            ]);

            return true;
        });
    }

    // Ponto 25 / F8: aviso perdido, fila parada ou job que desistiu não deixam o cliente sem as
    // moedas. Consulta no Asaas as cobranças pendentes e aplica o mesmo caminho do webhook.
    public function reconciliarCobrancas(): array
    {
        $resultado = ['creditadas' => 0, 'vencidas' => 0, 'canceladas' => 0, 'erros' => 0];

        Cobranca::where('status', Cobranca::PENDENTE)
            ->whereNotNull('asaas_id')
            ->where('created_at', '<', now()->subMinutes(10))
            ->where('created_at', '>', now()->subDays(30))
            // R3: por id (não por offset): o callback tira a linha do filtro e o offset pularia linhas
            ->lazyById(200)
            ->each(function (Cobranca $cobranca) use (&$resultado) {
                try {
                    $pagamento = $this->asaas->buscarPagamento($cobranca->asaas_id);
                } catch (\Throwable $exception) {
                    report($exception);
                    $resultado['erros']++;

                    return;
                }

                $status = $pagamento['status'] ?? null;
                if (in_array($status, self::PAGAMENTO_RECEBIDO, true)) {
                    $resultado['creditadas'] += (int) $this->creditarCompra($cobranca->id, $pagamento);
                } elseif ($status === 'OVERDUE' || ! empty($pagamento['deleted'])) {
                    $novo = $status === 'OVERDUE' ? Cobranca::VENCIDA : Cobranca::CANCELADA;
                    $mudou = Cobranca::whereKey($cobranca->id)->where('status', Cobranca::PENDENTE)->update(['status' => $novo]);
                    $resultado[$novo === Cobranca::VENCIDA ? 'vencidas' : 'canceladas'] += $mudou;
                }
            });

        if ($resultado['erros'] > 0) {
            Alertas::admin('reconciliar-cobrancas-erro', 'Falha ao consultar cobranças no Asaas', [
                "{$resultado['erros']} cobrança(s) pendente(s) não puderam ser consultadas. Veja o log do servidor.",
            ]);
        }

        return $resultado;
    }

    private function pagamentoConfere(Cobranca $cobranca, array $pagamento): bool
    {
        return ($pagamento['id'] ?? null) === $cobranca->asaas_id
            && in_array($pagamento['status'] ?? null, self::PAGAMENTO_RECEBIDO, true)
            && (int) round((float) ($pagamento['value'] ?? -1) * 100) === (int) round((float) $cobranca->valor * 100)
            && (blank($cobranca->referencia) || ($pagamento['externalReference'] ?? null) === $cobranca->referencia);
    }
}
