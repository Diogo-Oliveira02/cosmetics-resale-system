<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Entrar · Meu Fichário</title>
    <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>

<body class="login-body">
    <main class="login-card">
        <div class="brand-mark">mf</div>
        <p class="eyebrow">GESTÃO DE REVENDEDORA</p>
        <h1>Bem-vinda ao<br><span>Meu Fichário.</span></h1>
        <p class="muted">Organize clientes, vendas e pagamentos em um só lugar.</p>
        <?php show_flash(); ?>
        <form method="post" action="<?= url('login') ?>"><?= csrf_field() ?><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button class="btn primary full">Entrar no sistema</button></form>
        <small>Primeiro acesso? Abra <b>/setup</b> para criar o usuário administrador.</small>
    </main>
</body>

</html>
