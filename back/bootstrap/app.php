<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API sem página de login web: visitante sem token recebe 401 em vez de redirect
        $middleware->redirectGuestsTo(fn () => null);

        // Achado 28: atrás de proxy (Nginx, Cloudflare), sem isto todos os usuários teriam o IP
        // do proxy e dividiriam o limite de tentativas. TRUSTED_PROXIES: IPs separados por vírgula.
        $proxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));
        if ($proxies !== []) {
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->alias([
            'prestador' => \App\Http\Middleware\GarantirPrestador::class,
            'perfil.completo' => \App\Http\Middleware\GarantirPerfilCompleto::class,
            'asaas.webhook' => \App\Http\Middleware\VerificaTokenAsaas::class,
            'admin' => \App\Http\Middleware\GarantirAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
