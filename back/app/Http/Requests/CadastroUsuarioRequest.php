<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CadastroUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        //Postgres compara texto com diferença de maiúsculas: evita duas contas para o mesmo email
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);   
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:100', 'unique:Usuario,email'],
            'nome' => ['required', 'string', 'max:100'],
            'nickname' => ['required', 'string', 'max:50', self::nicknamePermitido(), self::nicknameLivre()],
            'senha' => self::regrasDaSenha(),
        ];
    }
    
    public static function regrasDaSenha(): array
    {
        return ['required', 'string', 'max:100', 'confirmed', Password::min(8), 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'];
    }

    // o nickname é a identificação pública: "Ana" e "ana" são o mesmo
    // S13: o nickname é público; não pode se passar pela equipe nem trazer símbolos estranhos.
    // $atual: quem já tem um nickname antigo pode mantê-lo ao corrigir outros dados.
    public static function nicknamePermitido(?string $atual = null): Closure
    {
        return function (string $campo, mixed $valor, Closure $falha) use ($atual) {
            $valor = (string) $valor;
            if ($atual !== null && mb_strtolower($valor) === mb_strtolower($atual)) {
                return;
            }
            if (! preg_match('/^[\p{L}\p{N} ._#-]+$/u', $valor)) {
                $falha('Use só letras, números, espaço, ponto, hífen, sublinhado ou #.');

                return;
            }

            // "adm1n", "supor7e": números que imitam letras contam como letras
            $simplificar = fn (string $texto) => strtr(
                preg_replace('/[^a-z0-9]/', '', mb_strtolower(\Illuminate\Support\Str::ascii($texto))),
                ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't'],
            );

            // R9 (revisão): por palavra, não por trecho ("BadmintonPro", "Massacre" e "Isac" são livres).
            // Palavras: separadores e troca de minúscula para maiúscula ("TheAdmin" → the + admin).
            $palavras = array_filter(array_map($simplificar, preg_split('/[\s._#-]+|(?<=\p{Ll})(?=\p{Lu})/u', $valor)));
            $reservado = str_contains($simplificar($valor), 'gameduo')
                || collect($palavras)->contains(fn (string $palavra) => $palavra === 'sac'
                    || collect(['admin', 'administra', 'suporte', 'moderador', 'staff', 'oficial'])
                        ->contains(fn (string $termo) => str_starts_with($palavra, $termo) || str_ends_with($palavra, $termo)));

            if ($reservado) {
                $falha('Este nickname é reservado. Escolha outro.');
            }
        };
    }

    public static function nicknameLivre(?string $exceto = null): Closure
    {
        return function (string $campo, mixed $valor, Closure $falha) use ($exceto) {
            $emUso = Usuario::whereRaw('LOWER(nickname) = ?', [mb_strtolower((string) $valor)])
                ->when($exceto, fn ($query) => $query->where('email', '!=', $exceto))
                ->exists();

            if ($emUso) {
                $falha('Este nickname já está em uso.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'nome.required' => 'Informe o nome.',
            'nickname.required' => 'Informe o nickname.',
            'senha.required' => 'Informe a senha.',
            'senha.confirmed' => 'A confirmação de senha não confere.',
            'senha.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'senha.regex' => 'A senha precisa ter uma letra maiúscula, um número e um símbolo.',
        ];
    }
}