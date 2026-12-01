<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/error_handler.php';


$conecton = $_ENV['DB_CONNECTION'] ?? 'mysql';
$host    = $_ENV['DB_HOST'] ?? '127.0.0.1';
$port    = $_ENV['DB_PORT'] ?? '3306';
$db      = $_ENV['DB_DATABASE'] ?? 'fichario_revendedora';
$user    = $_ENV['DB_USERNAME'] ?? 'root';
$pass    = $_ENV['DB_PASSWORD'] ?? '';
$charset = 'utf8mb4';

$dsn = "{$conecton}:host={$host};port={$port};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit(
        'Não foi possível conectar ao banco. ' .
        'Confira as configurações no arquivo .env e ' .
        'importe o arquivo SQL. Detalhe: ' . htmlspecialchars($e->getMessage())
    );
}