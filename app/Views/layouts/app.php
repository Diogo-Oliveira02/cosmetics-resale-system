<?php

/**
 * @var string $content
 * @var string $page
 * @var string $title
 * @var string $subtitle
 * @var array $scripts
 */
?>
<?php $nav = require BASE_PATH . '/config/navigation.php';
$initial = e(mb_substr(current_user()['nome'], 0, 1)); ?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>
        <?= e($title) ?> · Meu Fichário
    </title>
    <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>

<body>
    <div class="app">
        <aside class="sidebar"><a class="logo" href="<?= url('dashboard') ?>"><span
                    class="logo-icon">mf</span><span><b>meu fichário</b><small>GESTÃO DE REVENDA</small></span></a>
            <div class="nav-label">MENU PRINCIPAL</div>
            <nav>
                <?php foreach ($nav as $key => $item): ?><a class="nav-link <?= $page === $key ? 'active' : '' ?>"
                    href="<?= url($key) ?>"><span class="nav-icon">
                        <?= icon($item[0]) ?>
                    </span>
                    <?= e($item[1]) ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-bottom">
                <div class="user-mini">
                    <div class="avatar">
                        <?= $initial ?>
                    </div>
                    <div><b>
                            <?= e(current_user()['nome']) ?>
                        </b><small>Administrador</small></div>
                </div><a class="nav-link" href="<?= url('logout') ?>"><span class="nav-icon">
                        <?= icon('log-out') ?>
                    </span>Sair</a>
            </div>
        </aside>
        <main class="main">
            <header class="topbar">
                <div><span class="eyebrow">MEU FICHÁRIO /
                        <?= e(strtoupper($page)) ?>
                    </span>
                    <h1>
                        <?= e($title) ?>
                    </h1>
                    <p class="muted">
                        <?= e($subtitle) ?>
                    </p>
                </div>
                <div class="top-user"><span class="status-dot"></span> Sistema ativo <div class="avatar">
                        <?= $initial ?>
                    </div>
                </div>
            </header>
            <section class="content">
                <?php show_flash(); ?>
                <?= $content ?>
            </section>
            <footer class="footer">Meu Fichário <span>·</span> Organização simples, resultados melhores.</footer>
        </main>
    </div>
    <script src="<?= asset('app.js') ?>"></script>
    <?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= asset($script) ?>"></script>
    <?php endforeach; ?>
</body>

</html>