<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cliente;
use App\Models\FormaPagamento;
use App\Models\Pagamento;

final class FinanceiroController extends Controller
{
    public function index(): void
    {
        $this->view('financeiro/index', [
            'clients' => Cliente::opcoes(),
            'forms' => FormaPagamento::ativas(),
            'payments' => Pagamento::recentes(100),
            'debtors' => Cliente::devedores(),
        ], 'financeiro');
    }

    public function registrarPagamento(): void
    {
        $this->guard(function () {
            Pagamento::create(
                (int)$this->post('cliente_id', 0),
                $this->post('venda_id') !== '' ? (int)$this->post('venda_id') : null,
                ((int)$this->post('forma_pagamento_id', 0)) ?: null,
                (string)$this->post('data_pagamento'),
                (float)$this->post('valor', 0),
                $this->text('observacao')
            );
            flash('Pagamento registrado.');
            redirect('financeiro');
        }, 'financeiro');
    }
}
