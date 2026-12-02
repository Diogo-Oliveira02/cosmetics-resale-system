<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{string,string,array,bool}> */
    private array $routes = [];

    public function get(string $path, array $handler, bool $auth = true): void
    {
        $this->add('GET', $path, $handler, $auth);
    }

    public function post(string $path, array $handler, bool $auth = true): void
    {
        $this->add('POST', $path, $handler, $auth);
    }

    private function add(string $method, string $path, array $handler, bool $auth): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [$method, $regex, $handler, $auth];
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as [$m, $regex, $handler, $auth]) {
            if ($m !== $method || !preg_match($regex, $path, $matches)) {
                continue;
            }
            if ($auth && !Auth::check()) {
                redirect('login');
            }
            $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $action] = $handler;
            (new $class())->$action(...$params);
            return;
        }
        http_response_code(404);
        echo View::render('partials/not_found', ['page' => '', 'title' => 'Página não encontrada', 'subtitle' => ''], Auth::check() ? 'layouts/app' : null);
    }

    /** Prefixo da URL onde o app está publicado (ex.: "" ou "/meu_fichario/public"). */
    public static function basePath(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        return $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
    }

    /** Caminho da requisição sem o prefixo do app. */
    public static function currentPath(): string
    {
        $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $base = self::basePath();
        // Aceita acesso via pasta raiz (reescrita do .htaccess) ou direto por /public
        foreach ([$base, dirname($base)] as $prefix) {
            if ($prefix !== '' && $prefix !== '/' && $prefix !== '.' && str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        $path = '/' . trim($path, '/');
        return $path;
    }
}
