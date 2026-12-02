<?php
/**
 * @var int $saleId
 * @var array $sale
 * @var array $items
 * @var array $summary
 */
?>
                            <div class="panel">
                                <div class="panel-head">
                                    <div>
                                        <h2>Venda #<?= $saleId ?></h2>
                                        <p><?= e($sale['cliente']) ?> · <?= date('d/m/Y', strtotime($sale['data_venda'])) ?><?= ($sale['ciclo'] ? ' · ' . e($sale['ciclo']) : '') ?></p>
                                    </div><a class="btn secondary" href="<?= url('vendas') ?>">Voltar às vendas</a>
                                </div>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Produto</th>
                                                <th>Marca</th>
                                                <th>Qtd.</th>
                                                <th>Preço</th>
                                                <th>Desconto</th>
                                                <th>Lucro %</th>
                                                <th>Total</th>
                                                <th>Lucro</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($items as $i): ?><tr>
                                                    <td><b><?= e($i['descricao']) ?></b></td>
                                                    <td><?= e($i['marca']) ?></td>
                                                    <td><?= $i['quantidade'] ?></td>
                                                    <td><?= money($i['valor_unitario']) ?></td>
                                                    <td><?= money($i['desconto']) ?></td>
                                                    <td><?= number_format((float)$i['percentual_lucro'], 2, ',', '') ?>%</td>
                                                    <td class="amount"><?= money($i['total']) ?></td>
                                                    <td class="positive"><?= money($i['lucro']) ?></td>
                                                </tr><?php endforeach; ?>
                                            <?php if (!$items): ?><tr>
                                                    <td colspan="8" class="empty">Esta venda não possui itens.</td>
                                                </tr><?php endif; ?></tbody>
                                    </table>
                                </div>
                                <div class="sale-financial-summary">
                                    <div><small>Total da venda</small><strong><?= money($summary['total']) ?></strong></div>
                                    <div><small>Comissão da venda</small><strong class="positive"><?= money($summary['lucro']) ?></strong></div>
                                </div>
                                <?php if ($sale['observacao']): ?><p class="muted">Observação: <?= e($sale['observacao']) ?></p><?php endif; ?>
                            </div>
