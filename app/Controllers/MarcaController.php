<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Marca;
use RuntimeException;
use Throwable;

final class MarcaController extends Controller
{
    public function index(): void
    {
        $this->view('marcas/index', ['list' => Marca::all()], 'marcas');
    }

    public function salvar(): void
    {
        $this->guard(function () {
            $nome = $this->text('nome');
            if ($nome === '') {
                throw new RuntimeException('Informe o nome da marca.');
            }
            Marca::save((int)$this->post('id', 0), $nome, (float)$this->post('percentual_lucro', 0));
            flash('Marca salva com sucesso.');
            redirect('marcas');
        }, 'marcas');
    }

    public function excluir(string $id): void
    {
        try {
            Marca::delete((int)$id);
            flash('Registro excluído.');
        } catch (Throwable) {
            flash('Não foi possível excluir: o registro pode estar vinculado a vendas.', 'error');
        }
        redirect('marcas');
    }
}
