<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Marca extends Model
{
    public static function all(): array
    {
        return self::fetchAll('SELECT * FROM marcas ORDER BY nome');
    }

    public static function ativas(): array
    {
        return self::fetchAll('SELECT id,nome FROM marcas WHERE ativa=1 ORDER BY nome');
    }

    public static function save(int $id, string $nome, float $percentualLucro): void
    {
        if ($id) {
            self::execute('UPDATE marcas SET nome=?,percentual_lucro=? WHERE id=?', [$nome, $percentualLucro, $id]);
        } else {
            self::execute('INSERT INTO marcas(nome,percentual_lucro) VALUES(?,?)', [$nome, $percentualLucro]);
        }
    }

    public static function delete(int $id): void
    {
        self::execute('DELETE FROM marcas WHERE id=?', [$id]);
    }
}
