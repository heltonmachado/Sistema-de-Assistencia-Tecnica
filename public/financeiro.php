<?php
session_start();
require_once __DIR__.'/../config/database.php';
if(!isset($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
if(empty($_SESSION['csrf_fin'])){ $_SESSION['csrf_fin']=bin2hex(random_bytes(32)); }
$csrf=$_SESSION['csrf_fin'];
$pdo=conectar(); $msg=''; $erro_db='';
try{ $entradas=(float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='ENTRADA'")->fetchColumn(); }catch(Exception $e){ $entradas=0; }
try{ $saidas=(float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM financeiro WHERE tipo='SAIDA'")->fetchColumn(); }catch(Exception $e){ $saidas=0; }
$saldo=$entradas-$saidas;
if($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($csrf, $_POST['csrf']??'')){
  $acao=$_POST['acao']??'';
  if($acao==='cadastrar'){ $pdo->prepare("INSERT INTO financeiro (tipo,descricao,valor,data,ordem_id) VALUES (?,?,?,?,?)")->execute([$_POST['tipo'], trim($_POST['descricao']), (float)$_POST['valor'], $_POST['data'], $_POST['ordem_id']!==''?(int)$_POST['ordem_id']:null]); $msg='Movimentação registrada.'; }
  if($acao==='atualizar'){ $pdo->prepare("UPDATE financeiro SET tipo=?, descricao=?, valor=?, data=?, ordem_id=? WHERE id=?")->execute([$_POST['tipo'], trim($_POST['descricao']), (float)$_POST['valor'], $_POST['data'], $_POST['ordem_id']!==''?(int)$_POST['ordem_id']:null, (int)$_POST['id']]); $msg='Movimentação atualizada.'; }
  if($acao==='excluir'){ $pdo->prepare("DELETE FROM financeiro WHERE id=?")->execute([(int)$_POST['id']]); $msg='Movimentação excluída.'; }
}
try{ $lista=$pdo->query("SELECT * FROM financeiro ORDER BY data DESC, id DESC")->fetchAll(); }catch(Exception $e){ $lista=[]; $erro_db=$e->getMessage(); }
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Financeiro - Assistech</title><link rel="stylesheet" href="styles/assistech.css?v=100"></head>
<body>
<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php">Dashboard</a><a href="clientes.php">Clientes</a><a href="ordens.php">Ordens</a><a href="tecnicos.php">Técnicos</a><a href="financeiro.php" class="active">Financeiro</a><a href="#" onclick="abrirModalSair();return false;">Sair</a></nav></div></div>
<div class="container">
<h1>Financeiro</h1><p class="sub">Entradas, saídas e saldo da assistência.</p>
<?php if($erro_db): ?><div class="alert alert-error">Erro banco: <?= e($erro_db) ?></div><?php endif; ?>
<div class="grid">
<div class="card"><h3>Entradas</h3><div class="valor">R$ <?= number_format($entradas,2,',','.') ?></div><small>Recebido de clientes</small></div>
<div class="card"><h3>Saídas</h3><div class="valor">R$ <?= number_format($saidas,2,',','.') ?></div><small>Peças, frete e custos</small></div>
<div class="card"><h3>Saldo</h3><div class="valor">R$ <?= number_format($saldo,2,',','.') ?></div><small>Entradas - Saídas</small></div>
</div>
<div class="card"><h3>Nova movimentação</h3><p class="sub">Ex: Recebido R$ 120 do 1º cliente / Peças R$ 70 + frete R$ 20</p><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="cadastrar"><div class="form-grid"><div><label>Tipo</label><select name="tipo"><option value="ENTRADA">ENTRADA - Recebido</option><option value="SAIDA">SAIDA - Pagamento / Custo</option></select></div><div><label>Descrição *</label><input name="descricao" placeholder="Ex: Recebido cliente microondas / Compra membrana" required></div><div><label>Valor (R$)</label><input name="valor" type="number" step="0.01" value="120.00" required></div><div><label>Data</label><input type="date" name="data" value="<?= date('Y-m-d') ?>" required></div><div><label>Ordem # (opcional)</label><input name="ordem_id" placeholder="Ex: 1"></div></div><div class="modal-actions"><button type="submit" class="btn">Registrar</button></div></form></div>
<h2>Movimentações</h2>
<table><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Valor</th><th>Ordem</th><th>Ações</th></tr>
<?php if(!$lista): ?><tr><td colspan="6">Nenhuma movimentação ainda. Registre a primeira acima.</td></tr><?php endif; ?>
<?php foreach($lista as $f): ?><tr><td><?= e($f['data']) ?></td><td><?= e($f['tipo']) ?></td><td><?= e($f['descricao']) ?></td><td><?= e($f['tipo'])==='ENTRADA'?'+ R$ '.number_format((float)$f['valor'],2,',','.'): '- R$ '.number_format((float)$f['valor'],2,',','.') ?></td><td><?= $f['ordem_id']?'#'.e($f['ordem_id']):'-' ?></td><td><button type="button" class="btn btn-secondary" onclick="abrirModalEditar(<?= e($f['id']) ?>, '<?= e($f['tipo']) ?>', '<?= e(addslashes($f['descricao'])) ?>', '<?= e($f['valor']) ?>', '<?= e($f['data']) ?>', '<?= e($f['ordem_id']??'') ?>')">Editar</button> <button type="button" class="btn btn-danger" onclick="abrirModalExcluir(<?= e($f['id']) ?>, '<?= e(addslashes($f['descricao'])) ?>')">Excluir</button></td></tr><?php endforeach; ?>
</table>
<div class="foot">© 2026 Assistech • Painel do Técnico</div>
</div>

<div id="modal-editar" class="modal-backdrop" onclick="if(event.target===this) fecharModalEditar()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon">✎</div><h3>Editar movimentação <span id="editar-titulo"></span></h3><p>Altere os dados e salve.</p><div class="modal-detalhe" id="editar-detalhe">Movimentação selecionada.</div><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="atualizar"><input type="hidden" name="id" id="editar-id" value=""><div class="form-grid"><div><label>Tipo</label><select name="tipo" id="editar-tipo"><option value="ENTRADA">ENTRADA - Recebido</option><option value="SAIDA">SAIDA - Pagamento / Custo</option></select></div><div><label>Descrição *</label><input name="descricao" id="editar-descricao" required></div><div><label>Valor (R$)</label><input name="valor" id="editar-valor" type="number" step="0.01" required></div><div><label>Data</label><input type="date" name="data" id="editar-data" required></div><div><label>Ordem # (opcional)</label><input name="ordem_id" id="editar-ordem"></div></div><div class="modal-actions"><button type="button" onclick="fecharModalEditar()" class="btn btn-secondary">Cancelar</button><button type="submit" class="btn">Salvar alteração</button></div></form></div></div></div>

<div id="modal-excluir" class="modal-backdrop" onclick="if(event.target===this) fecharModalExcluir()"><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir movimentação?</h3><p id="modal-texto">Tem certeza?</p><div class="modal-detalhe" id="modal-detalhe">Essa ação não pode ser desfeita.</div><div class="modal-actions"><button type="button" onclick="fecharModalExcluir()" class="btn btn-secondary">Cancelar</button><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="modal-id" value=""><button type="submit" class="btn btn-danger">Excluir mesmo</button></form></div></div></div></div>

<!-- MODAL REGISTRAR - IGUAL AO ATUALIZADA / EXCLUIR -->
<?php if($msg==='Movimentação registrada.'): ?><div id="modal-registrada" class="modal-backdrop open"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon">✓</div><h3>Movimentação registrada!</h3><p>Sua movimentação foi salva com sucesso.</p><div class="modal-detalhe">Confira na lista abaixo a movimentação registrada.</div><div class="modal-actions"><button type="button" onclick="document.getElementById('modal-registrada').classList.remove('open')" class="btn">Fechar</button></div></div></div></div><?php endif; ?>

<!-- MODAL ATUALIZADA - IGUAL AO EXCLUIR -->
<?php if($msg==='Movimentação atualizada.'): ?><div id="modal-atualizada" class="modal-backdrop open"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon">✓</div><h3>Movimentação atualizada!</h3><p>Os dados foram salvos com sucesso.</p><div class="modal-detalhe">Confira na lista abaixo a movimentação atualizada.</div><div class="modal-actions"><button type="button" onclick="document.getElementById('modal-atualizada').classList.remove('open')" class="btn">Fechar</button></div></div></div></div><?php endif; ?>

<div id="modal-sair" class="modal-backdrop" onclick="if(event.target===this) fecharModalSair()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon sair">←</div><h3>Sair do painel?</h3><p>Você vai precisar entrar de novo para continuar.</p><div class="modal-actions"><button type="button" onclick="fecharModalSair()" class="btn btn-secondary">Cancelar</button><a href="logout.php" class="btn">Sair mesmo</a></div></div></div></div>

<script>
function abrirModalEditar(id, tipo, descricao, valor, data, ordem){ document.getElementById('editar-id').value=id; document.getElementById('editar-titulo').textContent='#'+id; document.getElementById('editar-detalhe').textContent=descricao; document.getElementById('editar-tipo').value=tipo; document.getElementById('editar-descricao').value=descricao||''; document.getElementById('editar-valor').value=valor||0; document.getElementById('editar-data').value=data||''; document.getElementById('editar-ordem').value=ordem||''; document.getElementById('modal-editar').classList.add('open'); }
function fecharModalEditar(){ document.getElementById('modal-editar').classList.remove('open'); }
function abrirModalExcluir(id, texto){ document.getElementById('modal-id').value=id; document.getElementById('modal-texto').textContent='Tem certeza que quer excluir a movimentação #'+id+'?'; document.getElementById('modal-detalhe').textContent=texto; document.getElementById('modal-excluir').classList.add('open'); }
function fecharModalExcluir(){ document.getElementById('modal-excluir').classList.remove('open'); }
function abrirModalSair(){ document.getElementById('modal-sair').classList.add('open'); }
function fecharModalSair(){ document.getElementById('modal-sair').classList.remove('open'); }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ fecharModalEditar(); fecharModalExcluir(); fecharModalSair(); var r=document.getElementById('modal-registrada'); if(r) r.classList.remove('open'); var m=document.getElementById('modal-atualizada'); if(m) m.classList.remove('open'); } });
</script>
</body></html>
