<?php
require __DIR__.'/config.php';
require __DIR__.'/functions.php';
$count=(int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
$message='';
if ($_SERVER['REQUEST_METHOD']==='POST' && $count===0) {
    $name=trim($_POST['nome']??''); $email=trim($_POST['email']??''); $password=$_POST['senha']??'';
    if($name && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($password)>=8){
        $stmt=$pdo->prepare('INSERT INTO usuarios(nome,email,senha_hash) VALUES(?,?,?)');
        $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        $message='Administrador criado. Exclua setup.php do servidor e acesse index.php.';
        $count=1;
    } else $message='Preencha os dados corretamente. A senha deve ter pelo menos 8 caracteres.';
}
?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configuração inicial</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-body"><main class="login-card"><div class="brand-mark">mf</div><h1>Configuração<br><span>inicial.</span></h1><?php if($message):?><div class="alert success"><?=e($message)?></div><?php endif;?><?php if($count===0):?><p class="muted">Crie o primeiro usuário administrador.</p><form method="post"><label>Nome<input name="nome" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha (mínimo 8 caracteres)<input type="password" name="senha" minlength="8" required></label><button class="btn primary full">Criar administrador</button></form><?php else:?><p>Já existe um usuário cadastrado. Por segurança, remova este arquivo do servidor.</p><a class="btn primary full" href="index.php?page=login">Ir para o login</a><?php endif;?></main></body></html>
