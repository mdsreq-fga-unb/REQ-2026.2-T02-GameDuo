<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Usuario vem do Supabase ou da migration de 23/10 (ponto 11)
        if (! Schema::hasTable('Usuario') || Schema::hasColumn('Usuario', 'role')) {
            return;
        }

        Schema::table('Usuario', function (Blueprint $table) {
            // 'user' para todo cadastro feito pelo site; 'admin' só via seeder
            $table->string('role', 10)->default('user');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('Usuario', 'role')) {
            Schema::table('Usuario', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
