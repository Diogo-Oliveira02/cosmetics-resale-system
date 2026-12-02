<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function field(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
    }

    public static function verify(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $sent = $_POST['csrf'] ?? '';
        if (!$sent || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
            http_response_code(419);
            exit('Solicitação inválida. Atualize a página e tente novamente.');
        }
    }
}
