<?php

namespace Tests;

use App\Models\Provedor;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// Usuario e Provedor agora vêm das migrations (ponto 11), como em um banco novo.
trait CriaTabelasDoSupabase
{
    // mantido para os testes existentes: as tabelas já existem depois do RefreshDatabase
    protected function criarTabelasDoSupabase(): void
    {
        assert(Schema::hasTable('Usuario') && Schema::hasTable('Provedor'));
    }

    // prestador nasce com o perfil completo (RN05); $perfil = false simula a conta antiga
    protected function criarUsuario(string $email, bool $prestador = false, bool $perfil = true): Usuario
    {
        $usuario = Usuario::create([
            'email' => $email,
            'nome' => 'Jogador',
            'nickname' => strstr($email, '@', true),
            'senha' => Hash::make('senha123'),
        ]);

        if ($prestador) {
            Provedor::create(['email' => $email, 'dados' => 'pix@teste.com', ...($perfil ? [
                'apresentacao' => 'Coach', 'jogos' => [['jogo' => 'Counter-Strike 2', 'nivel' => 'Faceit 10']],
                'modalidades' => ['Coaching'], 'formatos' => ['Individual'], 'idiomas' => ['Português'],
            ] : [])]);
        }

        return $usuario;
    }

    protected function criarAdmin(string $email): Usuario
    {
        $admin = $this->criarUsuario($email);
        $admin->role = 'admin';
        $admin->save();

        return $admin;
    }

    protected function tokenDe(string $email): string
    {
        return $this->postJson('/api/login', [
            'email' => $email,
            'senha' => 'senha123',
        ])->json('token');
    }
}
