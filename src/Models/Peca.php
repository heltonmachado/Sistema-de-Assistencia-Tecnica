<?php
declare(strict_types=1);
namespace App\Models;
class Peca {
    public function __construct(
        public int $id = 0,
        public string $nome = "",
        public float $preco_custo = 0.0,
        public float $preco_venda = 0.0,
        public int $estoque = 0
    ) {}
    public function toArray(): array {
        return ["id"=>$this->id,"nome"=>$this->nome,"preco_custo"=>$this->preco_custo,"preco_venda"=>$this->preco_venda,"estoque"=>$this->estoque];
    }
}
