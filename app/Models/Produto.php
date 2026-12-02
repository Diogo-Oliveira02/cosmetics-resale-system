<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Produto extends Model
{
    public static function ativos(): array
    {
        return self::fetchAll('SELECT p.*,m.nome marca FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.ativo=1 ORDER BY p.nome');
    }

    public static function find(int $id): array|false
    {
        return self::fetchOne('SELECT * FROM produtos WHERE id=? AND ativo=1', [$id]);
    }

    /** Produtos disponíveis para venda, com a margem da marca (usado no formulário de venda). */
    public static function paraVenda(): array
    {
        return self::fetchAll('SELECT p.id,p.nome,p.preco_padrao,m.id marca_id,m.nome marca,m.percentual_lucro FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.ativo=1 AND m.ativa=1 ORDER BY p.nome');
    }

    public static function findParaVenda(int $id): array|false
    {
        return self::fetchOne('SELECT p.id,p.nome,p.preco_padrao,m.id marca_id,m.percentual_lucro FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.id=? AND p.ativo=1 AND m.ativa=1', [$id]);
    }

    public static function save(int $id, int $marcaId, string $nome, string $codigo, float $preco): void
    {
        if ($id) {
            self::execute('UPDATE produtos SET marca_id=?,nome=?,codigo=?,preco_padrao=? WHERE id=?', [$marcaId, $nome, $codigo, $preco, $id]);
        } else {
            self::execute('INSERT INTO produtos(marca_id,nome,codigo,preco_padrao) VALUES(?,?,?,?)', [$marcaId, $nome, $codigo, $preco]);
        }
    }

    public static function delete(int $id): void
    {
        self::execute('DELETE FROM produtos WHERE id=?', [$id]);
    }
}
