<?php
session_start();
require_once __DIR__.'/../config/database.php';
if(!isset($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
if(empty($_SESSION['csrf_dash'])){ $_SESSION['csrf_dash']=bin2hex(random_bytes(32)); }
$csrf=$_SESSION['csrf_dash'];
$pdo=conectar(); $msg=''; $erro_db='';
try{ $total_clientes=(int)$pdo->query("SELECT COUNT(*) FROM cliente")->fetchColumn(); }catch(Exception $e){ $total_clientes=0; $erro_db=$e->getMessage(); }
try{ $total_ordens=(int)$pdo->query("SELECT COUNT(*) FROM ordem_servico")->fetchColumn(); }catch(Exception $e){ $total_ordens=0; }
try{ $abertas=(int)$pdo->query("SELECT COUNT(*) FROM ordem_servico WHERE status IN ('ABERTA','EM_ANALISE','AGUARDANDO_PECA')")->fetchColumn(); }catch(Exception $e){ $abertas=0; }
try{ $recebido_mes=(float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='ENTRADA' AND MONTH(data)=MONTH(CURRENT_DATE()) AND YEAR(data)=YEAR(CURRENT_DATE())")->fetchColumn(); }catch(Exception $e){ $recebido_mes=0; }
try{ $clientes=$pdo->query("SELECT id,nome FROM cliente ORDER BY nome")->fetchAll(); }catch(Exception $e){ $clientes=[]; }
if($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($csrf, $_POST['csrf']??'')){
  $acao=$_POST['acao']??'';
  if($acao==='atualizar'){ $pdo->prepare("UPDATE ordem_servico SET cliente_id=?, aparelho=?, defeito=?, status=?, valor=?, observacao=? WHERE id=?")->execute([(int)$_POST['cliente_id'], trim($_POST['aparelho']), trim($_POST['defeito']), $_POST['status'], (float)$_POST['valor'], trim($_POST['observacao']), (int)$_POST['id']]); $msg='Ordem atualizada.'; }
  if($acao==='excluir'){ $pdo->prepare("DELETE FROM ordem_servico WHERE id=?")->execute([(int)$_POST['id']]); $msg='Ordem excluída.'; }
}
try{ $recentes=$pdo->query("SELECT o.*, c.nome as cliente FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id ORDER BY o.id DESC LIMIT 8")->fetchAll(); }catch(Exception $e){ $recentes=[]; $erro_db=$e->getMessage(); }
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard - Assistech</title><link rel="stylesheet" href="styles/assistech.css?v=100"><style id="acoes-dashboard">/* Dashboard - Ações lado a lado */ table td:last-child{display:flex!important;gap:6px!important;flex-wrap:nowrap!important;align-items:center!important;white-space:nowrap!important;} table td:last-child .btn, table td:last-child button{flex:0 0 auto!important;white-space:nowrap!important;padding:6px 12px!important;font-size:13px!important;line-height:1.3!important;margin:0!important;} table th:last-child{white-space:nowrap!important;} table{width:100%;} .card{overflow-x:auto!important;}</style>
</head>
<body>
<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php" class="active">Dashboard</a><a href="clientes.php">Clientes</a><a href="ordens.php">Ordens</a><a href="tecnicos.php">Técnicos</a><a href="financeiro.php">Financeiro</a><a href="#" onclick="abrirModalSair();return false;">Sair</a></nav></div></div>
<div class="container">
<h1>Dashboard</h1><p class="sub">Olá, <?= e($_SESSION['tecnico_nome']??'Técnico') ?> — ordens, clientes e financeiro da assistência.</p>
<?php if($erro_db): ?><div class="alert alert-error">Erro banco: <?= e($erro_db) ?></div><?php endif; ?>
<?php if($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="grid">
<div class="card"><h3>Clientes</h3><div class="valor"><?= $total_clientes ?></div><small>Clientes cadastrados</small><br><a class="btn" href="clientes.php">Ver clientes →</a></div>
<div class="card"><h3>Ordens Abertas</h3><div class="valor"><?= $abertas ?></div><small>De <?= $total_ordens ?> ordens no total</small><br><a class="btn" href="ordens.php">Ver ordens →</a></div>
<div class="card"><h3>Recebido no mês</h3><div class="valor">R$ <?= number_format($recebido_mes,2,',','.') ?></div><small>Entradas do mês atual</small><br><a class="btn" href="financeiro.php">Ver financeiro →</a></div>
<div class="card"><h3>Ação rápida</h3><p class="sub">Cadastre um cliente novo e abra a ordem do aparelho.</p><a class="btn" href="clientes.php">+ Novo Cliente</a> <a class="btn btn-secondary" href="ordens.php">+ Nova Ordem</a></div>
</div>
<h2>Últimas ordens</h2>
<table><tr><th>#</th><th>Cliente</th><th>Aparelho</th><th>Defeito</th><th>Status</th><th>Valor</th><th>Ações</th></tr>
<?php if(!$recentes): ?><tr><td colspan="7">Nenhuma ordem ainda. Crie a primeira em Ordens.</td></tr><?php endif; ?>
<?php foreach($recentes as $o): ?><tr><td>#<?= e($o['id']) ?></td><td><?= e($o['cliente']??'-') ?></td><td><?= e($o['aparelho']) ?></td><td><?= e($o['defeito']) ?></td><td><span class="status status-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td>R$ <?= number_format((float)$o['valor'],2,',','.') ?></td><td class="acoes"><button type="button" class="btn btn-ver" onclick="abrirModalVer(<?= e($o['id']) ?>, '<?= e($o['cliente_id']) ?>', '<?= e(addslashes($o['aparelho'])) ?>', '<?= e(addslashes($o['defeito'])) ?>', '<?= e($o['status']) ?>', '<?= e($o['valor']) ?>', '<?= e(addslashes($o['observacao']??'')) ?>')">Ver</button> <button type="button" class="btn btn-secondary" onclick="abrirModalEditar(<?= e($o['id']) ?>, '<?= e($o['cliente_id']) ?>', '<?= e(addslashes($o['aparelho'])) ?>', '<?= e(addslashes($o['defeito'])) ?>', '<?= e($o['status']) ?>', '<?= e($o['valor']) ?>', '<?= e(addslashes($o['observacao']??'')) ?>')">Editar</button> </td></tr><?php endforeach; ?>
</table>
<div class="foot">© 2026 Assistech • Painel do Técnico</div>
</div>
<div id="modal-editar" class="modal-backdrop" onclick="if(event.target===this) fecharModalEditar()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><h3>Editar ordem <span id="editar-titulo"></span></h3><p>Altere os dados da ordem e salve.</p><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="atualizar"><input type="hidden" name="id" id="editar-id" value=""><div class="form-grid"><div><label>Cliente *</label><select name="cliente_id" id="editar-cliente" required><?php foreach($clientes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div><div><label>Aparelho *</label><input name="aparelho" id="editar-aparelho" required></div><div><label>Defeito / Serviço *</label><input name="defeito" id="editar-defeito" required></div><div><label>Status</label><select name="status" id="editar-status"><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select></div><div><label>Valor (R$)</label><input name="valor" id="editar-valor" type="number" step="0.01" required></div><div><label>Observação</label><input name="observacao" id="editar-observacao"></div></div><div class="modal-actions"><button type="button" onclick="fecharModalEditar()" class="btn btn-secondary">Cancelar</button><button type="submit" class="btn">Salvar alteração</button></div></form></div></div></div>
<div id="modal-excluir" class="modal-backdrop" ><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir ordem?</h3><p id="modal-texto">Tem certeza?</p><div class="modal-detalhe" id="modal-detalhe">Essa ação não pode ser desfeita.</div><div class="modal-actions"><button type="button"  class="btn btn-secondary">Cancelar</button><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="modal-id" value=""><button type="submit" class="btn btn-danger">Excluir mesmo</button></form></div></div></div></div>
<div id="modal-sair" class="modal-backdrop" onclick="if(event.target===this) fecharModalSair()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon sair">←</div><h3>Sair do painel?</h3><p>Você vai precisar entrar de novo para continuar.</p><div class="modal-actions"><button type="button" onclick="fecharModalSair()" class="btn btn-secondary">Cancelar</button><a href="logout.php" class="btn">Sair mesmo</a></div></div></div></div>
<script>
function abrirModalEditar(id, cliente_id, aparelho, defeito, status, valor, obs){ document.getElementById('editar-id').value=id; document.getElementById('editar-titulo').textContent='#'+id; document.getElementById('editar-cliente').value=cliente_id; document.getElementById('editar-aparelho').value=aparelho||''; document.getElementById('editar-defeito').value=defeito||''; document.getElementById('editar-status').value=status||'ABERTA'; document.getElementById('editar-valor').value=valor||0; document.getElementById('editar-observacao').value=obs||''; document.getElementById('modal-editar').classList.add('open'); }
function fecharModalEditar(){ document.getElementById('modal-editar').classList.remove('open'); }
function abrirModalExcluir(id, texto){ document.getElementById('modal-id').value=id; document.getElementById('modal-texto').textContent='Tem certeza que quer excluir a ordem #'+id+'?'; document.getElementById('modal-detalhe').textContent=texto; document.getElementById('modal-excluir').classList.add('open'); }
function fecharModalExcluir(){ document.getElementById('modal-excluir').classList.remove('open'); }
function abrirModalSair(){ document.getElementById('modal-sair').classList.add('open'); }
function fecharModalSair(){ document.getElementById('modal-sair').classList.remove('open'); }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ fecharModalEditar(); fecharModalExcluir(); fecharModalVer(); fecharModalSair(); } });
</script>


<!-- MODAL VER - Dashboard -->
<div id="modal-ver" class="modal-backdrop" onclick="if(event.target===this) fecharModalVer()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><h3>Detalhes da Ordem <span id="ver-titulo"></span></h3><div id="ver-conteudo" style="line-height:1.8;font-size:14px;"></div><div class="modal-actions"><button type="button" onclick="fecharModalVer()" class="btn btn-secondary">Fechar</button><button type="button" onclick="fecharModalVer(); document.querySelector('#modal-ver').classList.remove('open')" class="btn" style="display:none">OK</button></div></div></div></div>
<script>
function abrirModalVer(id, cliente_id, aparelho, defeito, status, valor, obs){
  document.getElementById('ver-titulo').textContent = '#'+id;
  document.getElementById('ver-conteudo').innerHTML =
    '<p><b>Aparelho:</b> '+ (aparelho||'') +'</p>'+
    '<p><b>Defeito / Serviço:</b> '+ (defeito||'') +'</p>'+
    '<p><b>Status:</b> '+ (status||'') +'</p>'+
    '<p><b>Valor:</b> R$ '+ (valor||'0') +'</p>'+
    (obs ? '<p><b>Observação:</b> '+obs+'</p>' : '');
  document.getElementById('modal-ver').classList.add('open');
}
function fecharModalVer(){ document.getElementById('modal-ver').classList.remove('open'); }
</script>

</body></html>
