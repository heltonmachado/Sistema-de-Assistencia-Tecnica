<?php
session_start();
require_once __DIR__.'/../config/database.php';
if(!isset($_SESSION['tecnico_id'])){ header('Location: login.php'); exit; }
$pdo=conectar();
$id=(int)($_GET['id']??0);
$o=$pdo->prepare("SELECT o.*, c.nome as cliente, c.telefone, c.email, c.endereco FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id WHERE o.id=?");
$o->execute([$id]); $ordem=$o->fetch();
if(!$ordem){ echo 'Ordem não encontrada.'; exit; }
// Data de entrada - usa created_at se existir, senão hoje
$entrada_raw = $ordem['created_at'] ?? $ordem['data_entrada'] ?? date('Y-m-d');
$ts_entrada = strtotime($entrada_raw) ? strtotime($entrada_raw) : time();
$ts_limite = strtotime('+30 days', $ts_entrada);
$entrada_fmt = date('d/m/Y', $ts_entrada);
$limite_fmt = date('d/m/Y', $ts_limite);
$garantia = (int)($ordem['garantia']??90);
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Ordem #<?= e($ordem['id']) ?> - Assistech</title><link rel="stylesheet" href="styles/assistech.css?v=100"><style>
@page{ size:A4; margin:0; }
body{ background:#e5e7eb; }
.a4{ width:210mm; min-height:297mm; margin:0 auto; background:#fff; padding:15mm 15mm 12mm; box-sizing:border-box; }
.a4-header{ text-align:center; border-bottom:2px solid #111; padding-bottom:8px; margin-bottom:12px; }
.a4-header h1{ margin:0; font-size:28px; letter-spacing:2px; }
.a4-header p{ margin:4px 0 0; }
.a4-grid{ display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.a4-box{ border:1px solid #ddd; border-radius:8px; padding:12px; }
.a4-box h3{ margin:0 0 8px; }
.a4-box p{ margin:0; line-height:1.6; }
.a4-valor{ text-align:right; font-size:22px; font-weight:800; margin-top:12px; }
.a4-assinaturas{ display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-top:48px; }
.a4-ass{ border-top:1px solid #111; padding-top:6px; text-align:center; }
.barra-botoes{ width:210mm; margin:16px auto 0; display:flex; justify-content:space-between; align-items:center; gap:12px; }
.barra-botoes .grupo{ display:flex; gap:8px; }
@media print{ body{ background:#fff; } .no-print{ display:none !important; } .a4{ width:210mm; min-height:297mm; margin:0; padding:15mm; box-shadow:none; border:none; } }
</style></head>
<body>
<div class="barra-botoes no-print">
  <div class="grupo"><a href="ordens.php" class="btn btn-secondary">← Voltar para Ordens</a></div>
  <div class="grupo"><a href="ordens.php" class="btn btn-secondary">Fechar</a><button type="button" class="btn" onclick="window.print()">🖨 Imprimir</button></div>
</div>
<div class="a4">
  <div class="a4-header"><h1>ASSISTECH</h1><p>Ordem de Serviço #<?= e($ordem['id']) ?> - <?= e($ordem['status']) ?></p></div>
  <div class="a4-grid">
    <div class="a4-box"><h3>Cliente</h3><p><b>Nome:</b> <?= e($ordem['cliente']??'-') ?><br><b>Telefone:</b> <?= e($ordem['telefone']?:'-') ?><br><b>E-mail:</b> <?= e($ordem['email']?:'-') ?><br><b>Endereço:</b> <?= e($ordem['endereco']?:'-') ?></p></div>
    <div class="a4-box"><h3>Ordem</h3><p><b>Nº:</b> #<?= e($ordem['id']) ?><br><b>Status:</b> <?= e($ordem['status']) ?><br><b>Entrada:</b> <?= e($entrada_fmt) ?></p></div>
  </div>
  <div class="a4-box" style="margin-top:12px;"><h3>Aparelho / Serviço</h3><p><b>Aparelho:</b> <?= e($ordem['aparelho']) ?><br><b>Defeito / Serviço:</b> <?= e($ordem['defeito']) ?><br><b>Observação:</b> <?= e($ordem['observacao']?:'-') ?></p></div>

  <div class="a4-box" style="margin-top:12px;"><h3>Garantia</h3><p>Esta ordem possui <b><?= $garantia===0?'Sem garantia': e($garantia).' dias de garantia' ?></b> para o serviço realizado. Cobre o mesmo defeito reparado, não cobre mau uso, queda, umidade ou abertura por terceiros.</p></div>

  <div class="a4-box" style="margin-top:12px;"><h3>Tempo do Equipamento na Assistência - Por Lei</h3><p><b>Entrada do equipamento:</b> <?= e($entrada_fmt) ?><br><b>Prazo legal para reparo:</b> 30 dias - Art. 18, §1º do CDC (Lei 8.078/90)<br><b>Data limite para reparo / entrega:</b> <?= e($limite_fmt) ?><br><small>Se o reparo não for concluído em 30 dias, o cliente pode escolher: 1) Troca do aparelho, 2) Devolução do valor pago, ou 3) Abatimento proporcional do preço.</small></p></div>

  <div class="a4-box" style="margin-top:12px;"><h3>Taxa de Permanência</h3><p><b>30 dias grátis</b> após o aviso de que o serviço está PRONTO para retirar.<br>Após esse prazo: <b>R$ 2,00 por dia</b> de taxa de permanência / armazenagem.<br><small>Ex: 10 dias de atraso = R$ 20,00 | 30 dias = R$ 60,00</small><br><small>Após 90 dias do aviso de pronto, sem retirada, o equipamento só poderá ser destinado com autorização do cliente ou judicial.</small></p></div>

  <div class="a4-valor">Total: R$ <?= number_format((float)$ordem['valor'],2,',','.') ?></div>
  <div class="a4-assinaturas">
    <div class="a4-ass"><small>Assinatura do Cliente<br><?= e($ordem['cliente']??'') ?></small></div>
    <div class="a4-ass"><small>Assinatura do Técnico<br>Assistech</small></div>
  </div>
  <p style="text-align:center; margin-top:24px;"><small>© 2026 Assistech • Obrigado pela preferência</small></p>
</div>
</body></html>
