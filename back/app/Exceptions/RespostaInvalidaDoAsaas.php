<?php

namespace App\Exceptions;

use RuntimeException;

// RNF15: o Asaas respondeu 2xx, mas sem o que o sistema precisa (ex.: HTML de erro, JSON sem id)
class RespostaInvalidaDoAsaas extends RuntimeException
{
}
