<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Marca;
use App\Models\Produto;
use RuntimeException;
use Throwable;

final class ProdutoController extends Controller
{
    public function index(): void
    {
        $editId = (int)($_GET['editar'] ?? 0);
        $editing = $editId > 0 ? Produto::find($editId) : false;
        if ($editId > 0 && !$editing) {
            flash('Produto não encontrado.', 'error');
            redirect('produtos');
        }
        $this->view('produtos/index', [
            'brands' => Marca::ativas(), 'list' => Produto::ativos(), 'editing' => $editing ?: null,
        ], 'produtos');
    }

    public function salvar(): void
    {
        $this->guard(function () {
            $nome = $this->text('nome');
            if ($nome === '') {
                throw new RuntimeException('Informe o nome do produto.');
            }
            $id = (int)$this->post('id', 0);
            $marcaId = (int)$this->post('marca_id', 0);
            $preco = filter_var($this->post('preco_padrao', 0), FILTER_VALIDATE_FLOAT);
            if ($marcaId < 1) {
                throw new RuntimeException('Selecione a marca do produto.');
            }
            if ($preco === false || $preco < 0) {
                throw new RuntimeException('Informe um preço válido.');
            }
            if ($id > 0 && !Produto::find($id)) {
                throw new RuntimeException('Produto não encontrado.');
            }
            Produto::save($id, $marcaId, $nome, $this->text('codigo'), (float)$preco);
            flash($id > 0 ? 'Produto atualizado com sucesso.' : 'Produto salvo com sucesso.');
            redirect('produtos');
        }, 'produtos', (int)$this->post('id', 0) > 0 ? ['editar' => (int)$this->post('id', 0)] : []);
    }

    public function excluir(string $id): void
    {
        try {
            Produto::delete((int)$id);
            flash('Registro excluído.');
        } catch (Throwable) {
            flash('Não foi possível excluir: o registro pode estar vinculado a vendas.', 'error');
        }
        redirect('produtos');
    }
}
