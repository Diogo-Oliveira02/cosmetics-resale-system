<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Pagamento extends Model
{
    public static function recentes(int $limit = 100): array
    {
        return self::fetchAll("SELECT p.*,c.nome cliente,f.nome forma FROM pagamentos p JOIN clientes c ON c.id=p.cliente_id LEFT JOIN formas_pagamento f ON f.id=p.forma_pagamento_id ORDER BY p.data_pagamento DESC,p.id DESC LIMIT {$limit}");
    }

    public static function totalPeriodo(string $inicio, string $fim): float
    {
        return (float)self::fetchValue('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE data_pagamento >= ? AND data_pagamento < ?', [$inicio, $fim]);
    }

    public static function create(int $clienteId, ?int $vendaId, ?int $formaId, string $data, float $valor, string $obs): void
    {
        self::execute('INSERT INTO pagamentos(cliente_id,venda_id,forma_pagamento_id,data_pagamento,valor,observacao) VALUES(?,?,?,?,?,?)',
            [$clienteId, $vendaId, $formaId, $data, $valor, $obs]);
    }
}
