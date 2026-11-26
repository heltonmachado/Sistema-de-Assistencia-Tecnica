<?php
declare(strict_types=1);
namespace App\Models;
class Pagamento {
    public function __construct(
        public int $id = 0,
        public int $ordem_id = 0,
        public string $forma = "PIX",
        public float $valor_total = 0.0,
        public string $status_pagamento = "PENDENTE",
        public ?string $codigo_pix = null
    ) {}
    public function toArray(): array {
        return ["id"=>$this->id,"ordem_id"=>$this->ordem_id,"forma"=>$this->forma,"valor_total"=>$this->valor_total,"status_pagamento"=>$this->status_pagamento,"codigo_pix"=>$this->codigo_pix];
    }
}
