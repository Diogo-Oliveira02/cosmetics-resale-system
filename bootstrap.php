<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

// Autoloader PSR-4 simples: App\Models\Cliente => app/Models/Cliente.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');
App\Core\ErrorHandler::register(BASE_PATH . '/storage/logs/app_errors.log');
App\Core\Session::start();
