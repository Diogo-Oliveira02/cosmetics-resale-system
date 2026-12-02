<?php
/**
 * @var string $selectedMonth
 * @var string $monthStart
 * @var string $nextMonthStart
 * @var string $monthLabel
 * @var int $salesCount
 * @var float $totalSales
 * @var float $totalCommission
 * @var float $totalWithdrawn
 * @var float $withdrawalAvailable
 * @var array $withdrawalRows
 * @var float $balanceNoCommission
 * @var float $billsPaid
 * @var array $billsPaidRows
 * @var float $leftover
 * @var array $brandSales
 * @var int $brandUnitsTotal
 * @var float $brandChartMax
 * @var array $soldItems
 */
$lastDay = date('Y-m-d', strtotime($nextMonthStart . ' -1 day'));
$defaultDate = max($monthStart, min(date('Y-m-d'), $lastDay));
?>
<div class="dashboard-heading">
    <div class="dashboard-actions">
        <form method="get" action="<?= url('dashboard') ?>" class="month-filter">
            <label for="dashboardMonth">
                Mês de referência
            </label>
            <input id="dashboardMonth" type="month" name="mes" value="<?= e($selectedMonth) ?>">
            <button class="btn secondary" type="submit">
                Filtrar
            </button>
        </form>
    </div>
    <a class="btn primary" href="<?= url('vendas/nova') ?>">+ Nova venda</a>
</div>

<div class="grid stats dashboard-stats">
    <article class="stat-card">
        <span class="stat-icon lavender">
            <?= icon('shopping-bag') ?>
        </span>
        <small>
            1 · Total vendido no mês
        </small>
        <strong>
            <?= money($totalSales) ?>
        </strong>
        <em>
            <?= $salesCount ?> venda(s) registrada(s)
        </em>
    </article>
    <article class="stat-card">
        <span class="stat-icon green">
            <?= icon('wallet') ?>
        </span>
        <small>
            2 · Comissão
        </small>
        <strong class="positive">
            <?= money($totalCommission) ?>
        </strong>
        <em>
            Soma da comissão de cada item vendido
        </em>
    </article>
    
    <article class="stat-card">
        <span class="stat-icon rose">
            <?= icon('users') ?>
        </span>
        <small>
            3 · Retirado da comissão
        </small>
        <strong>
            <?= money($totalWithdrawn) ?>
        </strong>
        <em>
            Disponível: <?= money($withdrawalAvailable) ?>
        </em>
    </article>
    <article class="stat-card">
        <span class="stat-icon sand">
            <?= icon('tags') ?>
        </span>
        <small>
            4 · Saldo sem a comissão
        </small>
        <strong>
            <?= money($balanceNoCommission) ?>
        </strong>
        <em>
            Total vendido − comissão
        </em>
    </article>
</div>
<div class="grid stats stats-2 dashboard-stats">
    <article class="stat-card">
        <span class="stat-icon rose">
            <?= icon('calendar-clock') ?>
        </span>
        <small>
            7 · Boletos pagos no mês
        </small>
        <strong>
            <?= money($billsPaid) ?>
        </strong>
        <em>
            <?= count($billsPaidRows) ?> boleto(s) pago(s) neste mês
        </em>
    </article>
    <article class="stat-card">
        <span class="stat-icon green">
            <?= icon('wallet') ?>
        </span>
        <small>
            8 · Sobra após pagar os boletos
        </small>
        <strong class="<?= $leftover >= 0 ? 'positive' : 'negative' ?>">
            <?= money($leftover) ?>
        </strong>
        <em>
            Saldo sem comissão − boletos pagos
        </em>
    </article>
</div>

<div class="panel" data-tabs>
    <div class="panel-head">
        <div>
            <h2>5 · Vendas por marca</h2>
            <p>Quantidade, valor vendido e comissão de cada marca em <?= e($monthLabel) ?></p>
        </div>
        <div class="tab-buttons" role="tablist">
            <button type="button" class="tab-btn active" data-tab="resumo" role="tab">
                Resumo e gráfico
            </button>
            <button type="button" class="tab-btn" data-tab="detalhes" role="tab">
                Produtos vendidos
            </button>
        </div>
    </div>

    <div class="tab-pane active" data-pane="resumo">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Marca</th>
                        <th>Vendas</th>
                        <th>Qtd. de itens</th>
                        <th>Vendido (R$)</th>
                        <th>% comissão</th>
                        <th>Comissão (R$)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($brandSales as $b):
                    $rate = (float)$b['faturamento'] > 0 ? ((float)$b['comissao'] / (float)$b['faturamento']) * 100 : 0; ?>
                    <tr>
                        <td>
                            <b>
                                <?= e($b['marca']) ?>
                            </b>
                        </td>
                        <td>
                            <?= (int)$b['pedidos'] ?>
                        </td>
                        <td>
                            <?= number_format((int)$b['unidades'], 0, ',', '.') ?>
                        </td>
                        <td>
                            <?= money($b['faturamento']) ?>
                        </td>
                        <td>
                            <?= number_format($rate, 2, ',', '.') ?>%
                        </td>
                        <td class="positive">
                            <b>
                                <?= money($b['comissao']) ?>
                            </b>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$brandSales): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            Ainda não há vendas neste mês.
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td><b>Total</b></td>
                        <td><b><?= (int)$salesCount ?></b></td>
                        <td><b><?= number_format($brandUnitsTotal, 0, ',', '.') ?></b></td>
                        <td><b><?= money($totalSales) ?></b></td><td></td>
                        <td class="positive"><b><?= money($totalCommission) ?></b></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($brandSales): ?>
            <div class="brand-chart">
                <div class="brand-chart-legend">
                    <span>
                        <i class="dot sold"></i>
                        Vendido
                    </span>
                    <span>
                        <i class="dot comm"></i>
                        Comissão
                    </span>
                </div>
                <?php foreach ($brandSales as $n => $b):
                    $wSold = max(1, ((float)$b['faturamento'] / $brandChartMax) * 100);
                    $wComm = max(1, ((float)$b['comissao'] / $brandChartMax) * 100); ?>
                    <div class="brand-chart-row">
                        <b><?= e($b['marca']) ?></b>
                        <div class="brand-bars">
                            <div class="brand-bar">
                                <span class="sold" style="width:<?= $wSold ?>%"></span>
                                <em>
                                    <?= money($b['faturamento']) ?>
                                </em>
                            </div>
                            <div class="brand-bar">
                                <span class="comm" style="width:<?= $wComm ?>%"></span>
                                <em>
                                    <?= money($b['comissao']) ?>
                                </em>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="tab-pane" data-pane="detalhes" hidden>
        <input class="search" id="soldSearch" placeholder="Buscar produto, marca ou cliente..." data-filter="#soldTable">
        <div class="table-wrap">
            <table id="soldTable">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Venda</th>
                        <th>Marca</th>
                        <th>Produto</th>
                        <th>Cliente</th><th>Qtd.</th>
                        <th>Total</th>
                        <th>Comissão</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($soldItems as $i): ?>
                    <tr>
                        <td>
                            <?= date('d/m/Y', strtotime($i['data_venda'])) ?>
                        </td>
                        <td>
                            <a class="text-link" href="<?= url('vendas/' . $i['venda_id']) ?>">
                                #<?= (int)$i['venda_id'] ?>
                            </a>
                        </td>
                        <td>
                            <?= e($i['marca']) ?>
                        </td>
                        <td>
                            <b>
                                <?= e($i['produto']) ?>
                            </b>
                        </td>
                        <td>
                            <?= e($i['cliente']) ?>
                        </td>
                        <td>
                            <?= (int)$i['quantidade'] ?>
                        </td>
                        <td>
                            <?= money($i['total']) ?>
                        </td>
                        <td class="positive">
                            <?= money($i['comissao']) ?>
                            <small class="muted">
                                (<?= number_format((float)$i['percentual_lucro'], 0, ',', '.') ?>%)
                            </small>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$soldItems): ?>
                    <tr>
                        <td colspan="8" class="empty">
                            Nenhum produto vendido neste mês.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid two-panels dashboard-lists">
    <article class="panel withdrawal-panel">
        <div class="panel-head">
            <div>
                <h2>Minha retirada</h2>
                <p>Registre o que você retirou da comissão deste mês.</p>
            </div>
            <span class="soft-pill">
                Disponível: <?= money($withdrawalAvailable) ?>
            </span>
        </div>
        <form method="post" action="<?= url('dashboard/retirada') ?>" class="form-grid compact withdrawal-form">
            <?= csrf_field() ?>
            <input type="hidden" name="mes" value="<?= e($selectedMonth) ?>">
            <label>
                Data da retirada
                <input type="date" name="data_retirada" value="<?= e($defaultDate) ?>" min="<?= e($monthStart) ?>" max="<?= e($lastDay) ?>" required>
            </label>
            <label>
                Valor retirado (R$)
                <input type="number" name="valor" min=".01" max="<?= e(number_format($withdrawalAvailable, 2, '.', '')) ?>" step=".01" required>
            </label>
            <label class="span-2">
                Observação (opcional)
                <input name="observacao" maxlength="255" placeholder="Ex.: transferência para conta pessoal"></label>
            <div class="form-actions span-2">
                <button class="btn primary" type="submit" <?= $withdrawalAvailable <= 0 ? 'disabled' : '' ?>>
                    Registrar retirada
                </button>
            </div>
        </form>
        <div class="table-wrap withdrawal-history">
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Observação</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($withdrawalRows as $wr): ?>
                    <tr>
                        <td>
                            <?= date('d/m/Y', strtotime($wr['data_retirada'])) ?>
                        </td>
                        <td>
                            <?= e($wr['observacao'] ?? '—') ?>
                        </td>
                        <td class="amount">
                            <?= money($wr['valor']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$withdrawalRows): ?>
                    <tr>
                        <td colspan="3" class="empty">
                            Nenhuma retirada neste mês.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>Boletos pagos</h2>
                <p>Pagos em <?= e($monthLabel) ?></p>
            </div>
            <a class="text-link" href="<?= url('boletos') ?>">
                Ver boletos
            </a>
        </div>
        <?php foreach ($billsPaidRows as $b): ?>
            <div class="debt-row">
                <span>
                    <?= e($b['marca']) ?>
                    <small class="subcell">
                        <?= e($b['descricao']) ?> · pago em <?= date('d/m/Y', strtotime($b['data_pagamento'])) ?>
                    </small>
                </span>
                <b>
                    <?= money($b['valor']) ?>
                </b>
            </div>
        <?php endforeach; ?>
        <?php if (!$billsPaidRows): ?>
            <p class="empty">
                Nenhum boleto pago neste mês.
            </p>
        <?php endif; ?>
    </article>
</div>