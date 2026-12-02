<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Anotacao;
use App\Models\Cliente;

final class AnotacaoController extends Controller
{
    public function index(): void
    {
        $this->view('anotacoes/index', ['clients' => Cliente::opcoes(), 'notes' => Anotacao::recentes(100)], 'anotacoes');
    }

    public function salvar(): void
    {
        $this->guard(function () {
            Anotacao::create((int)$this->post('cliente_id', 0), $this->userId(), $this->text('texto'));
            flash('Anotação adicionada.');
            redirect('anotacoes');
        }, 'anotacoes');
    }
}
