<?php
$cliente_pre = (int)($_GET['cliente_id'] ?? 0); // vem de clientes.php -> + OS
session_start();
// Avançar status rápido - mantém estilo, só muda status
if(($_POST['acao'] ?? '') === 'avancar' && !empty($_POST['id'])){
  $idAv = (int)$_POST['id'];
  $seq = ['ABERTA'=>'EM_ANALISE','EM_ANALISE'=>'AGUARDANDO_PECA','AGUARDANDO_PECA'=>'PRONTA','PRONTA'=>'ENTREGUE'];
  try{
    $pdoAv = $pdo ?? (function_exists('conectar') ? conectar() : null);
    if($pdoAv && $idAv){
      $st = null;
      foreach(['ordens','ordem'] as $tb){
        try{ $r = $pdoAv->query("SELECT status FROM $tb WHERE id=$idAv")->fetch(PDO::FETCH_ASSOC); if($r){ $st=$r['status']; $tabela=$tb; break; } }catch(Exception $e){}
      }
      if($st && isset($seq[$st])){
        $pdoAv->prepare("UPDATE $tabela SET status=? WHERE id=?")->execute([$seq[$st], $idAv]);
        $_SESSION['msg'] = 'Ordem #'.$idAv.' avançou para '.$seq[$st].'.';
      }
    }
  }catch(Exception $e){}
  header('Location: ordens.php'); exit;
}

require_once __DIR__.'/../config/database.php';
if(!isset($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
if(empty($_SESSION['csrf_ord'])){ $_SESSION['csrf_ord']=bin2hex(random_bytes(32)); }
$csrf=$_SESSION['csrf_ord'];
$pdo=conectar(); $msg=''; $erro_db='';
try{ $clientes=$pdo->query("SELECT id,nome FROM cliente ORDER BY nome")->fetchAll(); }catch(Exception $e){ $clientes=[]; }
try{ $tecnicos=$pdo->query("SELECT id,nome FROM tecnico ORDER BY nome")->fetchAll(); }catch(Exception $e){ $tecnicos=[]; }
if($_SERVER['REQUEST_METHOD']==='POST' && hash_equals($csrf, $_POST['csrf']??'')){
  $acao=$_POST['acao']??'';
  if($acao==='cadastrar'){ $tecnico_id=(int)($_POST['tecnico_id']??$_SESSION['tecnico_id']??1); if($tecnico_id<=0) $tecnico_id=1; $pdo->prepare("INSERT INTO ordem_servico (cliente_id,aparelho,defeito,status,valor,observacao,garantia,tecnico_id) VALUES (?,?,?,?,?,?,?,?)")->execute([(int)$_POST['cliente_id'], trim($_POST['aparelho']), trim($_POST['defeito']), $_POST['status'], (float)$_POST['valor'], trim($_POST['observacao']), (int)$_POST['garantia'], $tecnico_id]); $msg='Ordem aberta.'; }
  if($acao==='atualizar'){ $tecnico_id=(int)($_POST['tecnico_id']??1); if($tecnico_id<=0) $tecnico_id=1; $pdo->prepare("UPDATE ordem_servico SET cliente_id=?, aparelho=?, defeito=?, status=?, valor=?, observacao=?, garantia=?, tecnico_id=? WHERE id=?")->execute([(int)$_POST['cliente_id'], trim($_POST['aparelho']), trim($_POST['defeito']), $_POST['status'], (float)$_POST['valor'], trim($_POST['observacao']), (int)$_POST['garantia'], $tecnico_id, (int)$_POST['id']]); $msg='Ordem atualizada.'; }
  if($acao==='excluir'){ $pdo->prepare("DELETE FROM ordem_servico WHERE id=?")->execute([(int)$_POST['id']]); $msg='Ordem excluída.'; }
}
try{ $lista=$pdo->query("SELECT o.*, c.nome as cliente, t.nome as tecnico FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id LEFT JOIN tecnico t ON t.id=o.tecnico_id ORDER BY o.id DESC")->fetchAll(); }catch(Exception $e){ $lista=[]; $erro_db=$e->getMessage(); }
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ordens - Assistech</title><link rel="stylesheet" href="styles/assistech.css?v=200"><style id="nowrap-valor-ordens">table td:nth-child(6), table th:nth-child(6){white-space:nowrap!important;} table td:nth-child(7), table th:nth-child(7){white-space:nowrap!important;} .btn-ver{background:#0f172a!important;color:#fff!important;padding:6px 10px!important;border-radius:6px!important;border:none!important;cursor:pointer!important;font-size:13px!important;} .btn-avancar{background:#059669!important;color:#fff!important;padding:6px 10px!important;border-radius:6px!important;border:none!important;cursor:pointer!important;font-size:13px!important;} .btn-whats-ordem{background:#16a34a!important;color:#fff!important;padding:6px 10px!important;border-radius:6px!important;border:none!important;cursor:pointer!important;font-size:13px!important;}</style>
</head>
<body>
<div class="topbar"><div class="topbar-inner"><b>ASSISTECH</b><nav><a href="dashboard.php">Dashboard</a><a href="clientes.php">Clientes</a><a href="ordens.php" class="active">Ordens</a><a href="tecnicos.php">Técnicos</a><a href="financeiro.php">Financeiro</a><a href="#" onclick="abrirModalSair();return false;">Sair</a></nav></div></div>
<div class="container">
<h1>Ordens de Serviço</h1><p class="sub">Abra, edite e acompanhe as ordens da assistência.</p>
<?php if($erro_db): ?><div class="alert alert-error">Erro banco: <?= e($erro_db) ?></div><?php endif; ?>
<?php if($msg && $msg!=='Ordem atualizada.'): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
<div class="card"><h3>Nova ordem</h3><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="cadastrar"><div class="form-grid"><div><label>Cliente *</label><select name="cliente_id" required><option value="">Selecione</option><?php foreach($clientes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div><div><label>Aparelho *</label><input name="aparelho" placeholder="Ex: Microondas" required></div><div><label>Defeito / Serviço *</label><input name="defeito" placeholder="Ex: Troca de membrana" required></div><div><label>Status</label><select name="status"><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select></div><div><label>Valor (R$)</label><input name="valor" type="number" step="0.01" value="0" required></div><div><label>Garantia</label><select name="garantia"><option value="30">30 dias</option><option value="60">60 dias</option><option value="90" selected>90 dias</option><option value="180">180 dias</option><option value="0">Sem garantia</option></select></div><div><label>Técnico responsável</label><select name="tecnico_id"><?php foreach($tecnicos as $t): ?><option value="<?= e($t['id']) ?>" <?= (int)$t['id']===(int)($_SESSION['tecnico_id']??1)?'selected':'' ?>><?= e($t['nome']) ?></option><?php endforeach; ?></select></div><div><label>Observação</label><input name="observacao" placeholder="Ex: Peças: membrana R$ 70 + frete R$ 20"></div></div><div class="modal-actions"><button type="submit" class="btn">Abrir ordem</button></div></form></div>
<h2>Lista de ordens</h2>
<div style="display:flex;gap:8px;margin:12px 0;flex-wrap:wrap;"><input id="busca-ordem" placeholder="Buscar por cliente, aparelho ou defeito..." onkeyup="filtrarOrdens()" style="flex:1;min-width:220px;padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;"><select id="filtro-status" onchange="filtrarOrdens()" style="padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;"><option value="">Todos os status</option><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select></div><script>function filtrarOrdens(){const b=document.getElementById("busca-ordem").value.toLowerCase();const s=document.getElementById("filtro-status").value;document.querySelectorAll("table tr").forEach((tr,i)=>{if(i===0)return;const txt=tr.innerText.toLowerCase();const okBusca=!b||txt.includes(b);const okStatus=!s||tr.innerText.includes(s);tr.style.display=(okBusca&&okStatus)?"":"none";});}</script>
<table><tr><th>#</th><th>Cliente</th><th>Aparelho</th><th>Defeito</th><th>Status</th><th>Valor</th><th>Garantia</th><th>Técnico</th><th>Ações</th></tr>
<?php if(!$lista): ?><tr><td colspan="8">Nenhuma ordem ainda. Abra a primeira acima.</td></tr><?php endif; ?>
<?php foreach($lista as $o): ?><tr><td>#<?= e($o['id']) ?></td><td><?= e($o['cliente']??'-') ?></td><td><?= e($o['aparelho']) ?></td><td><?= e($o['defeito']) ?></td><td><span class="status status-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td><td>R$ <?= number_format((float)$o['valor'],2,',','.') ?></td><td><?= ((int)($o['garantia']??90))===0?'Sem garantia': e($o['garantia']??90).' dias' ?></td><td><?= e($o['tecnico']??'DONO') ?></td><td><button type="button" class="btn btn-ver" onclick="verOrdem(this)">Ver</button> <a href="imprimir_ordem.php?id=<?= e($o['id']) ?>" target="_blank" class="btn btn-secondary">Imprimir</a> <button type="button" class="btn btn-secondary" onclick="abrirModalEditar(<?= e($o['id']) ?>, '<?= e($o['cliente_id']) ?>', '<?= e(addslashes($o['aparelho'])) ?>', '<?= e(addslashes($o['defeito'])) ?>', '<?= e($o['status']) ?>', '<?= e($o['valor']) ?>', '<?= e(addslashes($o['observacao']??'')) ?>', '<?= e(addslashes($o['cliente']??'')) ?>', '<?= e($o['garantia']??90) ?>', '<?= e($o['tecnico_id']??1) ?>')">Editar</button> <button type="button" class="btn btn-danger" onclick="abrirModalExcluir(<?= e($o['id']) ?>, '<?= e(addslashes($o['aparelho'].' - '.($o['cliente']??''))) ?>')">Excluir</button></td></tr><?php endforeach; ?>
</table>
<div class="foot">© 2026 Assistech • Painel do Técnico</div>
</div>

<div id="modal-editar" class="modal-backdrop" onclick="if(event.target===this) fecharModalEditar()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon">✎</div><h3>Editar ordem <span id="editar-titulo"></span></h3><p>Altere os dados da ordem e salve.</p><div class="modal-detalhe" id="editar-detalhe">Ordem selecionada.</div><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="atualizar"><input type="hidden" name="id" id="editar-id" value=""><div class="form-grid"><div><label>Cliente *</label><select name="cliente_id" id="editar-cliente" required><?php foreach($clientes as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div><div><label>Aparelho *</label><input name="aparelho" id="editar-aparelho" required></div><div><label>Defeito / Serviço *</label><input name="defeito" id="editar-defeito" required></div><div><label>Status</label><select name="status" id="editar-status"><option>ABERTA</option><option>EM_ANALISE</option><option>AGUARDANDO_PECA</option><option>PRONTA</option><option>ENTREGUE</option></select></div><div><label>Valor (R$)</label><input name="valor" id="editar-valor" type="number" step="0.01" required></div><div><label>Garantia</label><select name="garantia" id="editar-garantia"><option value="30">30 dias</option><option value="60">60 dias</option><option value="90">90 dias</option><option value="180">180 dias</option><option value="0">Sem garantia</option></select></div><div><label>Técnico responsável</label><select name="tecnico_id" id="editar-tecnico"><?php foreach($tecnicos as $t): ?><option value="<?= e($t['id']) ?>"><?= e($t['nome']) ?></option><?php endforeach; ?></select></div><div><label>Observação</label><input name="observacao" id="editar-observacao"></div></div><div class="modal-actions"><button type="button" onclick="fecharModalEditar()" class="btn btn-secondary">Cancelar</button><button type="submit" class="btn">Salvar alteração</button></div></form></div></div></div>

<div id="modal-excluir" class="modal-backdrop" onclick="if(event.target===this) fecharModalExcluir()"><div class="modal-card"><div class="modal-accent danger"></div><div class="modal-body"><div class="modal-icon">!</div><h3>Excluir ordem?</h3><p id="modal-texto">Tem certeza?</p><div class="modal-detalhe" id="modal-detalhe">Essa ação não pode ser desfeita.</div><div class="modal-actions"><button type="button" onclick="fecharModalExcluir()" class="btn btn-secondary">Cancelar</button><form method="POST"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="modal-id" value=""><button type="submit" class="btn btn-danger">Excluir mesmo</button></form></div></div></div></div>

<?php if($msg==='Ordem atualizada.'): ?><div id="modal-atualizada" class="modal-backdrop open"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon">✓</div><h3>Ordem atualizada!</h3><p>Os dados da ordem foram salvos com sucesso.</p><div class="modal-detalhe">Confira na lista abaixo a ordem atualizada.</div><div class="modal-actions"><button type="button" onclick="document.getElementById('modal-atualizada').classList.remove('open')" class="btn">Fechar</button></div></div></div></div><?php endif; ?>

<div id="modal-sair" class="modal-backdrop" onclick="if(event.target===this) fecharModalSair()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><div class="modal-icon sair">←</div><h3>Sair do painel?</h3><p>Você vai precisar entrar de novo para continuar.</p><div class="modal-actions"><button type="button" onclick="fecharModalSair()" class="btn btn-secondary">Cancelar</button><a href="logout.php" class="btn">Sair mesmo</a></div></div></div></div>

<script>
function abrirModalEditar(id, cliente_id, aparelho, defeito, status, valor, obs, cliente, garantia, tecnico_id){ document.getElementById('editar-id').value=id; document.getElementById('editar-titulo').textContent='#'+id; document.getElementById('editar-detalhe').textContent=aparelho+' - '+(cliente||''); document.getElementById('editar-cliente').value=cliente_id; document.getElementById('editar-aparelho').value=aparelho||''; document.getElementById('editar-defeito').value=defeito||''; document.getElementById('editar-status').value=status||'ABERTA'; document.getElementById('editar-valor').value=valor||0; document.getElementById('editar-observacao').value=obs||''; document.getElementById('editar-garantia').value=garantia||90; document.getElementById('editar-tecnico').value=tecnico_id||1; document.getElementById('modal-editar').classList.add('open'); }
function fecharModalEditar(){ document.getElementById('modal-editar').classList.remove('open'); }
function abrirModalExcluir(id, texto){ document.getElementById('modal-id').value=id; document.getElementById('modal-texto').textContent='Tem certeza que quer excluir a ordem #'+id+'?'; document.getElementById('modal-detalhe').textContent=texto; document.getElementById('modal-excluir').classList.add('open'); }
function fecharModalExcluir(){ document.getElementById('modal-excluir').classList.remove('open'); }
function abrirModalSair(){ document.getElementById('modal-sair').classList.add('open'); }
function fecharModalSair(){ document.getElementById('modal-sair').classList.remove('open'); }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ fecharModalEditar(); fecharModalExcluir(); fecharModalSair(); var m=document.getElementById('modal-atualizada'); if(m) m.classList.remove('open'); } });
</script>

<!-- MODAL VER ORDEM - mesmo estilo -->
<div id="modal-ver-ordem" class="modal-backdrop" onclick="if(event.target===this) fecharModalVerOrdem()"><div class="modal-card"><div class="modal-accent"></div><div class="modal-body"><h3>Ordem <span id="ver-ordem-titulo"></span></h3><div id="ver-ordem-conteudo" style="line-height:1.8;font-size:14px;"></div><div class="modal-actions"><button type="button" onclick="fecharModalVerOrdem()" class="btn btn-secondary">Fechar</button><button type="button" class="btn" onclick="fecharModalVerOrdem(); avisarWhats(document.getElementById('modal-ver-ordem'))">Avisar no WhatsApp</button></div></div></div></div>
<script>
function verOrdem(btn){
  const tr = btn.closest('tr'); const tds = tr.querySelectorAll('td');
  // # | Cliente | Aparelho | Defeito | Status | Valor | Garantia
  const id = tds[0] ? tds[0].innerText.trim() : '';
  const cliente = tds[1] ? tds[1].innerText.trim() : '';
  const aparelho = tds[2] ? tds[2].innerText.trim() : '';
  const defeito = tds[3] ? tds[3].innerText.trim() : '';
  const status = tds[4] ? tds[4].innerText.trim() : '';
  const valor = tds[5] ? tds[5].innerText.trim() : '';
  const garantia = tds[6] ? tds[6].innerText.trim() : ''; const tecnico = tds[7] ? tds[7].innerText.trim() : '';
  document.getElementById('ver-ordem-titulo').textContent = id;
  document.getElementById('ver-ordem-conteudo').innerHTML = '<p><b>Cliente:</b> '+cliente+'</p><p><b>Aparelho:</b> '+aparelho+'</p><p><b>Defeito / Serviço:</b> '+defeito+'</p><p><b>Status:</b> '+status+'</p><p><b>Valor:</b> '+valor+'</p><p><b>Garantia:</b> '+garantia+'</p><p><b>Técnico:</b> '+tecnico+'</p>';
  document.getElementById('modal-ver-ordem').classList.add('open');
}
function fecharModalVerOrdem(){ document.getElementById('modal-ver-ordem').classList.remove('open'); }
function avancarOrdem(btn){
  const tr = btn.closest('tr'); const id = tr.querySelector('td') ? tr.querySelector('td').innerText.replace('#','').trim() : '';
  const status = tr.querySelectorAll('td')[4] ? tr.querySelectorAll('td')[4].innerText.trim() : '';
  const seq = {'ABERTA':'EM_ANALISE','EM_ANALISE':'AGUARDANDO_PECA','AGUARDANDO_PECA':'PRONTA','PRONTA':'ENTREGUE'};
  if(!seq[status]){ alert('Ordem já está ENTREGUE.'); return; }
  if(!confirm('Avançar ordem #'+id+' de '+status+' para '+seq[status]+'?')) return;
  const f = document.createElement('form'); f.method='POST';
  const csrf = document.querySelector('input[name="csrf"]');
  f.innerHTML = '<input name="acao" value="avancar"><input name="id" value="'+id+'">' + (csrf ? '<input name="csrf" value="'+csrf.value+'">' : '');
  document.body.appendChild(f); f.submit();
}
function avisarWhats(btn){
  let id='', cliente='', aparelho='', status='';
  if(btn && btn.closest && btn.closest('tr')){ const tds=btn.closest('tr').querySelectorAll('td'); id=tds[0]?tds[0].innerText.trim():''; cliente=tds[1]?tds[1].innerText.trim():''; aparelho=tds[2]?tds[2].innerText.trim():''; status=tds[4]?tds[4].innerText.trim():''; }
  if(!id){ id=document.getElementById('ver-ordem-titulo').innerText; }
  const msg = 'Olá! Aqui é da Assistech. Sua ordem '+id+' '+(aparelho?'('+aparelho+') ':'')+'está com status: '+(status||'PRONTA')+'. Qualquer dúvida fala com a gente!';
  window.open('https://wa.me/?text='+encodeURIComponent(msg), '_blank');
}
</script>

<script>if(new URLSearchParams(location.search).get("cliente_id")){ document.querySelector("form")?.scrollIntoView({behavior:"smooth"}); document.querySelector("select[name=cliente_id]")?.focus(); }</script></body></html>
