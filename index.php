<?php
require __DIR__ . '/config.php';
require __DIR__ . '/functions.php';

verify_csrf();

$page = $_GET['page'] ?? (current_user() ? 'dashboard' : 'login');

if ($page === 'logout') {
    session_destroy();
    header('Location: index.php?page=login');
    exit;
}
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['senha'] ?? '', $user['senha_hash'])) {
        $_SESSION['user'] = ['id' => $user['id'], 'nome' => $user['nome'], 'email' => $user['email']];
        redirect('dashboard');
    }
    flash('E-mail ou senha inválidos.', 'error');
    redirect('login');
}
if ($page === 'login') {
    render_login();
    exit;
}
require_login();
function render_login(): void
{ ?>
    <!doctype html>
    <html lang="pt-br">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Entrar · Meu Fichário</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>

    <body class="login-body">
        <main class="login-card">
            <div class="brand-mark">mf</div>
            <p class="eyebrow">GESTÃO DE REVENDEDORA</p>
            <h1>Bem-vinda ao<br><span>Meu Fichário.</span></h1>
            <p class="muted">Organize clientes, vendas e pagamentos em um só lugar.</p>
            <?php show_flash(); ?><form method="post"><?= csrf_field() ?><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button class="btn primary full">Entrar no sistema</button></form><small>Primeiro acesso? Execute <b>setup.php</b> para criar o usuário administrador.</small>
        </main>
    </body>

    </html><?php }

        function show_flash(): void
        {
            if (!empty($_SESSION['flash'])) {
                $f = $_SESSION['flash'];
                unset($_SESSION['flash']);
                echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
            }
        }
        // Reserva do mês: usa o valor gravado para o mês; se não houver, cai no padrão das configurações.
        function monthly_reserve(PDO $pdo, string $monthStart): array
        {
            $row = query_one($pdo, 'SELECT valor FROM reservas_mensais WHERE mes=?', [$monthStart]);
            if ($row) return ['valor' => (float)$row['valor'], 'definida' => true];
            $cfg = query_one($pdo, 'SELECT reserva_valor FROM configuracoes_financeiras WHERE id=1');
            return ['valor' => (float)($cfg['reserva_valor'] ?? 0), 'definida' => false];
        }
        function page_title(string $page): array
        {
            return [
                'dashboard' => ['Visão geral', 'Acompanhe os resultados da sua revenda.'],
                'clientes' => ['Clientes', 'Seu fichário de contatos e relacionamento.'],
                'marcas' => ['Marcas', 'Gerencie as marcas e suas margens de lucro.'],
                'produtos' => ['Produtos', 'Organize seu catálogo de produtos.'],
                'vendas' => ['Vendas', 'Acompanhe pedidos e itens vendidos.'],
                'financeiro' => ['Financeiro', 'Pagamentos recebidos e valores em aberto.'],
                'boletos' => ['Boletos das marcas', 'Contas a pagar, baixas e alertas de vencimento.'],
                'anotacoes' => ['Anotações', 'Registre informações importantes dos clientes.'],
                'usuarios' => ['Usuários', 'Gerencie quem pode acessar o sistema.'],
                'configuracoes' => ['Configurações financeiras', 'Defina como o sistema calcula lucro, retirada e reserva.'],
            ][$page] ?? ['Meu Fichário', ''];
        }
        function layout_start(PDO $pdo, string $page): void
        {
            [$title, $subtitle] = page_title($page);
            $nav = [
                'dashboard' => ['layout-dashboard', 'Visão geral'],
                'clientes' => ['users', 'Clientes'],
                'vendas' => ['shopping-bag', 'Vendas'],
                'produtos' => ['package', 'Produtos'],
                'financeiro' => ['wallet', 'Financeiro'],
                'boletos' => ['calendar-clock', 'Boletos das marcas'],
                'marcas' => ['tags', 'Marcas'],
                'anotacoes' => ['notebook-pen', 'Anotações'],
                'usuarios' => ['user-round-cog', 'Usuários'],
                'configuracoes' => ['wallet', 'Configurações financeiras'],
            ];
            ?>
    <!doctype html>
    <html lang="pt-br">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title) ?> · Meu Fichário</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>

    <body>
        <div class="app">
            <aside class="sidebar"><a class="logo" href="index.php"><span class="logo-icon">mf</span><span><b>meu fichário</b><small>GESTÃO DE REVENDA</small></span></a>
                <div class="nav-label">MENU PRINCIPAL</div>
                <nav>
                    <?php foreach ($nav as $key => $item): ?><a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="index.php?page=<?= $key ?>"><span class="nav-icon"><?= icon($item[0]) ?></span><?= e($item[1]) ?></a><?php endforeach; ?>
                </nav>
                <div class="sidebar-bottom">
                    <div class="user-mini">
                        <div class="avatar"><?= e(mb_substr(current_user()['nome'], 0, 1)) ?></div>
                        <div><b><?= e(current_user()['nome']) ?></b><small>Administrador</small></div>
                    </div><a class="nav-link" href="index.php?page=logout"><span class="nav-icon"><?= icon('log-out') ?></span>Sair</a>
                </div>
            </aside>
            <main class="main">
                <header class="topbar">
                    <div><span class="eyebrow">MEU FICHÁRIO / <?= e(strtoupper($page)) ?></span>
                        <h1><?= e($title) ?></h1>
                        <p class="muted"><?= e($subtitle) ?></p>
                    </div>
                    <div class="top-user"><span class="status-dot"></span> Sistema ativo <div class="avatar"><?= e(mb_substr(current_user()['nome'], 0, 1)) ?></div>
                    </div>
                </header>
                <section class="content"><?php show_flash(); ?>
                <?php }
            function layout_end(): void
            {
                echo '</section><footer class="footer">Meu Fichário <span>·</span> Organização simples, resultados melhores.</footer></main></div><script src="assets/app.js"></script></body></html>';
            }
            function icon(string $name): string
            {
                $paths = [
                    'layout-dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
                    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
                    'shopping-bag' => '<path d="M6 7h12l1 14H5L6 7Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
                    'package' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9"/>',
                    'wallet' => '<rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 8h18M16 14h2"/>',
                    'calendar-clock' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><circle cx="12" cy="16" r="4"/><path d="M12 14v2l1.5 1"/>',
                    'tags' => '<path d="M20 13 11 22l-9-9V4h9l9 9Z"/><circle cx="7" cy="8" r="1"/>',
                    'notebook-pen' => '<path d="M12 20H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h10"/><path d="M8 7h4M8 11h3M16 5l3-3 3 3-9 9-4 1 1-4 6-6Z"/>',
                    'user-round-cog' => '<circle cx="10" cy="8" r="4"/><path d="M3 21a7 7 0 0 1 14 0M19 8v4m-2-2h4"/>',
                    'log-out' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
                ];
                return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    switch ($_POST['action'] ?? '') {
                        case 'client_save':
                            $id = (int)($_POST['id'] ?? 0);
                            $data = [trim($_POST['nome']), trim($_POST['telefone'] ?? ''), trim($_POST['whatsapp'] ?? ''), trim($_POST['email'] ?? ''), trim($_POST['cidade'] ?? ''), trim($_POST['uf'] ?? ''), $_POST['data_nascimento'] ?: null, trim($_POST['preferencias'] ?? ''), trim($_POST['observacoes'] ?? '')];
                            if ($id) {
                                $data[] = $id;
                                $pdo->prepare('UPDATE clientes SET nome=?,telefone=?,whatsapp=?,email=?,cidade=?,uf=?,data_nascimento=?,preferencias=?,observacoes=? WHERE id=?')->execute($data);
                            } else {
                                $pdo->prepare('INSERT INTO clientes (nome,telefone,whatsapp,email,cidade,uf,data_nascimento,preferencias,observacoes) VALUES (?,?,?,?,?,?,?,?,?)')->execute($data);
                            }
                            flash('Cliente salvo com sucesso.');
                            redirect('clientes');
                        case 'brand_save':
                            $id = (int)($_POST['id'] ?? 0);
                            $data = [trim($_POST['nome']), (float)$_POST['percentual_lucro']];
                            if ($id) {
                                $data[] = $id;
                                $pdo->prepare('UPDATE marcas SET nome=?,percentual_lucro=? WHERE id=?')->execute($data);
                            } else $pdo->prepare('INSERT INTO marcas(nome,percentual_lucro) VALUES(?,?)')->execute($data);
                            flash('Marca salva com sucesso.');
                            redirect('marcas');
                        case 'product_save':
                            $id = (int)($_POST['id'] ?? 0);
                            $data = [(int)$_POST['marca_id'], trim($_POST['nome']), trim($_POST['codigo'] ?? ''), (float)$_POST['preco_padrao']];
                            if ($id) {
                                $data[] = $id;
                                $pdo->prepare('UPDATE produtos SET marca_id=?,nome=?,codigo=?,preco_padrao=? WHERE id=?')->execute($data);
                            } else $pdo->prepare('INSERT INTO produtos(marca_id,nome,codigo,preco_padrao) VALUES(?,?,?,?)')->execute($data);
                            flash('Produto salvo com sucesso.');
                            redirect('produtos');
                        case 'payment_save':
                            $pdo->prepare('INSERT INTO pagamentos(cliente_id,venda_id,forma_pagamento_id,data_pagamento,valor,observacao) VALUES(?,?,?,?,?,?)')->execute([(int)$_POST['cliente_id'], ($_POST['venda_id'] ?? '') !== '' ? (int)$_POST['venda_id'] : null, (int)$_POST['forma_pagamento_id'], $_POST['data_pagamento'], (float)$_POST['valor'], trim($_POST['observacao'] ?? '')]);
                            flash('Pagamento registrado.');
                            redirect('financeiro');
                        case 'brand_bill_save':
                            $brandId = (int)($_POST['marca_id'] ?? 0);
                            $description = trim($_POST['descricao'] ?? '');
                            $amount = filter_var($_POST['valor'] ?? null, FILTER_VALIDATE_FLOAT);
                            $dueDate = trim($_POST['data_vencimento'] ?? '');
                            if ($brandId < 1 || $description === '' || $amount === false || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                                throw new RuntimeException('Informe a marca, a descrição, um valor válido e a data de vencimento.');
                            }
                            $pdo->prepare('INSERT INTO boletos_marcas (marca_id, descricao, valor, data_vencimento, status) VALUES (?,?,?,?,?)')
                                ->execute([$brandId, $description, $amount, $dueDate, 'pendente']);
                            flash('Boleto cadastrado. O vencimento já está sendo acompanhado.');
                            redirect('boletos');
                        case 'brand_bill_paid':
                            $billId = (int)($_POST['boleto_id'] ?? 0);
                            $paidDate = trim($_POST['data_pagamento'] ?? date('Y-m-d'));
                            if ($billId < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidDate)) {
                                throw new RuntimeException('Informe uma data de pagamento válida.');
                            }
                            $stmt = $pdo->prepare("UPDATE boletos_marcas SET status='pago', data_pagamento=? WHERE id=? AND status<>'pago'");
                            $stmt->execute([$paidDate, $billId]);
                            flash('Boleto marcado como pago.');
                            redirect('boletos');
                        case 'brand_bill_unpay':
                            $pdo->prepare("UPDATE boletos_marcas SET status='pendente', data_pagamento=NULL WHERE id=?")->execute([(int)($_POST['boleto_id'] ?? 0)]);
                            flash('Boleto voltou para pendente.');
                            redirect('boletos');
                        case 'note_save':
                            $pdo->prepare('INSERT INTO anotacoes(cliente_id,usuario_id,texto) VALUES(?,?,?)')->execute([(int)$_POST['cliente_id'], current_user()['id'], trim($_POST['texto'])]);
                            flash('Anotação adicionada.');
                            redirect('anotacoes');
                        case 'withdrawal_save':
                            $withdrawalDate = trim($_POST['data_retirada'] ?? '');
                            $withdrawalValue = filter_var($_POST['valor'] ?? null, FILTER_VALIDATE_FLOAT);
                            $withdrawalMonth = trim($_POST['mes'] ?? date('Y-m'));
                            if (
                                !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $withdrawalMonth) ||
                                !$withdrawalDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $withdrawalDate) ||
                                substr($withdrawalDate, 0, 7) !== $withdrawalMonth ||
                                $withdrawalValue === false || $withdrawalValue <= 0
                            ) {
                                throw new RuntimeException('Informe uma data válida dentro do mês selecionado e um valor maior que zero.');
                            }
                            $monthStartSave = $withdrawalMonth . '-01';
                            $nextMonthSave = date('Y-m-d', strtotime($monthStartSave . ' +1 month'));
                            $profitRow = query_one($pdo, 'SELECT COALESCE(SUM(i.lucro),0) lucro
                    FROM vendas v JOIN venda_itens i ON i.venda_id=v.id
                    WHERE v.data_venda >= ? AND v.data_venda < ?', [$monthStartSave, $nextMonthSave]);
                            $settingsRow = ['reserva_valor' => monthly_reserve($pdo, $monthStartSave)['valor']];
                            $alreadyRow = query_one($pdo, 'SELECT COALESCE(SUM(valor),0) total FROM retiradas WHERE data_retirada >= ? AND data_retirada < ?', [$monthStartSave, $nextMonthSave]);
                            $available = max(0, (float)$profitRow['lucro'] - (float)$settingsRow['reserva_valor'] - (float)$alreadyRow['total']);
                            if ((float)$withdrawalValue > $available + 0.0001) {
                                throw new RuntimeException('O valor informado ultrapassa o lucro disponível após a reserva. Disponível: ' . money($available));
                            }
                            $pdo->prepare('INSERT INTO retiradas(usuario_id,data_retirada,valor,observacao) VALUES(?,?,?,?)')
                                ->execute([current_user()['id'], $withdrawalDate, $withdrawalValue, trim($_POST['observacao'] ?? '') ?: null]);
                            flash('Retirada registrada com sucesso.');
                            redirect('dashboard', ['mes' => $withdrawalMonth]);
                        case 'reserve_month_save':
                            $reserveMonth = trim($_POST['mes'] ?? '');
                            $reserveValue = filter_var($_POST['reserva_mes'] ?? null, FILTER_VALIDATE_FLOAT);
                            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $reserveMonth) || $reserveValue === false || $reserveValue < 0) {
                                throw new RuntimeException('Informe um mês válido e uma reserva igual ou maior que zero.');
                            }
                            $pdo->prepare('INSERT INTO reservas_mensais(mes,valor) VALUES(?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)')
                                ->execute([$reserveMonth . '-01', $reserveValue]);
                            flash('Reserva do mês salva.');
                            redirect('dashboard', ['mes' => $reserveMonth]);
                        case 'financial_settings_save':
                            $withdrawalPercent = filter_var($_POST['withdrawal_percent'] ?? null, FILTER_VALIDATE_FLOAT);
                            $reserveAmount = filter_var($_POST['reserve_custom_amount'] ?? null, FILTER_VALIDATE_FLOAT);
                            if (
                                $withdrawalPercent === false || $withdrawalPercent < 0 || $withdrawalPercent > 100 ||
                                $reserveAmount === false || $reserveAmount < 0
                            ) {
                                throw new RuntimeException('Informe uma porcentagem entre 0 e 100 e uma reserva igual ou maior que zero.');
                            }
                            $pdo->prepare("UPDATE configuracoes_financeiras
                    SET calculo_lucro='marca', retirada_tipo='percent', retirada_percentual=?,
                        reserva_tipo='custom', reserva_valor=?
                    WHERE id=1")->execute([$withdrawalPercent, $reserveAmount]);
                            flash('Configurações financeiras atualizadas.');
                            redirect('configuracoes');
                        case 'user_save':
                            $pdo->prepare('INSERT INTO usuarios(nome,email,senha_hash) VALUES(?,?,?)')->execute([trim($_POST['nome']), trim($_POST['email']), password_hash($_POST['senha'], PASSWORD_DEFAULT)]);
                            flash('Usuário criado.');
                            redirect('usuarios');
                    }
                } catch (Throwable $ex) {
                    flash('Não foi possível salvar. Verifique os dados e se não existe um registro duplicado. ' . $ex->getMessage(), 'error');
                    redirect($page, (in_array($_POST['action'] ?? '', ['withdrawal_save', 'reserve_month_save'], true) && !empty($_POST['mes'])) ? ['mes' => $_POST['mes']] : []);
                }
            }
            if (isset($_GET['delete'], $_GET['id'])) {
                $tables = ['clientes' => 'clientes', 'marcas' => 'marcas', 'produtos' => 'produtos'];
                if (isset($tables[$page])) {
                    try {
                        $pdo->prepare("DELETE FROM {$tables[$page]} WHERE id=?")->execute([(int)$_GET['id']]);
                        flash('Registro excluído.');
                    } catch (Throwable $ex) {
                        flash('Não foi possível excluir: o registro pode estar vinculado a vendas.', 'error');
                    }
                }
                redirect($page);
            }

            layout_start($pdo, $page);

            if ($page === 'dashboard') {
                // O painel abre no mês atual; o filtro permite consultar qualquer mês.
                $selectedMonth = trim($_GET['mes'] ?? date('Y-m'));
                if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) $selectedMonth = date('Y-m');
                $monthStart = $selectedMonth . '-01';
                $nextMonthStart = date('Y-m-d', strtotime($monthStart . ' +1 month'));
                $previousMonthStart = date('Y-m-d', strtotime($monthStart . ' -1 month'));
                $today = date('Y-m-d');
                $nextSevenDays = date('Y-m-d', strtotime('+7 days'));

                $clients = (int)$pdo->query('SELECT COUNT(*) FROM clientes WHERE ativo=1')->fetchColumn();
                $month = query_one($pdo, "SELECT COUNT(DISTINCT v.id) quantidade,
            COALESCE(SUM(i.total),0) faturamento,
            COALESCE(SUM(i.lucro),0) lucro
        FROM vendas v LEFT JOIN venda_itens i ON i.venda_id=v.id
        WHERE v.data_venda >= ? AND v.data_venda < ?", [$monthStart, $nextMonthStart]);
                $previous = query_one($pdo, "SELECT COUNT(DISTINCT v.id) quantidade,
            COALESCE(SUM(i.total),0) faturamento,
            COALESCE(SUM(i.lucro),0) lucro
        FROM vendas v LEFT JOIN venda_itens i ON i.venda_id=v.id
        WHERE v.data_venda >= ? AND v.data_venda < ?", [$previousMonthStart, $monthStart]);
                $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE data_pagamento >= ? AND data_pagamento < ?');
                $paidStmt->execute([$monthStart, $nextMonthStart]);
                $paid = (float)$paidStmt->fetchColumn();
                $balance = (float)$pdo->query('SELECT COALESCE(SUM(saldo),0) FROM vw_saldo_clientes')->fetchColumn();

                $settings = query_one($pdo, 'SELECT retirada_percentual,reserva_valor FROM configuracoes_financeiras WHERE id=1')
                    ?: ['retirada_percentual' => 0, 'reserva_valor' => 0];
                $grossProfit = (float)$month['lucro'];
                $withdrawalSuggested = $grossProfit * (float)$settings['retirada_percentual'] / 100;
                $withdrawalRows = query_all($pdo, 'SELECT r.*,u.nome usuario FROM retiradas r LEFT JOIN usuarios u ON u.id=r.usuario_id
        WHERE r.data_retirada >= ? AND r.data_retirada < ? ORDER BY r.data_retirada DESC,r.id DESC', [$monthStart, $nextMonthStart]);
                $withdrawalTotal = array_sum(array_map(fn($r) => (float)$r['valor'], $withdrawalRows));
                $monthReserve = monthly_reserve($pdo, $monthStart);
                $reserve = $monthReserve['valor'];
                $remainingProfit = $grossProfit - $withdrawalTotal - $reserve;
                $withdrawalAvailable = max(0, $remainingProfit);
                $averageTicket = (int)$month['quantidade'] > 0 ? (float)$month['faturamento'] / (int)$month['quantidade'] : 0;

                $recent = query_all($pdo, 'SELECT v.id,v.data_venda,c.nome,COALESCE(SUM(i.total),0) total
        FROM vendas v JOIN clientes c ON c.id=v.cliente_id LEFT JOIN venda_itens i ON i.venda_id=v.id
        WHERE v.data_venda >= ? AND v.data_venda < ?
        GROUP BY v.id,v.data_venda,c.nome ORDER BY v.data_venda DESC,v.id DESC LIMIT 6', [$monthStart, $nextMonthStart]);
                $birthdays = query_all($pdo, 'SELECT nome,data_nascimento FROM clientes WHERE ativo=1 AND MONTH(data_nascimento)=MONTH(?) ORDER BY DAY(data_nascimento) LIMIT 6', [$monthStart]);

                $topProducts = query_all($pdo, "SELECT i.descricao, m.nome marca, SUM(i.quantidade) unidades,
            SUM(i.total) faturamento, SUM(i.lucro) lucro
        FROM venda_itens i JOIN vendas v ON v.id=i.venda_id JOIN marcas m ON m.id=i.marca_id
        WHERE v.data_venda >= ? AND v.data_venda < ?
        GROUP BY i.descricao,m.nome ORDER BY unidades DESC, lucro DESC LIMIT 5", [$monthStart, $nextMonthStart]);
                // Quantidade vendida e comissão (lucro) por marca no mês selecionado.
                $brandSales = query_all($pdo, "SELECT m.nome marca, SUM(i.quantidade) unidades,
            SUM(i.total) faturamento, SUM(i.lucro) comissao
        FROM venda_itens i JOIN vendas v ON v.id=i.venda_id JOIN marcas m ON m.id=i.marca_id
        WHERE v.data_venda >= ? AND v.data_venda < ?
        GROUP BY m.id,m.nome ORDER BY comissao DESC, unidades DESC", [$monthStart, $nextMonthStart]);
                $brandUnitsTotal = array_sum(array_map(fn($b) => (int)$b['unidades'], $brandSales));
                $brandCommissionTotal = array_sum(array_map(fn($b) => (float)$b['comissao'], $brandSales));

                $topClients = query_all($pdo, "SELECT c.id,c.nome,COUNT(DISTINCT v.id) pedidos,
            COALESCE(SUM(i.total),0) total
        FROM clientes c JOIN vendas v ON v.cliente_id=c.id JOIN venda_itens i ON i.venda_id=v.id
        WHERE v.data_venda >= ? AND v.data_venda < ?
        GROUP BY c.id,c.nome ORDER BY total DESC LIMIT 5", [$monthStart, $nextMonthStart]);

                // Atribui recebimentos à venda somente quando o pagamento foi vinculado a ela.
                // Pagamentos lançados "por conta" continuam refletidos no saldo geral do cliente.
                $receivables = query_all($pdo, "SELECT v.id,v.data_vencimento,c.nome cliente,
            GREATEST(COALESCE(SUM(i.total),0)-COALESCE(pg.pago,0),0) aberto
        FROM vendas v JOIN clientes c ON c.id=v.cliente_id
        LEFT JOIN venda_itens i ON i.venda_id=v.id
        LEFT JOIN (SELECT venda_id,SUM(valor) pago FROM pagamentos WHERE venda_id IS NOT NULL GROUP BY venda_id) pg ON pg.venda_id=v.id
        WHERE v.data_vencimento IS NOT NULL AND v.data_vencimento <= ?
        GROUP BY v.id,v.data_vencimento,c.nome,pg.pago
        HAVING aberto > 0 ORDER BY v.data_vencimento ASC LIMIT 8", [$nextSevenDays]);
                $overdueTotal = 0.0;
                $dueSoonTotal = 0.0;
                $overdueCount = 0;
                $dueSoonCount = 0;
                foreach ($receivables as $r) {
                    if ($r['data_vencimento'] < $today) {
                        $overdueTotal += (float)$r['aberto'];
                        $overdueCount++;
                    } else {
                        $dueSoonTotal += (float)$r['aberto'];
                        $dueSoonCount++;
                    }
                }

                $monthlyRows = query_all($pdo, "SELECT DATE_FORMAT(v.data_venda,'%Y-%m') mes,COALESCE(SUM(i.total),0) total
        FROM vendas v LEFT JOIN venda_itens i ON i.venda_id=v.id
        WHERE v.data_venda >= ? AND v.data_venda < ?
        GROUP BY DATE_FORMAT(v.data_venda,'%Y-%m') ORDER BY mes", [date('Y-m-d', strtotime($monthStart . ' -5 months')), $nextMonthStart]);
                $monthlyMap = [];
                foreach ($monthlyRows as $row) $monthlyMap[$row['mes']] = (float)$row['total'];
                $monthlyChart = [];
                for ($i = 5; $i >= 0; $i--) {
                    $key = date('Y-m', strtotime($monthStart . " -{$i} months"));
                    $monthlyChart[] = ['label' => date('M/y', strtotime($key . '-01')), 'total' => $monthlyMap[$key] ?? 0];
                }
                $chartMax = max(array_merge([1], array_column($monthlyChart, 'total')));
                $salesChange = (float)$previous['faturamento'] > 0 ? (((float)$month['faturamento'] - (float)$previous['faturamento']) / (float)$previous['faturamento']) * 100 : null;
                $profitChange = (float)$previous['lucro'] > 0 ? (((float)$month['lucro'] - (float)$previous['lucro']) / (float)$previous['lucro']) * 100 : null;
                $monthsPt = [1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril', 5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto', 9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'];
                $monthLabel = $monthsPt[(int)date('n', strtotime($monthStart))] . ' de ' . date('Y', strtotime($monthStart));
                ?>
                    <div class="dashboard-heading">
                        <div><span class="eyebrow">RESUMO FINANCEIRO</span>
                            <h2><?= e($monthLabel) ?></h2>
                            <p>Resultados do mês selecionado, comparados ao mês anterior.</p>
                        </div>
                        <div class="dashboard-actions">
                            <form method="get" class="month-filter"><input type="hidden" name="page" value="dashboard"><label for="dashboardMonth">Mês de referência</label><input id="dashboardMonth" type="month" name="mes" value="<?= e($selectedMonth) ?>"><button class="btn secondary" type="submit">Filtrar</button></form><a class="btn primary" href="index.php?page=vendas&new=1">+ Nova venda</a>
                        </div>
                    </div>
                    <div class="grid stats dashboard-stats">
                        <article class="stat-card"><span class="stat-icon lavender"><?= icon('shopping-bag') ?></span><small>Faturamento do mês</small><strong><?= money($month['faturamento']) ?></strong><em><?= $month['quantidade'] ?> vendas registradas</em></article>
                        <article class="stat-card"><span class="stat-icon green"><?= icon('wallet') ?></span><small>Lucro bruto</small><strong class="positive"><?= money($grossProfit) ?></strong><em>Calculado pela margem de cada marca</em></article>
                        <article class="stat-card"><span class="stat-icon rose"><?= icon('users') ?></span><small>Retiradas realizadas</small><strong><?= money($withdrawalTotal) ?></strong><em>Estimativa configurada: <?= money($withdrawalSuggested) ?></em></article>
                        <article class="stat-card"><span class="stat-icon sand"><?= icon('tags') ?></span><small>Reserva personalizada</small><strong><?= money($reserve) ?></strong><em><?= $monthReserve['definida'] ? 'Definida para este mês' : 'Padrão das configurações' ?></em></article>
                    </div>
                    <div class="grid financial-highlight">
                        <article class="profit-card">
                            <div><small>LUCRO RESTANTE ESTIMADO</small><strong class="<?= ($remainingProfit >= 0 ? '' : 'negative') ?>"><?= money($remainingProfit) ?></strong><span>Lucro bruto menos retiradas registradas e reserva</span></div>
                            <div class="profit-breakdown"><span>Lucro bruto <b><?= money($grossProfit) ?></b></span><span>Retiradas realizadas <b><?= money($withdrawalTotal) ?></b></span><span>Reserva do mês <b><?= money($reserve) ?></b></span></div>
                        </article>
                        <article class="panel compact-stat"><small>Ticket médio</small><strong><?= money($averageTicket) ?></strong><span>Valor médio por venda neste mês</span>
                            <hr><small>Recebido neste mês</small><strong><?= money($paid) ?></strong><span>Pagamentos registrados</span>
                        </article>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Reserva do mês</h2>
                                <p>Valor separado em <?= e($monthLabel) ?>. Alterar aqui não muda os outros meses.</p>
                            </div><span class="soft-pill"><?= $monthReserve['definida'] ? 'Definida' : 'Usando o padrão' ?></span>
                        </div>
                        <form method="post" class="form-grid compact">
                            <?= csrf_field() ?><input type="hidden" name="action" value="reserve_month_save"><input type="hidden" name="mes" value="<?= e($selectedMonth) ?>">
                            <label>Reserva do mês (R$)<input type="number" name="reserva_mes" min="0" step="0.01" required value="<?= e(number_format($reserve, 2, '.', '')) ?>"></label>
                            <div class="form-actions"><button class="btn primary" type="submit">Salvar reserva do mês</button></div>
                        </form>
                    </div>
                    <div class="panel withdrawal-panel">
                        <div class="panel-head">
                            <div>
                                <h2>Minha retirada</h2>
                                <p>Registre quando transferir ou retirar dinheiro da revenda.</p>
                            </div><span class="soft-pill">Disponível: <?= money($withdrawalAvailable) ?></span>
                        </div>
                        <div class="withdrawal-summary">
                            <div><small>Retirada sugerida (<?= number_format((float)$settings['retirada_percentual'], 2, ',', '') ?>%)</small><b><?= money($withdrawalSuggested) ?></b></div>
                            <div><small>Já retirado neste mês</small><b><?= money($withdrawalTotal) ?></b></div>
                            <div><small>Lucro restante após retiradas e reserva</small><b class="<?= ($remainingProfit >= 0 ? 'positive' : 'negative') ?>"><?= money($remainingProfit) ?></b></div>
                        </div>
                        <form method="post" class="form-grid compact withdrawal-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="withdrawal_save"><input type="hidden" name="mes" value="<?= e($selectedMonth) ?>">
                            <label>Data da retirada<input type="date" name="data_retirada" value="<?= e(max($monthStart, min(date('Y-m-d'), date('Y-m-d', strtotime($nextMonthStart . ' -1 day'))))) ?>" min="<?= e($monthStart) ?>" max="<?= e(date('Y-m-d', strtotime($nextMonthStart . ' -1 day'))) ?>" required></label>
                            <label>Valor retirado (R$)<input type="number" name="valor" min=".01" max="<?= e(number_format($withdrawalAvailable, 2, '.', '')) ?>" step=".01" value="<?= e(number_format(min($withdrawalSuggested, $withdrawalAvailable), 2, '.', '')) ?>" required></label>
                            <label class="span-2">Observação (opcional)<input name="observacao" maxlength="255" placeholder="Ex.: transferência para conta pessoal"></label>
                            <div class="form-actions span-2"><button class="btn primary" type="submit" <?= ($withdrawalAvailable <= 0 ? 'disabled' : '') ?>>Registrar retirada</button><small class="muted">O lançamento só será salvo após clicar no botão. O sistema não movimenta dinheiro.</small></div>
                        </form>
                        <div class="table-wrap withdrawal-history">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Registrado por</th>
                                        <th>Observação</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($withdrawalRows as $wr): ?><tr>
                                            <td><?= date('d/m/Y', strtotime($wr['data_retirada'])) ?></td>
                                            <td><?= e($wr['usuario'] ?? 'Usuário removido') ?></td>
                                            <td><?= e($wr['observacao'] ?? '—') ?></td>
                                            <td class="amount"><?= money($wr['valor']) ?></td>
                                        </tr><?php endforeach; ?>
                                    <?php if (!$withdrawalRows): ?><tr>
                                            <td colspan="4" class="empty">Nenhuma retirada registrada neste mês.</td>
                                        </tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="grid comparison-grid">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Comparativo mensal</h2>
                                    <p>Mês selecionado em relação ao mês anterior</p>
                                </div><span class="soft-pill">Mês a mês</span>
                            </div>
                            <div class="comparison-row">
                                <div><small>Faturamento</small><b><?= money($month['faturamento']) ?></b><span class="comparison-delta <?= ($salesChange === null ? 'neutral' : ($salesChange >= 0 ? 'up' : 'down')) ?>"><?= $salesChange === null ? 'Sem base anterior' : (($salesChange >= 0 ? '+' : '') . number_format($salesChange, 1, ',', '') . '%') ?></span></div>
                                <div><small>Mês anterior</small><b><?= money($previous['faturamento']) ?></b></div>
                            </div>
                            <div class="comparison-row">
                                <div><small>Lucro bruto</small><b><?= money($month['lucro']) ?></b><span class="comparison-delta <?= ($profitChange === null ? 'neutral' : ($profitChange >= 0 ? 'up' : 'down')) ?>"><?= $profitChange === null ? 'Sem base anterior' : (($profitChange >= 0 ? '+' : '') . number_format($profitChange, 1, ',', '') . '%') ?></span></div>
                                <div><small>Mês anterior</small><b><?= money($previous['lucro']) ?></b></div>
                            </div>
                        </article>
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Faturamento recente</h2>
                                    <p>Seis meses até o período selecionado</p>
                                </div>
                            </div>
                            <div class="dashboard-bars"><?php foreach ($monthlyChart as $bar): ?><div class="dashboard-bar-col"><b><?= money($bar['total']) ?></b>
                                        <div class="dashboard-bar-track"><span style="height:<?= max(2, ((float)$bar['total'] / $chartMax) * 100) ?>%"></span></div><small><?= e($bar['label']) ?></small>
                                    </div><?php endforeach; ?></div>
                        </article>
                    </div>
                    <div class="grid">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Vendas e comissão por marca</h2>
                                    <p>Quantidade vendida e quanto você ganha de comissão no mês selecionado</p>
                                </div><a class="text-link" href="index.php?page=marcas">Ver marcas</a>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Marca</th>
                                            <th>Qtd. vendida</th>
                                            <th>Faturamento</th>
                                            <th>Comissão</th>
                                            <th>Você ganha</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($brandSales as $b):
                                                $brandRate = (float)$b['faturamento'] > 0 ? ((float)$b['comissao'] / (float)$b['faturamento']) * 100 : 0; ?><tr>
                                                <td><b><?= e($b['marca']) ?></b></td>
                                                <td><?= number_format((int)$b['unidades'], 0, ',', '.') ?></td>
                                                <td><?= money($b['faturamento']) ?></td>
                                                <td><?= number_format($brandRate, 2, ',', '.') ?>%</td>
                                                <td class="positive"><b><?= money($b['comissao']) ?></b></td>
                                            </tr><?php endforeach; ?><?php if (!$brandSales): ?><tr>
                                                <td colspan="5" class="empty">Ainda não há vendas por marca neste mês.</td>
                                            </tr><?php else: ?><tr>
                                                <td><b>Total</b></td>
                                                <td><b><?= number_format($brandUnitsTotal, 0, ',', '.') ?></b></td>
                                                <td><b><?= money($month['faturamento']) ?></b></td>
                                                <td></td>
                                                <td class="positive"><b><?= money($brandCommissionTotal) ?></b></td>
                                            </tr><?php endif; ?></tbody>
                                </table>
                            </div>
                        </article>
                    </div>
                    <div class="grid two-panels dashboard-lists">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Produtos mais vendidos</h2>
                                    <p>Ranking do mês selecionado por quantidade</p>
                                </div><a class="text-link" href="index.php?page=produtos">Ver produtos</a>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Produto / marca</th>
                                            <th>Unidades</th>
                                            <th>Faturamento</th>
                                            <th>Lucro</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($topProducts as $p): ?><tr>
                                                <td><b><?= e($p['descricao']) ?></b><span class="subcell"><?= e($p['marca']) ?></span></td>
                                                <td><?= number_format((int)$p['unidades'], 0, ',', '.') ?></td>
                                                <td><?= money($p['faturamento']) ?></td>
                                                <td class="positive"><?= money($p['lucro']) ?></td>
                                            </tr><?php endforeach; ?><?php if (!$topProducts): ?><tr>
                                                <td colspan="4" class="empty">Ainda não há produtos vendidos neste mês.</td>
                                            </tr><?php endif; ?></tbody>
                                </table>
                            </div>
                        </article>
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Clientes em destaque</h2>
                                    <p>Maiores compras no mês selecionado</p>
                                </div><a class="text-link" href="index.php?page=clientes">Ver clientes</a>
                            </div><?php foreach ($topClients as $c): ?><div class="debt-row"><span><?= e($c['nome']) ?><small class="subcell"><?= $c['pedidos'] ?> pedido(s)</small></span><b><?= money($c['total']) ?></b></div><?php endforeach; ?><?php if (!$topClients): ?><p class="empty">Nenhuma compra registrada neste mês.</p><?php endif; ?>
                        </article>
                    </div>
                    <div class="grid two-panels dashboard-lists">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Contas vencidas e a vencer</h2>
                                    <p>Vencimentos até os próximos 7 dias</p>
                                </div><a class="text-link" href="index.php?page=financeiro">Abrir financeiro</a>
                            </div>
                            <div class="receivable-summary">
                                <div><small>Vencidas</small><b class="negative"><?= money($overdueTotal) ?></b><span><?= $overdueCount ?> venda(s) no recorte</span></div>
                                <div><small>Próximos 7 dias</small><b><?= money($dueSoonTotal) ?></b><span><?= $dueSoonCount ?> venda(s) no recorte</span></div>
                            </div>
                            <?php foreach ($receivables as $r): ?><div class="debt-row"><span><?= e($r['cliente']) ?><small class="subcell">Venda #<?= $r['id'] ?> · <?= date('d/m/Y', strtotime($r['data_vencimento'])) ?></small></span><b class="<?= ($r['data_vencimento'] < $today ? 'negative' : '') ?>"><?= money($r['aberto']) ?></b></div><?php endforeach; ?>
                            <?php if (!$receivables): ?><p class="empty">Nenhum vencimento em aberto até os próximos 7 dias.</p><?php endif; ?>
                            <p class="dashboard-note">Os valores por venda consideram pagamentos vinculados à venda. Pagamentos lançados sem vínculo são considerados apenas no saldo geral do cliente.</p>
                        </article>
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Resumo de recebíveis</h2>
                                    <p>Posição geral da carteira de clientes</p>
                                </div><span class="soft-pill">Todos os períodos</span>
                            </div>
                            <div class="receivable-total"><small>Saldo total em aberto</small><strong><?= money($balance) ?></strong><span>Compras menos pagamentos registrados</span></div>
                            <div class="birthday-divider"></div>
                            <div class="panel-head birthday-head">
                                <div>
                                    <h2>Aniversariantes</h2>
                                    <p>Clientes que fazem aniversário no mês selecionado</p>
                                </div><span class="soft-pill"><?= count($birthdays) ?> pessoas</span>
                            </div><?php foreach ($birthdays as $b): ?><div class="birthday-row">
                                    <div class="avatar pale"><?= e(mb_substr($b['nome'], 0, 1)) ?></div>
                                    <div><b><?= e($b['nome']) ?></b><small><?= date('d/m', strtotime($b['data_nascimento'])) ?></small></div>
                                </div><?php endforeach; ?><?php if (!$birthdays): ?><p class="empty">Nenhum aniversário neste mês.</p><?php endif; ?>
                        </article>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Vendas recentes</h2>
                                <p>Pedidos cadastrados no mês selecionado</p>
                            </div><a class="text-link" href="index.php?page=vendas">Ver todas</a>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Pedido</th>
                                        <th>Cliente</th>
                                        <th>Data</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody><?php foreach ($recent as $r): ?><tr>
                                            <td>#<?= e($r['id']) ?></td>
                                            <td><?= e($r['nome']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($r['data_venda'])) ?></td>
                                            <td class="amount"><?= money($r['total']) ?></td>
                                        </tr><?php endforeach; ?><?php if (!$recent): ?><tr>
                                            <td colspan="4" class="empty">Nenhuma venda cadastrada neste mês.</td>
                                        </tr><?php endif; ?></tbody>
                            </table>
                        </div>
                    </div>
                <?php
            } elseif ($page === 'clientes') {
                $edit = isset($_GET['edit']) ? query_one($pdo, 'SELECT * FROM clientes WHERE id=?', [(int)$_GET['edit']]) : false;
                $list = query_all($pdo, 'SELECT c.*,s.saldo FROM clientes c LEFT JOIN vw_saldo_clientes s ON s.cliente_id=c.id WHERE c.ativo=1 ORDER BY c.nome');
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2><?= $edit ? 'Editar cliente' : 'Novo cliente' ?></h2>
                                <p>Preencha os dados principais do fichário.</p>
                            </div><span class="soft-pill"><?= count($list) ?> cadastrados</span>
                        </div>
                        <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="client_save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>"><label class="span-2">Nome completo *<input name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></label><label>Telefone<input name="telefone" value="<?= e($edit['telefone'] ?? '') ?>"></label><label>WhatsApp<input name="whatsapp" value="<?= e($edit['whatsapp'] ?? '') ?>"></label><label>E-mail<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label><label>Data de nascimento<input type="date" name="data_nascimento" value="<?= e($edit['data_nascimento'] ?? '') ?>"></label><label>Cidade<input name="cidade" value="<?= e($edit['cidade'] ?? '') ?>"></label><label>UF<input maxlength="2" name="uf" value="<?= e($edit['uf'] ?? '') ?>"></label><label class="span-2">Preferências<textarea name="preferencias" rows="2"><?= e($edit['preferencias'] ?? '') ?></textarea></label><label class="span-2">Observações<textarea name="observacoes" rows="2"><?= e($edit['observacoes'] ?? '') ?></textarea></label>
                            <div class="form-actions span-2"><button class="btn primary">Salvar cliente</button><?php if ($edit): ?><a class="btn secondary" href="index.php?page=clientes">Cancelar edição</a><?php endif; ?></div>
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
                                            <td class="actions"><a href="index.php?page=clientes&edit=<?= $c['id'] ?>">Editar</a><a class="danger-link" onclick="return confirm('Excluir este cliente?')" href="index.php?page=clientes&delete=1&id=<?= $c['id'] ?>">Excluir</a></td>
                                        </tr><?php endforeach; ?><?php if (!$list): ?><tr>
                                            <td colspan="5" class="empty">Seu fichário ainda está vazio.</td>
                                        </tr><?php endif; ?></tbody>
                            </table>
                        </div>
                    </div>
                <?php
            } elseif ($page === 'marcas') {
                $list = query_all($pdo, 'SELECT * FROM marcas ORDER BY nome');
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Cadastrar marca</h2>
                                <p>Defina o percentual de lucro utilizado nos itens vendidos.</p>
                            </div>
                        </div>
                        <form method="post" class="form-grid compact"><?= csrf_field() ?><input type="hidden" name="action" value="brand_save"><label>Nome da marca<input name="nome" required placeholder="Ex.: Natura"></label><label>Percentual de lucro (%)<input type="number" step=".01" min="0" max="999.99" name="percentual_lucro" value="30" required></label>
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
                                            <td class="actions"><a class="danger-link" onclick="return confirm('Excluir marca?')" href="index.php?page=marcas&delete=1&id=<?= $m['id'] ?>">Excluir</a></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
                <?php
            } elseif ($page === 'produtos') {
                $brands = query_all($pdo, 'SELECT id,nome FROM marcas WHERE ativa=1 ORDER BY nome');
                $list = query_all($pdo, 'SELECT p.*,m.nome marca FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.ativo=1 ORDER BY p.nome');
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Novo produto</h2>
                                <p>Cadastre produtos para agilizar o lançamento das vendas.</p>
                            </div>
                        </div>
                        <form method="post" class="form-grid compact"><?= csrf_field() ?><input type="hidden" name="action" value="product_save"><label>Marca<select name="marca_id" required>
                                    <option value="">Selecione</option><?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?>
                                </select></label><label>Nome do produto<input name="nome" required></label><label>Código<input name="codigo"></label><label>Preço padrão<input type="number" step=".01" min="0" name="preco_padrao" value="0"></label>
                            <div class="form-actions"><button class="btn primary">Salvar produto</button></div>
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
                                            <td class="actions"><a class="danger-link" onclick="return confirm('Excluir produto?')" href="index.php?page=produtos&delete=1&id=<?= $p['id'] ?>">Excluir</a></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
                    <?php
                } elseif ($page === 'vendas') {
                    $clients = query_all($pdo, 'SELECT id,nome FROM clientes WHERE ativo=1 ORDER BY nome');
                    $products = query_all($pdo, 'SELECT p.id,p.nome,p.preco_padrao,m.id marca_id,m.nome marca,m.percentual_lucro FROM produtos p JOIN marcas m ON m.id=p.marca_id WHERE p.ativo=1 AND m.ativa=1 ORDER BY p.nome');
                    if (isset($_GET['new'])) { ?>
                        <div class="panel sale-form-panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Registrar venda</h2>
                                    <p>Informe o cliente e adicione todos os produtos deste pedido.</p>
                                </div><a class="btn secondary" href="index.php?page=vendas">Voltar</a>
                            </div>
                            <?php if (!$clients): ?><div class="notice">Cadastre um cliente antes de registrar uma venda.</div><?php endif; ?>
                            <?php if (!$products): ?><div class="notice">Cadastre ao menos um produto e sua marca antes de registrar uma venda.</div><?php endif; ?>
                            <form method="post" action="sale_save.php" id="saleForm" class="form-grid compact">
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
                                <div class="form-actions span-2"><button class="btn primary" type="submit" <?= (!$clients || !$products ? 'disabled' : '') ?>>Salvar venda completa</button><a class="btn secondary" href="index.php?page=vendas">Cancelar</a></div>
                            </form>
                        </div>
                        <script>
                            window.saleProductOptions = <?= json_encode(array_map(fn($p) => ['id' => (int)$p['id'], 'label' => $p['nome'] . ' · ' . $p['marca'], 'price' => (float)$p['preco_padrao'], 'margin' => (float)$p['percentual_lucro'], 'brand' => $p['marca']], $products), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
                        </script>
                        <?php } elseif (isset($_GET['view'])) {
                        $saleId = (int)$_GET['view'];
                        $sale = query_one($pdo, 'SELECT v.*,c.nome cliente FROM vendas v JOIN clientes c ON c.id=v.cliente_id WHERE v.id=?', [$saleId]);
                        if (!$sale) {
                            echo '<div class="panel empty">Venda não encontrada.</div>';
                        } else {
                            $items = query_all($pdo, 'SELECT i.*,m.nome marca FROM venda_itens i JOIN marcas m ON m.id=i.marca_id WHERE i.venda_id=? ORDER BY i.id', [$saleId]);
                            $summary = query_one($pdo, 'SELECT COALESCE(SUM(total),0) total,COALESCE(SUM(lucro),0) lucro FROM venda_itens WHERE venda_id=?', [$saleId]);
                            $settings = query_one($pdo, 'SELECT retirada_percentual,reserva_valor FROM configuracoes_financeiras WHERE id=1') ?: ['retirada_percentual' => 0, 'reserva_valor' => 0];
                            $withdrawal = (float)$summary['lucro'] * (float)$settings['retirada_percentual'] / 100;
                            $reserve = (float)$settings['reserva_valor'];
                            $remaining = (float)$summary['lucro'] - $withdrawal - $reserve;
                        ?>
                            <div class="panel">
                                <div class="panel-head">
                                    <div>
                                        <h2>Venda #<?= $saleId ?></h2>
                                        <p><?= e($sale['cliente']) ?> · <?= date('d/m/Y', strtotime($sale['data_venda'])) ?><?= ($sale['ciclo'] ? ' · ' . e($sale['ciclo']) : '') ?></p>
                                    </div><a class="btn secondary" href="index.php?page=vendas">Voltar às vendas</a>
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
                                    <div><small>Lucro bruto</small><strong class="positive"><?= money($summary['lucro']) ?></strong></div>
                                    <div><small>Retirada (<?= number_format((float)$settings['retirada_percentual'], 2, ',', '') ?>% do lucro)</small><strong><?= money($withdrawal) ?></strong></div>
                                    <div><small>Reserva personalizada</small><strong><?= money($reserve) ?></strong></div>
                                    <div><small>Lucro restante</small><strong class="<?= ($remaining >= 0 ? 'positive' : 'negative') ?>"><?= money($remaining) ?></strong></div>
                                </div>
                                <?php if ($sale['observacao']): ?><p class="muted">Observação: <?= e($sale['observacao']) ?></p><?php endif; ?>
                            </div>
                        <?php }
                    } else {
                        $list = query_all($pdo, 'SELECT v.id,v.data_venda,v.ciclo,c.nome,COALESCE(SUM(i.total),0) total,COALESCE(SUM(i.lucro),0) lucro FROM vendas v JOIN clientes c ON c.id=v.cliente_id LEFT JOIN venda_itens i ON i.venda_id=v.id GROUP BY v.id ORDER BY v.data_venda DESC,v.id DESC'); ?>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Histórico de vendas</h2>
                                    <p>Pedidos registrados no fichário.</p>
                                </div><a class="btn primary" href="index.php?page=vendas&new=1">+ Nova venda</a>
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
                                                <td class="actions"><a href="index.php?page=vendas&view=<?= $v['id'] ?>">Ver detalhes</a></td>
                                            </tr><?php endforeach; ?><?php if (!$list): ?><tr>
                                                <td colspan="7" class="empty">Nenhuma venda cadastrada.</td>
                                            </tr><?php endif; ?></tbody>
                                </table>
                            </div>
                        </div>
                    <?php }
                } elseif ($page === 'financeiro') {

                    $clients = query_all($pdo, 'SELECT id,nome FROM clientes WHERE ativo=1 ORDER BY nome');
                    $forms = query_all($pdo, 'SELECT id,nome FROM formas_pagamento WHERE ativa=1 ORDER BY nome');
                    $payments = query_all($pdo, 'SELECT p.*,c.nome cliente,f.nome forma FROM pagamentos p JOIN clientes c ON c.id=p.cliente_id LEFT JOIN formas_pagamento f ON f.id=p.forma_pagamento_id ORDER BY p.data_pagamento DESC,p.id DESC LIMIT 100');
                    $debtors = query_all($pdo, 'SELECT * FROM vw_saldo_clientes WHERE saldo>0 ORDER BY saldo DESC');
                    ?>
                    <div class="grid two-panels">
                        <article class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Registrar pagamento</h2>
                                    <p>Registre pagamentos totais ou parciais.</p>
                                </div>
                            </div>
                            <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="payment_save"><label class="span-2">Cliente<select name="cliente_id" required>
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
                <?php
                } elseif ($page === 'boletos') {
                    $brands = query_all($pdo, 'SELECT id,nome FROM marcas WHERE ativa=1 ORDER BY nome');
                    $today = date('Y-m-d');
                    $soon = date('Y-m-d', strtotime('+7 days'));
                    // O status vencido é calculado pela data, sem alterar o registro original.
                    $bills = query_all($pdo, "SELECT b.*,m.nome marca, CASE WHEN b.status='pago' THEN 'pago' WHEN b.data_vencimento < CURDATE() THEN 'vencido' ELSE 'pendente' END status_atual FROM boletos_marcas b JOIN marcas m ON m.id=b.marca_id ORDER BY (b.status='pago'), b.data_vencimento ASC, b.id DESC");
                    $alerts = query_all($pdo, "SELECT b.id,b.descricao,b.valor,b.data_vencimento,m.nome marca,DATEDIFF(b.data_vencimento,CURDATE()) dias FROM boletos_marcas b JOIN marcas m ON m.id=b.marca_id WHERE b.status<>'pago' AND b.data_vencimento <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY b.data_vencimento ASC");
                    $pendingTotal = (float)(query_one($pdo, "SELECT COALESCE(SUM(valor),0) total FROM boletos_marcas WHERE status<>'pago' AND data_vencimento>=CURDATE()")['total'] ?? 0);
                    $overdueTotal = (float)(query_one($pdo, "SELECT COALESCE(SUM(valor),0) total FROM boletos_marcas WHERE status<>'pago' AND data_vencimento<CURDATE()")['total'] ?? 0);
                    $notificationPayload = array_map(static fn($a) => ['id' => (int)$a['id'], 'title' => 'Boleto próximo do vencimento', 'body' => $a['marca'] . ' · ' . $a['descricao'] . ' · ' . ($a['dias'] < 0 ? 'Vencido há ' . abs((int)$a['dias']) . ' dia(s)' : ((int)$a['dias'] === 0 ? 'Vence hoje' : 'Vence em ' . (int)$a['dias'] . ' dia(s)'))], $alerts);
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
                            <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="brand_bill_save">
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
                                                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="brand_bill_unpay"><input type="hidden" name="boleto_id" value="<?= $b['id'] ?>"><button class="text-link-btn" onclick="return confirm('Voltar este boleto para pendente?')">Desfazer</button></form>
                                                    </div><?php else: ?><form method="post" class="bill-pay-form"><?= csrf_field() ?><input type="hidden" name="action" value="brand_bill_paid"><input type="hidden" name="boleto_id" value="<?= $b['id'] ?>"><input type="date" name="data_pagamento" value="<?= date('Y-m-d') ?>" required><button class="btn small primary">Marcar pago</button></form><?php endif; ?></td>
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
                    <script>
                        (() => {
                            const button = document.getElementById('enableBillNotifications');
                            const payload = document.getElementById('brandBillNotifications');
                            if (!button || !payload) return;

                            const items = JSON.parse(payload.textContent || '[]');
                            const ENABLED_KEY = 'mf_bill_notifications_enabled';

                            if (!('Notification' in window)) {
                                button.disabled = true;
                                button.textContent = 'Navegador sem suporte';
                                return;
                            }

                            const updateButtonState = () => {
                                const isEnabled = localStorage.getItem(ENABLED_KEY) === '1';

                                if (Notification.permission === 'granted' && isEnabled) {
                                    button.textContent = 'Notificações ativadas';
                                    button.disabled = true; // Opcional: evita novos cliques se já estiver ativo
                                } else if (Notification.permission === 'denied') {
                                    button.textContent = 'Notificações bloqueadas';
                                }
                            };

                            const notify = () => {
                                const isEnabled = localStorage.getItem(ENABLED_KEY) === '1';
                                if (Notification.permission !== 'granted' || !isEnabled) return;

                                const day = new Date().toISOString().slice(0, 10);
                                items.forEach(item => {
                                    const key = 'mf_bill_notice_' + day + '_' + item.id;
                                    if (!localStorage.getItem(key)) {
                                        new Notification(item.title, {
                                            body: item.body,
                                            tag: 'bill-' + item.id
                                        });
                                        localStorage.setItem(key, '1');
                                    }
                                });
                            };

                            button.addEventListener('click', async () => {
                                const permission = await Notification.requestPermission();
                                if (permission === 'granted') {
                                    localStorage.setItem(ENABLED_KEY, '1');
                                    updateButtonState();
                                    notify();
                                } else {
                                    localStorage.removeItem(ENABLED_KEY);
                                    button.textContent = 'Permissão não concedida';
                                }
                            });

                            // Ao carregar a página, verifica o que já estava salvo
                            updateButtonState();
                            notify();
                        })();
                    </script>
                <?php
                } elseif ($page === 'anotacoes') {
                    $clients = query_all($pdo, 'SELECT id,nome FROM clientes WHERE ativo=1 ORDER BY nome');
                    $notes = query_all($pdo, 'SELECT a.*,c.nome cliente,u.nome usuario FROM anotacoes a JOIN clientes c ON c.id=a.cliente_id LEFT JOIN usuarios u ON u.id=a.usuario_id ORDER BY a.criado_em DESC LIMIT 100');
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Nova anotação</h2>
                                <p>Guarde preferências, pedidos especiais e lembretes.</p>
                            </div>
                        </div>
                        <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="note_save"><label>Cliente<select name="cliente_id" required>
                                    <option value="">Selecione</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?>
                                </select></label><label class="span-2">Anotação<textarea name="texto" rows="3" required placeholder="Escreva aqui..."></textarea></label>
                            <div class="form-actions span-2"><button class="btn primary">Salvar anotação</button></div>
                        </form>
                    </div>
                    <div class="notes-grid"><?php foreach ($notes as $n): ?><article class="note-card">
                                <div class="note-meta"><b><?= e($n['cliente']) ?></b><small><?= date('d/m/Y H:i', strtotime($n['criado_em'])) ?></small></div>
                                <p><?= nl2br(e($n['texto'])) ?></p><small class="muted">Registrado por <?= e($n['usuario'] ?? 'usuário removido') ?></small>
                            </article><?php endforeach; ?><?php if (!$notes): ?><div class="panel empty">Nenhuma anotação cadastrada.</div><?php endif; ?></div>
                <?php
                } elseif ($page === 'configuracoes') {
                    $settings = query_one($pdo, 'SELECT * FROM configuracoes_financeiras WHERE id=1');
                    if (!$settings) {
                        throw new RuntimeException('Configurações financeiras não encontradas. Execute a migração do banco de dados.');
                    }
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Regras de cálculo</h2>
                                <p>Estas opções definem como o resultado da revenda será organizado.</p>
                            </div><span class="soft-pill">Preferências ativas</span>
                        </div>
                        <form method="post" class="form-grid compact">
                            <?= csrf_field() ?><input type="hidden" name="action" value="financial_settings_save">
                            <label>Cálculo de lucro
                                <select disabled>
                                    <option selected value="marca">Por marca</option>
                                </select>
                                <small class="muted">O lucro de cada item usa o percentual cadastrado na respectiva marca. O percentual é gravado no item da venda para preservar o histórico.</small>
                            </label>
                            <label>Retirada
                                <select disabled>
                                    <option selected value="percent">Percentual do lucro</option>
                                </select>
                                <small class="muted">A retirada será calculada como uma porcentagem do lucro apurado.</small>
                            </label>
                            <label>Percentual de retirada (%)
                                <input type="number" name="withdrawal_percent" min="0" max="100" step="0.01" required value="<?= e($settings['retirada_percentual']) ?>">
                            </label>
                            <label>Reserva
                                <select disabled>
                                    <option selected value="custom">Valor personalizado</option>
                                </select>
                                <small class="muted">A reserva é um valor fixo em reais, definido por mês no painel. O valor abaixo é só o padrão usado nos meses em que você ainda não definiu a reserva.</small>
                            </label>
                            <label>Reserva padrão (R$)
                                <input type="number" name="reserve_custom_amount" min="0" step="0.01" required value="<?= e($settings['reserva_valor']) ?>">
                            </label>
                            <div class="form-actions span-2"><button class="btn primary">Salvar configurações</button></div>
                        </form>
                    </div>
                    <div class="notice"><b>Como ficará o cálculo:</b> lucro conforme o percentual da marca; retirada conforme o percentual informado acima; reserva pelo valor personalizado informado acima. Os valores da retirada e da reserva começam em zero até você definir os parâmetros.</div>
                <?php
                } elseif ($page === 'usuarios') {
                    $users = query_all($pdo, 'SELECT id,nome,email,ativo,criado_em FROM usuarios ORDER BY nome');
                ?>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Novo usuário</h2>
                                <p>Crie acessos individuais para o sistema.</p>
                            </div>
                        </div>
                        <form method="post" class="form-grid compact"><?= csrf_field() ?><input type="hidden" name="action" value="user_save"><label>Nome<input name="nome" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha inicial<input type="password" name="senha" minlength="8" required></label>
                            <div class="form-actions"><button class="btn primary">Criar usuário</button></div>
                        </form>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Acessos cadastrados</h2>
                                <p>Usuários com acesso ao Meu Fichário.</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>E-mail</th>
                                        <th>Cadastro</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody><?php foreach ($users as $u): ?><tr>
                                            <td><b><?= e($u['nome']) ?></b></td>
                                            <td><?= e($u['email']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($u['criado_em'])) ?></td>
                                            <td><span class="soft-pill"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                                        </tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    </div>
                <?php
                } else {
                    echo '<div class="panel empty">Página não encontrada.</div>';
                }
                layout_end();
