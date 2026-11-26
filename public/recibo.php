<?php
session_start(); require_once __DIR__.'/../config/database.php'; $pdo=conectar(); exigirLogin(); $id=(int)($_GET['id']??0);
$s=$pdo->prepare("SELECT os.*, c.nome as cliente_nome, c.whatsapp FROM ordem_servico os LEFT JOIN cliente c ON c.id=os.cliente_id WHERE os.id=?"); $s->execute([$id]); $o=$s->fetch();
if(!$o){ header('Location: index.php'); exit; }
$itens=$pdo->query("SELECT op.*, p.nome as peca_nome FROM ordem_peca op LEFT JOIN peca p ON p.id=op.peca_id WHERE op.ordem_id=$id")->fetchAll();
$pags=$pdo->query("SELECT * FROM pagamento WHERE ordem_id=$id ORDER BY id DESC")->fetchAll();
$totalPecas=array_sum(array_map(fn($x)=>$x['preco_venda']*$x['quantidade'],$itens)); $totalGeral=(float)$o['valor_mao_obra']+$totalPecas; $totalPago=array_sum(array_map(fn($x)=>(float)$x['valor'],$pags));
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Recibo <?= e($o['numero']) ?></title>
<style>body{font-family:Arial,sans-serif;margin:20px}.box{border:2px solid #000;padding:20px;border-radius:8px;max-width:600px;margin:0 auto}table{width:100%;border-collapse:collapse}th,td{border:1px solid #000;padding:8px;text-align:left}@media print{.no-print{display:none}}</style></head><body>
<div class="no-print" style="text-align:center;margin-bottom:12px"><button onclick="window.print()" style="background:#16a34a;color:#fff;border:0;padding:10px 18px;border-radius:8px;cursor:pointer;font-weight:700">🖨️ Imprimir Recibo</button> <a href="ordem.php?id=<?= $o['id'] ?>" style="background:#64748b;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:700">← Voltar</a></div>
<div class="box"><h1 style="text-align:center;margin:0">RECIBO DE PAGAMENTO</h1><p style="text-align:center">ASSISTECH - Belém / PA - WhatsApp 91 98599-5059</p><p><b>Recebemos de:</b> <?= e($o['cliente_nome']) ?> - <?= e($o['whatsapp']) ?><br><b>Referente a OS:</b> <?= e($o['numero']) ?> - <?= e($o['tipo_aparelho']) ?><br><b>Valor total da OS:</b> R$ <?= number_format($totalGeral,2,',','.') ?> | <b>Pago:</b> R$ <?= number_format($totalPago,2,',','.') ?> | <b>Falta:</b> R$ <?= number_format($totalGeral-$totalPago,2,',','.') ?></p>
<table><tr><th>Pagamento</th><th>Forma</th><th>Data</th></tr><?php foreach($pags as $pg): ?><tr><td>R$ <?= number_format($pg['valor'],2,',','.') ?></td><td><?= e($pg['forma_pagamento']) ?></td><td><?= e($pg['data_pagamento']) ?></td></tr><?php endforeach; ?></table>
<p style="margin-top:30px;text-align:center">Belém, <?= date('d/m/Y') ?><br><br>_________________________________<br>Assistech - Helton Machado</p></div>
</body></html>
