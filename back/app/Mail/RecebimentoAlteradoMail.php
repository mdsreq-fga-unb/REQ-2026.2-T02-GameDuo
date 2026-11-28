<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Achado 34 / F1: o dono fica sabendo de toda troca da chave Pix de saque
class RecebimentoAlteradoMail extends Mailable
{
    public function __construct(
        public string $nome,
        public ?string $tipoChave,
        public ?string $chaveMascarada,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'GameDuo: seus dados de recebimento foram alterados');
    }

    public function content(): Content
    {
        $nome = e($this->nome);
        $chave = e(trim(($this->tipoChave ?? '').' '.($this->chaveMascarada ?? '')));
        $quando = now()->timezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i');
        $sac = e(config('gameduo.email_sac'));

        return new Content(htmlString: "<p>Olá, {$nome}.</p>"
            ."<p>Os dados de recebimento da sua conta de prestador foram alterados em {$quando}. "
            ."Os próximos saques vão para a chave <strong>{$chave}</strong>.</p>"
            ."<p>Se não foi você, troque sua senha agora e fale com o suporte em {$sac}.</p>");
    }
}
