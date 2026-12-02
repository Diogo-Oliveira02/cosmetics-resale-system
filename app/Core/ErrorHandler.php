<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ErrorHandler
{
    private static string $logFile = '';
    private static bool $debug = false;

    public static function register(string $logFile): void
    {
        self::$logFile = $logFile;
        self::$debug = Env::debug();

        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        ini_set('display_errors', self::$debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $logFile);
        error_reporting(E_ALL);

        // Warnings, notices e deprecated
        set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
            self::report("PHP_ERROR_{$errno}", $errstr, $errfile, $errline);
            return true;
        });

        // Exceções não tratadas (ex.: erros de PDO)
        set_exception_handler(static function (Throwable $e): void {
            self::report('EXCEPTION', $e->getMessage(), $e->getFile(), $e->getLine());
        });

        // Erros fatais
        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::report('FATAL_ERROR', $error['message'], $error['file'], $error['line']);
            }
        });
    }

    private static function report(string $tipo, string $mensagem, string $arquivo, int $linha): void
    {
        $url = $_SERVER['REQUEST_URI'] ?? 'CLI';
        $texto = '[' . date('Y-m-d H:i:s') . "] [{$tipo}] {$mensagem} em {$arquivo}:{$linha} (URL: {$url})" . PHP_EOL;
        file_put_contents(self::$logFile, $texto, FILE_APPEND);

        if (!self::$debug && !headers_sent()) {
            http_response_code(500);
            exit('Ocorreu um erro interno no sistema. Os detalhes foram registrados no log.');
        }
        if (self::$debug && $tipo !== 'PHP_ERROR_' . E_DEPRECATED) {
            echo '<pre>' . htmlspecialchars($texto) . '</pre>';
        }
    }
}
