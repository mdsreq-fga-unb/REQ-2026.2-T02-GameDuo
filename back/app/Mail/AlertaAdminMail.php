<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Avisa a administração de algo que o sistema não resolve sozinho (dinheiro parado ou divergente)
class AlertaAdminMail extends Mailable
{
    public function __construct(public string $assunto, public array $linhas)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "GameDuo (alerta): {$this->assunto}");
    }

    public function content(): Content
    {
        $itens = collect($this->linhas)->map(fn ($linha) => '<li>'.e($linha).'</li>')->implode('');

        return new Content(htmlString: '<p>'.e($this->assunto).'</p><ul>'.$itens.'</ul>'
            .'<p>Confira no painel do Asaas antes de agir. Os comandos estão no guia de operação.</p>');
    }
}
