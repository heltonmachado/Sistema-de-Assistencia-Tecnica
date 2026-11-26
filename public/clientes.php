<?php
$telefone = trim($_POST['telefone'] ?? $_POST['whatsapp'] ?? $_POST['celular'] ?? '');
session_start();
require_once __DIR__.'/../config/database.php';
if(!isset($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
if(empty($_SESSION['csrf_cli'])){ $_SESSION['csrf_cli']=bin2hex(random_bytes(32)); }
$csrf=$_SESSION['csrf_cli'];
$pdo=conectar(); $msg=''; $erro_db='';
if($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($csrf, $_POST['csrf']??'')){
  $acao=$_POST['acao']??'';
  if($acao==='cadastrar'){ $pdo->prepare("INSERT INTO cliente (nome,telefone,email,endereco) VALUES (?,?,?,?)")->execute([trim($_POST['nome']), trim($_POST['telefone']), trim($_POST['email']), trim($_POST['endereco'])]); $msg='Cliente cadastrado.'; }
  if($acao==='atualizar'){ $pdo->prepare("UPDATE cliente SET nome=?, telefone=?, email=?, endereco=? WHERE id=?")->execute([trim($_POST['nome']), trim($_POST['telefone']), trim($_POST['email']), trim($_POST['endereco']), (int)$_POST['id']]); $msg='Cliente atualizado.'; }
  if($acao==='<a href="ordens.php?cliente_id=<?= $c[\'id\'] ?? $row[\'id\'] ?? $cli[\'id\'] ?>" class="btn btn-nova-ordem" style="background:#7c3aed;color:#fff;padding:6px 12px;border-radius:8px;text-decoration:none;white-space:nowrap">+ OS</a> excluir'){ $pdo->prepare("DELETE FROM cliente WHERE id=?")->execute([(int)$_POST['id']]); $msg='Cliente excluído.'; }
}
try{ $lista=$pdo->query("SELECT * FROM cliente ORDER BY id DESC")->fetchAll(); }catch(Exception $e){ $lista=[]; $erro_db=$e->getMessage(); }
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Clientes - Assistech</title><link rel="stylesheet" href="styles/assistech.css?v=100"></head>
<body>
<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php">Dashboard</a><a href="clientes.php" class="active">Clientes</a><a href="ordens.php">Ordens</a><a href="financeiro.php">Financeiro</a><a href="#" onclick="abrirModalSair();return false;">Sair</a></nav></div></div>
<div class="container">
<h1>Clientes</h1><p class="sub">Cadastre e gerencie os clientes da assistência.</p>
<?php if($erro_db): ?><div class="alert alert-error">Erro banco: <?= e($erro_db) ?></div><?php endif; ?>
<?php if($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card"><h3>Novo cliente</h3><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="cadastrar"><div class="form-grid"><div><label>Nome *</label><input name="nome" placeholder="Ex: Maria Silva" required></div><div><label>Telefone / WhatsApp</label><input name="telefone" placeholder="Ex: (91) 98599-5059"></div><div><label>E-mail</label><input type="email" name="email" placeholder="Ex: cliente@email.com"></div><div><label>Endereço</label><input name="endereco" placeholder="Ex: Rua, bairro, Belém"></div></div><div class="modal-actions"><button type="submit" class="btn">Cadastrar cliente</button></div></form></div>
<h2>Lista de clientes</h2>
<div style="display:flex;gap:8px;margin:12px 0;"><input id="busca-cliente" placeholder="Buscar por nome ou telefone..." onkeyup="filtrarClientes()" style="flex:1;padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;"><span style="align-self:center;font-size:13px;color:#64748b;">Digite para filtrar</span></div><script>function filtrarClientes(){ const v=document.getElementById('busca-cliente').value.toLowerCase(); document.querySelectorAll('table tr').forEach((tr,i)=>{ if(i===0) return; tr.style.display = tr.innerText.toLowerCase().includes(v) ? '' : 'none'; }); }</script>
<table><tr><th>#</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>Endereço</th><th>Ações</th></tr>
<?php if(!$lista): ?><tr><td colspan="6">Nenhum cliente ainda. Cadastre o primeiro acima.</td></tr><?php endif; ?>
<?php foreach($lista as $c): ?><tr><td>#<?= e($c['id']) ?></td><td><?= e($c['nome']) ?></td><td><?= e($c['telefone']?:'-') ?></td><td><?= e($c['email']) ?></td><td><?= e($c['endereco']) ?></td><td><button type="button" class="btn btn-ver" onclick="verCliente(this)">Ver</button> <button type="button" class="btn btn-secondary" onclick="abrirModalEditar(<?= e($c['id']) ?>, '<?= e(addslashes($c['nome'])) ?>', '<?= e(addslashes($c['telefone']??'')) ?>', '<?= e(addslashes($c['email']??'')) ?>', '<?= e(addslashes($c['endereco']??'')) ?>')">Editar</button> <a href="ordens.php" class="btn btn-nova-ordem">+ Nova Ordem</a> <button type="button" class="btn btn-whats" onclick="abrirWhats(this)">WhatsApp</button> <button type="button" class="btn btn-danger" onclick="abrirModalExcluir(<?= e($c['id']) ?>, '<?= e(addslashes($c['nome'])) ?>')">Excluir</button></td></tr><?php endforeach; ?>
</table>
<div class="foot">© 2026 Assistech • Painel do Técnico</div>
</div>

<div id="modal-editar" class="modal-backdrop" onclick="if(event.target===this) fecharModalEditar()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><h3>Editar cliente <span id="editar-titulo"></span></h3><p>Altere os dados do cliente e salve.</p><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="atualizar"><input type="hidden" name="id" id="editar-id" value=""><div class="form-grid"><div><label>Nome *</label><input name="nome" id="editar-nome" required></div><div><label>Telefone / WhatsApp</label><input name="telefone" id="editar-telefone"></div><div><label>E-mail</label><input type="email" name="email" id="editar-email"></div><div><label>Endereço</label><input name="endereco" id="editar-endereco"></div></div><div class="modal-actions"><button type="button" onclick="fecharModalEditar()" class="btn btn-secondary">Cancelar</button><button type="submit" class="btn">Salvar alteração</button></div></form></div></div></div>

<div id="modal-excluir" class="modal-backdrop" onclick="if(event.target===this) fecharModalExcluir()"><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir cliente?</h3><p id="modal-texto">Tem certeza?</p><div class="modal-detalhe" id="modal-detalhe">Essa ação não pode ser desfeita.</div><div class="modal-actions"><button type="button" onclick="fecharModalExcluir()" class="btn btn-secondary">Cancelar</button><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="modal-id" value=""><button type="submit" class="btn btn-danger">Excluir mesmo</button></form></div></div></div></div>

<div id="modal-sair" class="modal-backdrop" onclick="if(event.target===this) fecharModalSair()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon sair">←</div><h3>Sair do painel?</h3><p>Você vai precisar entrar de novo para continuar.</p><div class="modal-actions"><button type="button" onclick="fecharModalSair()" class="btn btn-secondary">Cancelar</button><a href="logout.php" class="btn">Sair mesmo</a></div></div></div></div>

<script>
function abrirModalEditar(id, nome, telefone, email, endereco){ document.getElementById('editar-id').value=id; document.getElementById('editar-titulo').textContent='#'+id; document.getElementById('editar-nome').value=nome||''; document.getElementById('editar-telefone').value=telefone||''; document.getElementById('editar-email').value=email||''; document.getElementById('editar-endereco').value=endereco||''; document.getElementById('modal-editar').classList.add('open'); }
function fecharModalEditar(){ document.getElementById('modal-editar').classList.remove('open'); }
function abrirModalExcluir(id, texto){ document.getElementById('modal-id').value=id; document.getElementById('modal-texto').textContent='Tem certeza que quer excluir o cliente #'+id+'?'; document.getElementById('modal-detalhe').textContent=texto; document.getElementById('modal-excluir').classList.add('open'); }
function fecharModalExcluir(){ document.getElementById('modal-excluir').classList.remove('open'); }
function abrirModalSair(){ document.getElementById('modal-sair').classList.add('open'); }
function fecharModalSair(){ document.getElementById('modal-sair').classList.remove('open'); }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ fecharModalEditar(); fecharModalExcluir(); fecharModalSair(); } });
</script>

<!-- MODAL VER CLIENTE -->
<div id="modal-ver-cliente" class="modal-backdrop" onclick="if(event.target===this) fecharModalVerCliente()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><h3>Cliente <span id="ver-cliente-titulo"></span></h3><div id="ver-cliente-conteudo" style="line-height:1.8;font-size:14px;"></div><div class="modal-actions"><button type="button" onclick="fecharModalVerCliente()" class="btn btn-secondary">Fechar</button><a href="ordens.php" class="btn">Ver ordens</a></div></div></div></div>
<!-- MODAL EXCLUIR CLIENTE -->
<div id="modal-excluir-cliente" class="modal-backdrop" onclick="if(event.target===this) fecharModalExcluirCliente()"><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir cliente?</h3><p id="excluir-cliente-texto">Tem certeza?</p><div class="modal-detalhe">Se o cliente tiver ordens, não será excluído. Essa ação não pode ser desfeita.</div><div class="modal-actions"><button type="button" onclick="fecharModalExcluirCliente()" class="btn btn-secondary">Cancelar</button><button type="button" class="btn btn-danger" onclick="confirmarExcluirCliente()">Excluir mesmo</button></div></div></div></div>
<script>
let clienteParaExcluir = null;
function verCliente(btn){
  const tr = btn.closest('tr'); const tds = tr.querySelectorAll('td');
  const nome = tds[1] ? tds[1].innerText.trim() : '';
  const tel = tds[2] ? tds[2].innerText.trim() : '';
  const email = tds[3] ? tds[3].innerText.trim() : '';
  const end = tds[4] ? tds[4].innerText.trim() : '';
  document.getElementById('ver-cliente-titulo').textContent = nome;
  document.getElementById('ver-cliente-conteudo').innerHTML = '<p><b>Nome:</b> '+nome+'</p><p><b>Telefone / WhatsApp:</b> '+(tel||'-')+'</p><p><b>E-mail:</b> '+(email||'-')+'</p><p><b>Endereço:</b> '+(end||'-')+'</p>';
  document.getElementById('modal-ver-cliente').classList.add('open');
}
function fecharModalVerCliente(){ document.getElementById('modal-ver-cliente').classList.remove('open'); }
function abrirModalExcluirCliente(btn){
  const tr = btn.closest('tr'); const tds = tr.querySelectorAll('td');
  const nome = tds[1] ? tds[1].innerText.trim() : '';
  clienteParaExcluir = btn;
  document.getElementById('excluir-cliente-texto').textContent = 'Tem certeza que quer excluir '+nome+'?';
  document.getElementById('modal-excluir-cliente').classList.add('open');
}
function fecharModalExcluirCliente(){ document.getElementById('modal-excluir-cliente').classList.remove('open'); }
function confirmarExcluirCliente(){
  if(!clienteParaExcluir) return;
  // Envia o form original de excluir se existir, senão procura form na linha
  const tr = clienteParaExcluir.closest('tr');
  const form = tr.querySelector('form');
  if(form){ form.submit(); return; }
  // Fallback: cria form POST com id do cliente (pega do primeiro td #)
  const id = tr.querySelector('td') ? tr.querySelector('td').innerText.replace('#','').trim() : '';
  const f = document.createElement('form'); f.method='POST'; f.innerHTML = '<input name="acao" value="excluir"><input name="id" value="'+id+'">';
  document.body.appendChild(f); f.submit();
}
function abrirWhats(btn){
  const tr = btn.closest('tr'); const tds = tr.querySelectorAll('td');
  let tel = tds[2] ? tds[2].innerText.replace(/[^0-9]/g,'') : '';
  if(!tel || tel==='-'){ alert('Este cliente não tem telefone cadastrado.'); return; }
  if(tel.length===11) tel = '55'+tel; if(tel.length===10) tel = '5591'+tel;
  window.open('https://wa.me/'+tel+'?text='+encodeURIComponent('Olá! Aqui é da Assistech - Assistência Técnica.'), '_blank');
}
</script>

</body></html>
<style>table td:nth-child(5){max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}</style>