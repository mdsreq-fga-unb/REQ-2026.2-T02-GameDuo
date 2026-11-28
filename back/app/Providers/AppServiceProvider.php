<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->limitesDeTentativas();
    }

    // Achado 28: cada rota com o seu contador. Antes, "throttle:N,1" dividia o mesmo contador
    // entre rotas diferentes (login, cadastro e senha por IP; conta, checkout e saque por usuário),
    // e errar a senha de uma conta bloqueava outra conta no mesmo IP.
    private function limitesDeTentativas(): void
    {
        $ip = fn (Request $request) => (string) $request->ip();
        $email = fn (Request $request) => mb_strtolower(trim((string) $request->input('email')));

        // 5 erros por conta neste IP; o teto por IP segura quem testa muitas contas
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$ip($request).'|'.$email($request)),
            Limit::perMinute(30)->by('login-ip:'.$ip($request)),
        ]);
        RateLimiter::for('cadastro', fn (Request $request) => Limit::perMinute(10)->by('cadastro:'.$ip($request)));
        RateLimiter::for('senha', fn (Request $request) => [
            Limit::perMinute(10)->by('senha:'.$ip($request).'|'.$email($request)),
            Limit::perMinute(30)->by('senha-ip:'.$ip($request)),
        ]);

        // com login: por usuário e por ação
        foreach (['conta' => 10, 'checkout' => 10, 'contratacao' => 20, 'saque' => 10] as $acao => $porMinuto) {
            RateLimiter::for($acao, fn (Request $request) => Limit::perMinute($porMinuto)
                ->by($acao.':'.($request->user()?->getAuthIdentifier() ?? $ip($request))));
        }
    }
}
