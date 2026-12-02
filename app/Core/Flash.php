<?php
declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public static function set(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    public static function render(): string
    {
        if (empty($_SESSION['flash'])) {
            return '';
        }
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
}
