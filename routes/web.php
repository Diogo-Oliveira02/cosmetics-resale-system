<?php
declare(strict_types=1);

use App\Controllers\{
    AnotacaoController, AuthController, BoletoController, ClienteController,
    DashboardController, FinanceiroController, MarcaController, ProdutoController, VendaController
};
use App\Core\Router;

return static function (Router $r): void {
    // Públicas
    $r->get('/', [AuthController::class, 'home'], false);
    $r->get('/login', [AuthController::class, 'showLogin'], false);
    $r->post('/login', [AuthController::class, 'login'], false);
    $r->get('/logout', [AuthController::class, 'logout'], false);
    $r->get('/setup', [AuthController::class, 'setup'], false);
    $r->post('/setup', [AuthController::class, 'setup'], false);

    // Dashboard
    $r->get('/dashboard', [DashboardController::class, 'index']);
    $r->post('/dashboard/retirada', [DashboardController::class, 'registrarRetirada']);

    // Clientes
    $r->get('/clientes', [ClienteController::class, 'index']);
    $r->post('/clientes/salvar', [ClienteController::class, 'salvar']);
    $r->post('/clientes/{id}/excluir', [ClienteController::class, 'excluir']);

    // Marcas
    $r->get('/marcas', [MarcaController::class, 'index']);
    $r->post('/marcas/salvar', [MarcaController::class, 'salvar']);
    $r->post('/marcas/{id}/excluir', [MarcaController::class, 'excluir']);

    // Produtos
    $r->get('/produtos', [ProdutoController::class, 'index']);
    $r->post('/produtos/salvar', [ProdutoController::class, 'salvar']);
    $r->post('/produtos/{id}/excluir', [ProdutoController::class, 'excluir']);

    // Vendas ("/vendas/nova" deve vir antes de "/vendas/{id}")
    $r->get('/vendas', [VendaController::class, 'index']);
    $r->get('/vendas/nova', [VendaController::class, 'create']);
    $r->get('/vendas/{id}', [VendaController::class, 'show']);
    $r->post('/vendas', [VendaController::class, 'store']);

    // Financeiro
    $r->get('/financeiro', [FinanceiroController::class, 'index']);
    $r->post('/financeiro/pagamentos', [FinanceiroController::class, 'registrarPagamento']);

    // Boletos das marcas
    $r->get('/boletos', [BoletoController::class, 'index']);
    $r->post('/boletos', [BoletoController::class, 'salvar']);
    $r->post('/boletos/{id}/pagar', [BoletoController::class, 'pagar']);
    $r->post('/boletos/{id}/desfazer', [BoletoController::class, 'desfazer']);

    // Anotações
    $r->get('/anotacoes', [AnotacaoController::class, 'index']);
    $r->post('/anotacoes', [AnotacaoController::class, 'salvar']);
};
