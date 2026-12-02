<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

abstract class Controller
{
    /** Renderiza uma view dentro do layout principal. $page = item ativo do menu e chave de título. */
    protected function view(string $template, array $data = [], string $page = '', array $scripts = []): void
    {
        $pages = require BASE_PATH . '/config/pages.php';
        [$title, $subtitle] = $pages[$page] ?? ['Meu Fichário', ''];
        echo View::render($template, $data + [
            'page' => $page, 'title' => $title, 'subtitle' => $subtitle, 'scripts' => $scripts,
        ]);
    }

    protected function post(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function text(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }

    protected function userId(): int
    {
        return (int)Auth::user()['id'];
    }

    /**
     * Executa a ação e, se falhar, grava a mensagem de erro e volta para a tela indicada.
     * A ação deve terminar com um redirect().
     */
    protected function guard(callable $action, string $failPath, array $failQuery = []): void
    {
        try {
            $action();
        } catch (Throwable $ex) {
            Flash::set('Não foi possível salvar. Verifique os dados e se não existe um registro duplicado. ' . $ex->getMessage(), 'error');
            redirect($failPath, $failQuery);
        }
    }
}
