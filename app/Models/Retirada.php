<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Retirada extends Model
{
    public static function doPeriodo(string $inicio, string $fim): array
    {
        return self::fetchAll('SELECT r.*,u.nome usuario FROM retiradas r LEFT JOIN usuarios u ON u.id=r.usuario_id
            WHERE r.data_retirada >= ? AND r.data_retirada < ? ORDER BY r.data_retirada DESC,r.id DESC', [$inicio, $fim]);
    }

    public static function totalPeriodo(string $inicio, string $fim): float
    {
        return (float)self::fetchValue('SELECT COALESCE(SUM(valor),0) FROM retiradas WHERE data_retirada >= ? AND data_retirada < ?', [$inicio, $fim]);
    }

    public static function create(int $usuarioId, string $data, float $valor, ?string $obs): void
    {
        self::execute('INSERT INTO retiradas(usuario_id,data_retirada,valor,observacao) VALUES(?,?,?,?)', [$usuarioId, $data, $valor, $obs]);
    }
}
