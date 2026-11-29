<?php

namespace Database\Seeders;

use App\Models\Provedor;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Cria (ou promove) a conta de administrador com os dados de config/gameduo.php (vindos do .env).
// Pode rodar quantas vezes quiser: nunca cria duas contas e não troca a senha de quem já existe.
// Conta comum já existente só é promovida com ADMIN_PROMOVER=true (S1).
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('gameduo.admin.email')));
        $senha = (string) config('gameduo.admin.senha');
        $nickname = (string) config('gameduo.admin.nickname');

        if ($email === '' || $senha === '') {
            $this->command?->error('Defina ADMIN_EMAIL e ADMIN_PASSWORD no .env antes de rodar este seeder.');

            return;
        }
        // ponto 20: em produção a senha do admin não pode ser a fraca de desenvolvimento
        if (app()->isProduction() && mb_strlen($senha) < 12) {
            $this->command?->error('Em produção, ADMIN_PASSWORD precisa ter pelo menos 12 caracteres.');

            return;
        }
        // a administração não presta serviço: misturar os papéis confunde saldo e decisões
        if (Provedor::whereKey($email)->exists()) {
            $this->command?->error("{$email} tem perfil de prestador e não pode virar administrador.");

            return;
        }

        $admin = Usuario::firstOrNew(['email' => $email]);
        // S1 (revisão de segurança): o cadastro público não confirma e-mail. Quem se cadastrasse antes
        // com o ADMIN_EMAIL viraria admin com a própria senha. Conta comum existente só com ADMIN_PROMOVER=true.
        if ($admin->exists && $admin->role !== 'admin' && ! config('gameduo.admin.promover')) {
            $this->command?->error("{$email} já tem uma conta comum. Confira se é mesmo da equipe e rode de novo com ADMIN_PROMOVER=true.");

            return;
        }
        if (! $admin->exists) {
            $emUso = Usuario::whereRaw('LOWER(nickname) = ?', [mb_strtolower($nickname)])->exists();
            if ($emUso) {
                $this->command?->error("O nickname {$nickname} já está em uso. Defina outro em ADMIN_NICKNAME.");

                return;
            }
            $admin->nome = (string) config('gameduo.admin.nome');
            $admin->nickname = $nickname;
            // só na criação: rodar de novo não desfaz uma senha trocada depois
            $admin->senha = Hash::make($senha);
        }
        $admin->role = 'admin';
        $admin->save();

        $this->command?->info("Conta de administrador pronta: {$email}");
    }
}
