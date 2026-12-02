<?php

/**
 * @var array|null $edit
 * @var array $list
 */
?>
<div class="panel">
    <div class="panel-head">
        <div>
            <h2><?= $edit ? 'Editar cliente' : 'Novo cliente' ?></h2>
            <p>Preencha os dados principais do fichário.</p>
        </div><span class="soft-pill"><?= count($list) ?> cadastrados</span>
    </div>
    <form method="post" action="<?= url('clientes/salvar') ?>" class="form-grid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>"><label class="span-2">Nome completo *<input name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></label><label>Telefone<input name="telefone" value="<?= e($edit['telefone'] ?? '') ?>"></label><label>WhatsApp<input name="whatsapp" value="<?= e($edit['whatsapp'] ?? '') ?>"></label><label>E-mail<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label><label>Data de nascimento<input type="date" name="data_nascimento" value="<?= e($edit['data_nascimento'] ?? '') ?>"></label><label>Cidade<input name="cidade" value="<?= e($edit['cidade'] ?? '') ?>"></label><label>UF<input maxlength="2" name="uf" value="<?= e($edit['uf'] ?? '') ?>"></label><label class="span-2">Preferências<textarea name="preferencias" rows="2"><?= e($edit['preferencias'] ?? '') ?></textarea></label><label class="span-2">Observações<textarea name="observacoes" rows="2"><?= e($edit['observacoes'] ?? '') ?></textarea></label>
        <div class="form-actions span-2"><button class="btn primary">Salvar cliente</button><?php if ($edit): ?><a class="btn secondary" href="<?= url('clientes') ?>">Cancelar edição</a><?php endif; ?></div>
    </form>
</div>
<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Fichário de clientes</h2>
            <p>Consulte e atualize seus contatos.</p>
        </div><input class="search" id="tableSearch" placeholder="Buscar cliente...">
    </div>
    <div class="table-wrap">
        <table class="filter-table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Contato</th>
                    <th>Cidade</th>
                    <th>Saldo em aberto</th>
                    <th></th>
                </tr>
            </thead>
            <tbody><?php foreach ($list as $c): ?><tr>
                        <td><b><?= e($c['nome']) ?></b><small class="subcell"><?= e($c['email']) ?></small></td>
                        <td><?= e($c['whatsapp'] ?: $c['telefone']) ?></td>
                        <td><?= e(trim(($c['cidade'] ?? '') . ' / ' . ($c['uf'] ?? ''), ' /')) ?></td>
                        <td class="amount"><?= money($c['saldo']) ?></td>
                        <td class="actions"><a href="<?= url('clientes', ['edit' => $c['id']]) ?>">Editar</a>
                            <form method="post" action="<?= url('clientes/' . $c['id'] . '/excluir') ?>" class="inline-form" onsubmit="return confirm('Excluir este cliente?')"><?= csrf_field() ?><button class="danger-link text-link-btn" type="submit">Excluir</button></form>
                        </td>
                    </tr><?php endforeach; ?><?php if (!$list): ?><tr>
                        <td colspan="5" class="empty">Seu fichário ainda está vazio.</td>
                    </tr><?php endif; ?></tbody>
        </table>
    </div>
</div>