<?php

namespace App\Services\Classes;

use App\Jobs\ConferirTransferencia;
use App\Jobs\EnviarSaque;
use App\Models\MovimentoRecebimento;
use App\Models\Provedor;
use App\Models\Saque;
use App\Models\Usuario;
use App\Support\Alertas;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SaqueService
{
    private const FINAIS = [
        'DONE' => Saque::PAGO,
        'FAILED' => Saque::FALHOU,
        'CANCELLED' => Saque::FALHOU,
    ];

    public function __construct(
        private AsaasService $asaas,
        private RecebimentoService $recebimento,
    ) {
    }

    public function listar(Usuario $usuario): Collection
    {
        return Saque::where('email', $usuario->email)->latest('id')->get();
    }

    // RF28: reserva o valor e só depois fala com o Asaas
    public function solicitar(Usuario $usuario, int $centavos): Saque
    {
        $saque = DB::transaction(function () use ($usuario, $centavos) {
            // dois pedidos simultâneos não podem usar o mesmo saldo (RN41)
            Usuario::lockForUpdate()->findOrFail($usuario->email);
            $provedor = Provedor::findOrFail($usuario->email);

            abort_unless(
                $provedor->recebimentoCompleto(),
                422,
                'Complete seus dados de recebimento (chave Pix, tipo e CPF) antes de sacar.'
            );

            $minimo = (int) round(config('gameduo.saque_minimo') * 100);
            if ($centavos < $minimo) {
                throw ValidationException::withMessages([
                    'valor' => 'O valor mínimo de saque é R$ '.number_format($minimo / 100, 2, ',', '.').'.',
                ]);
            }
            $disponivel = $this->recebimento->disponivel($usuario->email);
            if ($centavos > $disponivel) {
                // F-carência: explica quanto está em carência e quando o próximo valor libera
                $reais = fn (int $c) => 'R$ '.number_format($c / 100, 2, ',', '.');
                $mensagem = "O valor é maior que o disponível para saque ({$reais($disponivel)}).";
                $carencia = $this->recebimento->emCarencia($usuario->email);
                if ($carencia->isNotEmpty()) {
                    $proximo = $carencia->first();
                    $mensagem .= " {$reais((int) $carencia->sum('centavos'))} ainda está em carência; "
                        .$reais($proximo->centavos).' fica disponível em '
                        .$proximo->disponivel_em->timezone(config('gameduo.fuso'))->format('d/m/Y').'.';
                }

                throw ValidationException::withMessages(['valor' => $mensagem]);
            }

            // F5: o mesmo valor pedido de novo em seguida é clique duplo ou reenvio, não outro saque.
            // A trava acima faz a checagem valer também para pedidos simultâneos.
            abort_if(
                Saque::where('email', $usuario->email)
                    ->where('centavos', $centavos)
                    // R10 (revisão): um saque recusado e estornado não impede pedir o mesmo valor de novo
                    ->where('status', '!=', Saque::FALHOU)
                    ->where('created_at', '>', now()->subMinutes(2))
                    ->exists(),
                409,
                'Você acabou de pedir um saque deste valor. Confira em Meus saques antes de pedir outro.'
            );

            $saque = Saque::create([
                'email' => $usuario->email,
                'centavos' => $centavos,
                'chave_pix' => $provedor->dados,
                'tipo_chave' => $provedor->tipo_chave,
                'status' => Saque::SOLICITADO,
                'referencia' => (string) Str::uuid(),
            ]);

            $this->lancar($saque, MovimentoRecebimento::SAQUE, -$centavos, $usuario->email);

            return $saque;
        });

        EnviarSaque::dispatch($saque->id);

        return $saque->refresh();
    }

    // Chamado pelo job. A troca de status é a trava: um saque só é enviado uma vez.
    public function enviar(int $saqueId): void
    {
        $assumiu = Saque::whereKey($saqueId)
            ->where('status', Saque::SOLICITADO)
            ->update(['status' => Saque::PROCESSANDO]);

        if (! $assumiu) {
            return;
        }

        $saque = Saque::findOrFail($saqueId);

        try {
            $resposta = $this->asaas->transferirPix(
                $saque->centavos / 100,
                $saque->chave_pix,
                $saque->tipo_chave,
                $saque->referencia,
            );
        } catch (RequestException $exception) {
            report($exception);

            // 4xx: o Asaas recusou, nada foi transferido. 408 e 5xx: não dá para saber.
            $recusado = $exception->response->clientError() && $exception->response->status() !== 408;
            $recusado
                ? $this->finalizar($saqueId, Saque::FALHOU, 'O provedor de pagamentos recusou a transferência.', 'sistema')
                : $this->marcarVerificacao($saqueId);

            return;
        } catch (ConnectionException $exception) {
            report($exception);
            $this->marcarVerificacao($saqueId);

            return;
        }

        $this->aplicarRetorno($saqueId, $resposta);
    }

    // Aviso TRANSFER_* do Asaas
    public function receberAviso(array $transferencia): void
    {
        $saque = Saque::query()
            ->when(
                filled($transferencia['externalReference'] ?? null),
                // string inválida em coluna uuid derruba a consulta no Postgres
                fn ($q) => Str::isUuid($transferencia['externalReference'])
                    ? $q->where('referencia', $transferencia['externalReference'])
                    : $q->whereRaw('1 = 0'),
                fn ($q) => $q->where('asaas_id', $transferencia['id'] ?? ''),
            )
            ->first();

        if (! $saque) {
            return;
        }

        // um aviso com outro id de transferência não mexe num saque que já tem a sua
        $avisoId = $transferencia['id'] ?? null;
        if (filled($saque->asaas_id) && filled($avisoId) && $avisoId !== $saque->asaas_id) {
            Log::warning('Aviso de transferência com id diferente do saque; ignorado.', ['saque_id' => $saque->id]);

            return;
        }

        $transferenciaId = $saque->asaas_id ?: $avisoId;
        if (filled($transferenciaId)) {
            ConferirTransferencia::dispatch($saque->id, (string) $transferenciaId)->afterCommit(); // R6
        }
    }

    // Ponto 26 / F7: o status que vale é o da transferência consultada no Asaas,
    // e ela tem de ser deste saque (mesma referência e mesmo valor).
    public function conferirTransferencia(int $saqueId, string $transferenciaId): void
    {
        $saque = Saque::findOrFail($saqueId);
        $real = $this->asaas->buscarTransferencia($transferenciaId);

        $confere = ($real['id'] ?? null) === $transferenciaId
            && ($real['externalReference'] ?? null) === $saque->referencia
            && (int) round((float) ($real['value'] ?? -1) * 100) === $saque->centavos;

        if (! $confere) {
            Log::warning('Transferência consultada não corresponde ao saque; nada foi alterado.', ['saque_id' => $saqueId]);

            return;
        }

        $this->aplicarRetorno($saqueId, $real);
    }

    // F3: decisão manual da administração. Só para saque de resultado incerto e nunca contra
    // o que o Asaas informa: estornar um Pix que ainda pode ser pago pagaria duas vezes.
    public function resolverManual(int $saqueId, string $resultado, ?string $motivo, string $admin, bool $forcar = false): bool
    {
        $saque = Saque::findOrFail($saqueId);

        if (! in_array($saque->status, Saque::EM_ANDAMENTO, true)) {
            return false;
        }
        if ($saque->status !== Saque::VERIFICACAO && ! $forcar) {
            throw new RuntimeException("O saque ainda está em envio ({$saque->status}). Espere o retorno do Asaas ou, depois de conferir no painel, use --forcar.");
        }

        if (filled($saque->asaas_id)) {
            try {
                $noAsaas = $this->asaas->buscarTransferencia($saque->asaas_id)['status'] ?? null;
            } catch (Throwable $exception) {
                report($exception);
                if (! $forcar) {
                    throw new RuntimeException('Não foi possível consultar a transferência no Asaas. Tente de novo ou, depois de conferir no painel, use --forcar.');
                }
                $noAsaas = null;
            }

            // R12 (revisão): resposta sem status não é "sem transferência": só com --forcar
            if ($noAsaas === null && ! $forcar) {
                throw new RuntimeException('O Asaas não informou o status da transferência. Confira no painel e, se for o caso, use --forcar.');
            }

            $final = self::FINAIS[$noAsaas ?? ''] ?? null;
            if ($final !== null && $final !== $resultado) {
                throw new RuntimeException("O Asaas informa a transferência como {$noAsaas}: o saque não pode ser marcado como {$resultado}.");
            }
            if ($final === null && $noAsaas !== null) {
                throw new RuntimeException("A transferência ainda está em andamento no Asaas ({$noAsaas}). Espere o resultado.");
            }
        }

        return $this->finalizar($saqueId, $resultado, $motivo, $admin);
    }

    // F4: saque parado em processando/verificação. Com o id da transferência, consulta o Asaas
    // e aplica o resultado; sem ele, ou ainda indefinido depois de horas, avisa a administração.
    public function reconciliarSaques(): array
    {
        $resultado = ['encerrados' => 0, 'alertas' => 0];

        Saque::whereIn('status', [Saque::PROCESSANDO, Saque::VERIFICACAO])
            ->where('created_at', '<', now()->subMinutes(30))
            // R3: por id (não por offset): o callback tira a linha do filtro e o offset pularia linhas
            ->lazyById(200)
            ->each(function (Saque $saque) use (&$resultado) {
                if (filled($saque->asaas_id)) {
                    try {
                        $this->conferirTransferencia($saque->id, $saque->asaas_id);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }

                $saque->refresh();
                if (! in_array($saque->status, Saque::EM_ANDAMENTO, true)) {
                    $resultado['encerrados']++;

                    return;
                }

                if (blank($saque->asaas_id) || $saque->created_at < now()->subHours(6)) {
                    $resultado['alertas']++;
                    Alertas::admin("saque-parado:{$saque->id}", 'Saque sem resultado confirmado', [
                        "Saque #{$saque->id} ({$saque->status}), R$ ".number_format($saque->centavos / 100, 2, ',', '.').', pedido em '.$saque->created_at->timezone(config('gameduo.fuso'))->format('d/m/Y H:i'),
                        filled($saque->asaas_id) ? "Transferência {$saque->asaas_id} ainda sem resultado final no Asaas." : 'Sem id de transferência: confira no painel se o Pix saiu.',
                        "Depois de conferir: php artisan saques:resolver {$saque->id} pago|falhou --motivo=... --admin=<e-mail>",
                    ]);
                }
            });

        return $resultado;
    }

    // Encerra o saque uma única vez; falha devolve o valor ao saldo
    public function finalizar(int $saqueId, string $status, ?string $motivo = null, string $autor = 'asaas'): bool
    {
        return DB::transaction(function () use ($saqueId, $status, $motivo, $autor) {
            $saque = Saque::lockForUpdate()->findOrFail($saqueId);

            if (! in_array($saque->status, Saque::EM_ANDAMENTO, true)) {
                return false;
            }

            $saque->update([
                'status' => $status,
                'motivo_falha' => $status === Saque::FALHOU ? mb_substr($motivo ?? 'Transferência não concluída.', 0, 250) : null,
                'resolvido_por' => $autor,
                'finalizado_em' => now(),
            ]);

            if ($status === Saque::FALHOU) {
                $this->lancar($saque, MovimentoRecebimento::ESTORNO_SAQUE, $saque->centavos, $autor);
            }

            return true;
        });
    }

    private function aplicarRetorno(int $saqueId, array $transferencia): void
    {
        if (filled($transferencia['id'] ?? null)) {
            Saque::whereKey($saqueId)->whereNull('asaas_id')->update(['asaas_id' => $transferencia['id']]);
        }

        $final = self::FINAIS[$transferencia['status'] ?? ''] ?? null;
        if ($final && ! $this->finalizar($saqueId, $final, $transferencia['failReason'] ?? null)) {
            // R4 (revisão): o saque já estava encerrado. Se o Asaas diz o contrário (ex.: estornado como
            // falhou pela administração e o Pix saiu), o dinheiro pode ter saído em dobro: avisa já.
            $saque = Saque::find($saqueId);
            if ($saque && $saque->status !== $final) {
                Log::warning('Resultado do Asaas contradiz saque já encerrado.', ['saque_id' => $saqueId]);
                Alertas::admin("saque-contradiz:{$saqueId}", 'Saque encerrado com resultado diferente do Asaas', [
                    "Saque #{$saqueId} está como {$saque->status} (por {$saque->resolvido_por}), mas o Asaas informa a transferência como {$transferencia['status']}.",
                    $final === Saque::PAGO
                        ? 'O Pix saiu e o valor também foi estornado ao saldo do prestador: confira e corrija antes de um novo saque.'
                        : 'O saque foi dado como pago, mas a transferência não foi concluída: confira se o prestador recebeu.',
                ]);
            }
        }
    }

    private function marcarVerificacao(int $saqueId): void
    {
        Saque::whereKey($saqueId)->where('status', Saque::PROCESSANDO)->update(['status' => Saque::VERIFICACAO]);
    }

    private function lancar(Saque $saque, string $tipo, int $centavos, string $autor): void
    {
        MovimentoRecebimento::create([
            'email' => $saque->email,
            'tipo' => $tipo,
            'centavos' => $centavos,
            'descricao' => $tipo === MovimentoRecebimento::SAQUE ? 'Saque Pix' : 'Saque não concluído',
            'saque_id' => $saque->id,
            'disponivel_em' => now(),
            'autor' => $autor,
            'chave' => "{$tipo}:{$saque->id}",
        ]);
    }
}
