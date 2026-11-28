<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AgendaRequest extends FormRequest
{
    private const DIAS = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

    // O14 / RF14 crit. 5: outro prestador recebe 403 antes da validação
    public function authorize(): bool
    {
        abort_unless($this->route('oferta')?->email === $this->user()?->email, 403, 'Você só pode alterar as suas próprias ofertas.');

        return true;
    }

    public function rules(): array
    {
        return [
            // lista vazia é válida: deixa a oferta sem horários
            'intervalos' => ['present', 'array', 'max:70'],
            'intervalos.*.dia' => ['required', 'integer', 'between:0,6'],
            'intervalos.*.inicio' => ['required', 'date_format:H:i'],
            'intervalos.*.fim' => ['required', 'date_format:H:i'],
        ];
    }

    // O8: "00:00" no fim quer dizer meia-noite, o fim do dia (24:00)
    public static function minutosDoFim(string $fim): int
    {
        return $fim === '00:00' ? 1440 : self::minutos($fim);
    }

    private static function minutos(string $hora): int
    {
        return (int) substr($hora, 0, 2) * 60 + (int) substr($hora, 3);
    }

    // T3 / achado 38: cada erro aponta o intervalo (intervalos.N) e diz os horários envolvidos
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $duracao = $this->route('oferta')->duracao;
            $faixa = fn (array $i) => "{$i['inicio']}–{$i['fim']}";

            foreach (collect($this->input('intervalos'))->groupBy('dia', true) as $dia => $doDia) {
                $nomeDia = self::DIAS[$dia];
                $anterior = null;

                foreach ($doDia->sortBy(fn ($i) => self::minutos($i['inicio'])) as $indice => $atual) {
                    $inicio = self::minutos($atual['inicio']);
                    $fim = self::minutosDoFim($atual['fim']);

                    if ($fim <= $inicio) {
                        $validator->errors()->add("intervalos.{$indice}.fim", "{$nomeDia} {$faixa($atual)}: o fim deve ser depois do início (para ir até a meia-noite, use 00:00).");

                        continue;
                    }
                    if ($fim - $inicio < $duracao) {
                        $validator->errors()->add("intervalos.{$indice}", "{$nomeDia} {$faixa($atual)}: tem menos que os {$duracao} minutos da oferta.");
                    }
                    if ($anterior && $inicio < self::minutosDoFim($anterior['fim'])) {
                        $validator->errors()->add("intervalos.{$indice}", "{$nomeDia}: {$faixa($atual)} cruza com {$faixa($anterior)}.");
                    }
                    $anterior = $atual;
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'intervalos.*.inicio.*' => 'Informe o início no formato HH:MM.',
            'intervalos.*.fim.*' => 'Informe o fim no formato HH:MM.',
        ];
    }
}
