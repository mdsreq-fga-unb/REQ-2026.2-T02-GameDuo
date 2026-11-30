<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;


class Usuario extends Authenticatable implements JWTSubject
{
  protected $table = "Usuario";
  protected $primaryKey = "email";

  public $incrementing = false;

  protected $keyType = "string";

  public $timestamps = false;

  protected $hidden = [

  "senha",
  ];

  protected $fillable = [
    "email",
    "nome",
    "senha",
    "nickname",
  ];

  public function provedor(): HasOne
  {
    return $this->hasOne(Provedor::class, "email", "email");
  }

  // usa a relação carregada: o middleware e o resumo() consultam o banco uma vez só
  public function ehPrestador(): bool
  {
    return $this->provedor !== null;
  }

  // o papel vem sempre do banco; ninguém vira admin pelo site      ← NOVO
  public function ehAdmin(): bool
  {
    return $this->role === "admin";
  }

  // e-mail parcialmente escondido para listagens: fulano@gmail.com → fu***@gmail.com
  // Achado 35: identificador opaco para a área de administração. A lista não entrega o
  // e-mail e a URL do detalhe não o mostra; só o servidor (com a APP_KEY) sabe de quem é.
  public function referenciaAdmin(): string
  {
    return rtrim(strtr(base64_encode(Crypt::encryptString($this->email)), "+/", "-_"), "=");
  }

  public static function daReferenciaAdmin(string $referencia): ?self
  {
    try {
      $email = Crypt::decryptString((string) base64_decode(strtr($referencia, "-_", "+/"), true));
    } catch (DecryptException) {
      return null;
    }

    return self::with("provedor")->find($email);
  }

  public function emailMascarado(): string
  {
    [$nome, $dominio] = explode("@", $this->email, 2) + [1 => ""];

    return mb_substr($nome, 0, 2) . "***@" . $dominio;
  }

  // dados do usuário devolvidos pela API (login e /me)
  public function resumo(): array
  {
    return [
      "email" => $this->email,
      "nome" => $this->nome,
      "nickname" => $this->nickname,
      "prestador" => $this->ehPrestador(),
      "role" => $this->role,                                       // ← NOVO
    ];
  }

  public function getAuthPasswordName(): string
  {
    return "senha";
  }

  // identificador gravado no token (o e-mail, que é a chave primária)
  public function getJWTIdentifier(): mixed
  {
    return $this->getKey();
  }

  public function getJWTCustomClaims(): array
  {
    return [];
  }
}
