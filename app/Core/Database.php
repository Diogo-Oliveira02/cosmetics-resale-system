<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver  = Env::get('DB_CONNECTION', 'mysql');
        $host    = Env::get('DB_HOST', '127.0.0.1');
        $port    = Env::get('DB_PORT', '3306');
        $db      = Env::get('DB_DATABASE', 'fichario_revendedora');
        $user    = Env::get('DB_USERNAME', 'root');
        $pass    = Env::get('DB_PASSWORD', '');
        $dsn     = "{$driver}:host={$host};port={$port};dbname={$db};charset=utf8mb4";

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            $detalhe = Env::debug() ? ' Detalhe: ' . htmlspecialchars($e->getMessage()) : '';
            exit('Não foi possível conectar ao banco. Confira as configurações no arquivo .env e importe o arquivo SQL.' . $detalhe);
        }
        return self::$pdo;
    }
}
