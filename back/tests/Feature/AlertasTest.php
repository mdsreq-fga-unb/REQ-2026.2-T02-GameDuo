<?php

namespace Tests\Feature;

use App\Mail\AlertaAdminMail;
use App\Support\Alertas;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

// R7 (revisão): alerta que não saiu por falha no e-mail é tentado de novo na próxima execução
class AlertasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['gameduo.email_alertas' => 'alertas@gameduo.com']);
    }

    public function test_alerta_que_falhou_no_envio_e_tentado_de_novo(): void
    {
        $real = app('mail.manager');
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP fora do ar'));
        Alertas::admin('saque-parado:42', 'Saque sem resultado', ['linha']);

        Mail::swap($real);
        Mail::fake();
        Alertas::admin('saque-parado:42', 'Saque sem resultado', ['linha']);
        Mail::assertSent(AlertaAdminMail::class, 1);
    }

    public function test_alerta_enviado_nao_se_repete_no_mesmo_dia(): void
    {
        Mail::fake();
        Alertas::admin('saque-parado:7', 'Saque sem resultado', ['linha']);
        Alertas::admin('saque-parado:7', 'Saque sem resultado', ['linha']);
        Mail::assertSent(AlertaAdminMail::class, 1);
    }
}
