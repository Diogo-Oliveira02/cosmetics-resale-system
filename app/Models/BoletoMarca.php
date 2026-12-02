<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class BoletoMarca extends Model
{
    /** O status "vencido" é calculado pela data, sem alterar o registro original. */
    public static function todos(): array
    {
        return self::fetchAll("SELECT b.*,m.nome marca, CASE WHEN b.status='pago' THEN 'pago' WHEN b.data_vencimento < CURDATE() THEN 'vencido' ELSE 'pendente' END status_atual FROM boletos_marcas b JOIN marcas m ON m.id=b.marca_id ORDER BY (b.status='pago'), b.data_vencimento ASC, b.id DESC");
    }

    /** Boletos não pagos vencidos ou que vencem em até 7 dias. */
    public static function alertas(): array
    {
        return self::fetchAll("SELECT b.id,b.descricao,b.valor,b.data_vencimento,m.nome marca,DATEDIFF(b.data_vencimento,CURDATE()) dias FROM boletos_marcas b JOIN marcas m ON m.id=b.marca_id WHERE b.status<>'pago' AND b.data_vencimento <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY b.data_vencimento ASC");
    }

    public static function totalEmAberto(): float
    {
        return (float)self::fetchValue("SELECT COALESCE(SUM(valor),0) FROM boletos_marcas WHERE status<>'pago' AND data_vencimento>=CURDATE()");
    }

    public static function totalVencido(): float
    {
        return (float)self::fetchValue("SELECT COALESCE(SUM(valor),0) FROM boletos_marcas WHERE status<>'pago' AND data_vencimento<CURDATE()");
    }

    /** Boletos efetivamente pagos dentro do período (pela data do pagamento). */
    public static function pagosNoPeriodo(string $inicio, string $fim): array
    {
        return self::fetchAll("SELECT b.id,b.descricao,b.valor,b.data_pagamento,b.data_vencimento,m.nome marca FROM boletos_marcas b JOIN marcas m ON m.id=b.marca_id WHERE b.status='pago' AND b.data_pagamento >= ? AND b.data_pagamento < ? ORDER BY b.data_pagamento DESC,b.id DESC", [$inicio, $fim]);
    }

    public static function totalPagoNoPeriodo(string $inicio, string $fim): float
    {
        return (float)self::fetchValue("SELECT COALESCE(SUM(valor),0) FROM boletos_marcas WHERE status='pago' AND data_pagamento >= ? AND data_pagamento < ?", [$inicio, $fim]);
    }

    public static function create(int $marcaId, string $descricao, float $valor, string $vencimento): void
    {
        self::execute('INSERT INTO boletos_marcas (marca_id, descricao, valor, data_vencimento, status) VALUES (?,?,?,?,?)',
            [$marcaId, $descricao, $valor, $vencimento, 'pendente']);
    }

    public static function marcarPago(int $id, string $dataPagamento): void
    {
        self::execute("UPDATE boletos_marcas SET status='pago', data_pagamento=? WHERE id=? AND status<>'pago'", [$dataPagamento, $id]);
    }

    public static function desfazerPagamento(int $id): void
    {
        self::execute("UPDATE boletos_marcas SET status='pendente', data_pagamento=NULL WHERE id=?", [$id]);
    }
}
