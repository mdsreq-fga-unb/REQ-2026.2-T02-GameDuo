<?php

namespace App\Services\Classes;

use App\Models\Usuario;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

class LoginService
{
    // S12: e-mail inexistente também passa por uma conferência de hash, para o tempo da
    // resposta não revelar se a conta existe
    private const HASH_FALSO = '$2y$12$6Vchw5yUqfczlBnEzkkyTuAR6WxMMQ1H42m0c75N/3bdKuTV1x5i6';

    public function verificar(string $email, string $senha): Usuario
    {
        $usuario = Usuario::where('email', $email)->first();
        $confere = Hash::check($senha, $usuario?->senha ?? self::HASH_FALSO);

        if (! $usuario || ! $confere) {
            throw new AuthenticationException(
                'E-mail ou senha inválidos.'
            );
        }

        return $usuario;
    }
}