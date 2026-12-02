<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Anotacao extends Model
{
    public static function recentes(int $limit = 100): array
    {
        return self::fetchAll("SELECT a.*,c.nome cliente,u.nome usuario FROM anotacoes a JOIN clientes c ON c.id=a.cliente_id LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.criado_em DESC LIMIT {$limit}");
    }

    public static function create(int $clienteId, int $usuarioId, string $texto): void
    {
        self::execute('INSERT INTO anotacoes(cliente_id,usuario_id,texto) VALUES(?,?,?)', [$clienteId, $usuarioId, $texto]);
    }
}
