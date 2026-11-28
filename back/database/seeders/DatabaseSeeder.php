<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Ponto 12: "php artisan db:seed" num banco novo já deixa a conta de administração pronta.
    // (O "Test User" padrão do Laravel ia para a tabela users, que o sistema não usa.)
    public function run(): void
    {
        $this->call(AdminSeeder::class);
    }
}
