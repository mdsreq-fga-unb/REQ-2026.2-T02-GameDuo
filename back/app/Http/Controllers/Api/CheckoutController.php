<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RespostaInvalidaDoAsaas;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Cobranca;
use App\Services\Classes\CheckoutService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $service)
    {
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $dados = $request->validated();

        try {
            $resultado = $this->service->criar(
                $request->user(),
                $dados['pacote'],
                $dados['forma'],
                $dados['cpf'] ?? null,
            );
        } catch (RequestException|ConnectionException|RespostaInvalidaDoAsaas $exception) {
            // RequestException: o Asaas respondeu com erro. ConnectionException: nem chegou (rede, SSL, timeout)
            report($exception);

            // F17: a mensagem é nossa; o texto do gateway fica só no log
            if ($exception instanceof RequestException
                && in_array('invalid_cpfCnpj', (array) $exception->response->json('errors.*.code'), true)) {
                return response()->json([
                    'message' => 'Confira os campos destacados.',
                    'errors' => ['cpf' => ['O CPF não foi aceito pelo meio de pagamento. Confira os números.']],
                ], 422);
            }

            return response()->json([
                'message' => 'Não foi possível gerar o pagamento agora. Tente novamente.',
            ], 502);
        }

        return response()->json([
            'message' => 'Cobrança gerada! Aguardando pagamento.',
            ...$resultado,
        ], 201);
    }

    // a tela de espera consulta aqui enquanto o webhook não chega
    public function show(Request $request, Cobranca $cobranca): JsonResponse
    {
        if (! $this->service->pertenceA($cobranca, $request->user())) {
            return response()->json(['message' => 'Cobrança não encontrada.'], 404);
        }

        return response()->json([
            'cobranca' => $cobranca->resumo(),
        ]);
    }

    // Achado 46: busca de novo o QR Code de um Pix pendente (pedido reaberto ou QR que falhou na compra)
    public function pix(Request $request, Cobranca $cobranca): JsonResponse
    {
        if (! $this->service->pertenceA($cobranca, $request->user())) {
            return response()->json(['message' => 'Cobrança não encontrada.'], 404);
        }

        if ($cobranca->forma !== 'pix' || $cobranca->status !== Cobranca::PENDENTE || blank($cobranca->asaas_id)) {
            return response()->json(['message' => 'Este pedido não está aguardando pagamento por Pix.'], 409);
        }

        try {
            $pix = $this->service->pix($cobranca);
        } catch (RequestException|ConnectionException|RespostaInvalidaDoAsaas $exception) {
            report($exception);

            return response()->json(['message' => 'O QR Code ainda não ficou pronto. Tente de novo em alguns segundos.'], 502);
        }

        return response()->json(['cobranca' => $cobranca->fresh()->resumo(), 'pix' => $pix]);
    }
}
