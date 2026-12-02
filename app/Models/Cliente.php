<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Cliente extends Model
{
    public static function find(int $id): array|false
    {
        return self::fetchOne('SELECT * FROM clientes WHERE id=?', [$id]);
    }

    public static function findAtivo(int $id): array|false
    {
        return self::fetchOne('SELECT id FROM clientes WHERE id = ? AND ativo = 1', [$id]);
    }

    /** Clientes ativos com o saldo em aberto (view vw_saldo_clientes). */
    public static function listarComSaldo(): array
    {
        return self::fetchAll('SELECT c.*,s.saldo FROM clientes c LEFT JOIN vw_saldo_clientes s ON s.cliente_id=c.id WHERE c.ativo=1 ORDER BY c.nome');
    }

    /** Lista simples (id, nome) para selects. */
    public static function opcoes(): array
    {
        return self::fetchAll('SELECT id,nome FROM clientes WHERE ativo=1 ORDER BY nome');
    }

    public static function devedores(): array
    {
        return self::fetchAll('SELECT * FROM vw_saldo_clientes WHERE saldo>0 ORDER BY saldo DESC');
    }

    public static function saldoTotal(): float
    {
        return (float)self::fetchValue('SELECT COALESCE(SUM(saldo),0) FROM vw_saldo_clientes');
    }

    public static function aniversariantes(string $monthStart, int $limit = 6): array
    {
        return self::fetchAll("SELECT nome,data_nascimento FROM clientes WHERE ativo=1 AND MONTH(data_nascimento)=MONTH(?) ORDER BY DAY(data_nascimento) LIMIT {$limit}", [$monthStart]);
    }

    /** @param array $d nome, telefone, whatsapp, email, cidade, uf, data_nascimento, preferencias, observacoes */
    public static function save(int $id, array $d): void
    {
        $params = [$d['nome'], $d['telefone'], $d['whatsapp'], $d['email'], $d['cidade'], $d['uf'], $d['data_nascimento'], $d['preferencias'], $d['observacoes']];
        if ($id) {
            $params[] = $id;
            self::execute('UPDATE clientes SET nome=?,telefone=?,whatsapp=?,email=?,cidade=?,uf=?,data_nascimento=?,preferencias=?,observacoes=? WHERE id=?', $params);
        } else {
            self::execute('INSERT INTO clientes (nome,telefone,whatsapp,email,cidade,uf,data_nascimento,preferencias,observacoes) VALUES (?,?,?,?,?,?,?,?,?)', $params);
        }
    }

    public static function delete(int $id): void
    {
        self::execute('DELETE FROM clientes WHERE id=?', [$id]);
    }
}
