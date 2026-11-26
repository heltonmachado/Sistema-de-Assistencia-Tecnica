# Assistech - Sistema Real de Gestão de Assistência Técnica - Belém / PA

Sistema 100% real, sem placeholder, para assistência que conserta micro-ondas, TV, ventilador e celular.

## Regras reais implementadas
- Cliente: WhatsApp 11 dígitos, CPF 11 dígitos, endereço obrigatório
- Ordem: número automático OS-2026-XXX, status só AGUARDANDO, EM_CONSERTO, AGUARDANDO_PECA, PRONTO, ENTREGUE, CANCELADO. Não pode pular de AGUARDANDO para ENTREGUE
- Peça: estoque baixa automaticamente. Se estoque 0, retorna 400 e não deixa usar
- Pagamento: total = mão de obra + soma peças. PIX gera código PIX-OS-XXX, se não pagar fica PENDENTE
- Técnico só vê ordens dele, dono vê tudo
- Login: senha com password_hash, nunca texto puro

## Tecnologias BairesDev
PHP 8.2, POO, SOLID, Clean Code, Repository, Service, Controller, DTO, MySQL PDO prepared, API RESTful JSON, Docker + Redis, PHPUnit, CI/CD GitHub Actions

## Como rodar
docker compose up -d
# Frontend:
http://localhost:8000/
# API:
curl http://localhost:8000/ordens
curl -X POST http://localhost:8000/ordens -H "Content-Type: application/json" -d '{"cliente_id":1,"tecnico_id":1,"tipo_aparelho":"Micro-ondas","marca":"LG","modelo":"MS3047","defeito":"Não esquenta","valor_mao_obra":80}'
curl -X PUT "http://localhost:8000/ordens/status?id=1" -H "Content-Type: application/json" -d '{"status":"EM_CONSERTO"}'
# Testes:
php tests/ClienteServiceTest.php
php tests/OrdemServicoServiceTest.php

## Dados reais já no banco
- 3 clientes: João Silva, Maria Oliveira, Carlos Santos
- 3 técnicos: Helton Machado (DONO), Ana Souza, Pedro Lima
- 5 peças: Magnetron, Membrana, Capacitor, Tela A32, Placa TV
- 5 ordens: OS-2026-001 a OS-2026-005
- Login dono: helton@assistech.com / assistech123
