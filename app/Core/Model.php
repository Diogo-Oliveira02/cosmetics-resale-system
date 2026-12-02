<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

abstract class Model
{
    protected static function db(): PDO
    {
        return Database::connection();
    }

    protected static function execute(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected static function fetchOne(string $sql, array $params = []): array|false
    {
        return self::execute($sql, $params)->fetch();
    }

    protected static function fetchAll(string $sql, array $params = []): array
    {
        return self::execute($sql, $params)->fetchAll();
    }

    protected static function fetchValue(string $sql, array $params = []): mixed
    {
        return self::execute($sql, $params)->fetchColumn();
    }
}
