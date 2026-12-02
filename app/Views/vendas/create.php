<?php
/**
 * @var array $clients
 * @var array $products
 */
?>
                        <div class="panel sale-form-panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Registrar venda</h2>
                                    <p>Informe o cliente e adicione todos os produtos deste pedido.</p>
                                </div><a class="btn secondary" href="<?= url('vendas') ?>">Voltar</a>
                            </div>
                            <?php if (!$clients): ?><div class="notice">Cadastre um cliente antes de registrar uma venda.</div><?php endif; ?>
                            <?php if (!$products): ?><div class="notice">Cadastre ao menos um produto e sua marca antes de registrar uma venda.</div><?php endif; ?>
                            <form method="post" action="<?= url('vendas') ?>" id="saleForm" class="form-grid compact">
                                <?= csrf_field() ?>
                                <label class="span-2">Cliente<select name="cliente_id" required>
                                        <option value="">Selecione o cliente</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?>
                                    </select></label>
                                <label>Data da venda<input type="date" name="data_venda" value="<?= date('Y-m-d') ?>" required></label>
                                <label>Ciclo / campanha<input name="ciclo" placeholder="Ex.: Campanha 12/2026"></label>
                                <label>Vencimento combinado<input type="date" name="data_vencimento"></label>
                                <label class="span-2">Observação<input name="observacao" maxlength="255"></label>
                                <div class="span-2 sale-items-heading">
                                    <div>
                                        <h3>Produtos da venda</h3>
                                        <p>O lucro é calculado automaticamente pelo percentual da marca.</p>
                                    </div><button type="button" class="btn secondary" id="addSaleItem" <?= (!$products ? 'disabled' : '') ?>>+ Adicionar produto</button>
                                </div>
                                <div class="span-2 sale-items" id="saleItems">
                                    <div class="sale-item-row">
                                        <label class="sale-product">Produto<select name="itens[0][produto_id]" class="sale-product-select" required>
                                                <option value="">Selecione um produto</option><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" data-price="<?= e($p['preco_padrao']) ?>" data-margin="<?= e($p['percentual_lucro']) ?>" data-brand="<?= e($p['marca']) ?>"><?= e($p['nome'] . ' · ' . $p['marca']) ?></option><?php endforeach; ?>
                                            </select></label>
                                        <label>Qtd.<input type="number" name="itens[0][quantidade]" class="sale-qty" min="1" step="1" value="1" required></label>
                                        <label>Preço unit. (R$)<input type="number" name="itens[0][valor_unitario]" class="sale-price" min="0" step="0.01" value="0.00" required></label>
                                        <label>Desconto (R$)<input type="number" name="itens[0][desconto]" class="sale-discount" min="0" step="0.01" value="0.00" required></label>
                                        <button type="button" class="remove-sale-item" aria-label="Remover produto" title="Remover produto">×</button>
                                        <small class="sale-item-meta">Selecione o produto para carregar preço e margem da marca.</small>
                                    </div>
                                </div>
                                <div class="span-2 sale-preview">
                                    <div><small>Total da venda</small><strong id="saleTotal">R$ 0,00</strong></div>
                                    <div><small>Lucro estimado</small><strong id="saleProfit" class="positive">R$ 0,00</strong></div>
                                </div>
                                <div class="form-actions span-2"><button class="btn primary" type="submit" <?= (!$clients || !$products ? 'disabled' : '') ?>>Salvar venda completa</button><a class="btn secondary" href="<?= url('vendas') ?>">Cancelar</a></div>
                            </form>
                        </div>
<script>
    window.saleProductOptions = <?= json_encode(array_map(fn($p) => ['id' => (int)$p['id'], 'label' => $p['nome'] . ' · ' . $p['marca'], 'price' => (float)$p['preco_padrao'], 'margin' => (float)$p['percentual_lucro'], 'brand' => $p['marca']], $products), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
