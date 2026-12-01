<?php
require __DIR__.'/config.php';
require __DIR__.'/functions.php';
require_login();
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('vendas');
}

try {
    $clienteId = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT);
    $dataVenda = trim($_POST['data_venda'] ?? '');
    $itens = $_POST['itens'] ?? [];

    if (!$clienteId || !$dataVenda || !is_array($itens) || count($itens) === 0) {
        throw new RuntimeException('Informe o cliente, a data e pelo menos um produto.');
    }

    $cliente = query_one($pdo, 'SELECT id FROM clientes WHERE id = ? AND ativo = 1', [$clienteId]);
    if (!$cliente) throw new RuntimeException('Cliente inválido ou inativo.');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO vendas(cliente_id,data_venda,ciclo,data_vencimento,observacao) VALUES(?,?,?,?,?)');
    $stmt->execute([
        $clienteId,
        $dataVenda,
        trim($_POST['ciclo'] ?? '') ?: null,
        ($_POST['data_vencimento'] ?? '') ?: null,
        trim($_POST['observacao'] ?? '') ?: null,
    ]);
    $vendaId = (int)$pdo->lastInsertId();

    $productStmt = $pdo->prepare('SELECT p.id,p.nome,p.preco_padrao,m.id marca_id,m.percentual_lucro FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.id=? AND p.ativo=1 AND m.ativa=1');
    $insertItem = $pdo->prepare('INSERT INTO venda_itens(venda_id,marca_id,produto_id,descricao,quantidade,valor_unitario,desconto,percentual_lucro) VALUES(?,?,?,?,?,?,?,?)');
    $validItems = 0;

    foreach ($itens as $item) {
        if (!is_array($item)) continue;
        $produtoId = filter_var($item['produto_id'] ?? null, FILTER_VALIDATE_INT);
        $quantidade = filter_var($item['quantidade'] ?? null, FILTER_VALIDATE_INT);
        $preco = filter_var($item['valor_unitario'] ?? null, FILTER_VALIDATE_FLOAT);
        $desconto = filter_var($item['desconto'] ?? 0, FILTER_VALIDATE_FLOAT);
        if (!$produtoId || !$quantidade || $quantidade < 1 || $preco === false || $preco < 0 || $desconto === false || $desconto < 0) {
            throw new RuntimeException('Confira produto, quantidade, preço e desconto de cada item.');
        }
        $productStmt->execute([$produtoId]);
        $product = $productStmt->fetch();
        if (!$product) throw new RuntimeException('Um dos produtos selecionados não está mais disponível.');
        $bruto = $quantidade * (float)$preco;
        if ($desconto > $bruto) throw new RuntimeException('O desconto não pode ser maior que o valor do item.');

        // O percentual vem do cadastro da marca no servidor, nunca do navegador.
        $insertItem->execute([
            $vendaId, (int)$product['marca_id'], (int)$product['id'], $product['nome'],
            $quantidade, $preco, $desconto, $product['percentual_lucro']
        ]);
        $validItems++;
    }

    if (!$validItems) throw new RuntimeException('Adicione pelo menos um produto válido à venda.');
    $pdo->commit();
    flash("Venda #{$vendaId} cadastrada com {$validItems} item(ns). Confira o resumo financeiro.");
    redirect('vendas', ['view' => $vendaId]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('Não foi possível cadastrar a venda: '.$e->getMessage(), 'error');
    redirect('vendas', ['new' => 1]);
}
