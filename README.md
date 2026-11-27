Assistech - Sistema de Gestão de Assistência Técnica - Belém / PA

Sistema para gestão de assistência técnica que conserta micro-ondas, TV, ventilador e celular.
Sobre o projeto

Sistema web para controlar clientes, ordens de serviço, estoque de peças e pagamentos de uma assistência técnica real.
Regras implementadas

    Cliente: WhatsApp com 11 dígitos, CPF com 11 dígitos, endereço obrigatório
    Ordem: número automático OS-2026-XXX, status só AGUARDANDO, EM_CONSERTO, AGUARDANDO_PECA, PRONTO, ENTREGUE, CANCELADO. Não pode pular de AGUARDANDO para ENTREGUE
    Peça: estoque baixa automaticamente. Se estoque 0, retorna 400 e não deixa usar
    Pagamento: total = mão de obra + soma das peças. PIX gera código PIX-OS-XXX, se não pagar fica PENDENTE
    Permissão: técnico só vê as ordens dele, dono vê tudo
    Login: senha com password_hash, nunca em texto puro

Tecnologias

PHP 8.2, POO, SOLID, Clean Code, Repository, Service, Controller, DTO, MySQL com PDO prepared, API RESTful JSON, Docker + Redis, PHPUnit, CI/CD GitHub Actions
Pré-requisitos

    Docker
    Docker Compose
    Git

Como rodar

git clone https://github.com/heltonmachado/Sistema-de-Assistencia-Tecnica.git
cd Sistema-de-Assistencia-Tecnica
cp .env.example .env
docker compose up -d --build

Depois de subir, rode o seed para criar os dados de demonstração.
Frontend

http://localhost:8000/
API
Método	Endpoint	Descrição
GET	/ordens	Listar ordens
POST	/ordens	Criar ordem
PUT	/ordens/status?id=1	Atualizar status da ordem
Exemplos

Listar ordens:

curl http://localhost:8000/ordens

Criar ordem:

curl -X POST http://localhost:8000/ordens \
  -H "Content-Type: application/json" \
  -d '{"cliente_id":1,"tecnico_id":1,"tipo_aparelho":"Micro-ondas","marca":"LG","modelo":"MS3047","defeito":"Não esquenta","valor_mao_obra":80}'

Atualizar status:

curl -X PUT "http://localhost:8000/ordens/status?id=1" \
  -H "Content-Type: application/json" \
  -d '{"status":"EM_CONSERTO"}'

Testes

vendor/bin/phpunit

Estrutura do projeto

config/     - Configuração
public/     - Frontend e ponto de entrada
src/        - Código PHP (Controller, Service, Repository, DTO)
scripts/    - Scripts de apoio
sql/        - Banco e seed
tests/      - Testes PHPUnit

Dados de demonstração

Criados pelo seed:

    3 clientes de demonstração
    3 técnicos, incluindo usuário dono
    5 peças: Magnetron, Membrana, Capacitor, Tela A32, Placa TV
    5 ordens: OS-2026-001 a OS-2026-005

As credenciais do usuário dono de demonstração são criadas pelo seed. Consulte o arquivo sql/seed.sql ou o .env.example para os dados de acesso local.
Autor

Helton Machado - Desenvolvedor Full Stack
