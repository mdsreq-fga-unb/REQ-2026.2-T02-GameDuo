<?php

namespace Tests\Feature;

use App\Models\Provedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\CriaTabelasDoSupabase;
use Tests\TestCase;

// Pontos 12 e 20 (B18)
class AdminSeederTest extends TestCase
{
    use RefreshDatabase, CriaTabelasDoSupabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['gameduo.admin' => ['email' => 'Admin@GameDuo.com', 'senha' => 'senha-bem-forte-123', 'nome' => 'Ciro', 'nickname' => 'Admin']]);
    }

    public function test_cadastro_comum_recebe_papel_user(): void
    {
        $this->criarUsuario('jogador@gameduo.com');

        $this->assertSame('user', Usuario::find('jogador@gameduo.com')->role);
    }

    public function test_db_seed_cria_o_admin_uma_vez_e_nao_troca_a_senha_depois(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        $admin = Usuario::find('admin@gameduo.com');
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('senha-bem-forte-123', $admin->senha));

        $admin->update(['senha' => Hash::make('trocada-pelo-ciro')]);
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertSame(1, Usuario::count());
        $this->assertTrue(Hash::check('trocada-pelo-ciro', Usuario::find('admin@gameduo.com')->senha));
    }

    // S1 (revisão de segurança): quem se cadastrou antes com o ADMIN_EMAIL não vira admin sozinho
    public function test_conta_comum_existente_so_vira_admin_com_pedido_explicito(): void
    {
        $this->postJson('/api/usuarios', ['email' => 'admin@gameduo.com', 'nome' => 'Intruso', 'nickname' => 'intruso',
            'senha' => 'Senha-do-intruso-1', 'senha_confirmation' => 'Senha-do-intruso-1'])->assertCreated();

        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])->expectsOutputToContain('ADMIN_PROMOVER=true');
        $this->assertSame('user', Usuario::find('admin@gameduo.com')->role);

        config(['gameduo.admin.promover' => true]);
        $this->artisan('db:seed', ['--class' => 'AdminSeeder'])->assertSuccessful();
        $this->assertSame('admin', Usuario::find('admin@gameduo.com')->role);
    }

    public function test_recusa_conta_de_prestador_e_nickname_em_uso(): void
    {
        $this->criarUsuario('admin@gameduo.com', prestador: true);
        $this->artisan('db:seed', ['--class' => 'AdminSeeder']);
        $this->assertSame('user', Usuario::find('admin@gameduo.com')->role);

        Provedor::query()->delete();
        Usuario::query()->delete();
        $this->criarUsuario('outro@gameduo.com')->update(['nickname' => 'admin']);
        $this->artisan('db:seed', ['--class' => 'AdminSeeder']);
        $this->assertNull(Usuario::find('admin@gameduo.com'));
    }

    public function test_producao_exige_senha_forte(): void
    {
        config(['gameduo.admin.senha' => 'fraca']);
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--class' => 'AdminSeeder', '--force' => true]);

        $this->assertNull(Usuario::find('admin@gameduo.com'));
    }
}
