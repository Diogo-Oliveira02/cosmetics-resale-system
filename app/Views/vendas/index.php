<?php
/**
 * @var array $list
 */
?>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Histórico de vendas</h2>
                                    <p>Pedidos registrados no fichário.</p>
                                </div><a class="btn primary" href="<?= url('vendas/nova') ?>">+ Nova venda</a>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Pedido</th>
                                            <th>Cliente</th>
                                            <th>Data</th>
                                            <th>Ciclo</th>
                                            <th>Total</th>
                                            <th>Lucro</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($list as $v): ?><tr>
                                                <td>#<?= e($v['id']) ?></td>
                                                <td><b><?= e($v['nome']) ?></b></td>
                                                <td><?= date('d/m/Y', strtotime($v['data_venda'])) ?></td>
                                                <td><?= e($v['ciclo']) ?></td>
                                                <td class="amount"><?= money($v['total']) ?></td>
                                                <td class="positive"><?= money($v['lucro']) ?></td>
                                                <td class="actions"><a href="<?= url('vendas/' . $v['id']) ?>">Ver detalhes</a></td>
                                            </tr><?php endforeach; ?><?php if (!$list): ?><tr>
                                                <td colspan="7" class="empty">Nenhuma venda cadastrada.</td>
                                            </tr><?php endif; ?></tbody>
                                </table>
                            </div>
                        </div>
