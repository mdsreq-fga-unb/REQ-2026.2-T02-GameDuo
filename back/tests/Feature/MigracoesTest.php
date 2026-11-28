<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Ponto 11 e ponto 10: as migrations montam um banco vazio e não estragam um banco que já
// tem as tabelas criadas à mão (como o Supabase)
class MigracoesTest extends TestCase
{
    use RefreshDatabase;

    private function rodar(string $arquivo): void
    {
        (require database_path("migrations/{$arquivo}"))->up();
    }

    public function test_banco_vazio_ganha_usuario_e_provedor_completos(): void
    {
        foreach (['email', 'nome', 'nickname', 'senha', 'role'] as $coluna) {
            $this->assertTrue(Schema::hasColumn('Usuario', $coluna), "Usuario.{$coluna}");
        }
        foreach (['email', 'apresentacao', 'dados', 'codigo', 'jogos', 'modalidades', 'formatos', 'idiomas', 'tipo_chave', 'cpf_titular'] as $coluna) {
            $this->assertTrue(Schema::hasColumn('Provedor', $coluna), "Provedor.{$coluna}");
        }
    }

    public function test_rodar_de_novo_sobre_tabelas_existentes_nao_muda_nada(): void
    {
        DB::table('Usuario')->insert(['email' => 'a@gameduo.com', 'nome' => 'A', 'senha' => 'x', 'role' => 'user']);
        DB::table('Provedor')->insert(['email' => 'a@gameduo.com', 'dados' => 'pix']);

        $this->rodar('2026_10_23_000000_cria_usuario_e_provedor.php');
        $this->rodar('2026_11_03_120000_add_role_to_usuario_table.php');
        $this->rodar('2026_11_23_100000_add_perfil_to_provedor_table.php');

        $this->assertSame(1, DB::table('Usuario')->count());
        $this->assertNotNull(DB::table('Provedor')->value('codigo'));
    }

    // ponto 10: coluna faltando mesmo com 'codigo' já existente
    public function test_perfil_completa_coluna_que_faltava(): void
    {
        Schema::table('Provedor', fn ($t) => $t->dropColumn('idiomas'));

        $this->rodar('2026_11_23_100000_add_perfil_to_provedor_table.php');

        $this->assertTrue(Schema::hasColumn('Provedor', 'idiomas'));
    }

    // ponto 2: a chave Pix antiga, em texto puro, é cifrada; rodar de novo não cifra duas vezes
    public function test_chave_pix_antiga_e_cifrada_uma_vez(): void
    {
        DB::table('Usuario')->insert(['email' => 'a@gameduo.com', 'nome' => 'A', 'senha' => 'x', 'role' => 'user']);
        DB::table('Provedor')->insert(['email' => 'a@gameduo.com', 'dados' => 'pix@antigo.com']);

        $this->rodar('2026_11_28_100002_cifra_chave_pix_do_provedor.php');
        $this->rodar('2026_11_28_100002_cifra_chave_pix_do_provedor.php');

        $this->assertStringNotContainsString('pix@antigo.com', DB::table('Provedor')->value('dados'));
        $this->assertSame('pix@antigo.com', \App\Models\Provedor::find('a@gameduo.com')->dados);
    }

    // ponto 8: o banco recusa o mesmo nickname com outra caixa, mesmo sem passar pela aplicação
    public function test_banco_recusa_nickname_repetido(): void
    {
        DB::table('Usuario')->insert(['email' => 'a@gameduo.com', 'nome' => 'A', 'nickname' => 'Ana', 'senha' => 'x', 'role' => 'user']);
        DB::table('Usuario')->insert(['email' => 'b@gameduo.com', 'nome' => 'B', 'nickname' => null, 'senha' => 'x', 'role' => 'user']);
        DB::table('Usuario')->insert(['email' => 'c@gameduo.com', 'nome' => 'C', 'nickname' => null, 'senha' => 'x', 'role' => 'user']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        DB::table('Usuario')->insert(['email' => 'd@gameduo.com', 'nome' => 'D', 'nickname' => 'ANA', 'senha' => 'x', 'role' => 'user']);
    }
}
