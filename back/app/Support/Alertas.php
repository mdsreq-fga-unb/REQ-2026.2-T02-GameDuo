<?php

namespace App\Support;

use App\Mail\AlertaAdminMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class Alertas
{
    // Registra no log e manda um e-mail à administração. A chave evita repetir o mesmo
    // alerta a cada execução do agendador: o mesmo assunto sai no máximo uma vez por dia.
    public static function admin(string $chave, string $assunto, array $linhas): void
    {
        Log::warning($assunto, ['linhas' => $linhas]);

        if (! Cache::add("alerta-admin:{$chave}", true, now()->addDay())) {
            return;
        }

        try {
            Mail::to(config('gameduo.email_alertas'))->send(new AlertaAdminMail($assunto, $linhas));
        } catch (Throwable $exception) {
            // R7 (revisão): se o e-mail não saiu, a próxima execução tenta de novo (não some por 24 h)
            Cache::forget("alerta-admin:{$chave}");
            report($exception);
        }
    }
}
