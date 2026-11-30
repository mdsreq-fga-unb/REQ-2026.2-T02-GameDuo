<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Ponto 8: o nickname único era conferido só na aplicação. Índice único em LOWER(nickname)
// fecha a corrida entre dois cadastros simultâneos. Nulos continuam aceitos (contas antigas).
// Se o banco já tiver repetidos, a migration não cria o índice e avisa: resolver os
// repetidos à mão e rodar de novo (ela é a única pendente nesse caso).
return new class extends Migration
{
    public function up(): void
    {
        $repetidos = DB::table('Usuario')
            ->whereNotNull('nickname')
            ->selectRaw('LOWER(nickname) AS apelido')
            ->groupByRaw('LOWER(nickname)')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($repetidos > 0) {
            $aviso = "Índice único de nickname NÃO criado: {$repetidos} nickname(s) repetido(s) no banco.";
            Log::warning($aviso);
            fwrite(STDERR, $aviso.PHP_EOL);

            throw new RuntimeException($aviso.' Resolva os repetidos e rode a migration de novo.');
        }

        DB::statement('CREATE UNIQUE INDEX usuario_nickname_lower_unique ON "Usuario" (LOWER(nickname))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS usuario_nickname_lower_unique');
    }
};
