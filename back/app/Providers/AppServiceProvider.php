<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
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
        self::confiarNosProxies();
        $this->limitesDeTentativas();
    }

    // Achado 28 / R2: atrás de proxy, sem isto todos os usuários teriam o IP do proxy e dividiriam
    // o limite de tentativas. No bootstrap o env() era lido antes de o .env carregar e não valia.
    public static function confiarNosProxies(): void
    {
        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) config('app.trusted_proxies')))));
        $proxies === [] ? TrustProxies::flushState() : TrustProxies::at($proxies);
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
        // R8 (revisão): buscar o QR de novo e trocar a chave Pix têm contador próprio
        foreach (['conta' => 10, 'recebimento' => 10, 'checkout' => 10, 'checkout-pix' => 30, 'contratacao' => 20, 'saque' => 10] as $acao => $porMinuto) {
            RateLimiter::for($acao, fn (Request $request) => Limit::perMinute($porMinuto)
                ->by($acao.':'.($request->user()?->getAuthIdentifier() ?? $ip($request))));
        }
    }
}
