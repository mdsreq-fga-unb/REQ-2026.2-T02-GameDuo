<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfertaRequest extends FormRequest
{
    // RN08: nesta entrega as ofertas são de coaching e duo
    public const COMUNICACOES = ['Discord', 'WhatsApp', 'Telegram', 'Chat do jogo', 'Outro'];

    public const MODALIDADES = ['Coaching', 'Duo'];

    // O14: na edição, quem não é dono recebe 403 antes da validação (antes vinha 422)
    public function authorize(): bool
    {
        $oferta = $this->route('oferta');
        abort_if($oferta && $oferta->email !== $this->user()?->email, 403, 'Você só pode alterar as suas próprias ofertas.');

        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'min:5', 'max:120'],
            // RN09: descrição e condições fazem parte da oferta publicada (achado 37)
            'descricao' => ['required', 'string', 'max:1000'],
            'jogo' => ['required', 'string', ...$this->regrasDoJogo()],
            'modalidade' => ['required', 'string', Rule::in(self::MODALIDADES)],
            'nivel' => ['nullable', 'string', 'max:50'],
            'duracao' => ['required', 'integer', 'min:15', 'max:480'],
            'preco' => ['required', 'integer', 'min:1', 'max:100000'],
            // RN09 e RN21
            'comunicacao' => ['required', 'string', Rule::in(self::COMUNICACOES)],
            'contato' => ['required', 'string', 'max:100'],
            'condicoes' => ['required', 'string', 'max:1000'],
        ];
    }

    // RF50: o jogo precisa estar ativo no catálogo. Ao editar, a oferta pode
    // manter o jogo que já tinha, mesmo que o admin o tenha desativado depois.
    private function regrasDoJogo(): array
    {
        $jogoAtual = $this->route('oferta')?->jogo;

        if ($jogoAtual !== null && $this->input('jogo') === $jogoAtual) {
            return [];
        }

        return [Rule::exists('CatalogoJogo', 'nome')->where('ativo', true)];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'Informe o título da oferta.',
            'titulo.min' => 'O título deve ter pelo menos 5 caracteres.',
            'titulo.max' => 'O título deve ter no máximo 120 caracteres.',
            'jogo.required' => 'Escolha o jogo.',
            'jogo.exists' => 'Escolha um jogo da lista.',
            'modalidade.required' => 'Escolha a modalidade.',
            'modalidade.in' => 'A modalidade deve ser Coaching ou Duo.',
            'duracao.required' => 'Informe a duração.',
            'duracao.integer' => 'A duração deve ser um número de minutos.',
            'duracao.min' => 'A duração mínima é de 15 minutos.',
            'duracao.max' => 'A duração máxima é de 480 minutos.',
            'preco.required' => 'Informe o preço.',
            'preco.integer' => 'O preço deve ser um número inteiro de créditos.',
            'preco.min' => 'O preço deve ser de pelo menos 1 crédito.',
            'comunicacao.required' => 'Escolha a forma de comunicação.',
            'comunicacao.in' => 'Escolha uma forma de comunicação da lista.',
            'contato.required' => 'Informe o contato que será enviado a quem contratar.',
            'contato.max' => 'O contato deve ter no máximo 100 caracteres.',
            'descricao.required' => 'Descreva o que o jogador vai aprender ou fazer.',
            'descricao.max' => 'A descrição deve ter no máximo 1000 caracteres.',
            'condicoes.required' => 'Informe as condições da sessão (ex.: ter microfone).',
            'condicoes.max' => 'As condições devem ter no máximo 1000 caracteres.',
            'preco.max' => 'O preço deve ser de no máximo 100000 créditos.',
        ];
    }
}
