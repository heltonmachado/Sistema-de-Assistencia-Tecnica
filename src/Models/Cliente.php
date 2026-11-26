<?php
declare(strict_types=1);
namespace App\Models;
// Model Cliente: so dados, sem SQL. Single Responsibility.
class Cliente {
    public function __construct(
        public int $id = 0,
        public string $nome = "",
        public string $whatsapp = "",
        public string $cpf = "",
        public string $endereco = ""
    ) {}
    public function toArray(): array {
        return ["id"=>$this->id,"nome"=>$this->nome,"whatsapp"=>$this->whatsapp,"cpf"=>$this->cpf,"endereco"=>$this->endereco];
    }
}
