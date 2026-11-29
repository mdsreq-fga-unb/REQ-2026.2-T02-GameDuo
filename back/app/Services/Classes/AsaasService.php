<?php

namespace App\Services\Classes;

use App\Exceptions\RespostaInvalidaDoAsaas;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

// Única classe do projeto que faz requisição para o Asaas.
class AsaasService
{
    private const FORMAS = [
        'pix' => 'PIX',
        'cartao' => 'CREDIT_CARD',
    ];

    // devolve o id do cliente no Asaas (cus_...)
    public function criarCliente(string $nome, string $email, string $cpf): string
    {
        return $this->exigirId($this->http()->post('/customers', [
            'name' => $nome,
            'email' => $email,
            'cpfCnpj' => $cpf,
            'notificationDisabled' => true,
        ])->throw()->json())['id'];
    }

    public function criarCobranca(
        string $clienteId,
        string $forma,
        float $valor,
        string $descricao,
        string $referencia
    ): array {
        return $this->exigirId($this->http()->post('/payments', [
            'customer' => $clienteId,
            'billingType' => self::FORMAS[$forma],
            'value' => $valor,
            'dueDate' => now()->addDays(config('asaas.vencimento_dias'))->toDateString(),
            'description' => $descricao,
            'externalReference' => $referencia,
        ])->throw()->json());
    }

    // encodedImage (PNG em base64), payload (copia e cola) e expirationDate
    public function qrCodePix(string $cobrancaId): array
    {
        $qr = $this->http()->get("/payments/{$cobrancaId}/pixQrCode")->throw()->json();
        if (! is_array($qr) || blank($qr['payload'] ?? null)) {
            throw new RespostaInvalidaDoAsaas('O Asaas respondeu sem o QR Code do Pix.');
        }

        return $qr;
    }

    // Transferência Pix (saque). A referência volta no webhook TRANSFER_*.
    public function transferirPix(float $valor, string $chave, string $tipo, string $referencia): array
    {
        return $this->http()->post('/transfers', [
            'value' => $valor,
            'operationType' => 'PIX',
            'pixAddressKey' => $chave,
            'pixAddressKeyType' => $tipo,
            'description' => 'GameDuo - saque',
            'externalReference' => $referencia,
        ])->throw()->json() ?? [];
    }

    // Os avisos do webhook só dizem que algo mudou; o que vale é o que a API do Asaas devolve
    // (ponto 26 / F7). Erro de rede ou HTTP sobe como exceção para o job tentar de novo.
    public function buscarPagamento(string $id): array
    {
        return $this->http()->get('/payments/'.rawurlencode($id))->throw()->json() ?? [];
    }

    public function buscarTransferencia(string $id): array
    {
        return $this->http()->get('/transfers/'.rawurlencode($id))->throw()->json() ?? [];
    }

    private function exigirId(mixed $resposta): array
    {
        if (! is_array($resposta) || blank($resposta['id'] ?? null)) {
            throw new RespostaInvalidaDoAsaas('O Asaas respondeu sem o id esperado.');
        }

        return $resposta;
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('asaas.url'))
            ->withHeaders([
                'access_token' => config('asaas.api_key'),
                'User-Agent' => 'GameDuo',
            ])
            ->acceptJson()
            ->timeout(15);
    }
}
