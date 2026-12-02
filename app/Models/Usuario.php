<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Usuario extends Model
{
    public static function findAtivoPorEmail(string $email): array|false
    {
        return self::fetchOne('SELECT * FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1', [trim($email)]);
    }

    public static function count(): int
    {
        return (int)self::fetchValue('SELECT COUNT(*) FROM usuarios');
    }

    public static function all(): array
    {
        return self::fetchAll('SELECT id,nome,email,ativo,criado_em FROM usuarios ORDER BY nome');
    }

    public static function create(string $nome, string $email, string $senha): void
    {
        self::execute('INSERT INTO usuarios(nome,email,senha_hash) VALUES(?,?,?)', [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
    }
}
