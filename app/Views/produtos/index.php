<?php
/**
 * @var array $brands
 * @var array $list
 * @var array|null $editing
 */
?>
                    <div class="panel" id="formProduto">
                        <div class="panel-head">
                            <div>
                                <h2><?= $editing ? 'Editar produto' : 'Novo produto' ?></h2>
                                <p><?= $editing ? 'As vendas já feitas não mudam: elas guardam o nome e o preço da época.' : 'Cadastre produtos para agilizar o lançamento das vendas.' ?></p>
                            </div>
                        </div>
                        <form method="post" action="<?= url('produtos/salvar') ?>" class="form-grid compact"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>"><label>Marca<select name="marca_id" required>
                                    <option value="">Selecione</option><?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= ($editing && (int)$editing['marca_id'] === (int)$b['id']) ? 'selected' : '' ?>><?= e($b['nome']) ?></option><?php endforeach; ?>
                                </select></label><label>Nome do produto<input name="nome" required value="<?= e($editing['nome'] ?? '') ?>"></label><label>Código<input name="codigo" value="<?= e($editing['codigo'] ?? '') ?>"></label><label>Preço padrão<input type="number" step=".01" min="0" name="preco_padrao" value="<?= e(number_format((float)($editing['preco_padrao'] ?? 0), 2, '.', '')) ?>"></label>
                            <div class="form-actions"><button class="btn primary"><?= $editing ? 'Salvar alterações' : 'Salvar produto' ?></button><?php if ($editing): ?><a class="btn secondary" href="<?= url('produtos') ?>">Cancelar</a><?php endif; ?></div>
                        </form>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Catálogo</h2>
                                <p><?= count($list) ?> produtos ativos</p>
                            </div><input class="search" id="tableSearch" placeholder="Buscar produto...">
                        </div>
                        <div class="table-wrap">
                            <table class="filter-table">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Marca</th>
                                        <th>Código</th>
                                        <th>Preço padrão</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody><?php foreach ($list as $p): ?><tr>
                                            <td><b><?= e($p['nome']) ?></b></td>
                                            <td><?= e($p['marca']) ?></td>
                                            <td><?= e($p['codigo']) ?></td>
                                            <td><?= money($p['preco_padrao']) ?></td>
                                            <td class="actions"><a class="text-link" href="<?= url('produtos', ['editar' => $p['id']]) ?>#formProduto">Editar</a> <form method="post" action="<?= url('produtos/' . $p['id'] . '/excluir') ?>" class="inline-form" onsubmit="return confirm('Excluir produto?')"><?= csrf_field() ?><button class="danger-link text-link-btn" type="submit">Excluir</button></form></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
