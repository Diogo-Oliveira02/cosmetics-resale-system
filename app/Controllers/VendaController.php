<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cliente;
use App\Models\Produto;
use App\Models\Venda;
use Throwable;

final class VendaController extends Controller
{
    public function index(): void
    {
        $this->view('vendas/index', ['list' => Venda::historico()], 'vendas');
    }

    public function create(): void
    {
        $this->view('vendas/create', ['clients' => Cliente::opcoes(), 'products' => Produto::paraVenda()], 'vendas');
    }

    public function show(string $id): void
    {
        $saleId = (int)$id;
        $sale = Venda::find($saleId);
        if (!$sale) {
            $this->view('partials/not_found', [], 'vendas');
            return;
        }
        $summary = Venda::resumo($saleId);

        $this->view('vendas/show', [
            'saleId' => $saleId, 'sale' => $sale, 'items' => Venda::itens($saleId), 'summary' => $summary,
        ], 'vendas');
    }

    public function store(): void
    {
        try {
            $itens = $_POST['itens'] ?? [];
            $venda = Venda::criar([
                'cliente_id' => filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT),
                'data_venda' => $this->text('data_venda'),
                'ciclo' => $this->text('ciclo') ?: null,
                'data_vencimento' => $this->post('data_vencimento') ?: null,
                'observacao' => $this->text('observacao') ?: null,
            ], is_array($itens) ? $itens : []);

            flash("Venda #{$venda['id']} cadastrada com {$venda['itens']} item(ns). Confira o resumo financeiro.");
            redirect('vendas/' . $venda['id']);
        } catch (Throwable $e) {
            flash('Não foi possível cadastrar a venda: ' . $e->getMessage(), 'error');
            redirect('vendas/nova');
        }
    }
}
