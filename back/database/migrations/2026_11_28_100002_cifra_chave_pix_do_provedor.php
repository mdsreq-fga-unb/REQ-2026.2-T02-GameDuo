<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

// Ponto 2: Provedor.dados (chave Pix) passa a ser gravado cifrado. Cifra as linhas antigas
// com a APP_KEY atual: rodar com a MESMA APP_KEY que o servidor vai usar (ver B03).
// Pode rodar de novo: linha que já está cifrada é pulada.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('Provedor')->orderBy('email')->select(['email', 'dados'])->chunk(200, function ($linhas) {
            foreach ($linhas as $linha) {
                if ($linha->dados === null || $linha->dados === '' || $this->jaCifrado($linha->dados)) {
                    continue;
                }
                DB::table('Provedor')->where('email', $linha->email)->update(['dados' => Crypt::encryptString($linha->dados)]);
            }
        });
    }

    public function down(): void
    {
        DB::table('Provedor')->orderBy('email')->select(['email', 'dados'])->chunk(200, function ($linhas) {
            foreach ($linhas as $linha) {
                if ($linha->dados !== null && $this->jaCifrado($linha->dados)) {
                    DB::table('Provedor')->where('email', $linha->email)->update(['dados' => Crypt::decryptString($linha->dados)]);
                }
            }
        });
    }

    private function jaCifrado(string $valor): bool
    {
        try {
            Crypt::decryptString($valor);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
