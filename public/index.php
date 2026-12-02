<?php
declare(strict_types=1);

// Front controller: todas as requisições passam por aqui.
require __DIR__ . '/../bootstrap.php';

use App\Core\Csrf;
use App\Core\Router;

Csrf::verify();

$router = new Router();
(require BASE_PATH . '/routes/web.php')($router);
$router->dispatch($_SERVER['REQUEST_METHOD'], Router::currentPath());
