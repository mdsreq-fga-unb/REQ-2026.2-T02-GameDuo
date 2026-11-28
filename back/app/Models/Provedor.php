<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

// Perfil de prestador: o usuário é prestador quando tem uma linha nesta tabela.
class Provedor extends Model
{
  protected $table = "Provedor";
  protected $primaryKey = "email";

  public $incrementing = false;

  protected $keyType = "string";

  public $timestamps = false;

  // dados de recebimento (ex.: chave Pix) não saem na API
  protected $hidden = [
    "dados",
    "tipo_chave",
    "cpf_titular",
  ];

  protected $casts = [
    "jogos" => "array",
    "modalidades" => "array",
    "formatos" => "array",
    "idiomas" => "array",
    "cpf_titular" => "encrypted",
    // ponto 2: a chave Pix também fica cifrada no banco, como o CPF e a chave do saque
    "dados" => "encrypted",
  ];

  protected $fillable = [
    "email",
    "apresentacao",
    "dados",
    "tipo_chave",
    "cpf_titular",
    "jogos",
    "modalidades",
    "formatos",
    "idiomas",
  ];

  protected static function booted(): void
  {
    static::creating(function (Provedor $provedor) {
      $provedor->codigo ??= (string) Str::uuid();
    });
  }

  // RN06: sem chave, tipo e CPF não há saque
  // ***.982.247-** : o suficiente para o dono reconhecer, sem expor o número
  public static function mascararCpf(?string $cpf): ?string
  {
    $digitos = preg_replace('/\D/', '', (string) $cpf);

    return strlen($digitos) === 11
      ? '***.'.substr($digitos, 3, 3).'.'.substr($digitos, 6, 3).'-**'
      : null;
  }

  public static function mascararChave(?string $tipo, ?string $chave): ?string
  {
    if (blank($chave)) {
      return null;
    }

    return match ($tipo) {
      'CPF' => self::mascararCpf($chave) ?? '***',
      'EMAIL' => mb_substr($chave, 0, 1).'***'.(str_contains($chave, '@') ? mb_strstr($chave, '@') : ''),
      'PHONE' => '(**) *****-'.substr($chave, -4),
      default => mb_substr($chave, 0, 4).'…'.mb_substr($chave, -4),
    };
  }

  public function recebimentoCompleto(): bool
  {
    return filled($this->dados) && filled($this->tipo_chave) && filled($this->cpf_titular);
  }

  // RF04: perfil de prestação, sem dados de recebimento
  // RN05 / achado 44: sem o perfil completo o prestador não publica nem abre agenda
  public function perfilCompleto(): bool
  {
    return filled($this->apresentacao)
      && ! empty($this->jogos)
      && ! empty($this->modalidades)
      && ! empty($this->formatos)
      && ! empty($this->idiomas);
  }

  public function perfil(): array
  {
    return [
      "codigo" => $this->codigo,
      "apresentacao" => $this->apresentacao,
      "jogos" => $this->jogos ?? [],
      "modalidades" => $this->modalidades ?? [],
      "formatos" => $this->formatos ?? [],
      "idiomas" => $this->idiomas ?? [],
    ];
  }

  public function usuario(): BelongsTo
  {
    return $this->belongsTo(Usuario::class, "email", "email");
  }

  public function ofertas(): HasMany
  {
    return $this->hasMany(Oferta::class, "email", "email");
  }
}
