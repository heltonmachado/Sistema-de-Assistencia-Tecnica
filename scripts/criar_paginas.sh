#!/bin/bash
set -e
cd ~/Downloads/assistech_real

# 0. BACKUP - senior nunca sobrescreve sem backup
mkdir -p backup_2026-11-26
cp -r public backup_2026-11-26/ 2>/dev/null || true
cp -r config backup_2026-11-26/ 2>/dev/null || true
echo "Backup em backup_2026-11-26/"

# 1. CONFIG - PDO senior, env, utf8mb4
cat > config/database.php << 'EOF'
<?php
function conectar(){
  $host = getenv('DB_HOST') ?: 'db';
  $db   = getenv('DB_NAME') ?: 'assistech';
  $user = getenv('DB_USER') ?: 'root';
  $pass = getenv('DB_PASS') ?: 'root';
  $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  return $pdo;
}
function e($v){ return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function csrf_token(){
  if(empty($_SESSION['csrf'])){ $_SESSION['csrf']=bin2hex(random_bytes(32)); }
  return $_SESSION['csrf'];
}
function csrf_check($token){
  return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$token);
}
function require_login(){
  if(empty($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
}
EOF

# 2. CSS - BairesDev: topbar escura, card branco, grid, tabela limpa
cat > public/styles/assistech.css << 'EOF'
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f1f5f9;color:#0f172a}
a{color:#1e40af;text-decoration:none}button{cursor:pointer}
.topbar{background:#0f172a;color:#fff;padding:12px 0}.topbar-inner{max-width:1100px;margin:0 auto;padding:0 20px;display:flex;justify-content:space-between;align-items:center}
.topbar-inner b{letter-spacing:.5px}.topbar-inner nav a{color:#fff;font-size:14px;margin-left:16px}.topbar-inner nav a:hover{color:#93c5fd}.topbar-inner nav a.active{color:#93c5fd;font-weight:700}
.container{max-width:1100px;margin:0 auto;padding:24px 20px}
h1{font-size:28px;margin:8px 0 4px}.sub{color:#64748b;font-size:14px;margin:0 0 20px;line-height:1.6}
.badge{display:inline-block;background:#fef3c7;color:#92400e;border:1px solid #fde68a;padding:5px 10px;border-radius:999px;font-size:12px;font-weight:700}
.badge-dono{background:#dbeafe;color:#1e40af;border-color:#bfdbfe}
.btn{display:inline-block;background:#1e40af;color:#fff;padding:10px 16px;border-radius:10px;font-weight:700;font-size:14px;border:none}.btn:hover{background:#1e3a8a}
.btn-secondary{background:#fff;color:#0f172a;border:1px solid #e2e8f0}.btn-danger{background:#dc2626}.btn-danger:hover{background:#b91c1c}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin:20px 0}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 2px 8px rgba(15,23,42,.04)}
.card h3{margin:0 0 8px;font-size:15px}.card .valor{font-size:28px;font-weight:800;margin:6px 0}.card small{color:#64748b;line-height:1.5}
table{width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:12px;border-collapse:collapse;overflow:hidden}th,td{padding:12px 14px;text-align:left;font-size:14px}th{background:#f8fafc;color:#475569}td{border-top:1px solid #f1f5f9}
input,select,textarea{height:44px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;width:100%;background:#fff}textarea{height:auto;min-height:80px}label{font-size:13px;font-weight:700;color:#334155;display:block;margin-bottom:6px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.form-grid .full{grid-column:1/-1}
.alert{padding:12px 14px;border-radius:10px;font-size:14px;font-weight:600;margin-bottom:16px}.alert-error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}.alert-ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.status{padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700}.status-ABERTA{background:#fef3c7;color:#92400e}.status-EM_ANALISE{background:#dbeafe;color:#1e40af}.status-AGUARDANDO_PECA{background:#ffedd5;color:#9a3412}.status-PRONTA{background:#dcfce7;color:#166534}.status-ENTREGUE{background:#e2e8f0;color:#475569}
.foot{padding:14px 20px;text-align:center;font-size:12px;color:#94a3b8}
@media(max-width:640px){.form-grid{grid-template-columns:1fr}.topbar-inner nav{display:none}}
EOF

# 3. LAYOUT - topo + rodapé único, sem repetir em cada página
cat > public/_layout.php << 'EOF'
<?php
require_once __DIR__.'/../config/database.php';
function topo($titulo, $ativo=''){
  $nome = $_SESSION['tecnico_nome'] ?? $_SESSION['nome'] ?? 'Técnico';
  $papel = $_SESSION['tecnico_papel'] ?? $_SESSION['papel'] ?? 'TECNICO';
  $is_dono = strtoupper($papel)==='DONO';
  echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($titulo).' - Assistech</title><link rel="stylesheet" href="styles/assistech.css"></head><body>';
  echo '<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php" class="'.($ativo==='dashboard'?'active':'').'">Dashboard</a><a href="clientes.php" class="'.($ativo==='clientes'?'active':'').'">Clientes</a><a href="ordens.php" class="'.($ativo==='ordens'?'active':'').'">Ordens</a><a href="financeiro.php" class="'.($ativo==='financeiro'?'active':'').'">Financeiro</a><a href="logout.php">Sair</a></nav></div></div>';
  echo '<div class="container">';
  echo '<h1>'.e($titulo).'</h1><p class="sub">Olá, '.e($nome).' • Você é '.e($papel).' • Assistech - Belém / PA '.($is_dono?'<span class="badge badge-dono">DONO</span>':'').'</p>';
}
function rodape(){ echo '</div><div class="foot">© 2026 Assistech • Castanheira • Belém - PA • Painel do Técnico</div></body></html>'; }
EOF

# 4. LOGIN - 420px, BairesDev, rate-limit, CSRF, senha_hash
cat > public/login.php << 'EOF'
<?php
session_start();
require_once __DIR__.'/../config/database.php';
if(isset($_SESSION['tecnico_id'])){ header('Location: dashboard.php'); exit; }
if(empty($_SESSION['csrf_login'])){ $_SESSION['csrf_login']=bin2hex(random_bytes(32)); }
$csrf=$_SESSION['csrf_login'];
$agora=time();
if(!isset($_SESSION['login_tentativas'])){ $_SESSION['login_tentativas']=[]; }
$_SESSION['login_tentativas']=array_filter($_SESSION['login_tentativas'], fn($t)=>($agora-$t)<300);
$bloqueado=count($_SESSION['login_tentativas'])>=5;
$erro='';
if($_SERVER['REQUEST_METHOD']==='POST' && !$bloqueado){
  if(!hash_equals($csrf, $_POST['csrf']??'')){ $erro='Sessão expirada. Recarregue a página.'; }
  else{
    $email=trim($_POST['email']??''); $senha=$_POST['senha']??'';
    if($email===''||$senha===''){ $erro='Preencha email e senha.'; }
    else{
      $pdo=conectar();
      $st=$pdo->prepare("SELECT * FROM tecnico WHERE email=? OR nome=? LIMIT 1"); $st->execute([$email,$email]); $tec=$st->fetch();
      $ok=false;
      if($tec){
        if(!empty($tec['senha_hash']) && password_verify($senha,$tec['senha_hash'])){ $ok=true; }
        elseif(!empty($tec['senha_hash']) && hash_equals((string)$tec['senha_hash'],$senha)){ $ok=true; $pdo->prepare("UPDATE tecnico SET senha_hash=? WHERE id=?")->execute([password_hash($senha,PASSWORD_DEFAULT),$tec['id']]); }
      }
      if($ok){ session_regenerate_id(true); $_SESSION['login_tentativas']=[]; $_SESSION['tecnico_id']=$tec['id']; $_SESSION['tecnico_nome']=$tec['nome']; $_SESSION['nome']=$tec['nome']; $_SESSION['tecnico_papel']=$tec['papel']??'TECNICO'; $_SESSION['papel']=$tec['papel']??'TECNICO'; $_SESSION['is_dono']=(strtoupper($tec['papel']??'')==='DONO'); header('Location: dashboard.php'); exit; }
      else{ $_SESSION['login_tentativas'][]=$agora; $erro='Credenciais inválidas. Confira email e senha.'; }
    }
  }
}
if($bloqueado){ $erro='Muitas tentativas. Aguarde 5 minutos.'; }
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar - Assistech</title><link rel="stylesheet" href="styles/assistech.css">
<style>.center{min-height:calc(100vh - 44px);display:flex;align-items:center;justify-content:center;padding:32px 16px}.login-card{width:100%;max-width:420px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,.08)}.accent{height:5px;background:#1e40af}.login-body{padding:28px}.brand{display:flex;gap:12px;align-items:center;margin-bottom:18px}.logo{width:48px;height:48px;border-radius:12px;background:#1e40af;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800}.pass{position:relative}.pass input{padding-right:64px}.pass button{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748b;font-size:13px;font-weight:700}.row{display:flex;justify-content:space-between;align-items:center;font-size:13px;margin:2px 0 16px}.info{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;font-size:13px;color:#475569;line-height:1.6;margin-top:16px}</style>
</head><body><div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><span style="font-size:13px">Assistência Técnica • Belém - PA</span></div></div>
<div class="center"><div class="login-card"><div class="accent"></div><div class="login-body">
<div class="brand"><div class="logo">A</div><div><h1 style="font-size:19px;margin:0">Assistech</h1><small style="color:#64748b">Assistência Técnica • Castanheira • Belém - PA</small></div></div>
<span class="badge">Acesso Restrito - Uso interno</span>
<h2 style="font-size:22px;margin:14px 0 4px">Painel de Ordens</h2><p class="sub">Ordens de serviço, peças e financeiro da assistência. Entre para continuar de onde parou.</p>
<?php if($erro): ?><div class="alert alert-error"><?= e($erro) ?></div><?php endif; ?>
<form method="POST" autocomplete="off"><input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<div style="margin-bottom:14px"><label>Email ou Nome</label><input type="text" name="email" placeholder="Email ou nome cadastrado" value="<?= e($_POST['email']??'') ?>" required autofocus></div>
<div style="margin-bottom:14px"><label>Senha</label><div class="pass"><input type="password" id="senha" name="senha" placeholder="Sua senha" required autocomplete="current-password"><button type="button" onclick="var i=document.getElementById('senha'); i.type=i.type==='password'?'text':'password'; this.textContent=i.type==='password'?'Mostrar':'Ocultar'">Mostrar</button></div></div>
<div class="row"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto"> Manter conectado</label><a href="#" onclick="alert('Contate o administrador para redefinir sua senha.');return false;">Esqueci minha senha</a></div>
<button type="submit" class="btn" style="width:100%;height:48px;font-size:15px" <?= $bloqueado?'disabled':'' ?>>Entrar no Painel →</button>
</form><div class="info">Acesso restrito a técnicos cadastrados.<br>Em caso de bloqueio, contate o administrador da assistência.</div>
</div><div style="padding:14px 28px;border-top:1px solid #f1f5f9;display:flex;justify-content:space-between;font-size:12px;color:#94a3b8"><span>© 2026 Assistech</span><span>v1.0 • Painel do Técnico</span></div></div></div>
</body></html>
EOF

cat > public/logout.php << 'EOF'
<?php session_start(); $_SESSION=[]; if(ini_get("session.use_cookies")){ $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p["path"],$p["domain"],$p["secure"],$p["httponly"]); } session_destroy(); header('Location: login.php'); exit;
EOF

# 5. DASHBOARD - stats reais do banco, sem genérico
cat > public/dashboard.php << 'EOF'
<?php
session_start(); require_once __DIR__.'/_layout.php'; require_login();
$pdo=conectar();
function conta($pdo,$sql){ try{ return (int)$pdo->query($sql)->fetchColumn(); }catch(Exception $e){ return 0; } }
function soma($pdo,$sql){ try{ return (float)$pdo->query($sql)->fetchColumn(); }catch(Exception $e){ return 0; } }
$total_clientes = conta($pdo, "SELECT COUNT(*) FROM cliente");
$total_ordens = conta($pdo, "SELECT COUNT(*) FROM ordem_servico");
$abertas = conta($pdo, "SELECT COUNT(*) FROM ordem_servico WHERE status IN ('ABERTA','EM_ANALISE','AGUARDANDO_PECA')");
$recebido_mes = soma($pdo, "SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='ENTRADA' AND MONTH(data)=MONTH(CURRENT_DATE()) AND YEAR(data)=YEAR(CURRENT_DATE())");
$recentes = [];
try{ $recentes = $pdo->query("SELECT o.id, c.nome as cliente, o.aparelho, o.defeito, o.status, o.valor, o.criado_em FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id ORDER BY o.id DESC LIMIT 8")->fetchAll(); }catch(Exception $e){}
topo('Dashboard', 'dashboard');
?>
<div class="grid">
<div class="card"><h3>Clientes</h3><div class="valor"><?= $total_clientes ?></div><small>Clientes cadastrados na assistência</small><div style="margin-top:12px"><a class="btn" href="clientes.php">Ver clientes →</a></div></div>
<div class="card"><h3>Ordens Abertas</h3><div class="valor"><?= $abertas ?></div><small>De <?= $total_ordens ?> ordens no total</small><div style="margin-top:12px"><a class="btn" href="ordens.php">Ver ordens →</a></div></div>
<div class="card"><h3>Recebido no mês</h3><div class="valor">R$ <?= number_format($recebido_mes,2,',','.') ?></div><small>Entradas do mês atual</small><div style="margin-top:12px"><a class="btn" href="financeiro.php">Ver financeiro →</a></div></div>
<div class="card"><h3>Ação rápida</h3><p style="font-size:14px;color:#475569;line-height:1.6">Cadastre um cliente novo e abra a ordem do microondas, membrana ou outro aparelho.</p><div style="display:flex;gap:8px"><a class="btn" href="clientes.php">+ Novo Cliente</a><a class="btn btn-secondary" href="ordens.php">+ Nova Ordem</a></div></div>
</div>
<h2 style="font-size:18px;margin:8px 0 12px">Últimas ordens</h2>
<table><tr><th>#</th><th>Cliente</th><th>Aparelho</th><th>Defeito</th><th>Status</th><th>Valor</th><th>Data</th></tr>
<?php if(!$recentes): ?><tr><td colspan="7" style="text-align:center;color:#64748b">Nenhuma ordem ainda. Crie a primeira em Ordens.</td></tr><?php endif; ?>
<?php foreach($recentes as $o): ?><tr><td>#<?= e($o['id']) ?></td><td><?= e($o['cliente']??'-') ?></td><td><?= e($o['aparelho']) ?></td><td><?= e($o['defeito']) ?></td><td><span class="status status-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td>R$ <?= number_format((float)$o['valor'],2,',','.') ?></td><td><?= e(substr((string)$o['criado_em'],0,10)) ?></td></tr><?php endforeach; ?>
</table>
<?php rodape(); ?>
EOF

# 6. CLIENTES - busca, cadastro, exclusão só DONO
cat > public/clientes.php << 'EOF'
<?php
session_start(); require_once __DIR__.'/_layout.php'; require_login();
$pdo=conectar(); $msg=''; $busca=trim($_GET['q']??'');
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??'')){
  if(($_POST['acao']??'')==='criar'){
    $pdo->prepare("INSERT INTO cliente (nome, whatsapp, email, endereco) VALUES (?,?,?,?)")->execute([trim($_POST['nome']), trim($_POST['whatsapp']), trim($_POST['email']), trim($_POST['endereco'])]);
    $msg='Cliente cadastrado.';
  }
  if(($_POST['acao']??'')==='excluir' && strtoupper($_SESSION['tecnico_papel']??'')==='DONO'){
    $pdo->prepare("DELETE FROM cliente WHERE id=?")->execute([(int)$_POST['id']]); $msg='Cliente excluído.';
  }
}
$sql="SELECT * FROM cliente"; $params=[];
if($busca!==''){ $sql.=" WHERE nome LIKE ? OR whatsapp LIKE ? OR email LIKE ?"; $params=["%$busca%","%$busca%","%$busca%"]; }
$sql.=" ORDER BY id DESC LIMIT 100";
$st=$pdo->prepare($sql); $st->execute($params); $lista=$st->fetchAll();
topo('Clientes', 'clientes');
if($msg) echo '<div class="alert alert-ok">'.e($msg).'</div>';
?>
<div class="card"><h3>Novo cliente</h3><form method="POST"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="acao" value="criar">
<div class="form-grid"><div><label>Nome *</label><input name="nome" required placeholder="Ex: Maria Silva"></div><div><label>WhatsApp *</label><input name="whatsapp" required placeholder="91985995059"></div><div><label>Email</label><input name="email" type="email" placeholder="cliente@email.com"></div><div><label>Endereço</label><input name="endereco" placeholder="Castanheira, Belém - PA"></div><div class="full"><button class="btn">Cadastrar cliente</button></div></div></form></div>
<div class="card" style="margin-top:16px"><h3>Buscar</h3><form method="GET"><div style="display:flex;gap:8px"><input name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome, WhatsApp ou email"><button class="btn">Buscar</button></div></form></div>
<table style="margin-top:16px"><tr><th>#</th><th>Nome</th><th>WhatsApp</th><th>Email</th><th>Endereço</th><th>Ação</th></tr>
<?php if(!$lista): ?><tr><td colspan="6" style="text-align:center;color:#64748b">Nenhum cliente. Cadastre o primeiro acima.</td></tr><?php endif; ?>
<?php foreach($lista as $c): ?><tr><td>#<?= e($c['id']) ?></td><td><?= e($c['nome']) ?></td><td><?= e($c['whatsapp']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['endereco']) ?></td><td><?php if(strtoupper($_SESSION['tecnico_papel']??'')==='DONO'): ?><form method="POST" style="display:inline" onsubmit="return confirm('Excluir este cliente?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn btn-danger" style="padding:6px 10px;font-size:12px">Excluir</button></form><?php else: ?><span style="color:#94a3b8;font-size:12px">Só DONO exclui</span><?php endif; ?></td></tr><?php endforeach; ?>
</table>
<?php rodape(); ?>
EOF

# 7. ORDENS - microondas, membrana, status real
cat > public/ordens.php << 'EOF'
<?php
session_start(); require_once __DIR__.'/_layout.php'; require_login();
$pdo=conectar(); $msg='';
$clientes=[]; try{ $clientes=$pdo->query("SELECT id,nome FROM cliente ORDER BY nome")->fetchAll(); }catch(Exception $e){}
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??'')){
  if(($_POST['acao']??'')==='criar'){
    $pdo->prepare("INSERT INTO ordem_servico (cliente_id, aparelho, defeito, status, valor, observacao) VALUES (?,?,?,?,?,?)")->execute([(int)$_POST['cliente_id'], trim($_POST['aparelho']), trim($_POST['defeito']), $_POST['status'], (float)$_POST['valor'], trim($_POST['observacao'])]);
    $msg='Ordem criada.';
  }
  if(($_POST['acao']??'')==='status'){
    $pdo->prepare("UPDATE ordem_servico SET status=? WHERE id=?")->execute([$_POST['status'], (int)$_POST['id']]); $msg='Status atualizado.';
  }
}
$lista=[]; try{ $lista=$pdo->query("SELECT o.*, c.nome as cliente FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id ORDER BY o.id DESC LIMIT 100")->fetchAll(); }catch(Exception $e){}
topo('Ordens de Serviço', 'ordens');
if($msg) echo '<div class="alert alert-ok">'.e($msg).'</div>';
?>
<div class="card"><h3>Nova ordem - Ex: Microondas / Troca de membrana</h3><form method="POST"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="acao" value="criar">
<div class="form-grid"><div><label>Cliente *</label><select name="cliente_id" required><option value="">Selecione</option><?php foreach($clientes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div><div><label>Aparelho *</label><input name="aparelho" required placeholder="Ex: Microondas Electrolux"></div><div><label>Defeito / Serviço *</label><input name="defeito" required placeholder="Ex: Troca de membrana, não esquenta"></div><div><label>Status</label><select name="status"><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select></div><div><label>Valor (R$)</label><input name="valor" type="number" step="0.01" value="0" required></div><div><label>Observação</label><input name="observacao" placeholder="Peças: membrana R$ 70 + frete R$ 20"></div><div class="full"><button class="btn">Abrir ordem</button></div></div></form></div>
<table style="margin-top:16px"><tr><th>#</th><th>Cliente</th><th>Aparelho</th><th>Defeito</th><th>Status</th><th>Valor</th><th>Trocar status</th></tr>
<?php if(!$lista): ?><tr><td colspan="7" style="text-align:center;color:#64748b">Nenhuma ordem. Abra a primeira acima.</td></tr><?php endif; ?>
<?php foreach($lista as $o): ?><tr><td>#<?= e($o['id']) ?></td><td><?= e($o['cliente']??'-') ?></td><td><?= e($o['aparelho']) ?></td><td><?= e($o['defeito']) ?></td><td><span class="status status-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td>R$ <?= number_format((float)$o['valor'],2,',','.') ?></td><td><form method="POST" style="display:flex;gap:6px"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?= e($o['id']) ?>"><select name="status" style="height:36px"><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select><button class="btn" style="padding:6px 10px">Salvar</button></form></td></tr><?php endforeach; ?>
</table>
<?php rodape(); ?>
EOF

# 8. FINANCEIRO - entradas/saídas, saldo real
cat > public/financeiro.php << 'EOF'
<?php
session_start(); require_once __DIR__.'/_layout.php'; require_login();
$pdo=conectar(); $msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && csrf_check($_POST['csrf']??'')){
  $pdo->prepare("INSERT INTO financeiro (tipo, descricao, valor, data, ordem_id) VALUES (?,?,?,?,?)")->execute([$_POST['tipo'], trim($_POST['descricao']), (float)$_POST['valor'], $_POST['data']?:date('Y-m-d'), $_POST['ordem_id']? (int)$_POST['ordem_id'] : null]);
  $msg='Movimentação registrada.';
}
$entradas=0; $saidas=0; $lista=[];
try{ $entradas=(float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='ENTRADA'")->fetchColumn(); }catch(Exception $e){}
try{ $saidas=(float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='SAIDA'")->fetchColumn(); }catch(Exception $e){}
try{ $lista=$pdo->query("SELECT * FROM financeiro ORDER BY data DESC, id DESC LIMIT 100")->fetchAll(); }catch(Exception $e){}
$saldo=$entradas-$saidas;
topo('Financeiro', 'financeiro');
if($msg) echo '<div class="alert alert-ok">'.e($msg).'</div>';
?>
<div class="grid"><div class="card"><h3>Entradas</h3><div class="valor" style="color:#166534">R$ <?= number_format($entradas,2,',','.') ?></div><small>Recebido de clientes</small></div><div class="card"><h3>Saídas</h3><div class="valor" style="color:#b91c1c">R$ <?= number_format($saidas,2,',','.') ?></div><small>Peças, frete e custos</small></div><div class="card"><h3>Saldo</h3><div class="valor">R$ <?= number_format($saldo,2,',','.') ?></div><small>Entradas - Saídas</small></div></div>
<div class="card"><h3>Nova movimentação - Ex: Recebido R$ 120 do 1º cliente / Peças R$ 70 + frete R$ 20</h3><form method="POST"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<div class="form-grid"><div><label>Tipo</label><select name="tipo"><option value="ENTRADA">ENTRADA - Recebido</option><option value="SAIDA">SAÍDA - Custo</option></select></div><div><label>Descrição *</label><input name="descricao" required placeholder="Ex: Recebido cliente microondas / Compra membrana"></div><div><label>Valor (R$)</label><input name="valor" type="number" step="0.01" required placeholder="120.00"></div><div><label>Data</label><input name="data" type="date" value="<?= date('Y-m-d') ?>"></div><div><label>Ordem # (opcional)</label><input name="ordem_id" type="number" placeholder="Ex: 1"></div><div class="full"><button class="btn">Registrar</button></div></div></form></div>
<table style="margin-top:16px"><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Valor</th><th>Ordem</th></tr>
<?php if(!$lista): ?><tr><td colspan="5" style="text-align:center;color:#64748b">Nenhuma movimentação. Registre a primeira acima.</td></tr><?php endif; ?>
<?php foreach($lista as $f): ?><tr><td><?= e($f['data']) ?></td><td><?= e($f['tipo']) ?></td><td><?= e($f['descricao']) ?></td><td style="color:<?= $f['tipo']==='ENTRADA'?'#166534':'#b91c1c' ?>;font-weight:700"><?= $f['tipo']==='ENTRADA'?'+':'-' ?> R$ <?= number_format((float)$f['valor'],2,',','.') ?></td><td><?= $f['ordem_id'] ? '#'.e($f['ordem_id']) : '-' ?></td></tr><?php endforeach; ?>
</table>
<?php rodape(); ?>
EOF

# 9. MIGRAÇÃO - cria tabelas se não existirem, sem apagar dados
docker compose exec -T db mysql -uroot -proot assistech << 'SQL'
CREATE TABLE IF NOT EXISTS cliente (id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(100) NOT NULL, whatsapp VARCHAR(20) NOT NULL, email VARCHAR(150) NULL, endereco VARCHAR(255) NULL, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS ordem_servico (id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, aparelho VARCHAR(100) NOT NULL, defeito VARCHAR(255) NOT NULL, status ENUM('ABERTA','EM_ANALISE','AGUARDANDO_PECA','PRONTA','ENTREGUE') NOT NULL DEFAULT 'ABERTA', valor DECIMAL(10,2) NOT NULL DEFAULT 0, observacao VARCHAR(255) NULL, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (cliente_id) REFERENCES cliente(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS financeiro (id INT AUTO_INCREMENT PRIMARY KEY, tipo ENUM('ENTRADA','SAIDA') NOT NULL, descricao VARCHAR(255) NOT NULL, valor DECIMAL(10,2) NOT NULL, data DATE NOT NULL, ordem_id INT NULL, criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
SQL

# 10. DONO - garante Helton como DONO com senha_hash + whatsapp
docker compose exec -T app php -r "
require '/var/www/html/config/database.php';
\$pdo=conectar();
\$hash=password_hash('Helton@1', PASSWORD_DEFAULT);
\$pdo->prepare('INSERT INTO tecnico (nome, whatsapp, especialidade, email, senha_hash, papel) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE senha_hash=VALUES(senha_hash), papel=VALUES(papel)')->execute(['Helton Machado','91985995059','Geral','helton@assistech.com', \$hash, 'DONO']);
echo 'DONO garantido: helton@assistech.com'.PHP_EOL;
"

# 11. BUILD + CHECK
docker compose up -d --build
sleep 2
for f in login.php dashboard.php clientes.php ordens.php financeiro.php logout.php; do docker compose exec -T app php -l /var/www/html/public/\$f; done
for p in login dashboard clientes ordens financeiro; do curl -s -o /dev/null -w "\$p: %{http_code}\n" http://localhost:8000/\$p.php; done
echo "PRONTO - BairesDev senior"
