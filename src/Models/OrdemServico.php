<?php
declare(strict_types=1);
namespace App\Models;
// Model OrdemServico: representa uma OS real da Assistech
class OrdemServico {
    public function __construct(
        public int $id = 0,
        public string $numero = "",
        public int $cliente_id = 0,
        public int $tecnico_id = 0,
        public string $tipo_aparelho = "",
        public string $marca = "",
        public string $modelo = "",
        public string $defeito = "",
        public string $status = "AGUARDANDO",
        public float $valor_mao_obra = 0.0
    ) {}
    public function toArray(): array {
        return ["id"=>$this->id,"numero"=>$this->numero,"cliente_id"=>$this->cliente_id,"tecnico_id"=>$this->tecnico_id,"tipo_aparelho"=>$this->tipo_aparelho,"marca"=>$this->marca,"modelo"=>$this->modelo,"defeito"=>$this->defeito,"status"=>$this->status,"valor_mao_obra"=>$this->valor_mao_obra];
    }
}
