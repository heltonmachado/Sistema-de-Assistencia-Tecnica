#!/bin/bash
set -e
cd ~/Downloads/assistech_real

# 1. Cria tabela produto se não existir - padrão BairesDev
docker compose exec -T db mysql -uroot -proot assistech << 'SQL'
CREATE TABLE IF NOT EXISTS produto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  categoria VARCHAR(50) NOT NULL DEFAULT 'Peça',
  preco_custo DECIMAL(10,2) NOT NULL DEFAULT 0,
  preco_venda DECIMAL(10,2) NOT NULL DEFAULT 0,
  estoque INT NOT NULL DEFAULT 0,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
SQL
echo "Tabela produto garantida"

# 2. Seed - 5 clientes + 5 produtos + 1 tecnico + 5 ordens
docker compose exec -T app php -r "
require '/var/www/html/config/database.php';
\$pdo = conectar();

// --- 5 CLIENTES - Belém / Castanheira ---
\$clientes = [
  ['Maria Silva','91985991111','maria.silva@email.com','Rua Dr Henrique, 12 - Castanheira, Belém - PA'],
  ['João Santos','91985992222','joao.santos@email.com','Av. Augusto Montenegro, 850 - Castanheira, Belém - PA'],
  ['Ana Souza','91985993333','ana.souza@email.com','Rua da Castanheira, 45 - Castanheira, Belém - PA'],
  ['Carlos Oliveira','91985994444','carlos.oliveira@email.com','Travessa We 12, 30 - Cidade Nova, Belém - PA'],
  ['【entity-Fernanda Lima¦canonical_name=Fernanda Lima】','91985995555','fernanda.lima@email.com','Rua dos Mundurucus, 210 - Batista Campos, Belém - PA'],
];
foreach(\$clientes as \$c){
  \$ex = \$pdo->prepare('SELECT id FROM cliente WHERE email=?'); \$ex->execute([\$c[2]]);
  if(!\$ex->fetch()){ \$pdo->prepare('INSERT INTO cliente (nome, whatsapp, email, endereco) VALUES (?,?,?,?)')->execute(\$c); echo 'Cliente: '.\$c[0].PHP_EOL; }
  else echo 'Cliente já existe: '.\$c[0].PHP_EOL;
}

// --- 5 PRODUTOS - preço real Belém ---
\$produtos = [
  ['Membrana Microondas - Painel','Peça',70.00,120.00,4],
  ['Capacitor 2100V - Microondas','Peça',35.00,80.00,3],
  ['Magnetron - Microondas','Peça',180.00,320.00,2],
  ['Placa de Comando - Microondas','Peça',150.00,280.00,1],
  ['Trava da Porta - Microondas','Peça',25.00,60.00,5],
];
foreach(\$produtos as \$p){
  \$ex = \$pdo->prepare('SELECT id FROM produto WHERE nome=?'); \$ex->execute([\$p[0]]);
  if(!\$ex->fetch()){ \$pdo->prepare('INSERT INTO produto (nome, categoria, preco_custo, preco_venda, estoque) VALUES (?,?,?,?,?)')->execute(\$p); echo 'Produto: '.\$p[0].PHP_EOL; }
  else echo 'Produto já existe: '.\$p[0].PHP_EOL;
}

// --- 1 TECNICO ---
\$hash = password_hash('Lucas@1', PASSWORD_DEFAULT);
\$ex = \$pdo->prepare('SELECT id FROM tecnico WHERE email=?'); \$ex->execute(['lucas@assistech.com']);
if(!\$ex->fetch()){ \$pdo->prepare('INSERT INTO tecnico (nome, whatsapp, especialidade, email, senha_hash, papel) VALUES (?,?,?,?,?,?)')->execute(['【entity-Lucas Ferreira¦canonical_name=Lucas Ferreira】','91985996666','Microondas','lucas@assistech.com', \$hash, 'TECNICO']); echo 'Técnico: 【entity-Lucas Ferreira¦canonical_name=Lucas Ferreira】'.PHP_EOL; }
else echo 'Técnico já existe: 【entity-Lucas Ferreira¦canonical_name=Lucas Ferreira】'.PHP_EOL;

// --- 5 ORDENS - uma por cliente, status diferente ---
\$ordens = [
  ['maria.silva@email.com','Microondas 【entity-Electrolux¦canonical_name=Electrolux】 MEF41','Troca de membrana - botões não respondem','ABERTA',120.00,'Peça: Membrana R\$ 70 + frete R\$ 20'],
  ['joao.santos@email.com','Microondas 【entity-LG¦canonical_name=LG】 MS3052','Não esquenta - capacitor estourado','EM_ANALISE',180.00,'Peça: Capacitor R\$ 35'],
  ['ana.souza@email.com','Microondas Panasonic NN-ST67','Faz barulho alto - magnetron','AGUARDANDO_PECA',320.00,'Peça: Magnetron R\$ 180 - aguardando chegada'],
  ['carlos.oliveira@email.com','Microondas 【entity-Brastemp¦canonical_name=Brastemp】 BMS45','Placa queimada - não liga','PRONTA',280.00,'Peça: Placa de Comando R\$ 150 - pronta para entrega'],
  ['fernanda.lima@email.com','Microondas Philco PMO23','Porta não trava - trava quebrada','ENTREGUE',90.00,'Peça: Trava da Porta R\$ 25 - entregue'],
];
foreach(\$ordens as \$o){
  \$cid = \$pdo->prepare('SELECT id FROM cliente WHERE email=?'); \$cid->execute([\$o[0]]); \$cliente = \$cid->fetch();
  if(!\$cliente) continue;
  \$ex = \$pdo->prepare('SELECT id FROM ordem_servico WHERE cliente_id=? AND aparelho=? AND defeito=?'); \$ex->execute([\$cliente['id'], \$o[1], \$o[2]]);
  if(!\$ex->fetch()){ \$pdo->prepare('INSERT INTO ordem_servico (cliente_id, aparelho, defeito, status, valor, observacao) VALUES (?,?,?,?,?,?)')->execute([\$cliente['id'], \$o[1], \$o[2], \$o[3], \$o[4], \$o[5]]); echo 'Ordem: '.\$o[1].' - '.\$o[3].PHP_EOL; }
  else echo 'Ordem já existe: '.\$o[1].PHP_EOL;
}
echo 'SEED OK'.PHP_EOL;
"

# 3. Confere
docker compose exec -T db mysql -uroot -proot assistech -e "SELECT 'CLIENTES', COUNT(*) FROM cliente UNION ALL SELECT 'PRODUTOS', COUNT(*) FROM produto UNION ALL SELECT 'TECNICOS', COUNT(*) FROM tecnico UNION ALL SELECT 'ORDENS', COUNT(*) FROM ordem_servico;"
docker compose exec -T db mysql -uroot -proot assistech -e "SELECT id, nome, whatsapp, email FROM cliente ORDER BY id; SELECT id, nome, preco_custo, preco_venda, estoque FROM produto ORDER BY id; SELECT id, nome, email, papel FROM tecnico ORDER BY id; SELECT o.id, c.nome, o.aparelho, o.status, o.valor FROM ordem_servico o LEFT JOIN cliente c ON c.id=o.cliente_id ORDER BY o.id;"
