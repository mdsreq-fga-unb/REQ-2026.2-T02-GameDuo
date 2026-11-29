<?php

namespace App\Jobs;

use App\Services\Classes\SaqueService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Consulta a transferência no Asaas antes de aplicar um aviso TRANSFER_* (ponto 26 / F7).
// Só lê: repetir é seguro, então tenta de novo se o Asaas não responder.
class ConferirTransferencia implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 60, 300];

    public function __construct(public int $saqueId, public string $transferenciaId)
    {
    }

    public function handle(SaqueService $service): void
    {
        $service->conferirTransferencia($this->saqueId, $this->transferenciaId);
    }
}
