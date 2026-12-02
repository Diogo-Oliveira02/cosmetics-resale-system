<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Configuração inicial</title>
    <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>

<body class="login-body">
    <main class="login-card">
        <div class="brand-mark">mf</div>
        <h1>Configuração<br><span>inicial.</span></h1>
        <?php if ($message): ?><div class="alert <?= $messageType ?>"><?= e($message) ?></div><?php endif; ?>
        <?php if ($count === 0): ?>
            <p class="muted">Crie o primeiro usuário administrador.</p>
            <form method="post" action="<?= url('setup') ?>"><?= csrf_field() ?><label>Nome<input name="nome" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha (mínimo 8 caracteres)<input type="password" name="senha" minlength="8" required></label><button class="btn primary full">Criar administrador</button></form>
        <?php else: ?>
            <p>Já existe um usuário cadastrado. A configuração inicial está bloqueada.</p>
            <a class="btn primary full" href="<?= url('login') ?>">Ir para o login</a>
        <?php endif; ?>
    </main>
</body>

</html>
