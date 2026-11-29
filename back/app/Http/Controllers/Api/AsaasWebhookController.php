<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\CreditarMoedas;
use App\Models\Cobranca;
use App\Models\WebhookRecebido;
use App\Services\Classes\SaqueService;
use App\Support\Alertas;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Grava o aviso, despacha o job e responde 200 na hora. Não credita nada dentro do request:
// se der erro no meio, o Asaas considera falha e reenvia.
class AsaasWebhookController extends Controller
{
    private const PAGAMENTO_APROVADO = ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'];

    private const STATUS_POR_EVENTO = [
        'PAYMENT_OVERDUE' => Cobranca::VENCIDA,
        'PAYMENT_DELETED' => Cobranca::CANCELADA,
    ];

    public function __construct(private SaqueService $saques)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        if (! $request->filled('id')) {
            return response()->json(['message' => 'Aviso sem id.'], 400);
        }

        try {
            // aviso e efeito na mesma transação: se o efeito falhar, o reenvio do Asaas não é descartado
            DB::transaction(fn () => $this->processar($request));
        } catch (UniqueConstraintViolationException $exception) {
            // só é repetição se o aviso já estava gravado; outro conflito é erro de verdade
            if (! WebhookRecebido::where('evento_id', $request->input('id'))->exists()) {
                throw $exception;
            }

            return response()->json(['message' => 'Aviso já processado.']);
        }

        return response()->json(['message' => 'Recebido.']);
    }

    private function processar(Request $request): void
    {
        $evento = (string) $request->input('event');

        WebhookRecebido::create([
            'evento_id' => $request->input('id'),
            'tipo' => $evento,
            // achado 43 / S6: só o que o sistema usa. O aviso TRANSFER_* traz a chave Pix e os
            // dados bancários do prestador, que não podem ficar em texto puro no registro.
            'payload' => self::resumoDoAviso($request->all()),
        ]);

        // RF28: resultado de um saque
        if (str_starts_with($evento, 'TRANSFER_')) {
            $this->saques->receberAviso((array) $request->input('transfer', []));

            return;
        }

        $cobranca = $this->cobrancaDoAviso((array) $request->input('payment', []));

        // F6: pagamento aprovado que não é de nenhuma cobrança nossa precisa de olhos humanos
        if (! $cobranca && in_array($evento, self::PAGAMENTO_APROVADO, true)) {
            $id = (string) $request->input('payment.id');
            Alertas::admin("pagamento-sem-cobranca:{$id}", 'Pagamento recebido sem cobrança no GameDuo', [
                "Pagamento {$id} no Asaas, evento {$evento}.",
                'Confira no painel do Asaas de quem é e se precisa de crédito manual ou estorno.',
            ]);
        }

        if ($cobranca && in_array($evento, self::PAGAMENTO_APROVADO, true)) {
            // R6: só depois do commit do aviso (o asaas_id achado pela referência já está gravado)
            CreditarMoedas::dispatch($cobranca->id)->afterCommit();
        } elseif ($cobranca && isset(self::STATUS_POR_EVENTO[$evento])) {
            Cobranca::whereKey($cobranca->id)
                ->where('status', Cobranca::PENDENTE)
                ->update(['status' => self::STATUS_POR_EVENTO[$evento]]);
        }
    }

    public static function resumoDoAviso(array $aviso): array
    {
        $campos = ['id', 'status', 'value', 'externalReference', 'billingType', 'failReason'];

        return array_filter([
            'id' => $aviso['id'] ?? null,
            'event' => $aviso['event'] ?? null,
            'payment' => isset($aviso['payment']) ? Arr::only((array) $aviso['payment'], $campos) : null,
            'transfer' => isset($aviso['transfer']) ? Arr::only((array) $aviso['transfer'], $campos) : null,
        ], fn ($valor) => $valor !== null);
    }

    // Pelo id do Asaas; se a resposta da criação se perdeu, pela nossa referência (F6).
    // O id gravado aqui é só um ponteiro: o crédito confere tudo na API do Asaas (ponto 26).
    private function cobrancaDoAviso(array $pagamento): ?Cobranca
    {
        $id = (string) ($pagamento['id'] ?? '');
        $cobranca = $id !== '' ? Cobranca::where('asaas_id', $id)->first() : null;
        $referencia = (string) ($pagamento['externalReference'] ?? '');

        if (! $cobranca && $id !== '' && Str::isUuid($referencia)) {
            $cobranca = Cobranca::where('referencia', $referencia)->whereNull('asaas_id')->first();
            $cobranca?->update(['asaas_id' => $id]);
        }

        return $cobranca;
    }
}
