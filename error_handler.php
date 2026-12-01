<?php
declare(strict_types=1);

// Garante que a pasta de logs exista
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
$logFile = $logDir . '/app_errors.log';

// Define se mostra erros na tela (lê o APP_DEBUG do seu .env)
$isDebug = ($_ENV['APP_DEBUG'] ?? 'false') === 'true';
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', $logFile);
error_reporting(E_ALL);

// Função padrão para gravar o erro formatado no arquivo
function registrarErro(string $tipo, string $mensagem, string $arquivo, int $linha): void
{
    global $logFile, $isDebug;

    $data = date('Y-m-d H:i:s');
    $url  = $_SERVER['REQUEST_URI'] ?? 'CLI';
    $texto = "[{$data}] [{$tipo}] {$mensagem} em {$arquivo}:{$linha} (URL: {$url})" . PHP_EOL;

    file_put_contents($logFile, $texto, FILE_APPEND);

    if (!$isDebug && !headers_sent()) {
        http_response_code(500);
        exit('Ocorreu um erro interno no sistema. Os detalhes foram registrados no log.');
    }
}

// 1. Captura Warnings, Notices e Deprecated
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
    registrarErro("PHP_ERROR_{$errno}", $errstr, $errfile, $errline);
    return true;
});

// 2. Captura Exceções não tratadas (ex: erros de PDO / Banco de Dados)
set_exception_handler(function (Throwable $e): void {
    registrarErro('EXCEPTION', $e->getMessage(), $e->getFile(), $e->getLine());
});

// 3. Captura Erros Fatais (ex: erro de sintaxe, memória ou função inexistente)
register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        registrarErro('FATAL_ERROR', $error['message'], $error['file'], $error['line']);
    }
});
