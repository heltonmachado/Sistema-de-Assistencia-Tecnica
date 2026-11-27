<?php
require_once __DIR__.'/../config/database.php';
if(!function_exists('topo')){
function topo($titulo, $ativo=''){
$u=$_SESSION['user']??['nome'=>'Usuário'];
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($titulo) ?> - Assistech</title><link rel="stylesheet" href="styles/assistech.css"></head>
<body>
<header class="topbar"><div class="brand">Assistech</div><nav><a href="dashboard.php" class="<?= $ativo==='dashboard'?'active':'' ?>">Dashboard</a><a href="clientes.php" class="<?= $ativo==='clientes'?'active':'' ?>">Clientes</a><a href="ordens.php" class="<?= $ativo==='ordens'?'active':'' ?>">Ordens</a><a href="financeiro.php" class="<?= $ativo==='financeiro'?'active':'' ?>">Financeiro</a></nav><div style="display:flex;gap:10px;align-items:center"><span><?= e($u['nome']) ?></span><a href="logout.php" style="background:#dc2626;color:#fff;border:0;border-radius:8px;padding:8px 14px;cursor:pointer;text-decoration:none">Sair</a></div></header><main>
<?php } }
if(!function_exists('rodape')){
function rodape(){ ?>
</main>
</body></html><?php } }
