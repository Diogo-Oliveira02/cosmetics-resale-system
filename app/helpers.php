<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Router;

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money(float|string|null $value): string
{
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

function date_br(?string $date, string $format = 'd/m/Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function url(string $path = '', array $query = []): string
{
    $url = Router::basePath() . '/' . ltrim($path, '/');
    return $query ? $url . '?' . http_build_query($query) : $url;
}

function asset(string $file): string
{
    return url('assets/' . ltrim($file, '/'));
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . url($path, $query));
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    Flash::set($message, $type);
}

function show_flash(): void
{
    echo Flash::render();
}

function csrf_field(): string
{
    return Csrf::field();
}

function current_user(): ?array
{
    return Auth::user();
}

function icon(string $name): string
{
    static $paths = null;
    $paths ??= require BASE_PATH . '/config/icons.php';
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
