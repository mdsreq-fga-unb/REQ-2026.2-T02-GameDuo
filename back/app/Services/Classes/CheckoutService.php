<?php

namespace App\Services\Classes;

use App\Models\Cobranca;
use App\Models\Usuario;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutService
{
    public function __construct(private AsaasService $asaas)
    {
    }

    // Grava a cobrança antes de criá-la no Asaas (F6): todo pagamento tem dono no banco, achado
    // pela referência mesmo que a resposta do Asaas se perca. Devolve a cobrança e, no Pix, o QR Code.
    public function criar(Usuario $usuario, string $pacote, string $forma, ?string $cpf): array
    {
        $dadosPacote = config("asaas.pacotes.{$pacote}");
        $clienteId = $this->clienteAsaas($usuario, $cpf);

        $cobranca = Cobranca::create([
            'email' => $usuario->email,
            'pacote' => $pacote,
            'moedas' => $dadosPacote['moedas'],
            'valor' => $dadosPacote['valor'],
            'forma' => $forma,
            'status' => Cobranca::PENDENTE,
            'referencia' => (string) Str::uuid(),
            'asaas_cliente_id' => $clienteId,
        ]);

        try {
            $pagamento = $this->criarNoAsaas($cobranca, $usuario, $cpf, $dadosPacote);
        } catch (Throwable $exception) {
            // recusa clara (4xx ou CPF pendente): nada foi criado no Asaas. Sem resposta, a cobrança
            // pode existir lá: fica cancelada aqui, e um pagamento que chegue vira alerta (RF22 crit. 5)
            $recusada = $exception instanceof ValidationException
                || ($exception instanceof RequestException && $exception->response->clientError() && $exception->response->status() !== 408);
            $recusada ? $cobranca->delete() : $cobranca->update(['status' => Cobranca::CANCELADA]);

            throw $exception;
        }

        $cobranca->update([
            'asaas_id' => $pagamento['id'],
            'asaas_cliente_id' => $pagamento['customer'] ?? $cobranca->asaas_cliente_id,
            'link_pagamento' => $pagamento['invoiceUrl'] ?? null,
        ]);

        // se o QR falhar, a cobrança já tem o id do Asaas e a reconciliação cuida dela
        $pix = $forma === 'pix' ? $this->asaas->qrCodePix($pagamento['id']) : null;
        if ($pix) {
            $cobranca->update(['pix_copia_cola' => $pix['payload'] ?? null]);
        }

        return [
            'cobranca' => $cobranca->resumo(),
            'pix' => $pix ? [
                'qrcode' => $pix['encodedImage'],
                'copia_cola' => $pix['payload'],
                // ponto 27: o QR do Asaas vale um ano, mas a cobrança vence no dueDate
                'expira_em' => Carbon::parse(
                    $pagamento['dueDate'] ?? now()->addDays(config('asaas.vencimento_dias'))->toDateString(),
                    config('gameduo.fuso'),
                )->endOfDay()->toIso8601String(),
            ] : null,
        ];
    }

    // Ponto 21: o cliente reaproveitado pode não existir na conta Asaas atual (troca de conta,
    // sandbox → produção). Nesse caso cria outro com o CPF e repete a cobrança uma vez.
    private function criarNoAsaas(Cobranca $cobranca, Usuario $usuario, ?string $cpf, array $dadosPacote): array
    {
        $criar = fn (string $clienteId) => $this->asaas->criarCobranca(
            $clienteId,
            $cobranca->forma,
            $dadosPacote['valor'],
            "GameDuo - {$dadosPacote['moedas']} moedas",
            $cobranca->referencia,
        );

        try {
            return $criar($cobranca->asaas_cliente_id);
        } catch (RequestException $exception) {
            if (! self::clienteInexistente($exception)) {
                throw $exception;
            }
        }

        if (! $cpf) {
            throw ValidationException::withMessages(['cpf' => 'Informe o CPF para continuar a compra.']);
        }

        $novo = $this->asaas->criarCliente($usuario->nome, $usuario->email, $cpf);
        $cobranca->update(['asaas_cliente_id' => $novo]);

        return $criar($novo);
    }

    private static function clienteInexistente(RequestException $exception): bool
    {
        return in_array($exception->response->status(), [400, 404], true)
            && collect($exception->response->json('errors', []))
                ->contains(fn ($erro) => str_contains(mb_strtolower((string) ($erro['code'] ?? '')), 'customer'));
    }

    public function pertenceA(Cobranca $cobranca, Usuario $usuario): bool
    {
        return $cobranca->email === $usuario->email;
    }

    // reaproveita o cliente das compras anteriores para não criar duplicado no Asaas
    private function clienteAsaas(Usuario $usuario, ?string $cpf): string
    {
        $clienteId = Cobranca::where('email', $usuario->email)->latest('id')->value('asaas_cliente_id');

        if ($clienteId) {
            return $clienteId;
        }

        if (! $cpf) {
            throw ValidationException::withMessages([
                'cpf' => 'Informe o CPF para a primeira compra.',
            ]);
        }

        return $this->asaas->criarCliente($usuario->nome, $usuario->email, $cpf);
    }
}
