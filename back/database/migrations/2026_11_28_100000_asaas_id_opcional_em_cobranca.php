<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// F6: a cobrança é gravada antes de existir no Asaas, então o id dele chega depois.
// O índice único continua (o Postgres aceita vários nulos).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Cobranca', function (Blueprint $table) {
            $table->string('asaas_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('Cobranca', function (Blueprint $table) {
            $table->string('asaas_id')->nullable(false)->change();
        });
    }
};
