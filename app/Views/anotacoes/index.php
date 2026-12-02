<?php
/**
 * @var array $clients
 * @var array $notes
 */
?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Nova anotação</h2>
                                <p>Guarde preferências, pedidos especiais e lembretes.</p>
                            </div>
                        </div>
                        <form method="post" action="<?= url('anotacoes') ?>" class="form-grid"><?= csrf_field() ?><label>Cliente<select name="cliente_id" required>
                                    <option value="">Selecione</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?>
                                </select></label><label class="span-2">Anotação<textarea name="texto" rows="3" required placeholder="Escreva aqui..."></textarea></label>
                            <div class="form-actions span-2"><button class="btn primary">Salvar anotação</button></div>
                        </form>
                    </div>
                    <div class="notes-grid"><?php foreach ($notes as $n): ?><article class="note-card">
                                <div class="note-meta"><b><?= e($n['cliente']) ?></b><small><?= date('d/m/Y H:i', strtotime($n['criado_em'])) ?></small></div>
                                <p><?= nl2br(e($n['texto'])) ?></p><small class="muted">Registrado por <?= e($n['usuario'] ?? 'usuário removido') ?></small>
                            </article><?php endforeach; ?><?php if (!$notes): ?><div class="panel empty">Nenhuma anotação cadastrada.</div><?php endif; ?></div>
