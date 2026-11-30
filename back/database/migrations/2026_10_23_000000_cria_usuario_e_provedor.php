<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ponto 11: Usuario e Provedor nasceram à mão no Supabase e não tinham migration, então
// um banco vazio quebrava em create_oferta_table (FK para Provedor). Esta migration cria as
// duas com as colunas originais só quando não existem: no Supabase ela não faz nada.
// As colunas acrescentadas depois (role, perfil) seguem nas migrations de 03/11 e 23/11.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('Usuario')) {
            Schema::create('Usuario', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('nome');
                $table->string('nickname')->nullable();
                $table->string('senha');
            });
        }

        if (! Schema::hasTable('Provedor')) {
            Schema::create('Provedor', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->text('apresentacao')->nullable();
                $table->text('dados');
            });
        }
    }

    public function down(): void
    {
        // não apaga: no Supabase as tabelas existiam antes desta migration e guardam as contas
    }
};
