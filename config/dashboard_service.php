<?php
// BAIRESDEV: Service Layer - dashboard.php só exibe, não faz SQL
// 1 função = 1 responsabilidade, tipagem, prepare sempre, sem variável dentro do SQL

function getDashboardKpis(PDO $pdo): array {
  $sql = "SELECT (SELECT COUNT(*) FROM cliente) AS clientes, (SELECT COUNT(*) FROM ordem_servico) AS ordens, (SELECT COUNT(*) FROM tecnico) AS tecnicos, (SELECT COUNT(*) FROM peca) AS pecas, (SELECT COUNT(*) FROM ordem_servico WHERE status IN ('AGUARDANDO','EM_CONSERTO','AGUARDANDO_PECA')) AS abertas, (SELECT COUNT(*) FROM ordem_servico WHERE status='PRONTO') AS prontas, (SELECT COUNT(*) FROM ordem_servico WHERE status='ENTREGUE') AS entregues";
  return $pdo->query($sql)->fetch();
}

function getFinanceiroMes(PDO $pdo, string $mes): array {
  // BAIRESDEV: prepare + bind, nunca concatena $mes no SQL
  $st = $pdo->prepare("SELECT forma_pagamento, COALESCE(SUM(valor),0) AS total FROM pagamento WHERE DATE_FORMAT(data_pagamento,'%Y-%m')=? GROUP BY forma_pagamento");
  $st->execute([$mes]);
  $map = ['Pix'=>0,'Dinheiro'=>0,'Cartão'=>0];
  foreach($st->fetchAll() as $r) $map[$r['forma_pagamento']] = (float)$r['total'];

  $st = $pdo->prepare("SELECT COALESCE(SUM(valor_mao_obra),0) AS total FROM ordem_servico WHERE DATE_FORMAT(criado_em,'%Y-%m')=? AND status IN ('PRONTO','ENTREGUE')");
  $st->execute([$mes]); $maoObra = (float)$st->fetchColumn();

  $st = $pdo->prepare("SELECT COALESCE(SUM(op.preco_venda*op.quantidade),0) AS total FROM ordem_peca op JOIN ordem_servico os ON os.id=op.ordem_id WHERE DATE_FORMAT(os.criado_em,'%Y-%m')=?");
  $st->execute([$mes]); $pecas = (float)$st->fetchColumn();

  $st = $pdo->prepare("SELECT COALESCE(SUM((p.preco_venda-p.preco_custo)*op.quantidade),0) AS total FROM ordem_peca op JOIN peca p ON p.id=op.peca_id JOIN ordem_servico os ON os.id=op.ordem_id WHERE DATE_FORMAT(os.criado_em,'%Y-%m')=?");
  $st->execute([$mes]); $lucroPecas = (float)$st->fetchColumn();

  return ['pix'=>$map['Pix'],'dinheiro'=>$map['Dinheiro'],'cartao'=>$map['Cartão'],'total'=>$map['Pix']+$map['Dinheiro']+$map['Cartão'],'maoObra'=>$maoObra,'pecas'=>$pecas,'lucro'=>$maoObra+$lucroPecas];
}

function getUltimasOrdens(PDO $pdo, int $limit=10): array {
  return $pdo->query("SELECT os.*, c.nome AS cliente_nome FROM ordem_servico os LEFT JOIN cliente c ON c.id=os.cliente_id ORDER BY os.id DESC LIMIT $limit")->fetchAll();
}

function getEstoqueBaixo(PDO $pdo, int $limite=2): array {
  $st = $pdo->prepare("SELECT * FROM peca WHERE estoque <= ? ORDER BY estoque ASC LIMIT 5");
  $st->execute([$limite]); return $st->fetchAll();
}

function getStatusCounts(PDO $pdo): array {
  $map = [];
  foreach($pdo->query("SELECT status, COUNT(*) AS qtd FROM ordem_servico GROUP BY status")->fetchAll() as $r) $map[$r['status']] = $r['qtd'];
  return $map;
}
