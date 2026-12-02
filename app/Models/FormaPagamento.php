<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class FormaPagamento extends Model
{
    public static function ativas(): array
    {
        return self::fetchAll('SELECT id,nome FROM formas_pagamento WHERE ativa=1 ORDER BY nome');
    }
}
