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
<div class="row"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto"> Manter conectado</label><button type="button" class="btn-link" onclick="document.getElementById('modal-esqueci').classList.add('show')">Esqueci minha senha</button></div>
<button type="submit" class="btn" style="width:100%;height:48px;font-size:15px" <?= $bloqueado?'disabled':'' ?>>Entrar no Painel →</button>
</form><div class="info">Acesso restrito a técnicos cadastrados.<br>Em caso de bloqueio, contate o administrador da assistência.</div>
</div><div style="padding:14px 28px;border-top:1px solid #f1f5f9;display:flex;justify-content:space-between;font-size:12px;color:#94a3b8"><span>© 2026 Assistech</span><span>v1.0 • Painel do Técnico</span></div></div></div>

<!-- MODAL PADRÃO - Esqueci minha senha -->
<div id="modal-esqueci" class="modal" onclick="if(event.target===this) this.classList.remove('show')">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Esqueci minha senha</h3>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-esqueci').classList.remove('show')">&times;</button>
    </div>
    <p>Digite seu e-mail para receber o link de redefinição.</p>
    <form method="POST" action="esqueci_senha.php">
      <div class="form-group">
        <label>E-mail</label>
        <input type="email" name="email" placeholder="seu@email.com" required>
      </div>
      <div style="display:flex; gap:8px; justify-content:flex-end;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-esqueci').classList.remove('show')">Fechar</button>
        <button type="submit" class="btn">Enviar link</button>
      </div>
    </form>
  </div>
</div>

</body></html>
