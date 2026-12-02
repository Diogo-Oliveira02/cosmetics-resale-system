<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use RuntimeException;
use Throwable;

final class Venda extends Model
{
    // ---------- Listagem e detalhe ----------

    public static function historico(): array
    {
        return self::fetchAll('SELECT v.id,v.data_venda,v.ciclo,c.nome,COALESCE(SUM(i.total),0) total,COALESCE(SUM(i.lucro),0) lucro FROM vendas v JOIN clientes c ON c.id=v.cliente_id LEFT JOIN venda_itens i ON i.venda_id=v.id GROUP BY v.id ORDER BY v.data_venda DESC,v.id DESC');
    }

    public static function find(int $id): array|false
    {
        return self::fetchOne('SELECT v.*,c.nome cliente FROM vendas v JOIN clientes c ON c.id=v.cliente_id WHERE v.id=?', [$id]);
    }

    public static function itens(int $vendaId): array
    {
        return self::fetchAll('SELECT i.*,m.nome marca FROM venda_itens i JOIN marcas m ON m.id=i.marca_id WHERE i.venda_id=? ORDER BY i.id', [$vendaId]);
    }

    public static function resumo(int $vendaId): array
    {
        return self::fetchOne('SELECT COALESCE(SUM(total),0) total,COALESCE(SUM(lucro),0) lucro FROM venda_itens WHERE venda_id=?', [$vendaId]);
    }

    // ---------- Cadastro (transacional) ----------

    /**
     * Grava o cabeçalho e todos os itens em uma única transação.
     * Se qualquer item for inválido, a venda inteira é cancelada.
     *
     * @return array{id:int,itens:int}
     */
    public static function criar(array $cab, array $itens): array
    {
        $clienteId = $cab['cliente_id'];
        $dataVenda = $cab['data_venda'];
        if (!$clienteId || !$dataVenda || count($itens) === 0) {
            throw new RuntimeException('Informe o cliente, a data e pelo menos um produto.');
        }
        if (!Cliente::findAtivo($clienteId)) {
            throw new RuntimeException('Cliente inválido ou inativo.');
        }

        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            self::execute('INSERT INTO vendas(cliente_id,data_venda,ciclo,data_vencimento,observacao) VALUES(?,?,?,?,?)',
                [$clienteId, $dataVenda, $cab['ciclo'], $cab['data_vencimento'], $cab['observacao']]);
            $vendaId = (int)$pdo->lastInsertId();

            $validos = 0;
            foreach ($itens as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $produtoId  = filter_var($item['produto_id'] ?? null, FILTER_VALIDATE_INT);
                $quantidade = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
                $preco      = filter_var($item['valor_unitario'] ?? null, FILTER_VALIDATE_FLOAT);
                $desconto   = filter_var($item['desconto'] ?? 0, FILTER_VALIDATE_FLOAT);
                if (!$produtoId || !$quantidade || $quantidade < 1 || $preco === false || $preco < 0 || $desconto === false || $desconto < 0) {
                    throw new RuntimeException('Confira produto, quantidade, preço e desconto de cada item.');
                }
                $produto = Produto::findParaVenda($produtoId);
                if (!$produto) {
                    throw new RuntimeException('Um dos produtos selecionados não está mais disponível.');
                }
                if ($desconto > $quantidade * (float)$preco) {
                    throw new RuntimeException('O desconto não pode ser maior que o valor do item.');
                }
                // O percentual vem do cadastro da marca no servidor, nunca do navegador.
                self::execute('INSERT INTO venda_itens(venda_id,marca_id,produto_id,descricao,quantidade,valor_unitario,desconto,percentual_lucro) VALUES(?,?,?,?,?,?,?,?)',
                    [$vendaId, (int)$produto['marca_id'], (int)$produto['id'], $produto['nome'], $quantidade, $preco, $desconto, $produto['percentual_lucro']]);
                $validos++;
            }
            if (!$validos) {
                throw new RuntimeException('Adicione pelo menos um produto válido à venda.');
            }
            $pdo->commit();
            return ['id' => $vendaId, 'itens' => $validos];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ---------- Indicadores por período (dashboard) ----------

    public static function resumoPeriodo(string $inicio, string $fim): array
    {
        return self::fetchOne('SELECT COUNT(DISTINCT v.id) quantidade, COALESCE(SUM(i.total),0) faturamento, COALESCE(SUM(i.lucro),0) lucro
            FROM vendas v LEFT JOIN venda_itens i ON i.venda_id=v.id
            WHERE v.data_venda >= ? AND v.data_venda < ?', [$inicio, $fim]);
    }

    public static function lucroPeriodo(string $inicio, string $fim): float
    {
        return (float)self::fetchValue('SELECT COALESCE(SUM(i.lucro),0) FROM vendas v JOIN venda_itens i ON i.venda_id=v.id WHERE v.data_venda >= ? AND v.data_venda < ?', [$inicio, $fim]);
    }

    public static function recentes(string $inicio, string $fim, int $limit = 6): array
    {
        return self::fetchAll("SELECT v.id,v.data_venda,c.nome,COALESCE(SUM(i.total),0) total
            FROM vendas v JOIN clientes c ON c.id=v.cliente_id LEFT JOIN venda_itens i ON i.venda_id=v.id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            GROUP BY v.id,v.data_venda,c.nome ORDER BY v.data_venda DESC,v.id DESC LIMIT {$limit}", [$inicio, $fim]);
    }

    public static function produtosMaisVendidos(string $inicio, string $fim, int $limit = 5): array
    {
        return self::fetchAll("SELECT i.descricao, m.nome marca, SUM(i.quantidade) unidades, SUM(i.total) faturamento, SUM(i.lucro) lucro
            FROM venda_itens i JOIN vendas v ON v.id=i.venda_id JOIN marcas m ON m.id=i.marca_id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            GROUP BY i.descricao,m.nome ORDER BY unidades DESC, lucro DESC LIMIT {$limit}", [$inicio, $fim]);
    }

    /** Quantidade vendida e comissão (lucro) por marca. */
    public static function porMarca(string $inicio, string $fim): array
    {
        return self::fetchAll('SELECT m.id marca_id, m.nome marca, COUNT(DISTINCT i.venda_id) pedidos, SUM(i.quantidade) unidades, SUM(i.total) faturamento, SUM(i.lucro) comissao
            FROM venda_itens i JOIN vendas v ON v.id=i.venda_id JOIN marcas m ON m.id=i.marca_id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            GROUP BY m.id,m.nome ORDER BY comissao DESC, unidades DESC', [$inicio, $fim]);
    }

    /** Todos os itens vendidos no período (aba de detalhes do indicador por marca). */
    public static function itensDoPeriodo(string $inicio, string $fim): array
    {
        return self::fetchAll('SELECT v.id venda_id, v.data_venda, c.nome cliente, m.nome marca, i.descricao produto,
                i.quantidade, i.valor_unitario, i.desconto, i.total, i.percentual_lucro, i.lucro comissao
            FROM venda_itens i JOIN vendas v ON v.id=i.venda_id JOIN clientes c ON c.id=v.cliente_id JOIN marcas m ON m.id=i.marca_id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            ORDER BY m.nome, v.data_venda DESC, v.id DESC, i.id', [$inicio, $fim]);
    }

    public static function melhoresClientes(string $inicio, string $fim, int $limit = 5): array
    {
        return self::fetchAll("SELECT c.id,c.nome,COUNT(DISTINCT v.id) pedidos, COALESCE(SUM(i.total),0) total
            FROM clientes c JOIN vendas v ON v.cliente_id=c.id JOIN venda_itens i ON i.venda_id=v.id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            GROUP BY c.id,c.nome ORDER BY total DESC LIMIT {$limit}", [$inicio, $fim]);
    }

    /**
     * Vendas com vencimento até a data informada e valor ainda em aberto.
     * Considera somente pagamentos vinculados à venda.
     */
    public static function recebiveis(string $ateData, int $limit = 8): array
    {
        return self::fetchAll("SELECT v.id,v.data_vencimento,c.nome cliente,
            GREATEST(COALESCE(SUM(i.total),0)-COALESCE(pg.pago,0),0) aberto
            FROM vendas v JOIN clientes c ON c.id=v.cliente_id
            LEFT JOIN venda_itens i ON i.venda_id=v.id
            LEFT JOIN (SELECT venda_id,SUM(valor) pago FROM pagamentos WHERE venda_id IS NOT NULL GROUP BY venda_id) pg ON pg.venda_id=v.id
            WHERE v.data_vencimento IS NOT NULL AND v.data_vencimento <= ?
            GROUP BY v.id,v.data_vencimento,c.nome,pg.pago
            HAVING aberto > 0 ORDER BY v.data_vencimento ASC LIMIT {$limit}", [$ateData]);
    }

    /** @return array<string,float> faturamento por 'Y-m' */
    public static function faturamentoMensal(string $inicio, string $fim): array
    {
        $rows = self::fetchAll("SELECT DATE_FORMAT(v.data_venda,'%Y-%m') mes,COALESCE(SUM(i.total),0) total
            FROM vendas v LEFT JOIN venda_itens i ON i.venda_id=v.id
            WHERE v.data_venda >= ? AND v.data_venda < ?
            GROUP BY DATE_FORMAT(v.data_venda,'%Y-%m') ORDER BY mes", [$inicio, $fim]);
        $map = [];
        foreach ($rows as $r) {
            $map[$r['mes']] = (float)$r['total'];
        }
        return $map;
    }
}
