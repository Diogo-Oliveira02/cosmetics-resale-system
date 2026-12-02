<?php
/**
 * @var array $alerts
 * @var array $bills
 * @var array $brands
 * @var array $notificationPayload
 * @var float $overdueTotal
 * @var float $pendingTotal
 */
?>
                    <div class="stats bills-stats">
                        <article class="stat-card"><small>Em aberto</small><strong><?= money($pendingTotal) ?></strong><span>Boletos ainda não pagos</span></article>
                        <article class="stat-card"><small>Vencidos</small><strong class="negative"><?= money($overdueTotal) ?></strong><span>Precisam de atenção</span></article>
                        <article class="stat-card"><small>Alertas</small><strong><?= count($alerts) ?></strong><span>Vencidos ou vencem em até 7 dias</span></article>
                    </div>
                    <div class="panel bill-alert-panel">
                        <div class="panel-head">
                            <div>
                                <h2>Central de notificações</h2>
                                <p>Boletos vencidos e com vencimento nos próximos 7 dias.</p>
                            </div><button type="button" class="btn secondary" id="enableBillNotifications">Ativar notificações</button>
                        </div>
                        <?php if ($alerts): foreach ($alerts as $a): $days = (int)$a['dias']; ?><div class="bill-alert <?= ($days < 0 ? 'overdue' : ($days === 0 ? 'today' : 'soon')) ?>">
                                    <div><b><?= e($a['marca']) ?> — <?= e($a['descricao']) ?></b><small><?= ($days < 0 ? 'Vencido há ' . abs($days) . ' dia(s)' : ($days === 0 ? 'Vence hoje' : 'Vence em ' . $days . ' dia(s)')) ?> · <?= date('d/m/Y', strtotime($a['data_vencimento'])) ?></small></div><strong><?= money($a['valor']) ?></strong>
                                </div><?php endforeach;
                                else: ?><p class="empty">Nenhum boleto vencido ou próximo do vencimento.</p><?php endif; ?>
                        <p class="notification-help">As notificações do navegador aparecem quando o Meu Fichário está aberto. Para alertas mesmo com o sistema fechado, é necessário configurar um serviço de notificações no servidor.</p>
                    </div>
                    <div class="grid two-panels">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Cadastrar boleto da marca</h2>
                                    <p>Registre a cobrança recebida da Natura, Avon, Eudora ou outra marca.</p>
                                </div>
                            </div>
                            <form method="post" action="<?= url('boletos') ?>" class="form-grid"><?= csrf_field() ?>
                                <label class="span-2">Marca<select name="marca_id" required>
                                        <option value="">Selecione a marca</option><?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?>
                                    </select></label>
                                <label class="span-2">Descrição do boleto<input name="descricao" required placeholder="Ex.: Pedido / campanha 18"></label>
                                <label>Valor a pagar<input type="number" name="valor" min="0.01" step="0.01" required placeholder="0,00"></label>
                                <label>Data de vencimento<input type="date" name="data_vencimento" min="2000-01-01" required></label>
                                <div class="form-actions span-2"><button class="btn primary">Cadastrar boleto</button></div>
                            </form>
                        </article>
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Como funcionam os alertas</h2>
                                    <p>Acompanhe os prazos sem misturar com o dinheiro recebido dos clientes.</p>
                                </div>
                            </div>
                            <div class="bill-legend"><span class="bill-dot overdue-dot"></span>
                                <div><b>Vencido</b><small>Passou da data e ainda não foi pago.</small></div>
                            </div>
                            <div class="bill-legend"><span class="bill-dot today-dot"></span>
                                <div><b>Vence hoje</b><small>Pagamento precisa ser feito hoje.</small></div>
                            </div>
                            <div class="bill-legend"><span class="bill-dot soon-dot"></span>
                                <div><b>Próximo do vencimento</b><small>Vence nos próximos 7 dias.</small></div>
                            </div>
                        </article>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Boletos cadastrados</h2>
                                <p>Marque como pago assim que quitar a cobrança.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Marca</th>
                                        <th>Descrição</th>
                                        <th>Vencimento</th>
                                        <th>Valor</th>
                                        <th>Status</th>
                                        <th>Pagamento / ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bills as $b): ?><tr>
                                            <td><b><?= e($b['marca']) ?></b></td>
                                            <td><?= e($b['descricao']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($b['data_vencimento'])) ?></td>
                                            <td class="amount"><?= money($b['valor']) ?></td>
                                            <td><span class="bill-status <?= e($b['status_atual']) ?>"><?= ($b['status_atual'] === 'pago' ? 'Pago' : ($b['status_atual'] === 'vencido' ? 'Vencido' : 'Pendente')) ?></span></td>
                                            <td><?php if ($b['status_atual'] === 'pago'): ?><div class="bill-action"><small>Pago em <?= date('d/m/Y', strtotime($b['data_pagamento'])) ?></small>
                                                        <form method="post" action="<?= url('boletos/' . $b['id'] . '/desfazer') ?>"><?= csrf_field() ?><button class="text-link-btn" onclick="return confirm('Voltar este boleto para pendente?')">Desfazer</button></form>
                                                    </div><?php else: ?><form method="post" action="<?= url('boletos/' . $b['id'] . '/pagar') ?>" class="bill-pay-form"><?= csrf_field() ?><input type="date" name="data_pagamento" value="<?= date('Y-m-d') ?>" required><button class="btn small primary">Marcar pago</button></form><?php endif; ?></td>
                                        </tr><?php endforeach; ?>
                                    <?php if (!$bills): ?><tr>
                                            <td colspan="6" class="empty">Nenhum boleto cadastrado. Use o formulário acima para começar.</td>
                                        </tr><?php endif; ?></tbody>
                            </table>
                        </div>
                    </div>
                    <script type="application/json" id="brandBillNotifications">
                        <?= json_encode($notificationPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
                    </script>
