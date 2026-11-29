<?php

use App\Http\Controllers\Api\AsaasWebhookController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Achado 43 / S6: avisos gravados antes da correção guardam a chave Pix e os dados bancários.
// Reduz cada payload aos campos que o sistema usa. Sem volta: rodar só depois do backup.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('WebhookRecebido')->orderBy('id')->chunkById(200, function ($avisos) {
            foreach ($avisos as $aviso) {
                $original = json_decode((string) $aviso->payload, true) ?? [];
                $resumo = AsaasWebhookController::resumoDoAviso($original);

                if ($resumo !== $original) {
                    DB::table('WebhookRecebido')->where('id', $aviso->id)->update(['payload' => json_encode($resumo)]);
                }
            }
        });
    }

    public function down(): void
    {
        // os dados removidos não voltam
    }
};
