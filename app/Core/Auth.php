<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Usuario;

final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(string $email, string $senha): bool
    {
        $user = Usuario::findAtivoPorEmail($email);
        if ($user && password_verify($senha, $user['senha_hash'])) {
            $_SESSION['user'] = ['id' => $user['id'], 'nome' => $user['nome'], 'email' => $user['email']];
            return true;
        }
        return false;
    }

    public static function logout(): void
    {
        session_destroy();
    }
}
