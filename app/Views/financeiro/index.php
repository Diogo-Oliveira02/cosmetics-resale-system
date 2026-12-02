<?php
/**
 * @var array $clients
 * @var array $forms
 * @var array $payments
 * @var array $debtors
 */
?>
                    <div class="grid two-panels">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Registrar pagamento</h2>
                                    <p>Registre pagamentos totais ou parciais.</p>
                                </div>
                            </div>
                            <form method="post" action="<?= url('financeiro/pagamentos') ?>" class="form-grid"><?= csrf_field() ?><label class="span-2">Cliente<select name="cliente_id" required>
                                        <option value="">Selecione</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?>
                                    </select></label><label>Forma de pagamento<select name="forma_pagamento_id">
                                        <option value="">Não informada</option><?php foreach ($forms as $f): ?><option value="<?= $f['id'] ?>"><?= e($f['nome']) ?></option><?php endforeach; ?>
                                    </select></label><label>Data<input type="date" name="data_pagamento" value="<?= date('Y-m-d') ?>" required></label><label>Valor recebido<input type="number" min=".01" step=".01" name="valor" required></label><label>Venda ID (opcional)<input type="number" name="venda_id" min="1"></label><label class="span-2">Observação<input name="observacao"></label>
                                <div class="form-actions span-2"><button class="btn primary">Registrar pagamento</button></div>
                            </form>
                        </article>
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Clientes em aberto</h2>
                                    <p>Saldo calculado por cliente.</p>
                                </div>
                            </div><?php foreach (array_slice($debtors, 0, 8) as $d): ?><div class="debt-row"><span><?= e($d['nome']) ?></span><b class="negative"><?= money($d['saldo']) ?></b></div><?php endforeach; ?><?php if (!$debtors): ?><p class="empty">Nenhum saldo em aberto.</p><?php endif; ?>
                        </article>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Pagamentos recentes</h2>
                                <p>Últimos 100 lançamentos.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>Data</th>
                                        <th>Forma</th>
                                        <th>Observação</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody><?php foreach ($payments as $p): ?><tr>
                                            <td><?= e($p['cliente']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($p['data_pagamento'])) ?></td>
                                            <td><?= e($p['forma'] ?? '—') ?></td>
                                            <td><?= e($p['observacao']) ?></td>
                                            <td class="positive"><?= money($p['valor']) ?></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
