<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('Provedor')) {
            return;
        }

        // Ponto 10: confere coluna por coluna. Antes só olhava 'codigo' e, se ela já existisse
        // no Supabase, pulava em silêncio as que faltassem.
        $colunas = [
            // identificador público do perfil: o e-mail (chave primária) nunca vai para a URL
            'codigo' => fn (Blueprint $t) => $t->uuid('codigo')->nullable()->unique(),
            'jogos' => fn (Blueprint $t) => $t->json('jogos')->nullable(),
            'modalidades' => fn (Blueprint $t) => $t->json('modalidades')->nullable(),
            'formatos' => fn (Blueprint $t) => $t->json('formatos')->nullable(),
            'idiomas' => fn (Blueprint $t) => $t->json('idiomas')->nullable(),
            'tipo_chave' => fn (Blueprint $t) => $t->string('tipo_chave', 10)->nullable(),
            // text porque o valor é gravado criptografado
            'cpf_titular' => fn (Blueprint $t) => $t->text('cpf_titular')->nullable(),
        ];

        foreach ($colunas as $coluna => $criar) {
            if (! Schema::hasColumn('Provedor', $coluna)) {
                Schema::table('Provedor', $criar);
            }
        }

        foreach (DB::table('Provedor')->whereNull('codigo')->pluck('email') as $email) {
            DB::table('Provedor')->where('email', $email)->update(['codigo' => (string) Str::uuid()]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('Provedor') || ! Schema::hasColumn('Provedor', 'codigo')) {
            return;
        }

        Schema::table('Provedor', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
        });
        Schema::table('Provedor', function (Blueprint $table) {
            $table->dropColumn(['codigo', 'jogos', 'modalidades', 'formatos', 'idiomas', 'tipo_chave', 'cpf_titular']);
        });
    }
};
