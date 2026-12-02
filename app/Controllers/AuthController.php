<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\View;
use App\Models\Usuario;

final class AuthController extends Controller
{
    public function home(): void
    {
        redirect(Auth::check() ? 'dashboard' : 'login');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        echo View::render('auth/login', [], null);
    }

    public function login(): void
    {
        if (Auth::attempt($this->text('email'), (string)$this->post('senha'))) {
            redirect('dashboard');
        }
        flash('E-mail ou senha inválidos.', 'error');
        redirect('login');
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: ' . url('login'));
        exit;
    }

    /** Criação do primeiro administrador. Só funciona enquanto não existe nenhum usuário. */
    public function setup(): void
    {
        $count = Usuario::count();
        $message = '';
        $type = 'success';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
            $nome = $this->text('nome');
            $email = $this->text('email');
            $senha = (string)$this->post('senha');
            if ($nome && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($senha) >= 8) {
                Usuario::create($nome, $email, $senha);
                $message = 'Administrador criado. Você já pode entrar no sistema.';
                $count = 1;
            } else {
                $message = 'Preencha os dados corretamente. A senha deve ter pelo menos 8 caracteres.';
                $type = 'error';
            }
        }
        echo View::render('auth/setup', ['count' => $count, 'message' => $message, 'messageType' => $type], null);
    }
}
