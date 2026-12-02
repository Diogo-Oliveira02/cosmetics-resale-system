<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BoletoMarca;
use App\Models\Marca;
use RuntimeException;

final class BoletoController extends Controller
{
    public function index(): void
    {
        $alerts = BoletoMarca::alertas();
        $notificationPayload = array_map(static fn($a) => [
            'id' => (int)$a['id'],
            'title' => 'Boleto próximo do vencimento',
            'body' => $a['marca'] . ' · ' . $a['descricao'] . ' · ' . ($a['dias'] < 0
                ? 'Vencido há ' . abs((int)$a['dias']) . ' dia(s)'
                : ((int)$a['dias'] === 0 ? 'Vence hoje' : 'Vence em ' . (int)$a['dias'] . ' dia(s)')),
        ], $alerts);

        $this->view('boletos/index', [
            'brands' => Marca::ativas(),
            'bills' => BoletoMarca::todos(),
            'alerts' => $alerts,
            'pendingTotal' => BoletoMarca::totalEmAberto(),
            'overdueTotal' => BoletoMarca::totalVencido(),
            'notificationPayload' => $notificationPayload,
        ], 'boletos', ['boletos.js']);
    }

    public function salvar(): void
    {
        $this->guard(function () {
            $brandId = (int)$this->post('marca_id', 0);
            $description = $this->text('descricao');
            $amount = filter_var($this->post('valor', null), FILTER_VALIDATE_FLOAT);
            $dueDate = $this->text('data_vencimento');
            if ($brandId < 1 || $description === '' || $amount === false || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                throw new RuntimeException('Informe a marca, a descrição, um valor válido e a data de vencimento.');
            }
            BoletoMarca::create($brandId, $description, (float)$amount, $dueDate);
            flash('Boleto cadastrado. O vencimento já está sendo acompanhado.');
            redirect('boletos');
        }, 'boletos');
    }

    public function pagar(string $id): void
    {
        $this->guard(function () use ($id) {
            $paidDate = trim((string)$this->post('data_pagamento', date('Y-m-d')));
            if ((int)$id < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidDate)) {
                throw new RuntimeException('Informe uma data de pagamento válida.');
            }
            BoletoMarca::marcarPago((int)$id, $paidDate);
            flash('Boleto marcado como pago.');
            redirect('boletos');
        }, 'boletos');
    }

    public function desfazer(string $id): void
    {
        $this->guard(function () use ($id) {
            BoletoMarca::desfazerPagamento((int)$id);
            flash('Boleto voltou para pendente.');
            redirect('boletos');
        }, 'boletos');
    }
}
