<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cliente;
use RuntimeException;
use Throwable;

final class ClienteController extends Controller
{
    public function index(): void
    {
        $edit = isset($_GET['edit']) ? Cliente::find((int)$_GET['edit']) : false;
        $this->view('clientes/index', ['edit' => $edit, 'list' => Cliente::listarComSaldo()], 'clientes');
    }

    public function salvar(): void
    {
        $this->guard(function () {
            $nome = $this->text('nome');
            if ($nome === '') {
                throw new RuntimeException('Informe o nome do cliente.');
            }
            Cliente::save((int)$this->post('id', 0), [
                'nome' => $nome,
                'telefone' => $this->text('telefone'),
                'whatsapp' => $this->text('whatsapp'),
                'email' => $this->text('email'),
                'cidade' => $this->text('cidade'),
                'uf' => $this->text('uf'),
                'data_nascimento' => $this->post('data_nascimento') ?: null,
                'preferencias' => $this->text('preferencias'),
                'observacoes' => $this->text('observacoes'),
            ]);
            flash('Cliente salvo com sucesso.');
            redirect('clientes');
        }, 'clientes');
    }

    public function excluir(string $id): void
    {
        try {
            Cliente::delete((int)$id);
            flash('Registro excluído.');
        } catch (Throwable) {
            flash('Não foi possível excluir: o registro pode estar vinculado a vendas.', 'error');
        }
        redirect('clientes');
    }
}
