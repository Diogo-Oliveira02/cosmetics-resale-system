<?php
/**
 * @var array $list
 */
?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Cadastrar marca</h2>
                                <p>Defina o percentual de lucro utilizado nos itens vendidos.</p>
                            </div>
                        </div>
                        <form method="post" action="<?= url('marcas/salvar') ?>" class="form-grid compact"><?= csrf_field() ?><label>Nome da marca<input name="nome" required placeholder="Ex.: Natura"></label><label>Percentual de lucro (%)<input type="number" step=".01" min="0" max="999.99" name="percentual_lucro" value="30" required></label>
                            <div class="form-actions"><button class="btn primary">Adicionar marca</button></div>
                        </form>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Marcas cadastradas</h2>
                                <p>Margem de lucro padrão por marca.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Marca</th>
                                        <th>Lucro padrão</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody><?php foreach ($list as $m): ?><tr>
                                            <td><b><?= e($m['nome']) ?></b></td>
                                            <td><?= number_format($m['percentual_lucro'], 2, ',', '') ?>%</td>
                                            <td><span class="soft-pill">Ativa</span></td>
                                            <td class="actions"><form method="post" action="<?= url('marcas/' . $m['id'] . '/excluir') ?>" class="inline-form" onsubmit="return confirm('Excluir marca?')"><?= csrf_field() ?><button class="danger-link text-link-btn" type="submit">Excluir</button></form></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
