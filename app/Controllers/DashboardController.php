<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DashboardService;
use App\Services\FinanceiroService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->view('dashboard/index', DashboardService::dados(trim((string)($_GET['mes'] ?? date('Y-m')))), 'dashboard');
    }

    public function registrarRetirada(): void
    {
        $mes = trim((string)$this->post('mes', date('Y-m')));
        $this->guard(function () use ($mes) {
            FinanceiroService::registrarRetirada($this->userId(), $mes, $this->text('data_retirada'), $this->post('valor', null), $this->text('observacao'));
            flash('Retirada registrada com sucesso.');
            redirect('dashboard', ['mes' => $mes]);
        }, 'dashboard', $mes !== '' ? ['mes' => $mes] : []);
    }
}
