<?php

namespace App\Services\Classes;

use App\Models\Cobranca;
use App\Models\Usuario;
use App\Exceptions\RespostaInvalidaDoAsaas;
use Illuminate\Http\Client\ConnectionException;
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

        // Achado 46: a cobrança já existe no Asaas. Se o QR falhar agora, a compra segue sem ele e a
        // tela do pedido busca de novo (pix() abaixo), em vez de deixar uma cobrança pendente sem como pagar.
        $pix = $forma === 'pix' ? $this->tentarPix($cobranca, $pagamento['dueDate'] ?? null) : null;

        return [
            'cobranca' => $cobranca->resumo(),
            'pix' => $pix,
        ];
    }

    // QR Code de uma cobrança Pix pendente (tela do pedido reaberta ou QR que falhou na compra).
    // Erro do Asaas sobe para o controller responder 502.
    public function pix(Cobranca $cobranca): array
    {
        return $this->montarPix($cobranca, $this->asaas->qrCodePix($cobranca->asaas_id), null);
    }

    private function tentarPix(Cobranca $cobranca, ?string $vencimento): ?array
    {
        try {
            return $this->montarPix($cobranca, $this->asaas->qrCodePix($cobranca->asaas_id), $vencimento);
        } catch (RequestException|ConnectionException|RespostaInvalidaDoAsaas $exception) {
            report($exception);

            return null;
        }
    }

    private function montarPix(Cobranca $cobranca, array $qr, ?string $vencimento): array
    {
        $cobranca->update(['pix_copia_cola' => $qr['payload']]);

        return [
            'qrcode' => $qr['encodedImage'] ?? null,
            'copia_cola' => $qr['payload'],
            // ponto 27: o QR do Asaas vale um ano, mas a cobrança vence no dueDate (o mesmo enviado na criação)
            'expira_em' => Carbon::parse(
                $vencimento ?? $cobranca->created_at->copy()->addDays(config('asaas.vencimento_dias'))->toDateString(),
                config('gameduo.fuso'),
            )->endOfDay()->toIso8601String(),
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
